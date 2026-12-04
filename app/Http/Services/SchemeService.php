<?php

namespace App\Http\Services;

use App\Http\Resources\ModuleResource;
use App\Models\Frame;
use App\Models\FrameSlot;
use App\Models\Scheme;
use App\Models\SchemeModule;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SchemeService
{
    public function __construct(private ModuleFilterService $moduleFilterService) {}

    /** @return array<string, mixed> */
    public function schemesPageData(User $user, string $sort): array
    {
        return [
            'schemes' => $this->getUserSchemes($user, $sort),
            'sort' => $sort,
            'limit' => (int) config('app.schemes.max_per_user'),
        ];
    }

    /** @return array<string, mixed> */
    public function sharedSchemesPageData(string $search, ?string $status): array
    {
        $query = $this->withCardData(Scheme::query()->shared());

        if ($search !== '') {
            $query->whereLike('name', '%'.$search.'%');
        }

        match ($status) {
            'published' => $query->published(),
            'unpublished' => $query->whereNot(fn (Builder $query): Builder => $query->published()),
            default => null,
        };

        return [
            'schemes' => $query->latest('id')->simplePaginate(12)->withQueryString()
                ->through(fn (Scheme $scheme): array => [...$this->cardData($scheme), 'published' => $scheme->isPublished()]),
            'filters' => ['search' => $search, 'status' => $status],
        ];
    }

    /**
     * абсолютный loader текущего чуда
     *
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
            ...$this->moduleFilterService->constructorFilters($validated),
            'active_slot' => $activeSlot?->id,
        ];
        $compatibleModules = $scheme->completed ? null : $activeSlot?->compatibleModules();

        return [
            'scheme' => [
                ...$scheme->only('id', 'name', 'description', 'completed'),
                'shared' => $scheme->isShared(),
                'published' => $scheme->isPublished(),
            ],
            'hasActiveOrders' => $scheme->hasActiveOrders(),
            'frameName' => $scheme->frame->module->name,
            'frameSupportTypeLabel' => $scheme->frame->support_type->toString(),
            'frameImageUrl' => $scheme->frame->module->imageUrl(),
            'framePrice' => $scheme->frame->module->price,
            'totalPrice' => round((float) $scheme->frame->module->price
                + $scheme->installations->sum(fn (SchemeModule $part): float => (float) $part->module->price), 2),
            'totalWeight' => $scheme->totalWeightGrams(),
            'weightLimit' => $scheme->frame->max_total_weight_g,
            'filters' => $filters,
            'facets' => fn () => [
                'types' => $compatibleModules ? $this->moduleFilterService->types($compatibleModules) : [],
                'characteristics' => $compatibleModules ? $this->moduleFilterService->characteristicOptions($compatibleModules) : [],
            ],
            'slots' => fn () => $this->getConstructorSlots($scheme, $slots),
            'items' => $compatibleModules ? Inertia::scroll(
                fn () => ModuleResource::collection(
                    $this->moduleFilterService->applyConstructorFilters(clone $compatibleModules, $filters)
                        ->with(['moduleType:id,name', 'characteristics'])
                        ->simplePaginate(12, ['modules.*'], 'module_page')
                        ->appends($filters),
                ),
            ) : null,
        ];
    }

    /**
     * @return list<array{id: int, name: string, frame_name: string, frame_image_url: ?string, frame_price: string, installations_count: int}>
     */
    private function getUserSchemes(User $user, string $sort): array
    {
        $query = $this->withCardData($user->schemes()->getQuery());
        match ($sort) {
            'name' => $query->orderBy('name')->orderBy('id'),
            'oldest' => $query->oldest()->orderBy('id'),
            default => $query->latest()->latest('id'),
        };

        return array_values($query->get()->map(fn (Scheme $scheme): array => $this->cardData($scheme))->all());
    }

    /** @param Builder<Scheme> $query
     * @return Builder<Scheme>
     */
    private function withCardData(Builder $query): Builder
    {
        return $query->with('frame.module:id,name,image_path,price')->withCount('installations');
    }

    /** @return array{id: int, name: string, frame_name: string, frame_image_url: ?string, frame_price: string, installations_count: int} */
    private function cardData(Scheme $scheme): array
    {
        return [
            'id' => $scheme->id,
            'name' => $scheme->name,
            'frame_name' => $scheme->frame->module->name,
            'frame_image_url' => $scheme->frame->module->imageUrl(),
            'frame_price' => $scheme->frame->module->price,
            'installations_count' => $scheme->installations_count,
        ];
    }

    public function create(User $user, Frame $frame): Scheme
    {
        // тут создаем схему, в createDraft решаем давать id или нет в поле user_id
        return DB::transaction(function () use ($user, $frame): Scheme {
            $scheme = $this->createDraft($user, [
                'frame_id' => $frame->id,
                'name' => '',
                'description' => $user->isSupportStaff() ? '' : 'Пользовательская сборка',
            ]);
            $prefix = $scheme->isShared() ? 'Служебная сборка' : 'Пользовательская сборка';
            $suffix = ' №'.$scheme->id;
            $scheme->update(['name' => Str::limit($prefix.' '.$frame->module->name, 255 - Str::length($suffix), '').$suffix]);

            return $scheme;
        });
    }

    public function copyTemplate(User $user, int $build): Scheme
    {
        return DB::transaction(function () use ($user, $build): Scheme {
            $template = Scheme::query()->published()->lockForUpdate()->findOrFail($build);
            $copy = $this->createDraft($user, [
                'frame_id' => $template->frame_id,
                'name' => $template->name,
                'description' => $template->description,
            ]);
            $copy->installations()->createMany($template->installations()
                ->get(['frame_slot_id', 'module_id'])
                ->map(fn (SchemeModule $part): array => $part->only('frame_slot_id', 'module_id'))
                ->all());

            return $copy;
        });
    }

    /** @param array{frame_id: int, name: string, description: string} $attributes */
    private function createDraft(User $user, array $attributes): Scheme
    {
        return $user->isSupportStaff()
            ? Scheme::query()->create($attributes)
            : $this->lockUserWithCapacity($user)->schemes()->create($attributes);
    }

    private function lockUserWithCapacity(User $user): User
    {
        $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
        $limit = (int) config('app.schemes.max_per_user');

        if ($lockedUser->schemes()->count() >= $limit) {
            throw ValidationException::withMessages([
                'scheme_limit' => "Не удалось создать сборку. Ваш лимит: {$limit}",
            ]);
        }

        return $lockedUser;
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
                        'image_url' => $installation->module->imageUrl(),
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
            $this->ensureEditable($scheme);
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
            $this->ensureEditable($scheme);
            $scheme->installations()->findOrFail($installationId)->delete();
        });
    }

    public function setCompleted(Scheme $scheme, bool $completed): void
    {
        DB::transaction(function () use ($scheme, $completed): void {
            $scheme = Scheme::query()->lockForUpdate()->findOrFail($scheme->id);
            Gate::authorize('update-scheme', $scheme);
            if (! $completed && $scheme->isPublished()) {
                throw ValidationException::withMessages(['scheme' => 'Сначала снимите схему с публикации.']);
            }
            if (! $completed && $scheme->hasActiveOrders()) {
                throw ValidationException::withMessages(['scheme' => 'Нельзя вернуть сборку в черновик, пока у неё есть активные заказы.']);
            }
            $scheme->update(['completed' => $completed]);
        });
    }

    public function setPublished(Scheme $scheme, bool $published): void
    {
        DB::transaction(function () use ($scheme, $published): void {
            $scheme = Scheme::query()->lockForUpdate()->findOrFail($scheme->id);
            Gate::authorize('manage-shared-scheme', $scheme);
            $scheme->update($published ? ['official' => true, 'completed' => true] : ['official' => false]);
        });
    }

    private function ensureEditable(Scheme $scheme): void
    {
        if ($scheme->completed) {
            throw ValidationException::withMessages(['scheme' => 'Верните завершённую сборку в черновик, чтобы изменить её состав.']);
        }
    }

    public function delete(Scheme $scheme): bool
    {
        return DB::transaction(function () use ($scheme): bool {
            $scheme = Scheme::query()->lockForUpdate()->findOrFail($scheme->id);
            if ($scheme->hasActiveOrders()) {
                throw ValidationException::withMessages(['scheme' => 'Нельзя удалить сборку, пока по ней есть активные заказы.']);
            }

            $scheme->orders()->update(['scheme_id' => null]);

            return (bool) $scheme->delete();
        });
    }
}
