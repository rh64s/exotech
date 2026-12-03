<script setup lang="ts">
import { Head, InfiniteScroll, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { index, show } from '@/routes/catalog/builds';
import { Button, FormField } from '@/shared/ui';
import SortField from '@/shared/ui/SortField.vue';
import HeaderTitle from '@/widgets/HeaderTitle.vue';
import FrameSupportFilter from '@/widgets/catalog/FrameSupportFilter.vue';
import ModuleImage from '@/widgets/catalog/ModuleImage.vue';
import type { CatalogBuild } from '@/widgets/catalog/builds';
import {
    filterQuery,
    formatPrice,
    productSortOptions,
    type FilterOption,
    type FrameSupportOption,
} from '@/widgets/catalog/modules';

type Filters = {
    search: string;
    support_type: string | null;
    module_ids: number[];
    max_weight_g: number | null;
    sort: string;
};

const props = defineProps<{
    filters: Filters;
    items: { data: CatalogBuild[] };
    modules: FilterOption[];
    support_types: FrameSupportOption[];
}>();

function draft(filters?: Filters) {
    return {
        search: filters?.search ?? '',
        support_type: filters?.support_type ?? '',
        module_ids: [...(filters?.module_ids ?? [])],
        max_weight_g: String(filters?.max_weight_g ?? ''),
        sort: filters?.sort ?? 'name',
    };
}

const form = useForm(draft(props.filters)).transform(filterQuery);

const moduleError = computed(
    () =>
        Object.entries(form.errors).find(
            ([key]) =>
                key === 'module_id' ||
                key === 'module_ids' ||
                key.startsWith('module_ids.'),
        )?.[1],
);

watch(
    () => JSON.stringify(props.filters),
    () => Object.assign(form, draft(props.filters)),
);

function submit() {
    form.get(index.url(), {
        only: ['filters', 'items'],
        reset: ['items'],
        preserveState: true,
        replace: true,
    });
}

function reset() {
    Object.assign(form, draft());
    form.clearErrors();
    submit();
}
</script>

<template>
    <div class="grid w-full min-w-0 grid-cols-1 gap-8 pb-16">
        <Head title="Готовые сборки" />
        <HeaderTitle
            title="Готовые сборки"
            description="Посмотрите готовые конфигурации экзоскелетов и возьмите подходящую за основу в конструкторе."
        />
        <div
            class="grid grid-cols-1 items-start gap-8 min-[981px]:grid-cols-[35rem_minmax(0,1fr)]"
        >
            <form
                class="min-w-0 rounded-3xl bg-(--color-surface) p-6 sm:p-8"
                novalidate
                @submit.prevent="submit"
            >
                <fieldset
                    :disabled="form.processing"
                    class="grid min-w-0 grid-cols-1 gap-5"
                >
                    <legend class="text-h3 mb-4 font-semibold">Фильтры</legend>
                    <FormField
                        id="build-search"
                        v-model="form.search"
                        type="search"
                        label="Поиск по сборкам"
                        placeholder="Сборка, основа или модуль"
                        :error="form.errors.search"
                    />
                    <FrameSupportFilter
                        id="build-support-type"
                        v-model="form.support_type"
                        :options="support_types"
                        :error="form.errors.support_type"
                    />
                    <fieldset
                        v-if="modules.length || moduleError"
                        class="grid min-w-0 gap-2"
                        :aria-describedby="
                            moduleError
                                ? 'build-module-hint build-module-error'
                                : 'build-module-hint'
                        "
                    >
                        <legend class="text-p font-semibold">
                            Установленные модули
                        </legend>
                        <p
                            id="build-module-hint"
                            class="text-small text-(--color-second)"
                        >
                            Подойдут сборки хотя бы с одним из выбранных
                            модулей.
                        </p>
                        <label
                            v-for="module in modules"
                            :key="module.id"
                            class="text-small flex items-start gap-2"
                        >
                            <input
                                v-model="form.module_ids"
                                type="checkbox"
                                :value="module.id"
                                class="mt-1 shrink-0"
                            />
                            <span class="min-w-0 wrap-anywhere">{{
                                module.name
                            }}</span>
                        </label>
                        <p
                            v-if="moduleError"
                            id="build-module-error"
                            class="text-small text-(--color-error)"
                            role="alert"
                        >
                            {{ moduleError }}
                        </p>
                    </fieldset>
                    <FormField
                        id="build-weight"
                        v-model="form.max_weight_g"
                        label="Общая масса до, г"
                        inputmode="numeric"
                        :error="form.errors.max_weight_g"
                    />
                    <SortField
                        id="build-sort"
                        v-model="form.sort"
                        :options="productSortOptions"
                        :error="form.errors.sort"
                    />
                    <div class="flex flex-wrap gap-3">
                        <Button type="submit">Применить</Button>
                        <Button variant="ghost" @click="reset">Сбросить</Button>
                    </div>
                </fieldset>
            </form>

            <div class="@container w-full min-w-0">
                <InfiniteScroll
                    data="items"
                    items-element="[data-build-list]"
                    preserve-url
                >
                    <div data-build-list class="grid min-w-0 grid-cols-1 gap-5">
                        <article
                            v-for="build in items.data"
                            :key="build.id"
                            class="grid min-w-0 grid-cols-1 overflow-hidden rounded-3xl border border-(--color-disabled) bg-(--color-surface) wrap-anywhere @md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]"
                        >
                            <ModuleImage
                                :src="build.frame_image_url"
                                :alt="`Каркас: ${build.frame_name}`"
                                class="h-56 w-full rounded-none @md:h-auto @md:min-h-64"
                            />
                            <div class="grid min-w-0 gap-4 p-6 @lg:p-8">
                                <header class="grid min-w-0 gap-2">
                                    <p class="text-small text-(--color-second)">
                                        {{
                                            build.support_type_label ??
                                            'Тип поддержки не указан'
                                        }}
                                        ·
                                        {{ build.frame_name }}
                                    </p>
                                    <h2 class="text-h3">{{ build.name }}</h2>
                                    <p class="text-small">
                                        {{ build.description }}
                                    </p>
                                </header>
                                <section aria-label="Состав сборки">
                                    <h3 class="text-p font-semibold">
                                        Установленные модули
                                    </h3>
                                    <ul
                                        v-if="build.modules.length"
                                        class="mt-2 flex flex-wrap gap-2"
                                    >
                                        <li
                                            v-for="module in build.modules"
                                            :key="module.id"
                                            class="text-small flex max-w-full min-w-0 items-center gap-2 rounded-full bg-(--color-chip) px-4 py-1"
                                        >
                                            <ModuleImage
                                                v-if="module.image_url"
                                                :src="module.image_url"
                                                alt=""
                                                class="size-10 shrink-0"
                                            />
                                            <span class="text-small min-w-0">
                                                {{ module.name }} ×
                                                {{ module.quantity }}
                                            </span>
                                        </li>
                                    </ul>
                                    <p
                                        v-else
                                        class="text-small text-(--color-second)"
                                    >
                                        Только основа, без модулей.
                                    </p>
                                </section>
                                <div
                                    class="flex flex-wrap items-center justify-between gap-4 border-t border-(--color-disabled) pt-4"
                                >
                                    <p class="text-small">
                                        Общая масса:
                                        <strong class="text-small"
                                            >{{
                                                build.total_weight_g
                                            }}
                                            г</strong
                                        ><br />
                                        Стоимость:
                                        <strong class="text-small"
                                            >{{
                                                formatPrice(build.total_price)
                                            }}
                                            ₽</strong
                                        >
                                    </p>
                                    <Button
                                        :href="show.url(build.id)"
                                        variant="secondary"
                                        :aria-label="`Подробнее: ${build.name}`"
                                        >Подробнее</Button
                                    >
                                </div>
                            </div>
                        </article>
                    </div>
                    <p
                        v-if="!items.data.length"
                        class="text-p rounded-3xl bg-(--color-surface) p-8"
                    >
                        {{
                            filters.search ||
                            filters.support_type !== null ||
                            filters.module_ids.length ||
                            filters.max_weight_g !== null
                                ? 'По заданным параметрам сборки не найдены.'
                                : 'В каталоге пока нет готовых сборок.'
                        }}
                    </p>
                </InfiniteScroll>
            </div>
        </div>
    </div>
</template>
