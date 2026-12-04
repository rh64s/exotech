<script setup lang="ts">
import { InfiniteScroll, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import { show } from '@/routes/modules';
import { Button, FormField } from '@/shared/ui';
import SortField from '@/shared/ui/SortField.vue';
import ModuleImage from './ModuleImage.vue';
import {
    filterQuery,
    formatPrice,
    productSortOptions,
    type CatalogProduct,
    type PreviewFilters,
} from './modules';

const props = defineProps<{
    items: CatalogProduct[];
    slotId: number;
    moduleId: number;
    filters: PreviewFilters;
}>();

const form = useForm({ ...props.filters }).transform((values) =>
    filterQuery({ ...values, active_slot: props.slotId }),
);

watch(
    () => JSON.stringify(props.filters),
    () => Object.assign(form, props.filters),
);

function submit() {
    form.get(show.url(props.moduleId), {
        only: ['previewFilters', 'compatibleModules'],
        reset: ['compatibleModules'],
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}

function detailsUrl(moduleId: number): string {
    return show.url(moduleId, { query: { preview_slot: props.slotId } });
}
</script>

<template>
    <div
        id="compatible-modules"
        class="grid gap-4 p-6 sm:p-9"
        aria-labelledby="compatible-modules-title"
    >
        <p class="text-(--color-second)">
            Модули для выбранного крепления. Лимит массы проверяется в
            конструкторе.
        </p>
        <form @submit.prevent="submit">
            <fieldset
                :disabled="form.processing"
                class="grid items-end gap-3 md:grid-cols-[1fr_1fr_auto]"
            >
                <FormField
                    id="preview-search"
                    v-model="form.search"
                    type="search"
                    label="Поиск по модулям"
                    :error="form.errors.search"
                />
                <SortField
                    id="preview-sort"
                    v-model="form.sort"
                    :options="productSortOptions"
                    :error="form.errors.sort"
                />
                <Button type="submit">Применить</Button>
            </fieldset>
        </form>
        <InfiniteScroll
            data="compatibleModules"
            items-element="[data-compatible-module-list]"
            only-next
            preserve-url
        >
            <ul data-compatible-module-list class="grid gap-3">
                <li
                    v-for="item in items"
                    :key="item.id"
                    class="flex flex-wrap items-start justify-between gap-4 rounded-2xl bg-(--color-base) p-4"
                >
                    <div class="flex min-w-0 items-center gap-4">
                        <ModuleImage
                            :src="item.image_url"
                            alt=""
                            class="size-24 shrink-0"
                        />
                        <div class="grid min-w-0 gap-2 wrap-anywhere">
                            <strong class="text-p">{{ item.name }}</strong>
                            <p class="text-small text-(--color-second)">
                                {{ item.module_type.name }} ·
                                {{ item.weight_g }} г ·
                                {{ formatPrice(item.price) }} ₽
                            </p>
                        </div>
                    </div>
                    <Button
                        :href="detailsUrl(item.id)"
                        :aria-label="`Подробнее: ${item.name}`"
                        variant="secondary"
                        >Подробнее</Button
                    >
                </li>
            </ul>
            <p v-if="!items.length" class="text-small text-(--color-second)">
                {{
                    filters.search
                        ? 'По запросу ничего не найдено.'
                        : 'Для этого крепления пока нет совместимых модулей.'
                }}
            </p>
        </InfiniteScroll>
    </div>
</template>
