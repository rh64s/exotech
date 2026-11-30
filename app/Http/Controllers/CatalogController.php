<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalog\CatalogShowRequest;
use App\Http\Services\CatalogService;
use App\Models\Module;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function indexFrames(CatalogShowRequest $request, CatalogService $catalogService): Response
    {
        return Inertia::render('catalog/Frames', $catalogService->framesPageData($request->validated()));
    }

    public function show(
        CatalogShowRequest $request,
        Module $module,
        CatalogService $catalogService,
    ): Response {
        return Inertia::render('Module', $catalogService->modulePageData($module, $request->validated(), $request));
    }
}
