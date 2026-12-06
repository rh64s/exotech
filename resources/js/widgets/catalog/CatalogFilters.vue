<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { Button, FormField } from '@/shared/ui';
import SortField from '@/shared/ui/SortField.vue';
import type { BuildCatalogFilterState } from './builds';
import FrameSupportFilter from './FrameSupportFilter.vue';
import {
    filterQuery,
    formatPrice,
    productSortOptions,
    type CatalogFilterState,
    type CharacteristicFilterOption,
    type FilterOption,
    type FrameSupportOption,
} from './modules';

const props = withDefaults(
    defineProps<{
        action: string;
        variant?: 'frames' | 'builds' | 'modules';
        filters: CatalogFilterState | BuildCatalogFilterState;
        types?: FilterOption[];
        characteristics?: CharacteristicFilterOption[];
        modules?: FilterOption[];
        searchLabel: string;
        searchPlaceholder?: string;
        activeSlot?: number;
        supportTypes?: FrameSupportOption[];
        priceBounds?: { min: number | null; max: number | null };
    }>(),
    {
        variant: 'modules',
        types: () => [],
        characteristics: () => [],
        modules: () => [],
    },
);

const isBuilds = computed(() => props.variant === 'builds');
const isFrames = computed(() => props.variant === 'frames');

const frameSortOptions = [
    { value: 'catalog', label: 'Порядок каталога' },
    ...productSortOptions,
];

function draft(filters?: typeof props.filters) {
    const catalogFilters = filters && 'types' in filters ? filters : undefined;
    const buildFilters =
        filters && 'module_ids' in filters ? filters : undefined;

    return {
        search: filters?.search ?? '',
        support_type: filters?.support_type ?? '',
        types: [...(catalogFilters?.types ?? [])],
        characteristic_values: [
            ...(catalogFilters?.characteristic_values ?? []),
        ],
        min_price: String(catalogFilters?.min_price ?? ''),
        max_price: String(catalogFilters?.max_price ?? ''),
        module_ids: [...(buildFilters?.module_ids ?? [])],
        max_weight_g: String(filters?.max_weight_g ?? ''),
        sort: filters?.sort ?? (isFrames.value ? 'catalog' : 'name'),
    };
}

const form = useForm(draft(props.filters)).transform((values) =>
    filterQuery({ ...values, active_slot: props.activeSlot }),
);

const moduleError = computed(
    () =>
        selectionError('module_ids') ??
        Object.entries(form.errors).find(([key]) => key === 'module_id')?.[1],
);

function restoreAppliedFilters() {
    Object.assign(form, draft(props.filters));
    form.clearErrors();
}

// A validation redirect sends the applied filters again. Keep the draft unless
// the applied values (or the selected slot) actually changed.
watch(() => JSON.stringify(props.filters), restoreAppliedFilters);

function submit() {
    form.get(props.action, {
        ...(isBuilds.value
            ? { only: ['filters', 'items'] }
            : {
                  errorBag: 'filters',
                  only: ['filters', 'items', 'flash'],
                  preserveScroll: true,
              }),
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

function selectionError(
    field: 'types' | 'characteristic_values' | 'module_ids',
) {
    return Object.entries(form.errors).find(
        ([key]) => key === field || key.startsWith(`${field}.`),
    )?.[1];
}
</script>

<template>
    <form
        class="grid min-w-0 gap-6 rounded-3xl bg-(--color-surface) p-6 sm:p-8"
        novalidate
        @submit.prevent="submit"
    >
        <fieldset
            :disabled="form.processing"
            class="grid min-w-0"
            :class="isBuilds ? 'gap-5' : 'gap-6'"
        >
            <legend class="text-h3 mb-4 font-semibold">Фильтры</legend>
            <FormField
                id="filter-search"
                v-model="form.search"
                type="search"
                :label="searchLabel"
                :placeholder="searchPlaceholder"
                :error="form.errors.search"
            />
            <FrameSupportFilter
                v-if="supportTypes"
                id="filter-support-type"
                v-model="form.support_type"
                :options="supportTypes"
                :error="form.errors.support_type"
            />

            <fieldset
                v-if="isBuilds && (modules.length || moduleError)"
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
                    Подойдут сборки хотя бы с одним из выбранных модулей.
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
                    <span class="min-w-0 wrap-anywhere">{{ module.name }}</span>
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

            <fieldset v-if="!isBuilds" class="grid gap-3">
                <legend class="text-p font-semibold">Цена, ₽</legend>
                <p
                    v-if="priceBounds?.min != null && priceBounds.max != null"
                    class="text-small text-(--color-second)"
                >
                    В каталоге: {{ formatPrice(priceBounds.min) }} —
                    {{ formatPrice(priceBounds.max) }} ₽
                </p>
                <div class="grid grid-cols-2 gap-3">
                    <FormField
                        id="filter-min-price"
                        v-model="form.min_price"
                        label="От"
                        inputmode="decimal"
                        :error="form.errors.min_price"
                    />
                    <FormField
                        id="filter-max-price"
                        v-model="form.max_price"
                        label="До"
                        inputmode="decimal"
                        :error="form.errors.max_price"
                    />
                </div>
            </fieldset>

            <FormField
                v-if="isFrames || isBuilds"
                id="filter-max-weight"
                v-model="form.max_weight_g"
                :label="
                    isBuilds ? 'Общая масса до, г' : 'Масса экзоскелета до, г'
                "
                inputmode="numeric"
                :error="form.errors.max_weight_g"
            />

            <SortField
                id="filter-sort"
                v-model="form.sort"
                :options="isFrames ? frameSortOptions : productSortOptions"
                :error="form.errors.sort"
            />

            <fieldset
                v-if="
                    !isBuilds &&
                    !supportTypes &&
                    (types.length || selectionError('types'))
                "
                class="flex flex-wrap gap-3"
            >
                <legend class="text-p font-semibold">Тип</legend>
                <label
                    v-for="type in types"
                    :key="type.id"
                    class="text-small flex items-center gap-2"
                >
                    <input
                        v-model="form.types"
                        type="checkbox"
                        :value="type.id"
                    />
                    {{ type.name }}
                </label>
                <p
                    v-if="selectionError('types')"
                    class="text-small w-full text-(--color-error)"
                    role="alert"
                >
                    {{ selectionError('types') }}
                </p>
            </fieldset>

            <div
                v-if="
                    !isBuilds &&
                    (characteristics.length ||
                        selectionError('characteristic_values'))
                "
                class="grid gap-3"
            >
                <details
                    v-for="characteristic in characteristics"
                    :key="characteristic.id"
                >
                    <summary class="text-p cursor-pointer font-semibold">
                        {{ characteristic.name
                        }}<template v-if="characteristic.unit"
                            >, {{ characteristic.unit }}</template
                        >
                    </summary>
                    <div class="mt-2 flex flex-wrap gap-3">
                        <label
                            v-for="value in characteristic.values"
                            :key="value.id"
                            class="text-small flex items-center gap-2"
                        >
                            <input
                                v-model="form.characteristic_values"
                                type="checkbox"
                                :value="value.id"
                            />
                            {{ value.label }}
                        </label>
                    </div>
                </details>
                <p
                    v-if="selectionError('characteristic_values')"
                    class="text-small text-(--color-error)"
                    role="alert"
                >
                    {{ selectionError('characteristic_values') }}
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <Button type="submit">{{
                    isBuilds ? 'Применить' : form.processing ? 'Ищем…' : 'Поиск'
                }}</Button>
                <Button variant="ghost" @click="reset">Сбросить</Button>
            </div>
        </fieldset>
    </form>
</template>
