<?php

namespace App\Http\Controllers;

use App\Http\Services\SchemeService;
use App\Models\Scheme;
use App\MoonShine\Resources\Scheme\SchemeResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StaffSchemeController extends Controller
{
    public function index(Request $request, SchemeService $schemes, SchemeResource $panel): Response
    {
        Gate::authorize('manage-shared-schemes');

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:published,unpublished'],
        ]);

        return Inertia::render('StaffSchemes', [
            ...$schemes->sharedSchemesPageData($filters['search'] ?? '', $filters['status'] ?? null),
            'panelUrl' => $panel->getIndexPageUrl(),
        ]);
    }

    public function update(Request $request, Scheme $scheme): RedirectResponse
    {
        Gate::authorize('manage-shared-scheme', $scheme);

        $details = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $scheme->update(['name' => $details['name'], 'description' => $details['description'] ?? '']);

        return to_route('schemes.show', $scheme)->with('success', 'Настройки схемы сохранены.');
    }

    public function publish(Scheme $scheme, SchemeService $schemes): RedirectResponse
    {
        $schemes->setPublished($scheme, true);

        return to_route('schemes.show', $scheme)->with('success', 'Схема опубликована в каталоге.');
    }

    public function unpublish(Scheme $scheme, SchemeService $schemes): RedirectResponse
    {
        $schemes->setPublished($scheme, false);

        return to_route('schemes.show', $scheme)->with('success', 'Схема снята с публикации.');
    }
}
