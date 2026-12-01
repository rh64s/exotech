<?php

declare(strict_types=1);

namespace App\MoonShine\Controllers;

use MoonShine\Contracts\Core\DependencyInjection\CrudRequestContract;
use MoonShine\Laravel\Http\Controllers\MoonShineController;
use Symfony\Component\HttpFoundation\Response;

final class SchemeInstallationController extends MoonShineController
{
    public function __invoke(Request $request, Scheme $scheme, SchemeService $schemes): RedirectResponse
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

            $schemes->install($scheme, (int) $validated['frame_slot_id'], (int) $validated['module_id']);
        } catch (ValidationException $exception) {
            throw $exception->errorBag('scheme-installation')->redirectTo($editUrl);
        }

        toast('Модуль установлен.', ToastType::SUCCESS);

        return redirect()->to($editUrl);
    }
}
