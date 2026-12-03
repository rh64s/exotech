<?php

declare(strict_types=1);

namespace App\MoonShine\Controllers;

use App\Http\Services\SchemeService;
use App\Models\Scheme;
use App\MoonShine\Resources\Scheme\SchemeResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use MoonShine\Laravel\Http\Controllers\MoonShineController;
use MoonShine\Support\Enums\ToastType;

final class SchemeInstallationController extends MoonShineController
{
    public function __invoke(Request $request, Scheme $scheme, SchemeService $schemeService): RedirectResponse
    {
        $editUrl = app(SchemeResource::class)->getFormPageUrl($scheme->id);

        try {
            $validated = $request->validate([
                'frame_slot_id' => ['required', 'integer'],
                'module_id' => ['required', 'integer'],
            ], attributes: [
                'frame_slot_id' => 'крепление',
                'module_id' => 'модуль',
            ]);

            $schemeService->install($scheme, (int) $validated['frame_slot_id'], (int) $validated['module_id']);
        } catch (ValidationException $exception) {
            throw $exception->errorBag('scheme-installation')->redirectTo($editUrl);
        }

        toast('Модуль установлен.', ToastType::SUCCESS);

        return redirect()->to($editUrl);
    }
}
