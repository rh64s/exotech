<?php

namespace App\MoonShine\Authentication;

use App\Models\User;
use App\MoonShine\Pages\Dashboard;
use App\MoonShine\Resources\AttachmentInterface\AttachmentInterfaceResource;
use App\MoonShine\Resources\BodyZone\BodyZoneResource;
use App\MoonShine\Resources\Characteristic\CharacteristicResource;
use App\MoonShine\Resources\Frame\FrameBaseResource;
use App\MoonShine\Resources\Frame\FrameResource;
use App\MoonShine\Resources\FrameSlot\FrameSlotResource;
use App\MoonShine\Resources\Module\ModuleResource;
use App\MoonShine\Resources\ModuleCharacteristic\ModuleCharacteristicResource;
use App\MoonShine\Resources\ModuleType\ModuleTypeResource;
use App\MoonShine\Resources\Order\OrderResource;
use App\MoonShine\Resources\Scheme\SchemeResource;
use App\MoonShine\Resources\User\UserResource;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    private const EXPERT_RESOURCES = [
        AttachmentInterfaceResource::class,
        BodyZoneResource::class,
        CharacteristicResource::class,
        FrameBaseResource::class,
        FrameResource::class,
        FrameSlotResource::class,
        ModuleResource::class,
        ModuleCharacteristicResource::class,
        ModuleTypeResource::class,
        OrderResource::class,
        SchemeResource::class,
        UserResource::class,
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->isSupportStaff()) {
            return redirect()->route('home');
        }

        if (! $user->hasRole('admin')) {
            abort_unless($this->isExpertRoute($request), 403);
        }

        return $next($request);
    }

    private function isExpertRoute(Request $request): bool
    {
        $resource = $request->route('resourceUri');
        if (is_string($resource)) {
            foreach (self::EXPERT_RESOURCES as $resourceClass) {
                if ($resource === app($resourceClass)->getUriKey()) {
                    return true;
                }
            }

            return false;
        }

        return $request->routeIs('moonshine.index', 'moonshine.inventory.*', 'moonshine.orders.status')
            || ($request->routeIs('moonshine.page') && $request->route('pageUri') === app(Dashboard::class)->getUriKey());
    }
}
