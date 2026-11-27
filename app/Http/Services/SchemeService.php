<?php

namespace App\Http\Services;

use App\Enums\CharacteristicsType;
use App\Models\Frame;
use App\Models\FrameSlot;
use App\Models\Module;
use App\Models\Scheme;
use App\Models\SchemeModule;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchemeService
{
    /**
     * @return list<array{id: int, name: string, frame_name: string, frame_price: string, installations_count: int}>
     */
    public function getUserSchemes(User $user): array
    {
        return array_values($user->schemes()
            ->with('frame.module:id,name,price')
            ->withCount('installations')
            ->latest('id')
            ->get()
            ->map(fn (Scheme $scheme): array => [
                'id' => $scheme->id,
                'name' => $scheme->name,
                'frame_name' => $scheme->frame->module->name,
                'frame_price' => $scheme->frame->module->price,
                'installations_count' => $scheme->installations_count,
            ])
            ->values()
            ->all());
    }

    public function create(User $user, Frame $frame): Scheme
    {
        return DB::transaction(function () use ($user, $frame): Scheme {
            $limit = (int) config('app.schemes.max_per_user');
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->schemes()->count() >= $limit) {
                throw ValidationException::withMessages([
                    'scheme_limit' => "Не удалось создать сборку. Ваш лимит: {$limit}",
                ]);
            }

            return $lockedUser->schemes()->create([
                'frame_id' => $frame->id,
                'name' => $frame->module->name,
                'description' => 'Пользовательская сборка',
            ]);
        });
    }

    /**
     * @param  Collection<int, FrameSlot>  $slots
     * @return list<array<string, mixed>>
     */
    public function getConstructorSlots(Scheme $scheme, Collection $slots): array
    {
        return $slots
            ->map(fn (FrameSlot $slot): array => [
                'id' => $slot->id,
                'zone' => $slot->bodyZone->name,
                'interface' => $slot->attachmentInterface->name,
                'quantity' => $slot->quantity,
                'installed' => $scheme->installations
                    ->where('frame_slot_id', $slot->id)
                    ->values()
                    ->map(fn (SchemeModule $installation): array => [
                        'id' => $installation->id,
                        'name' => $installation->module->name,
                    ])
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Paginator<int, Module>
     */
    public function paginateConstructorModules(
        FrameSlot $slot,
        Scheme $scheme,
        array $filters,
        CatalogService $catalog,
    ): Paginator {
        $query = $slot->compatibleModules();

        if ($filters['characteristic_values'] !== []) {
            $catalog->filterByCharacteristics($query, $filters['characteristic_values']);
        }

        $this->applyConstructorFilter($query, $filters, $scheme);

        return $query
            ->with(['moduleType:id,name', 'characteristics'])
            ->simplePaginate(12, ['modules.*'], 'module_page')
            ->appends([...$filters, 'active_slot' => $slot->id]);
    }

    public function install(Scheme $scheme, int $slotId, int $moduleId): void
    {
        DB::transaction(function () use ($scheme, $slotId, $moduleId): void {
            $scheme = Scheme::lockForUpdate()->findOrFail($scheme->id);
            $slot = $scheme->frame->slots()->find($slotId);
            $module = $slot?->compatibleModules()->find($moduleId);
            if (! $module) {
                throw ValidationException::withMessages(['module_id' => 'Аксессуар не подходит для этого крепления.']);
            }
            if ($scheme->installations()->where('frame_slot_id', $slotId)->count() >= $slot->quantity) {
                throw ValidationException::withMessages(['frame_slot_id' => 'На этом креплении нет свободных мест.']);
            }
            if ($scheme->totalWeightGrams() + $module->weight_g > $scheme->frame->max_total_weight_g) {
                throw ValidationException::withMessages(['module_id' => 'Превышена допустимая масса сборки.']);
            }
            $scheme->installations()->create(['frame_slot_id' => $slotId, 'module_id' => $moduleId]);
        });
    }

    public function remove(Scheme $scheme, int $installationId): void
    {
        $scheme->installations()->findOrFail($installationId)->delete();
    }

    public function delete(Scheme $scheme): void
    {
        $scheme->delete();
    }

    /**
     * @param  Builder<Module>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyConstructorFilter(Builder $query, array $filters, Scheme $scheme): void
    {
        $term = trim($filters['search']);

        if ($term !== '') {
            $pattern = '%'.$term.'%';
            $integer = filter_var($term, FILTER_VALIDATE_INT, [
                'flags' => FILTER_NULL_ON_FAILURE,
                'options' => ['min_range' => -2147483648, 'max_range' => 2147483647],
            ]);
            $decimal = is_numeric($term) && is_finite((float) $term) ? (float) $term : null;

            $query->where(function (Builder $search) use ($pattern, $integer, $decimal): void {
                $search->whereLike('modules.name', $pattern)
                    ->orWhereLike('modules.description', $pattern)
                    ->orWhereHas('moduleType', fn (Builder $type) => $type->whereLike('module_types.name', $pattern))
                    ->orWhereHas('characteristics', function (Builder $characteristics) use ($pattern, $integer, $decimal): void {
                        $characteristics->where(function (Builder $values) use ($pattern, $integer, $decimal): void {
                            $values->whereLike('characteristics.name', $pattern)
                                ->orWhereLike('characteristics.unit', $pattern)
                                ->orWhere(fn (Builder $text) => $text
                                    ->where('characteristics.data_type', CharacteristicsType::String->value)
                                    ->whereLike('module_characteristics.value_string', $pattern));

                            foreach ([[$integer, CharacteristicsType::Integer], [$decimal, CharacteristicsType::Float]] as [$number, $type]) {
                                if ($number !== null) {
                                    $values->orWhere(fn (Builder $numeric) => $numeric
                                        ->where('characteristics.data_type', $type->value)
                                        ->where('module_characteristics.'.$type->valueColumn(), $number));
                                }
                            }
                        });
                    });
            });
        }

        if ($filters['types'] !== []) {
            $query->whereIn('modules.module_type_id', $filters['types']);
        }

        if ($filters['min_price'] !== null) {
            $query->where('modules.price', '>=', $filters['min_price']);
        }

        if ($filters['max_price'] !== null) {
            $query->where('modules.price', '<=', $filters['max_price']);
        }

        match ($filters['sort']) {
            'price_asc' => $query->orderBy('modules.price'),
            'price_desc' => $query->orderByDesc('modules.price'),
            'name' => $query->orderBy('modules.name'),
            default => $query
                ->orderByRaw(
                    'CASE WHEN modules.weight_g + ? <= ? THEN 0 ELSE 1 END',
                    [$scheme->totalWeightGrams(), $scheme->frame->max_total_weight_g],
                )
                ->orderBy('modules.name'),
        };

        $query->orderBy('modules.id');
    }
}
