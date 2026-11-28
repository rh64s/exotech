<script setup lang="ts">
import { computed, nextTick, reactive, watch } from "vue";
import { Head, InfiniteScroll, Link, router, useForm, usePage } from "@inertiajs/vue3";
import { frames } from "@/routes/catalog";
import {
    index,
    install as installModule,
    remove,
    show as showScheme,
} from "@/routes/schemes";
import { show as showModule } from "@/routes/modules";
import { Button } from "@/shared/ui";
import {
    formatPrice,
    type CharacteristicFilterOption,
    type FilterOption,
    type ProductDetails,
} from "@/widgets/catalog/modules";

type ConstructorFilters = {
    search: string;
    types: number[];
    characteristic_values: number[];
    min_price: number | null;
    max_price: number | null;
    sort: "name" | "price_asc" | "price_desc";
    active_slot: number | null;
};

const props = defineProps<{
    scheme: { id: number; name: string };
    frameName: string;
    framePrice: string | number;
    totalWeight: number;
    weightLimit: number;
    filters: ConstructorFilters;
    facets: { types: FilterOption[]; characteristics: CharacteristicFilterOption[] };
    items: { data: ProductDetails[] } | null;
    slots: {
        id: number;
        zone: string;
        interface: string;
        quantity: number;
        installed: { id: number; name: string }[];
    }[];
}>();

const form = useForm({ frame_slot_id: 0, module_id: 0 });
const page = usePage<{ flash: { success?: string | null } }>();
const filters = reactive<ConstructorFilters>({ ...props.filters });
const filterError = computed(() => Object.values(page.props.errors)[0]);
const remainingWeight = computed(() => props.weightLimit - props.totalWeight);

const installedCount = computed(() =>
    props.slots.reduce((total, slot) => total + slot.installed.length, 0),
);

const slotCountLabel = computed(() => {
    const count = props.slots.length;
    const remainder = count % 10;
    const hundredRemainder = count % 100;
    const noun =
        remainder === 1 && hundredRemainder !== 11
            ? "зона"
            : remainder >= 2 &&
                remainder <= 4 &&
                (hundredRemainder < 12 || hundredRemainder > 14)
              ? "зоны"
              : "зон";

    return `${count} ${noun}`;
});

function filterQuery(): Record<string, string | number | number[]> {
    return {
        ...(filters.search && { search: filters.search }),
        ...(filters.types.length > 0 && { types: filters.types }),
        ...(filters.characteristic_values.length > 0 && {
            characteristic_values: filters.characteristic_values,
        }),
        ...(typeof filters.min_price === "number" && { min_price: filters.min_price }),
        ...(typeof filters.max_price === "number" && { max_price: filters.max_price }),
        ...(filters.sort !== "name" && { sort: filters.sort }),
        ...(filters.active_slot !== null && {
            active_slot: filters.active_slot,
        }),
    };
}

function syncFiltersToUrl(): void {
    router.get(showScheme.url(props.scheme.id), filterQuery(), {
        only: [
            "filters",
            "items",
            "errors",
            ...(filters.active_slot !== props.filters.active_slot ? ["facets"] : []),
        ],
        reset: ["items"],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function toggleType(typeId: number): void {
    filters.types = filters.types.includes(typeId)
        ? filters.types.filter((selectedType) => selectedType !== typeId)
        : [...filters.types, typeId];
    syncFiltersToUrl();
}

function toggleCharacteristic(optionId: number): void {
    filters.characteristic_values = filters.characteristic_values.includes(optionId)
        ? filters.characteristic_values.filter((value) => value !== optionId)
        : [...filters.characteristic_values, optionId];
    syncFiltersToUrl();
}

function resetFilters(): void {
    filters.search = "";
    filters.types = [];
    filters.characteristic_values = [];
    filters.min_price = null;
    filters.max_price = null;
    filters.sort = "name";
    syncFiltersToUrl();
}

function selectSlot(slotId: number): void {
    if (slotId === filters.active_slot) {
        return;
    }

    filters.active_slot = slotId;
    filters.types = [];
    filters.characteristic_values = [];
    syncFiltersToUrl();
}

function moduleDetailsUrl(option: ProductDetails, slotId: number): string {
    return showModule.url(option.id, {
        query: {
            scheme_id: props.scheme.id,
            slot_id: slotId,
            ...filterQuery(),
            active_slot: slotId,
        },
    });
}

watch(
    () => props.filters,
    (value) => {
        Object.assign(filters, value);
    },
    { deep: true },
);

watch(
    () => props.filters.active_slot,
    async (slotId) => {
        if (slotId === null) {
            return;
        }

        await nextTick();
        document
            .getElementById(`slot-${slotId}`)
            ?.scrollIntoView({ behavior: "smooth", block: "center" });
    },
);

function addOption(option: ProductDetails, slotId: number): void {
    form.frame_slot_id = slotId;
    form.module_id = option.id;

    form.submit(
        installModule(props.scheme.id, {
            query: {
                ...filterQuery(),
                active_slot: slotId,
            },
        }),
        {
            only: ["slots", "totalWeight", "weightLimit", "flash", "filters"],
            reset: ["items"],
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <main class="constructor-page">
        <Head :title="scheme.name" />
        <nav class="constructor-breadcrumb" aria-label="Навигация">
            <Link :href="index()">Мои сборки</Link>
            <span aria-hidden="true">/</span>
            <span>Конструктор</span>
        </nav>

        <header class="constructor-header">
            <div>
                <p class="constructor-eyebrow">Шаг 2 · Комплектующие</p>
                <h1 class="constructor-title">{{ frameName }}</h1>
                <p class="constructor-description">
                    Добавляйте совместимые модули к каркасу. Сборка сохраняется
                    автоматически.
                </p>
            </div>
            <Link :href="index()" class="constructor-header__back">
                ← Все сборки
            </Link>
        </header>

        <section class="build-summary" aria-label="Сводка сборки">
            <div class="build-summary__item">
                <span class="build-summary__label">Выбранный каркас</span>
                <strong>{{ frameName }}</strong>
            </div>
            <div class="build-summary__item">
                <span class="build-summary__label">Стоимость каркаса</span>
                <strong>{{ formatPrice(framePrice) }} ₽</strong>
            </div>
            <div class="build-summary__item">
                <span class="build-summary__label">Добавлено модулей</span>
                <strong>{{ installedCount }}</strong>
            </div>
            <div class="build-summary__weight">
                <div class="build-summary__weight-heading">
                    <span class="build-summary__label">Вес сборки</span>
                    <strong>{{ totalWeight }} / {{ weightLimit }} г</strong>
                </div>
                <div
                    class="build-summary__progress"
                    role="progressbar"
                    aria-label="Загрузка допустимого веса"
                    :aria-valuenow="totalWeight"
                    :aria-valuemin="0"
                    :aria-valuemax="weightLimit"
                >
                    <span
                        :style="{
                            width: `${Math.min((totalWeight / Math.max(weightLimit, 1)) * 100, 100)}%`,
                        }"
                    ></span>
                </div>
            </div>
        </section>

        <p v-if="filterError" class="constructor-error" role="alert">
            {{ filterError }}
        </p>
        <p
            v-if="page.props.flash.success"
            class="constructor-success"
            role="status"
        >
            {{ page.props.flash.success }}
        </p>

        <section
            v-if="props.filters.active_slot !== null"
            class="module-filters"
            aria-labelledby="module-filters-title"
        >
            <div class="module-filters__heading">
                <div>
                    <p class="constructor-eyebrow">Подбор комплектующих</p>
                    <h2 id="module-filters-title" class="module-filters__title">
                        Найдите подходящие модули
                    </h2>
                </div>
                <button
                    type="button"
                    class="module-filters__reset"
                    @click="resetFilters"
                >
                    Сбросить фильтры
                </button>
            </div>

            <label class="module-filters__search">
                <span class="visually-hidden">Поиск по модулям</span>
                <input
                    v-model="filters.search"
                    type="search"
                    placeholder="Поиск по названию, типу или характеристикам"
                    @change="syncFiltersToUrl"
                    @keydown.enter.prevent="syncFiltersToUrl"
                />
            </label>

            <div v-if="facets.types.length" class="module-filters__group">
                <p class="module-filters__label">Тип модуля</p>
                <div class="module-filters__chips">
                    <button
                        v-for="type in facets.types"
                        :key="type.id"
                        type="button"
                        class="module-filter-chip"
                        :aria-pressed="filters.types.includes(type.id)"
                        @click="toggleType(type.id)"
                    >
                        {{ type.name }}
                    </button>
                </div>
            </div>

            <div class="module-filters__row">
                <fieldset class="module-filters__price">
                    <legend class="module-filters__label">
                        Цена модуля, ₽
                    </legend>
                    <label>
                        <span>От</span>
                        <input
                            v-model.number="filters.min_price"
                            type="number"
                            min="0"
                            step="any"
                            placeholder="Без ограничений"
                            @change="syncFiltersToUrl"
                        />
                    </label>
                    <label>
                        <span>До</span>
                        <input
                            v-model.number="filters.max_price"
                            type="number"
                            min="0"
                            step="any"
                            placeholder="Без ограничений"
                            @change="syncFiltersToUrl"
                        />
                    </label>
                </fieldset>
                <label class="module-filters__sort">
                    <span class="module-filters__label">Сортировка</span>
                    <select v-model="filters.sort" @change="syncFiltersToUrl">
                        <option value="name">По названию</option>
                        <option value="price_asc">Сначала дешевле</option>
                        <option value="price_desc">Сначала дороже</option>
                    </select>
                </label>
            </div>

            <details
                v-for="characteristic in facets.characteristics"
                :key="characteristic.id"
                class="module-filters__characteristic"
            >
                <summary>
                    {{ characteristic.name
                    }}{{
                        characteristic.unit ? `, ${characteristic.unit}` : ""
                    }}
                </summary>
                <div class="module-filters__chips">
                    <button
                        v-for="value in characteristic.values"
                        :key="value.id"
                        type="button"
                        class="module-filter-chip"
                        :aria-pressed="
                            filters.characteristic_values.includes(value.id)
                        "
                        @click="toggleCharacteristic(value.id)"
                    >
                        {{ value.label }}
                    </button>
                </div>
            </details>
        </section>

        <section class="constructor-section" aria-labelledby="slots-title">
            <div class="constructor-section__heading">
                <div>
                    <p class="constructor-eyebrow">Совместимые зоны</p>
                    <h2 id="slots-title" class="constructor-section__title">
                        Выберите, что добавить
                    </h2>
                </div>
                <span class="constructor-section__count">
                    {{ slotCountLabel }}
                </span>
            </div>

            <p v-if="!slots.length" class="constructor-empty">
                У этого каркаса пока нет креплений для модулей. Вы можете
                вернуться к списку сборок или
                <Link :href="frames()" class="constructor-empty__link">
                    выбрать другой каркас
                </Link>
                .
            </p>

            <div v-else class="slot-list">
                <article
                    v-for="slot in slots"
                    :id="`slot-${slot.id}`"
                    :key="slot.id"
                    class="slot-card"
                >
                    <header class="slot-card__header">
                        <div>
                            <p class="slot-card__eyebrow">
                                {{ slot.interface }}
                            </p>
                            <h3 class="slot-card__title">{{ slot.zone }}</h3>
                        </div>
                        <span
                            class="slot-card__capacity"
                            :class="{
                                'slot-card__capacity_full':
                                    slot.installed.length >= slot.quantity,
                            }"
                        >
                            {{ slot.installed.length }} из
                            {{ slot.quantity }} мест
                        </span>
                    </header>

                    <ul v-if="slot.installed.length" class="installed-list">
                        <li
                            v-for="item in slot.installed"
                            :key="item.id"
                            class="installed-list__item"
                        >
                            <span
                                class="installed-list__check"
                                aria-hidden="true"
                                >✓</span
                            >
                            <span>{{ item.name }}</span>
                            <Link
                                :href="remove([scheme.id, item.id], { query: filterQuery() })"
                                as="button"
                                preserve-scroll
                                :reset="['items']"
                                class="installed-list__remove"
                            >
                                Убрать
                            </Link>
                        </li>
                    </ul>
                    <p v-else class="slot-card__empty">
                        На этом креплении пока нет модулей.
                    </p>

                    <Button
                        v-if="slot.id !== props.filters.active_slot"
                        variant="secondary"
                        @click="selectSlot(slot.id)"
                    >
                        Выбрать модуль для крепления
                    </Button>
                    <InfiniteScroll
                        v-else-if="items"
                        data="items"
                        items-element=".module-options"
                        only-next
                        preserve-url
                        class="module-picker"
                    >
                        <h4 class="module-picker__title">Совместимые модули</h4>

                        <ul class="module-options">
                            <li
                                v-for="item in items.data"
                                :key="item.id"
                                class="module-option"
                            >
                                <div class="module-option__info">
                                    <strong>{{ item.name }}</strong>
                                    <span>
                                        {{ item.module_type.name }} · {{ item.weight_g }} г
                                        · {{ formatPrice(item.price) }} ₽
                                    </span>
                                    <span v-if="item.description">
                                        {{ item.description }}
                                    </span>
                                    <p
                                        v-if="item.weight_g > remainingWeight"
                                        class="module-option__weight-warning"
                                    >
                                        Превышается вес
                                    </p>
                                    <span
                                        v-for="characteristic in item.characteristics.slice(
                                            0,
                                            2,
                                        )"
                                        :key="characteristic.id"
                                        class="module-option__characteristic"
                                    >
                                        {{ characteristic.name }}:
                                        {{ characteristic.value
                                        }}{{
                                            characteristic.unit
                                                ? ` ${characteristic.unit}`
                                                : ""
                                        }}
                                    </span>
                                </div>
                                <div class="module-option__actions">
                                    <Link
                                        :href="
                                            moduleDetailsUrl(item, slot.id)
                                        "
                                        class="btn btn-secondary module-option__details"
                                        preserve-scroll
                                    >
                                        Подробнее
                                    </Link>
                                    <Button
                                        class="module-option__add"
                                        :disabled="
                                             form.processing ||
                                             item.weight_g > remainingWeight ||
                                             slot.installed.length >=
                                                slot.quantity
                                        "
                                        @click="addOption(item, slot.id)"
                                    >
                                        {{
                                            form.processing
                                                ? "Добавляем…"
                                                : "Добавить"
                                        }}
                                    </Button>
                                </div>
                            </li>
                        </ul>
                        <p v-if="!items.data.length" class="module-picker__no-results">
                            {{
                                facets.types.length
                                    ? "Ничего не найдено по текущим фильтрам."
                                    : "Для этого крепления пока нет совместимых модулей."
                            }}
                        </p>
                    </InfiniteScroll>
                </article>
            </div>
        </section>

        <section class="constructor-footer">
            <div>
                <strong>Сборка сохранена</strong>
                <p>Вы можете вернуться к ней в любое время.</p>
            </div>
            <Link :href="index()" class="constructor-footer__link">
                Сохранить и выйти
            </Link>
        </section>
    </main>
</template>

<style scoped>
.constructor-page {
    display: grid;
    width: var(--content-width);
    gap: 2.4rem;
    padding: 2.4rem 0 6.4rem;
}

.constructor-breadcrumb {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 1rem;
    color: var(--color-second);
    font-size: 1.3rem;
}

.constructor-breadcrumb a,
.constructor-header__back {
    color: var(--color-accent);
    text-decoration: none;
}

.constructor-breadcrumb a:hover,
.constructor-header__back:hover {
    color: var(--color-hover);
}

.constructor-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 2.4rem;
}

.constructor-eyebrow {
    color: var(--color-accent);
    font-size: 1.2rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    line-height: 1.6rem;
    text-transform: uppercase;
}

.constructor-title {
    margin-top: 0.8rem;
    color: var(--color-primary);
    font-family: var(--font-heading);
    font-size: clamp(2.8rem, 4vw, 4.2rem);
    font-weight: 600;
    line-height: 1.15;
}

.constructor-description {
    max-width: 64rem;
    margin-top: 1.2rem;
    color: var(--color-second);
    font-size: 1.5rem;
    line-height: 1.6;
}

.constructor-header__back {
    flex: none;
    padding-bottom: 0.4rem;
    font-size: 1.4rem;
    font-weight: 600;
}

.build-summary {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr)) minmax(18rem, 1.2fr);
    gap: 1.6rem;
    padding: 2rem;
    border: 1px solid var(--color-disabled);
    border-radius: 1.8rem;
    background: var(--color-surface);
}

.build-summary__item,
.build-summary__weight {
    display: grid;
    align-content: center;
    gap: 0.8rem;
    min-width: 0;
}

.build-summary__label {
    color: var(--color-second);
    font-size: 1.2rem;
    line-height: 1.5;
}

.build-summary__item strong,
.build-summary__weight-heading strong {
    overflow-wrap: anywhere;
    color: var(--color-primary);
    font-size: 1.5rem;
    font-weight: 700;
}

.build-summary__weight-heading {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.6rem;
}

.build-summary__progress {
    height: 0.8rem;
    overflow: hidden;
    border-radius: 1rem;
    background: var(--color-mid);
}

.build-summary__progress span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: var(--color-accent);
    transition: width 0.25s ease;
}

.constructor-error {
    padding: 1.2rem 1.6rem;
    border-radius: 1rem;
    background: color-mix(in srgb, var(--color-error) 10%, white);
    color: var(--color-error);
    font-size: 1.4rem;
}

.constructor-success {
    padding: 1.2rem 1.6rem;
    border-radius: 1rem;
    background: var(--color-chip);
    color: var(--color-accent);
    font-size: 1.4rem;
}

.module-filters {
    display: grid;
    gap: 1.8rem;
    padding: 2.4rem;
    border: 1px solid var(--color-disabled);
    border-radius: 1.8rem;
    background: var(--color-surface);
}

.module-filters__heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1.6rem;
}

.module-filters__title {
    margin-top: 0.6rem;
    color: var(--color-primary);
    font-family: var(--font-heading);
    font-size: 2.2rem;
    font-weight: 600;
    line-height: 1.3;
}

.module-filters__reset {
    flex: none;
    padding: 0.6rem 0;
    border: 0;
    background: transparent;
    color: var(--color-accent);
    font: inherit;
    font-size: 1.3rem;
    font-weight: 600;
    cursor: pointer;
}

.module-filters__reset:hover {
    color: var(--color-hover);
}

.module-filters__search input,
.module-filters__price input,
.module-filters__sort select {
    width: 100%;
    min-height: 4.4rem;
    padding: 0 1.4rem;
    border: 1px solid var(--color-disabled);
    border-radius: 1rem;
    background: var(--color-base);
    color: var(--color-primary);
    font: inherit;
    font-size: 1.3rem;
}

.module-filters__search input:focus-visible,
.module-filters__price input:focus-visible,
.module-filters__sort select:focus-visible,
.module-filters__reset:focus-visible,
.module-filter-chip:focus-visible,
.module-filters__characteristic summary:focus-visible {
    outline: 2px solid var(--color-accent);
    outline-offset: 2px;
}

.module-filters__group {
    display: grid;
    gap: 1rem;
}

.module-filters__label {
    color: var(--color-second);
    font-size: 1.2rem;
    font-weight: 600;
}

.module-filters__chips {
    display: flex;
    flex-wrap: wrap;
    gap: 0.8rem;
}

.module-filter-chip {
    min-height: 3.6rem;
    padding: 0.8rem 1.2rem;
    border: 1px solid var(--color-disabled);
    border-radius: 2rem;
    background: var(--color-base);
    color: var(--color-primary);
    font: inherit;
    font-size: 1.2rem;
    cursor: pointer;
    transition:
        background-color 0.2s ease,
        border-color 0.2s ease,
        color 0.2s ease;
}

.module-filter-chip:hover,
.module-filter-chip[aria-pressed="true"] {
    border-color: var(--color-accent);
    background: var(--color-accent);
    color: var(--color-text-light);
}

.module-filters__row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(20rem, 0.45fr);
    gap: 1.6rem;
}

.module-filters__price {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.8rem 1.2rem;
    margin: 0;
    padding: 0;
    border: 0;
}

.module-filters__price legend {
    grid-column: 1 / -1;
    margin-bottom: 0.2rem;
}

.module-filters__price label,
.module-filters__sort {
    display: grid;
    gap: 0.6rem;
    color: var(--color-second);
    font-size: 1.2rem;
}

.module-filters__sort select {
    min-width: 0;
}

.module-filters__characteristic {
    border-top: 1px solid var(--color-disabled);
}

.module-filters__characteristic summary {
    padding: 1.2rem 0;
    color: var(--color-primary);
    font-size: 1.3rem;
    font-weight: 600;
    cursor: pointer;
}

.module-filters__characteristic .module-filters__chips {
    padding-bottom: 1.4rem;
}

.module-filters__characteristic[open] summary {
    color: var(--color-accent);
}

.constructor-section {
    display: grid;
    gap: 1.8rem;
}

.constructor-section__heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1.6rem;
}

.constructor-section__title {
    margin-top: 0.6rem;
    color: var(--color-primary);
    font-family: var(--font-heading);
    font-size: 2.6rem;
    font-weight: 600;
    line-height: 1.3;
}

.constructor-section__count {
    color: var(--color-second);
    font-size: 1.3rem;
}

.slot-list {
    display: grid;
    gap: 1.6rem;
}

.slot-card {
    display: grid;
    gap: 1.6rem;
    padding: 2.4rem;
    border: 1px solid var(--color-disabled);
    border-radius: 1.8rem;
    background: var(--color-surface);
}

.slot-card__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.6rem;
}

.slot-card__eyebrow {
    color: var(--color-second);
    font-size: 1.2rem;
}

.slot-card__title {
    margin-top: 0.4rem;
    color: var(--color-primary);
    font-family: var(--font-heading);
    font-size: 2rem;
    font-weight: 600;
}

.slot-card__capacity {
    flex: none;
    padding: 0.8rem 1.2rem;
    border-radius: 2rem;
    background: var(--color-chip);
    color: var(--color-accent);
    font-size: 1.2rem;
    font-weight: 600;
}

.slot-card__capacity_full {
    background: var(--color-mid);
    color: var(--color-second);
}

.slot-card__empty,
.constructor-empty {
    color: var(--color-second);
    font-size: 1.4rem;
    line-height: 1.6;
}

.installed-list,
.module-options {
    display: grid;
    gap: 0.8rem;
    list-style: none;
}

.installed-list__item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.2rem 1.4rem;
    border-radius: 1rem;
    background: var(--color-mid);
    color: var(--color-primary);
    font-size: 1.3rem;
}

.installed-list__check {
    display: grid;
    width: 2.2rem;
    height: 2.2rem;
    flex: none;
    place-items: center;
    border-radius: 50%;
    background: var(--color-accent);
    color: var(--color-text-light);
}

.installed-list__remove {
    margin-left: auto;
    border: 0;
    background: transparent;
    color: var(--color-second);
    font: inherit;
    font-size: 1.2rem;
    cursor: pointer;
}

.installed-list__remove:hover {
    color: var(--color-error);
}

.module-picker {
    display: grid;
    gap: 1.2rem;
    padding-top: 1.2rem;
    border-top: 1px solid var(--color-disabled);
}

.module-picker__title {
    color: var(--color-accent);
    font-size: 1.4rem;
    font-weight: 700;
}

.module-option {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
    gap: 0.8rem 1.6rem;
    padding: 1.2rem 1.4rem;
    border: 1px solid var(--color-disabled);
    border-radius: 1rem;
    background: var(--color-base);
}

.module-option__info {
    display: grid;
    min-width: 0;
    gap: 0.4rem;
}

.module-option__info strong {
    overflow-wrap: anywhere;
    color: var(--color-primary);
    font-size: 1.3rem;
}

.module-option__info span {
    color: var(--color-second);
    font-size: 1.2rem;
}

.module-option__weight-warning {
    margin: 0;
    color: var(--color-error);
    font-size: 1.2rem;
}

.module-option__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.8rem;
}

.module-option__details {
    align-self: center;
    gap: 0.8rem;
    white-space: nowrap;
}

.module-option__add {
    white-space: nowrap;
}

.module-option__details span {
    font-size: 1.8rem;
}

.module-option__characteristic {
    color: var(--color-primary) !important;
}

.module-picker__no-results {
    padding: 1.6rem;
    color: var(--color-second);
    font-size: 1.3rem;
    text-align: center;
}

.constructor-empty {
    padding: 2.4rem;
    border: 1px dashed var(--color-disabled);
    border-radius: 1.2rem;
}

.constructor-empty__link {
    color: var(--color-accent);
    font-weight: 700;
    text-decoration: none;
}

.constructor-empty__link:hover {
    color: var(--color-hover);
}

.constructor-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.6rem;
    padding: 2rem 2.4rem;
    border-radius: 1.4rem;
    background: var(--color-mid);
}

.constructor-footer strong {
    color: var(--color-primary);
    font-size: 1.4rem;
}

.constructor-footer p {
    margin-top: 0.4rem;
    color: var(--color-second);
    font-size: 1.2rem;
}

.constructor-footer__link {
    flex: none;
    color: var(--color-accent);
    font-size: 1.3rem;
    font-weight: 700;
    text-decoration: none;
}

.constructor-footer__link:hover {
    color: var(--color-hover);
}

.visually-hidden {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    clip-path: inset(50%);
}

@media (max-width: 900px) {
    .build-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .module-filters__row {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 600px) {
    .constructor-page {
        gap: 1.8rem;
        padding-top: 1.6rem;
    }

    .constructor-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .build-summary {
        grid-template-columns: minmax(0, 1fr);
        padding: 1.6rem;
    }

    .module-filters {
        padding: 1.8rem;
    }

    .module-filters__heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .module-filters__price {
        grid-template-columns: minmax(0, 1fr);
    }

    .constructor-section__heading,
    .slot-card__header,
    .constructor-footer {
        align-items: flex-start;
        flex-direction: column;
    }

    .slot-card {
        padding: 1.8rem;
    }

    .module-option {
        grid-template-columns: minmax(0, 1fr);
    }

    .module-option__actions {
        width: 100%;
        flex-direction: column;
    }

    .module-option__actions > * {
        width: 100%;
        justify-content: center;
    }

    .constructor-footer__link {
        min-height: 4.2rem;
        display: inline-flex;
        align-items: center;
    }
}
</style>
