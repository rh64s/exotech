<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { copy, index, prepareCopy } from '@/routes/catalog/builds';
import { show as showModule } from '@/routes/modules';
import { create as createOrder } from '@/routes/orders';
import { index as schemes } from '@/routes/schemes';
import { Button } from '@/shared/ui';
import ModuleImage from '@/widgets/catalog/ModuleImage.vue';
import type { CatalogBuild } from '@/widgets/catalog/builds';
import { formatPrice } from '@/widgets/catalog/modules';

const props = defineProps<{
    build: CatalogBuild & {
        frame_module_id: number;
        installations: {
            id: number;
            module_id: number;
            name: string;
            zone: string;
            image_url: string | null;
        }[];
    };
}>();

const form = useForm({});

function copyBuild() {
    form.submit(copy(props.build.id));
}
</script>

<template>
    <div class="grid w-full gap-8 pb-16">
        <Head :title="build.name" />
        <Link
            :href="index()"
            class="text-p justify-self-start text-(--color-accent) hover:underline"
            >Все готовые сборки</Link
        >
        <header class="island island-gradient-light island-banner">
            <div class="grid gap-3">
                <p class="text-small font-semibold text-(--color-accent)">
                    Готовая конфигурация
                </p>
                <h1 class="text-h2">{{ build.name }}</h1>
                <p class="text-p">{{ build.description }}</p>
            </div>
        </header>

        <section
            class="grid gap-4 rounded-3xl bg-(--color-surface) p-6 sm:p-8"
            aria-labelledby="build-parts"
        >
            <h2 id="build-parts" class="text-h3">Состав сборки</h2>
            <div
                class="grid min-w-0 grid-cols-1 items-center gap-4 sm:grid-cols-[20rem_minmax(0,1fr)]"
            >
                <ModuleImage
                    :src="build.frame_image_url"
                    :alt="`Каркас: ${build.frame_name}`"
                    class="h-52 w-full sm:h-40"
                />
                <p class="text-p wrap-anywhere">
                    Основа:
                    <Link
                        :href="showModule(build.frame_module_id)"
                        class="font-semibold text-(--color-accent) underline"
                        >{{ build.frame_name }}</Link
                    >
                    ·
                    {{ build.support_type_label ?? 'Тип поддержки не указан' }}
                </p>
            </div>
            <ul v-if="build.installations.length" class="grid gap-2">
                <li
                    v-for="part in build.installations"
                    :key="part.id"
                    class="text-small flex flex-wrap justify-between gap-3 rounded-xl bg-(--color-base) p-4"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <ModuleImage
                            :src="part.image_url"
                            alt=""
                            class="size-16 shrink-0"
                        />
                        <Link
                            :href="showModule(part.module_id)"
                            class="text-small min-w-0 font-semibold wrap-anywhere text-(--color-accent) underline"
                            >{{ part.name }}</Link
                        >
                    </div>
                    <span
                        class="text-small wrap-anywhere text-(--color-second)"
                        >{{ part.zone }}</span
                    >
                </li>
            </ul>
            <p v-else class="text-small text-(--color-second)">
                В конфигурации нет дополнительных модулей.
            </p>
            <p class="text-small">
                Общая масса: <strong>{{ build.total_weight_g }} г</strong>
            </p>
            <p class="text-p">
                Стоимость:
                <strong>{{ formatPrice(build.total_price) }} ₽</strong>
            </p>
            <Button
                v-if="!$page.props.auth.user || $page.props.auth.canOrder"
                :href="createOrder.url(build.id)"
                class="justify-self-start"
            >
                {{
                    $page.props.auth.user
                        ? 'Заказать сборку'
                        : 'Войти и заказать сборку'
                }}
            </Button>
        </section>

        <section
            class="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-(--color-surface) p-6 sm:p-8"
        >
            <div class="grid gap-2">
                <h2 class="text-h3">Настройте сборку под себя</h2>
                <p class="text-small">
                    В конструкторе будет копия данной сборки.
                </p>
                <p
                    v-if="$page.props.errors.scheme_limit"
                    class="text-small text-(--color-error)"
                    role="alert"
                >
                    {{ $page.props.errors.scheme_limit }}
                    <Link :href="schemes()" class="underline">Мои сборки</Link>
                </p>
            </div>
            <Button
                v-if="$page.props.auth.user"
                :disabled="form.processing"
                :variant="'secondary'"
                @click="copyBuild"
                >Взять за основу</Button
            >
            <Button
                v-else
                :variant="'secondary'"
                :href="prepareCopy.url(build.id)"
                >Войти, чтобы взять за основу</Button
            >
        </section>
    </div>
</template>
