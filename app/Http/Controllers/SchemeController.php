<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalog\CatalogShowRequest;
use App\Http\Requests\Constructor\InstallModuleRequest;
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
    public function index(CatalogShowRequest $request, SchemeService $schemeService): Response
    {
        abort_unless($request->user() instanceof User, 403);

        return Inertia::render('Schemes', $schemeService->schemesPageData($request->user(), $request->validated('sort') ?? 'newest'));
    }

    public function prepare(Frame $frame): RedirectResponse
    {
        return to_route('modules.show', $frame->module_id);
    }

    public function show(
        CatalogShowRequest $request,
        Scheme $scheme,
        SchemeService $schemeService,
    ): Response {
        Gate::authorize('update-scheme', $scheme);

        return Inertia::render('Constructor', [
            ...$schemeService->constructorPageData($scheme, $request->validated()),
            'canDeleteScheme' => Gate::allows('delete-scheme-from-constructor', $scheme),
        ]);
    }

    public function store(Request $request, Frame $frame, SchemeService $schemeService): RedirectResponse
    {
        abort_unless($request->user() instanceof User, 403);

        return to_route('schemes.show', $schemeService->create($request->user(), $frame));
    }

    public function complete(Scheme $scheme, SchemeService $schemeService): RedirectResponse
    {
        $schemeService->setCompleted($scheme, true);

        return to_route('schemes.show', $scheme);
    }

    public function reopen(Scheme $scheme, SchemeService $schemeService): RedirectResponse
    {
        $schemeService->setCompleted($scheme, false);

        return to_route('schemes.show', $scheme);
    }

    public function addModule(
        InstallModuleRequest $request,
        Scheme $scheme,
        SchemeService $schemeService,
    ): RedirectResponse {
        $returnQuery = $schemeService->installFromConstructor($scheme, $request->validated());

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

    public function destroy(CatalogShowRequest $request, Scheme $scheme, SchemeService $schemeService): RedirectResponse
    {
        Gate::authorize('delete-scheme-from-constructor', $scheme);
        $schemeService->delete($scheme);

        return $scheme->isShared()
            ? to_route('staff.schemes.index')
            : to_route('schemes.index', $request->safe()->only('sort'));
    }
}
