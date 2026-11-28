<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalog\CatalogShowRequest;
use App\Http\Requests\Constructor\InstallModuleRequest;
use App\Http\Resources\ModuleResource;
use App\Http\Services\CatalogService;
use App\Http\Services\SchemeService;
use App\Models\Frame;
use App\Models\Scheme;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SchemeController extends Controller
{
    public function index(Request $request, SchemeService $schemes): Response
    {
        abort_unless($request->user() instanceof User, 403);

        return Inertia::render('Schemes', [
            'schemes' => $schemes->getUserSchemes($request->user()),
            'limit' => (int) config('app.schemes.max_per_user'),
        ]);
    }

    public function show(
        CatalogShowRequest $request,
        Scheme $scheme,
        SchemeService $schemeService,
        CatalogService $catalogService,
    ): Response {
        Gate::authorize('update-scheme', $scheme);
        $validated = $request->validated();
        $scheme->load(
            'frame.module',
            'frame.slots.bodyZone',
            'frame.slots.attachmentInterface',
            'installations.module',
        );
        $slots = $scheme->frame->slots->sortBy('id')->values();
        $activeSlot = $slots->firstWhere('id', $validated['active_slot'] ?? null) ?? $slots->first();
        $filters = [
            'search' => $validated['search'] ?? '',
            'types' => array_values(array_map('intval', $validated['types'] ?? [])),
            'characteristic_values' => array_values(array_map('intval', $validated['characteristic_values'] ?? [])),
            'min_price' => isset($validated['min_price']) ? (float) $validated['min_price'] : null,
            'max_price' => isset($validated['max_price']) ? (float) $validated['max_price'] : null,
            'sort' => $validated['sort'] ?? 'name',
            'active_slot' => $activeSlot?->id,
        ];

        return Inertia::render('Constructor', [
            'scheme' => $scheme->only('id', 'name'),
            'frameName' => $scheme->frame->module->name,
            'framePrice' => $scheme->frame->module->price,
            'totalWeight' => $scheme->totalWeightGrams(),
            'weightLimit' => $scheme->frame->max_total_weight_g,
            'filters' => $filters,
            'facets' => fn () => [
                'types' => $activeSlot ? $catalogService->catalogTypes($activeSlot->compatibleModules()) : [],
                'characteristics' => $activeSlot ? $catalogService->characteristicOptions($activeSlot->compatibleModules()) : [],
            ],
            'slots' => fn () => $schemeService->getConstructorSlots($scheme, $slots),
            'items' => $activeSlot ? Inertia::scroll(
                fn () => ModuleResource::collection(
                    $schemeService->paginateConstructorModules($activeSlot, $filters, $catalogService),
                ),
            ) : null,
        ]);
    }

    public function store(Request $request, Frame $frame, SchemeService $schemeService): RedirectResponse
    {
        abort_unless($request->user() instanceof User, 403);

        return to_route('schemes.show', $schemeService->create($request->user(), $frame));
    }

    public function addModule(
        InstallModuleRequest $request,
        Scheme $scheme,
        SchemeService $schemeService,
    ): RedirectResponse {
        $schemeService->install(
            $scheme,
            $request->integer('frame_slot_id'),
            $request->integer('module_id'),
        );

        $validated = $request->validated();
        $returnQuery = array_intersect_key($validated, array_flip([
            'search',
            'types',
            'characteristic_values',
            'min_price',
            'max_price',
            'sort',
        ]));
        $returnQuery['active_slot'] = $request->integer('frame_slot_id');

        return to_route('schemes.show', ['scheme' => $scheme, ...$returnQuery])
            ->with('success', 'Модуль добавлен в сборку.');
    }

    public function removeModule(
        CatalogShowRequest $request,
        Scheme $scheme,
        int $installation,
        SchemeService $schemeService,
    ): RedirectResponse {
        Gate::authorize('update-scheme', $scheme);
        $schemeService->remove($scheme, $installation);

        return to_route('schemes.show', ['scheme' => $scheme, ...$request->validated()]);
    }

    public function destroy(Scheme $scheme, SchemeService $schemeService): RedirectResponse
    {
        Gate::authorize('update-scheme', $scheme);
        $schemeService->delete($scheme);

        return to_route('schemes.index');
    }
}
