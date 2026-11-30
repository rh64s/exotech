<?php

namespace App\Http\Services;

use App\Http\Resources\ModuleResource;
use App\Models\Frame;
use App\Models\FrameSlot;
use App\Models\Scheme;
use App\Models\SchemeModule;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SchemeService
{
    public function __construct(private ModuleFilterService $moduleFilters) {}

    /** @return array<string, mixed> */
    public function schemesPageData(User $user): array
    {
        return [
            'schemes' => $this->getUserSchemes($user),
            'limit' => (int) config('app.schemes.max_per_user'),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function constructorPageData(Scheme $scheme, array $validated): array
    {
        $scheme->load(
            'frame.module',
            'frame.slots.bodyZone',
            'frame.slots.attachmentInterface',
            'installations.module',
        );
        $slots = $scheme->frame->slots->sortBy('id')->values();
        $activeSlot = $slots->firstWhere('id', $validated['active_slot'] ?? null) ?? $slots->first();
        $filters = [
            ...$this->moduleFilters->constructorFilters($validated),
            'active_slot' => $activeSlot?->id,
        ];
        $compatibleModules = $activeSlot?->compatibleModules();

        return [
            'scheme' => $scheme->only('id', 'name'),
            'frameName' => $scheme->frame->module->name,
            'framePrice' => $scheme->frame->module->price,
            'totalWeight' => $scheme->totalWeightGrams(),
            'weightLimit' => $scheme->frame->max_total_weight_g,
            'filters' => $filters,
            'facets' => fn () => [
                'types' => $compatibleModules ? $this->moduleFilters->types($compatibleModules) : [],
                'characteristics' => $compatibleModules ? $this->moduleFilters->characteristicOptions($compatibleModules) : [],
            ],
            'slots' => fn () => $this->getConstructorSlots($scheme, $slots),
            'items' => $compatibleModules ? Inertia::scroll(
                fn () => ModuleResource::collection(
                    $this->moduleFilters->applyConstructorFilters(clone $compatibleModules, $filters)
                        ->with(['moduleType:id,name', 'characteristics'])
                        ->simplePaginate(12, ['modules.*'], 'module_page')
                        ->appends($filters),
                ),
            ) : null,
        ];
    }

    /**
     * @return list<array{id: int, name: string, frame_name: string, frame_price: string, installations_count: int}>
     */
    private function getUserSchemes(User $user): array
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
    private function getConstructorSlots(Scheme $scheme, Collection $slots): array
    {
        return array_values($slots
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
            ->all());
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function installFromConstructor(Scheme $scheme, array $validated): array
    {
        $slotId = (int) $validated['frame_slot_id'];
        $this->install($scheme, $slotId, (int) $validated['module_id']);

        return [
            ...array_intersect_key($validated, array_flip([
                'search',
                'types',
                'characteristic_values',
                'min_price',
                'max_price',
                'sort',
            ])),
            'active_slot' => $slotId,
        ];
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
        DB::transaction(function () use ($scheme, $installationId): void {
            $scheme = Scheme::lockForUpdate()->findOrFail($scheme->id);
            $scheme->installations()->findOrFail($installationId)->delete();
        });
    }

    public function delete(Scheme $scheme): void
    {
        $scheme->delete();
    }
}
