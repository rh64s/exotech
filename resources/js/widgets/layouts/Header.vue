<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { home, login, register, logout } from '@/routes';
import { frames } from '@/routes/catalog';
import { index as builds } from '@/routes/catalog/builds';
import { index as chats } from '@/routes/chats';
import { index as orders } from '@/routes/orders';
import { index as staffPanel } from '@/routes/moonshine';
import { Button } from '@/shared/ui';
import { index as schemes } from '@/routes/schemes';
import { index as staffSchemes } from '@/routes/staff/schemes';
import { index as profile } from '@/actions/App/Http/Controllers/ProfileController';

const page = usePage();
const isOpen = ref(false);
const isGuest = computed(() => !page.props.auth.user);

function toggle(): void {
    isOpen.value = !isOpen.value;
}

function close(): void {
    isOpen.value = false;
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        close();
    }
}

watch(isOpen, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
});

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    document.body.style.overflow = '';
});

watch(
    () => page.url,
    () => close(),
);
</script>

<template>
    <header>
        <div class="header_div">
            <Link :href="home.url()" class="logo text-p"
                ><img src="/logo.svg"
            /></Link>

            <nav class="header__auth" aria-label="Авторизация">
                <Button :href="frames.url()" variant="ghost" low-padding>
                    Каталог экзоскелетов
                </Button>
                <Button :href="builds.url()" variant="ghost" low-padding>
                    Готовые сборки экзоскелетов
                </Button>
                <Button
                    v-if="!isGuest"
                    :href="schemes.url()"
                    variant="ghost"
                    low-padding
                >
                    Мои сборки
                </Button>
                <template v-if="isGuest">
                    <Button :href="register.url()" variant="ghost" low-padding>
                        Регистрация
                    </Button>
                    <Button :href="login.url()" variant="ghost" low-padding>
                        Войти
                    </Button>
                </template>
                <div class="header__burger">
                    <input
                        v-model="isOpen"
                        type="checkbox"
                        id="menu-toggle"
                        class="menu-toggle"
                    />
                    <label
                        for="menu-toggle"
                        class="burger-toggle"
                        aria-label="Открыть меню"
                    >
                        <span></span>
                    </label>
                    <div class="burger">
                        <ul class="burger__nav-list" @click="close">
                            <Button
                                :href="home.url()"
                                variant="ghost"
                                low-padding
                            >
                                Главная
                            </Button>
                            <Button
                                v-if="page.props.auth.canOrder"
                                :href="orders.url()"
                                variant="ghost"
                                low-padding
                            >
                                Мои заказы
                            </Button>
                            <Button
                                v-if="page.props.auth.canAccessStaffPanel"
                                :href="staffSchemes.url()"
                                variant="ghost"
                                low-padding
                            >
                                Схемы
                            </Button>
                            <Button
                                v-if="page.props.auth.canAccessStaffPanel"
                                :href="staffPanel.url()"
                                :external="true"
                                variant="ghost"
                                low-padding
                            >
                                Админ-панель
                            </Button>
                            <Button
                                v-if="!isGuest"
                                :href="chats.url()"
                                variant="ghost"
                                low-padding
                            >
                                Поддержка
                            </Button>
                            <Button
                                v-if="!isGuest"
                                :href="profile.url()"
                                variant="ghost"
                                low-padding
                            >
                                Профиль </Button
                            ><Button
                                v-if="!isGuest"
                                :href="logout.url()"
                                variant="ghost"
                                low-padding
                            >
                                Выход
                            </Button>
                        </ul>
                    </div>
                </div>
            </nav>
        </div>
    </header>
</template>

<style scoped>
header {
    width: 100%;
    display: flex;
    margin-top: 20px;
    top: 10px;
    justify-content: center;
    align-items: center;
    position: sticky;
    z-index: 50;
    color: var(--color-primary);
}

.header_div {
    position: relative;
    width: var(--content-width);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    background-color: rgba(from var(--color-mid) r g b / 50%);
    backdrop-filter: blur(10px);
    padding: 4px 16px;
    border-radius: 16px;
    box-shadow: var(--shadow);
}

.header__auth {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.logo {
    width: fit-content;
    height: fit-content;
}
.logo > img {
    width: 6rem;
    height: 6rem;
}

.header__menu {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    display: flex;
    flex-direction: column;
    gap: 4px;
    width: 280px;
    padding: 12px;
    border-radius: 16px;
    background-color: var(--color-surface);
    box-shadow: 0 16px 40px rgb(15 32 39 / 15%);
    z-index: 60;
}

.header__menu-link {
    padding: 14px 16px;
    border-radius: 10px;
    color: var(--color-primary);
    font-family: var(--font-heading);
    font-size: var(--text-p);
    font-weight: 600;
    text-decoration: none;
    transition:
        background-color 0.2s ease,
        color 0.2s ease;
}

.header__menu-link:hover {
    background-color: var(--color-mid);
    color: var(--color-accent);
}

.menu-enter-active,
.menu-leave-active {
    transition:
        opacity 0.15s ease,
        transform 0.15s ease;
}

.menu-enter-from,
.menu-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}

.header_burger {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px;
    background: var(--color-accent);
    color: #ffffff;
    position: relative;
}

.burger_nav-list {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    width: 100%;
    background: #1e293b;
    padding: 16px 24px;
}

.burger-toggle {
    display: flex;
    align-items: center;
    justify-content: center;
    width: auto;
    height: 100%;
    aspect-ratio: 1/1;
    background-color: var(--color-accent);
    padding: 8px;
    border-radius: 8px;
    cursor: pointer;
}

.menu-toggle {
    display: none;
}

.burger-toggle span,
.burger-toggle span::before,
.burger-toggle span::after {
    content: '';
    display: block;
    width: 24px;
    height: 2px;
    background: #ffffff;
    position: relative;
    transition:
        transform 0.3s ease,
        top 0.3s ease,
        background 0.3s ease;
}

.burger-toggle span::before {
    position: absolute;
    top: -8px;
}

.burger-toggle span::after {
    position: absolute;
    top: 8px;
}

.burger {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    width: 100%;
    background: var(--color-surface);
    border: 4px solid var(--color-second);
    padding: 16px 24px;
    border-radius: 24px;
}
.burger__nav-list {
    display: flex;
    flex-direction: column;
    list-style: none;
    gap: 4px;
}

.menu-toggle:checked ~ .burger {
    display: block;
}
.menu-toggle:checked + .burger span {
    background: transparent;
}

@media (max-width: 740px) {
    .header_div {
        grid-template-columns: 1fr auto;
    }

    .logo {
        display: none;
    }

    .header__auth {
        gap: 12px;
    }
}
</style>
