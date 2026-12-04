<?php

declare(strict_types=1);

namespace App\MoonShine\Layouts;

use App\MoonShine\Pages\Dashboard;
use App\MoonShine\Resources\AttachmentInterface\AttachmentInterfaceResource;
use App\MoonShine\Resources\BodyZone\BodyZoneResource;
use App\MoonShine\Resources\Characteristic\CharacteristicResource;
use App\MoonShine\Resources\Chat\ChatResource;
use App\MoonShine\Resources\Frame\FrameResource;
use App\MoonShine\Resources\FrameSlot\FrameSlotResource;
use App\MoonShine\Resources\Message\MessageResource;
use App\MoonShine\Resources\Module\ModuleResource;
use App\MoonShine\Resources\ModuleType\ModuleTypeResource;
use App\MoonShine\Resources\Order\OrderResource;
use App\MoonShine\Resources\Role\RoleResource;
use App\MoonShine\Resources\Scheme\SchemeResource;
use App\MoonShine\Resources\User\UserResource;
use MoonShine\ColorManager\ColorManager;
use MoonShine\ColorManager\Palettes\SkyPalette;
use MoonShine\Contracts\ColorManager\ColorManagerContract;
use MoonShine\Contracts\ColorManager\PaletteContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Crud\Components\Fragment;
use MoonShine\Crud\Components\Layout\Locales;
use MoonShine\Crud\Components\Layout\Notifications;
use MoonShine\Laravel\Layouts\AppLayout;
use MoonShine\MenuManager\MenuGroup;
use MoonShine\MenuManager\MenuItem;
use MoonShine\UI\Components\Breadcrumbs;
use MoonShine\UI\Components\Layout\Burger;
use MoonShine\UI\Components\Layout\Div;
use MoonShine\UI\Components\Layout\Header;
use MoonShine\UI\Components\Layout\ThemeSwitcher;
use MoonShine\UI\Components\Link;
use MoonShine\UI\Components\When;

final class MoonShineLayout extends AppLayout
{
    /**
     * @var null|class-string<PaletteContract>
     */
    protected ?string $palette = SkyPalette::class;

    #[\Override]
    protected function assets(): array
    {
        return [...parent::assets()];
    }

    #[\Override]
    protected function menu(): array
    {
        $isAdmin = auth()->user()?->hasRole("admin") === true;

        return [
            ...$isAdmin
                ? [
                    MenuGroup::make(static fn(): string|array => __("moonshine::ui.resource.system"), [
                        MenuItem::make(UserResource::class),
                        MenuItem::make(RoleResource::class, "Роли"),
                    ]),
                ]
                : [],
            MenuGroup::make("Дополнительное", [
                /* MenuItem::make(ModuleCharacteristicResource::class, 'Характеристики модулей'), */
                MenuItem::make(CharacteristicResource::class, "Характеристики"),
                MenuItem::make(AttachmentInterfaceResource::class, "Интерфейсы крепления"),
                MenuItem::make(BodyZoneResource::class, "Зоны тела"),
                MenuItem::make(ModuleTypeResource::class),
                MenuItem::make(AttachmentInterfaceResource::class, "Интерфейсы креплений"),
                MenuItem::make(FrameSlotResource::class, "Крепления экзоскелетов"),
            ]),
            MenuItem::make(Dashboard::class),
            MenuItem::make(ModuleResource::class),
            MenuItem::make(FrameResource::class),
            ...$isAdmin
                ? [
                    MenuItem::make(SchemeResource::class),
                    MenuItem::make(ChatResource::class, "Чаты"),
                    MenuItem::make(MessageResource::class, "Сообщения"),
                ]
                : [],
            MenuItem::make(OrderResource::class, "Заказы"),
        ];
    }

    /**
     * @param  ColorManager  $colorManager
     */
    #[\Override]
    protected function colors(ColorManagerContract $colorManager): void
    {
        parent::colors($colorManager);
    }

    #[\Override]
    protected function getHeaderComponent(): Header
    {
        $homeLabel = $this->getCore()->getTranslator()->get("moonshine::ui.home");

        if ($homeLabel === "moonshine::ui.home") {
            $homeLabel = "Home";
        }

        return Header::make([
            Div::make(array_filter([$this->mobileMode || !$this->sidebar ? null : Burger::make()]))->class("menu-burger"),
            Breadcrumbs::make($this->getPage()->getBreadcrumbs())->prepend($this->getHomeUrl(), label: $homeLabel),
            $this->getSearchComponent(),
            When::make(
                fn(): bool => $this->hasThemes() && !$this->isAlwaysDark() && ($this->mobileMode || (!$this->sidebar && !$this->topBar)),
                static fn(): array => [ThemeSwitcher::make()],
            ),
            When::make(
                fn(): bool => $this->isUseNotifications() && ($this->mobileMode || !$this->sidebar),
                static fn(): array => [Notifications::make()],
            ),
            Link::make(route('home'), 'Обратно на сайт')->button(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function getFooterMenu(): array
    {
        return [];
    }

    #[\Override]
    protected function getFooterCopyright(): string
    {
        return \sprintf(
            <<<'HTML'
            Экзотех
            &copy; %d
            HTML
            ,
            now()->year,
        );
    }
}
