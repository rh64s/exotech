<?php

namespace App\MoonShine\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveFrameRequest;
use App\Http\Requests\Admin\SaveModuleRequest;
use App\Http\Services\InventoryService;
use App\Models\Frame;
use App\Models\Module;
use App\MoonShine\Resources\Frame\FrameResource;
use App\MoonShine\Resources\Module\ModuleResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use MoonShine\Support\Enums\ToastType;

class InventoryController extends Controller
{
    public function storeModule(SaveModuleRequest $request, InventoryService $inventoryService): RedirectResponse
    {
        return $this->persistModule($request, $inventoryService);
    }

    public function updateModule(SaveModuleRequest $request, Module $module, InventoryService $inventoryService): RedirectResponse
    {
        return $this->persistModule($request, $inventoryService, $module);
    }

    public function storeFrame(SaveFrameRequest $request, InventoryService $inventoryService): RedirectResponse
    {
        return $this->persistFrame($request, $inventoryService);
    }

    public function updateFrame(SaveFrameRequest $request, Frame $frame, InventoryService $inventoryService): RedirectResponse
    {
        return $this->persistFrame($request, $inventoryService, $frame);
    }

    private function persistModule(SaveModuleRequest $request, InventoryService $inventoryService, ?Module $module = null): RedirectResponse
    {
        $resource = app(ModuleResource::class);
        try {
            $saved = $inventoryService->saveModule($request->validated(), $module);
        } catch (ValidationException $exception) {
            throw $exception->errorBag($resource->getUriKey())->redirectTo($resource->getFormPageUrl($module?->id));
        }

        toast('Модуль сохранён.', ToastType::SUCCESS);

        return redirect()->to($resource->getFormPageUrl($saved->id));
    }

    private function persistFrame(SaveFrameRequest $request, InventoryService $inventoryService, ?Frame $frame = null): RedirectResponse
    {
        $resource = app(FrameResource::class);
        try {
            $saved = $inventoryService->saveFrame($request->validated(), $frame);
        } catch (ValidationException $exception) {
            throw $exception->errorBag($resource->getUriKey())->redirectTo($resource->getFormPageUrl($frame?->id));
        }

        toast('Экзоскелет сохранён.', ToastType::SUCCESS);

        return redirect()->to($resource->getFormPageUrl($saved->id));
    }
}
