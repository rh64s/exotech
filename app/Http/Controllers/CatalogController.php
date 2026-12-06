<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalog\CatalogShowRequest;
use App\Models\Module;
use App\Models\Scheme;
use App\Models\User;
use App\Services\BuildCatalogService;
use App\Services\CatalogService;
use App\Services\SchemeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function indexFrames(CatalogShowRequest $request, CatalogService $catalogService): Response
    {
        return Inertia::render('catalog/Frames', $catalogService->framesPageData($request->validated()));
    }

    public function indexBuilds(CatalogShowRequest $request, BuildCatalogService $catalogService): Response
    {
        return Inertia::render('catalog/Builds', $catalogService->pageData($request->validated()));
    }

    public function showBuild(int $build, BuildCatalogService $catalogService): Response
    {
        return Inertia::render('catalog/Build', ['build' => $catalogService->details($build)]);
    }

    public function prepareBuildCopy(int $build): RedirectResponse
    {
        $template = Scheme::query()->published()->findOrFail($build);

        return to_route('catalog.builds.show', $template);
    }

    public function copyBuild(Request $request, int $build, SchemeService $schemeService): RedirectResponse
    {
        abort_unless($request->user() instanceof User, 403);

        return to_route('schemes.show', $schemeService->copyTemplate($request->user(), $build));
    }

    public function show(
        CatalogShowRequest $request,
        Module $module,
        CatalogService $catalogService,
    ): Response {
        return Inertia::render('Module', $catalogService->modulePageData($module, $request->validated(), $request));
    }
}
