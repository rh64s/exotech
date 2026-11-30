<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import { Button, FormField } from '@/shared/ui';
import {
    filterQuery,
    formatPrice,
    type CatalogFilterState,
    type CharacteristicFilterOption,
    type FilterOption,
} from './modules';

const props = defineProps<{
    action: string;
    filters: CatalogFilterState;
    types: FilterOption[];
    characteristics: CharacteristicFilterOption[];
    searchLabel: string;
    activeSlot?: number;
    frameLimits?: boolean;
    priceBounds?: { min: number | null; max: number | null };
}>();

function draft(filters?: CatalogFilterState) {
    return {
        search: filters?.search ?? '',
        types: [...(filters?.types ?? [])],
        characteristic_values: [...(filters?.characteristic_values ?? [])],
        min_price: String(filters?.min_price ?? ''),
        max_price: String(filters?.max_price ?? ''),
        max_weight_g: String(filters?.max_weight_g ?? ''),
        min_total_weight_g: String(filters?.min_total_weight_g ?? ''),
        sort:
            props.activeSlot === undefined
                ? undefined
                : (filters?.sort ?? 'name'),
    };
}

const form = useForm(draft(props.filters)).transform((values) =>
    filterQuery({ ...values, active_slot: props.activeSlot }),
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
        errorBag: 'filters',
        only: ['filters', 'items', 'flash'],
        reset: ['items'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function reset() {
    Object.assign(form, draft());
    form.clearErrors();
    submit();
}

function selectionError(field: 'types' | 'characteristic_values') {
    return Object.entries(form.errors).find(
        ([key]) => key === field || key.startsWith(`${field}.`),
    )?.[1];
}
</script>

<template>
    <form
        class="grid gap-6 rounded-3xl bg-(--color-surface) p-6 sm:p-8"
        novalidate
        @submit.prevent="submit"
    >
        <fieldset :disabled="form.processing" class="grid min-w-0 gap-6">
            <legend class="text-h3 mb-4 font-semibold">Фильтры</legend>
            <FormField
                id="filter-search"
                v-model="form.search"
                type="search"
                :label="searchLabel"
                :error="form.errors.search"
            />

            <fieldset class="grid gap-3">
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

            <template v-if="frameLimits">
                <FormField
                    id="filter-max-weight"
                    v-model="form.max_weight_g"
                    label="Масса каркаса до, г"
                    inputmode="numeric"
                    :error="form.errors.max_weight_g"
                />
                <FormField
                    id="filter-min-limit"
                    v-model="form.min_total_weight_g"
                    label="Лимит массы сборки от, г"
                    inputmode="numeric"
                    :error="form.errors.min_total_weight_g"
                />
            </template>

            <div v-if="form.sort !== undefined" class="grid gap-2">
                <label for="filter-sort" class="text-p font-semibold"
                    >Сортировка</label
                >
                <select
                    id="filter-sort"
                    v-model="form.sort"
                    class="text-p rounded-xl border border-(--color-mid) bg-(--color-base) p-3"
                    :aria-invalid="form.errors.sort ? 'true' : undefined"
                    :aria-describedby="
                        form.errors.sort ? 'filter-sort-error' : undefined
                    "
                >
                    <option value="name">По названию</option>
                    <option value="price_asc">Сначала дешевле</option>
                    <option value="price_desc">Сначала дороже</option>
                </select>
                <p
                    v-if="form.errors.sort"
                    id="filter-sort-error"
                    class="text-small text-(--color-error)"
                >
                    {{ form.errors.sort }}
                </p>
            </div>

            <fieldset
                v-if="types.length || selectionError('types')"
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
                    characteristics.length ||
                    selectionError('characteristic_values')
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
                    form.processing ? 'Применяем…' : 'Применить'
                }}</Button>
                <Button variant="ghost" @click="reset">Сбросить</Button>
            </div>
        </fieldset>
    </form>
</template>
