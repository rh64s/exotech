<?php

namespace App\Http\Controllers;

use App\Http\Services\BuildCatalogService;
use Inertia\Inertia;
use Inertia\Response;

class AppController extends Controller
{
    public function homePage(BuildCatalogService $catalogService): Response
    {
        return Inertia::render('Welcome', ['featuredBuilds' => fn () => $catalogService->featured()]);
    }
}
