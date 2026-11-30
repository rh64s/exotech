<?php

namespace App\Http\Services;

use App\Http\Resources\ModuleResource;
use App\Models\FrameSlot;
use App\Models\Module;
use App\Models\Scheme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class CatalogService
{
    public function __construct(private ModuleFilterService $moduleFilters) {}

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function framesPageData(array $validated): array
    {
        $filters = $this->moduleFilters->frameFilters($validated);
        $frames = Module::query()->has('frame');

        return [
            'items' => Inertia::scroll(
                fn () => ModuleResource::collection(
                    $this->moduleFilters->applyFrameFilters(clone $frames, $filters)
                        ->withAggregate('frame as frame_id', 'id')
                        ->with(['moduleType:id,name'])
                        ->simplePaginate(9)
                        ->withQueryString(),
                ),
            ),
            'types' => fn () => $this->moduleFilters->types($frames),
            'characteristic_options' => fn () => $this->moduleFilters->characteristicOptions($frames),
            'price_bounds' => fn () => $this->moduleFilters->priceBounds($frames),
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function modulePageData(Module $module, array $validated, Request $request): array
    {
        $module->load('moduleType:id,name', 'characteristics', 'frame');
        $frame = $module->frame;
        $user = $request->user();

        if ($frame) {
            $frame->load('slots.bodyZone', 'slots.attachmentInterface');
        } else {
            $module->load('bodyZone:id,name', 'attachmentInterface:id,name');
        }

        return [
            'product' => ModuleResource::make($module)->resolve($request),
            'assemblyContext' => isset($validated['scheme_id'], $validated['slot_id'])
                ? $this->getAssemblyContext($validated, $module)
                : null,
            ...$frame === null && $user
                ? ['isSaved' => $user->wishlist()->whereKey($module->id)->exists()]
                : [],
            'frame' => $frame
                ? [
                    'id' => $frame->id,
                    'weightLimit' => $frame->max_total_weight_g,
                    'slots' => $frame->slots->map(
                        fn (FrameSlot $slot): array => [
                            'id' => $slot->id,
                            'zone' => $slot->bodyZone->name,
                            'interface' => $slot->attachmentInterface->name,
                            'quantity' => $slot->quantity,
                        ],
                    ),
                ]
                : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function getAssemblyContext(array $validated, Module $module): array
    {
        $scheme = Scheme::query()
            ->with([
                'frame.module',
                'frame.slots.bodyZone',
                'frame.slots.attachmentInterface',
                'installations.module',
            ])
            ->findOrFail((int) $validated['scheme_id']);
        Gate::authorize('update-scheme', $scheme);

        $slot = $scheme->frame->slots->firstWhere('id', $validated['slot_id']);

        abort_unless(
            $slot && $slot->compatibleModules()->whereKey($module->id)->exists(),
            404,
        );

        $installedCount = $scheme->installations
            ->where('frame_slot_id', $slot->id)
            ->count();
        $canAdd = $installedCount < $slot->quantity
            && $scheme->totalWeightGrams() + $module->weight_g <= $scheme->frame->max_total_weight_g;

        return [
            'scheme_id' => $scheme->id,
            'scheme_name' => $scheme->name,
            'slot_id' => $slot->id,
            'zone' => $slot->bodyZone->name,
            'interface' => $slot->attachmentInterface->name,
            'can_add' => $canAdd,
            'reason' => $installedCount >= $slot->quantity
                ? 'На этом креплении больше нет свободных мест.'
                : ($canAdd ? null : 'Модуль превысит допустимый вес сборки.'),
            'filters' => $this->moduleFilters->constructorFilters($validated),
        ];
    }
}
