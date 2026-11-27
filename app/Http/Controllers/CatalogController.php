<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalog\CatalogShowRequest;
use App\Http\Resources\ModuleResource;
use App\Http\Services\CatalogService;
use App\Models\FrameSlot;
use App\Models\Module;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function indexFrames(CatalogShowRequest $request, CatalogService $catalog): Response
    {
        $validated = $request->validated();
        $filters = [
            ...$this->catalogFilters($validated),
            'max_weight_g' => isset($validated['max_weight_g']) ? (int) $validated['max_weight_g'] : null,
            'min_total_weight_g' => isset($validated['min_total_weight_g'])
                ? (int) $validated['min_total_weight_g']
                : null,
        ];

        return Inertia::render('catalog/Frames', $catalog->getFramesArray($filters));
    }

    public function show(
        CatalogShowRequest $request,
        Module $module,
        CatalogService $catalog,
    ): Response {
        $validated = $request->validated();
        $module->load('moduleType:id,name', 'characteristics', 'frame');
        $frame = $module->frame;

        if ($frame) {
            $frame->load('slots.bodyZone', 'slots.attachmentInterface');
        } else {
            $module->load('bodyZone:id,name', 'attachmentInterface:id,name');
        }

        return Inertia::render('Module', [
            'product' => new ModuleResource($module)->resolve($request),
            'assemblyContext' => isset($validated['scheme_id'], $validated['slot_id'])
                ? $catalog->getAssemblyContext($validated, $module)
                : null,
            ...$frame === null && $request->user()
                ? [
                    'isSaved' => $request->user()->wishlist()->whereKey($module->id)->exists(),
                ]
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
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{types: list<int>, characteristic_values: list<int>, min_price: float|null, max_price: float|null, search: string}
     */
    private function catalogFilters(array $validated): array
    {
        return [
            'types' => array_values(array_map('intval', $validated['types'] ?? [])),
            'characteristic_values' => array_values(array_map('intval', $validated['characteristic_values'] ?? [])),
            'min_price' => isset($validated['min_price']) ? (float) $validated['min_price'] : null,
            'max_price' => isset($validated['max_price']) ? (float) $validated['max_price'] : null,
            'search' => (string) ($validated['search'] ?? ''),
        ];
    }
}
