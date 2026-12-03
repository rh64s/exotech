<?php

namespace App\Http\Services;

use App\Enums\FrameSupportType;
use App\Http\Resources\ModuleResource;
use App\Models\Frame;
use App\Models\FrameSlot;
use App\Models\Module;
use App\Models\Scheme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class CatalogService
{
    public function __construct(private ModuleFilterService $moduleFilterService) {}

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function framesPageData(array $validated): array
    {
        $filters = $this->moduleFilterService->frameFilters($validated);
        $frames = Module::query()->has('frame');

        return [
            'items' => Inertia::scroll(
                fn () => ModuleResource::collection(
                    $this->moduleFilterService->applyFrameFilters(clone $frames, $filters)
                        ->withAggregate('frame as frame_id', 'id')
                        ->with(['moduleType:id,name', 'frame:id,module_id,support_type'])
                        ->simplePaginate(9)
                        ->withQueryString(),
                ),
            ),
            'types' => fn () => $this->moduleFilterService->types($frames),
            'support_types' => FrameSupportType::options(),
            'characteristic_options' => fn () => $this->moduleFilterService->characteristicOptions($frames),
            'price_bounds' => fn () => $this->moduleFilterService->priceBounds($frames),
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
        $assemblyContext = isset($validated['scheme_id'], $validated['slot_id'])
            ? $this->getAssemblyContext($validated, $module)
            : null;

        if ($frame === null) {
            $module->load('bodyZone:id,name', 'attachmentInterface:id,name');
        }

        $previewContext = $frame === null && $assemblyContext === null && isset($validated['preview_slot'])
            ? $this->getFramePreviewContext($module, (int) $validated['preview_slot'])
            : null;
        $frameData = $frame
            ? $this->framePreviewPageData($frame, $validated)
            : ['frame' => null, 'compatibleModules' => null, 'previewFilters' => null];

        return [
            'product' => ModuleResource::make($module)->resolve($request),
            'assemblyContext' => $assemblyContext,
            'previewContext' => $previewContext,
            ...$frameData,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function framePreviewPageData(Frame $frame, array $validated): array
    {
        $slotId = isset($validated['active_slot']) ? (int) $validated['active_slot'] : null;
        $frame->load('slots.bodyZone', 'slots.attachmentInterface');
        $slots = $frame->slots->sortBy('id')->values();
        $activeSlot = $slotId === null ? $slots->first() : $slots->firstWhere('id', $slotId);

        abort_if($slotId !== null && $activeSlot === null, 404);

        $moduleFilters = $this->moduleFilterService->constructorFilters(array_intersect_key($validated, array_flip(['search', 'sort'])));
        $filters = array_intersect_key($moduleFilters, array_flip(['search', 'sort']));

        return [
            'frame' => [
                'id' => $frame->id,
                'weightLimit' => $frame->max_total_weight_g,
                'maxPowerOutput' => $frame->max_power_output,
                'activeSlot' => $activeSlot?->id,
                'slots' => $slots->map(fn (FrameSlot $slot): array => [
                    'id' => $slot->id,
                    'zone' => $slot->bodyZone->name,
                    'interface' => $slot->attachmentInterface->name,
                    'quantity' => $slot->quantity,
                ])->all(),
            ],
            'previewFilters' => $filters,
            'compatibleModules' => $activeSlot ? Inertia::scroll(
                fn () => ModuleResource::collection(
                    $this->moduleFilterService->applyConstructorFilters(
                        $activeSlot->compatibleModules(),
                        $moduleFilters,
                    )
                        ->with('moduleType:id,name')
                        ->simplePaginate(12, ['modules.*'], 'module_page')
                        ->appends([...array_intersect_key($validated, $filters), 'active_slot' => $activeSlot->id]),
                ),
            ) : null,
        ];
    }

    /** @return array{module_id: int, name: string, slot_id: int} */
    private function getFramePreviewContext(Module $module, int $slotId): array
    {
        $slot = FrameSlot::with('frame.module:id,name')->findOrFail($slotId);

        abort_unless($slot->compatibleModules()->whereKey($module->id)->exists(), 404);

        return [
            'module_id' => $slot->frame->module->id,
            'name' => $slot->frame->module->name,
            'slot_id' => $slot->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function getAssemblyContext(array $validated, Module $module): array
    {
        $scheme = Scheme::findOrFail((int) $validated['scheme_id']);
        Gate::authorize('update-scheme', $scheme);

        $scheme->load('frame.module');
        $slot = $scheme->frame->slots()
            ->with(['bodyZone:id,name', 'attachmentInterface:id,name'])
            ->findOrFail((int) $validated['slot_id']);

        abort_unless($slot->compatibleModules()->whereKey($module->id)->exists(), 404);

        $installedCount = $scheme->installations()
            ->where('frame_slot_id', $slot->id)
            ->count();
        $reason = match (true) {
            $scheme->completed => 'Верните завершённую сборку в черновик, чтобы изменить её состав.',
            $installedCount >= $slot->quantity => 'На этом креплении больше нет свободных мест.',
            $scheme->totalWeightGrams() + $module->weight_g > $scheme->frame->max_total_weight_g => 'Модуль превысит допустимый вес сборки.',
            default => null,
        };

        return [
            'scheme_id' => $scheme->id,
            'scheme_name' => $scheme->name,
            'slot_id' => $slot->id,
            'zone' => $slot->bodyZone->name,
            'interface' => $slot->attachmentInterface->name,
            'can_add' => $reason === null,
            'reason' => $reason,
            'filters' => $this->moduleFilterService->constructorFilters($validated),
        ];
    }
}
