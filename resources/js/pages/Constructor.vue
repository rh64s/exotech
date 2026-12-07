<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { frames } from '@/routes/catalog';
import { create as createOrder } from '@/routes/orders';
import { complete, destroy, index, reopen, show } from '@/routes/schemes';
import { index as staffSchemes } from '@/routes/staff/schemes';
import { Button } from '@/shared/ui';
import ModuleImage from '@/widgets/catalog/ModuleImage.vue';
import {
    CatalogFilters,
    filterQuery,
    type CharacteristicFilterOption,
    type ConstructorFilters,
    type FilterOption,
    type ProductDetails,
} from '@/widgets/catalog';
import BuildSummary from '@/widgets/constructor/BuildSummary.vue';
import ModulePicker from '@/widgets/constructor/ModulePicker.vue';
import SharedSchemeSettings from '@/widgets/constructor/SharedSchemeSettings.vue';
import SlotCard, {
    type ConstructorSlot,
} from '@/widgets/constructor/SlotCard.vue';

const props = defineProps<{
    scheme: {
        id: number;
        name: string;
        description: string;
        completed: boolean;
        shared: boolean;
        published: boolean;
    };
    hasActiveOrders: boolean;
    canDeleteScheme: boolean;
    frameName: string;
    frameSupportTypeLabel: string | null;
    frameImageUrl: string | null;
    framePrice: string | number;
    totalPrice: number;
    totalWeight: number;
    weightLimit: number;
    filters: ConstructorFilters;
    facets: {
        types: FilterOption[];
        characteristics: CharacteristicFilterOption[];
    };
    items: { data: ProductDetails[] } | null;
    slots: ConstructorSlot[];
}>();

const activeSlot = computed(() => props.filters.active_slot);
const schemesUrl = computed(() =>
    props.scheme.shared ? staffSchemes.url() : index.url(),
);
const confirming = ref(false);
const completion = useForm({});
const deletion = useForm({});
const appliedQuery = computed(() => filterQuery(props.filters));
const installedCount = computed(() =>
    props.slots.reduce((count, slot) => count + slot.installed.length, 0),
);

watch(
    activeSlot,
    (slotId) => {
        if (slotId !== null) {
            document.getElementById(`slot-${slotId}`)?.scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            });
        }
    },
    { flush: 'post' },
);

function selectSlot(slotId: number): void {
    router.visit(
        show(props.scheme.id, {
            query: filterQuery({
                ...props.filters,
                types: [],
                characteristic_values: [],
                active_slot: slotId,
            }),
        }),
        {
            only: ['filters', 'items', 'facets', 'flash'],
            reset: ['items'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function deleteScheme() {
    if (
        window.confirm('Удалить эту сборку со всеми установленными модулями?')
    ) {
        deletion.submit(destroy(props.scheme.id), { preserveScroll: 'errors' });
    }
}
</script>

<template>
    <div class="grid w-full min-w-0 grid-cols-1 gap-10 pb-16">
        <Head :title="scheme.name" />
        <nav
            class="text-small flex gap-3 text-(--color-second)"
            aria-label="Навигация"
        >
            <Link :href="schemesUrl" class="underline">
                {{ scheme.shared ? 'Схемы' : 'Мои сборки' }}
            </Link>
            <span aria-hidden="true">/</span>
            <span>Конструктор</span>
        </nav>

        <section class="island island-gradient-light island-banner">
            <div class="grid min-w-0 flex-1 gap-3 max-sm:basis-full">
                <p class="text-small font-semibold text-(--color-accent)">
                    Шаг 2 · Комплектующие
                </p>
                <h1 class="text-h2 wrap-anywhere">
                    {{ scheme.shared ? scheme.name : frameName }}
                </h1>
                <p class="text-small font-semibold">
                    {{ frameSupportTypeLabel ?? 'Тип поддержки не указан' }}
                </p>
                <p class="text-p text-(--color-second)">
                    {{
                        scheme.published
                            ? 'Схема опубликована. Чтобы изменить состав, сначала снимите её с публикации.'
                            : scheme.completed
                              ? 'Сборка завершена. Чтобы изменить состав, верните её в черновик.'
                              : 'Добавляйте совместимые модули к экзоскелету. Сборка сохраняется автоматически.'
                    }}
                </p>
            </div>
            <ModuleImage
                :src="frameImageUrl"
                :alt="`Каркас: ${frameName}`"
                class="h-52 w-full shrink-0 sm:w-68"
            />
        </section>

        <BuildSummary
            :frame-name="frameName"
            :frame-price="framePrice"
            :total-price="totalPrice"
            :installed-count="installedCount"
            :total-weight="totalWeight"
            :weight-limit="weightLimit"
        />

        <p
            v-if="$page.props.flash?.success"
            class="text-p rounded-xl bg-(--color-chip) p-4 text-(--color-accent)"
            role="status"
        >
            {{ $page.props.flash.success }}
        </p>

        <SharedSchemeSettings
            v-if="scheme.shared"
            :key="scheme.id"
            :scheme="scheme"
        />

        <CatalogFilters
            v-if="!scheme.completed && activeSlot !== null"
            :action="show.url(scheme.id)"
            :filters="filters"
            :types="facets.types"
            :characteristics="facets.characteristics"
            :active-slot="activeSlot"
            search-label="Поиск по модулям"
        />

        <section class="grid gap-6" aria-labelledby="slots-title">
            <h2 id="slots-title" class="text-h3">Совместимые крепления</h2>
            <p v-if="!slots.length">
                У этого экзоскелета пока нет креплений для модулей.
                <Link :href="frames()" class="underline"
                    >Выбрать другой экзоскелет</Link
                >
            </p>
            <SlotCard
                v-for="slot in slots"
                :id="`slot-${slot.id}`"
                :key="slot.id"
                :slot="slot"
                :scheme-id="scheme.id"
                :query="appliedQuery"
                :read-only="scheme.completed"
            >
                <ModulePicker
                    v-if="!scheme.completed && activeSlot === slot.id && items"
                    :items="items.data"
                    :scheme-id="scheme.id"
                    :slot-id="slot.id"
                    :query="appliedQuery"
                    :remaining-weight="weightLimit - totalWeight"
                    :full="slot.installed.length >= slot.quantity"
                    :has-compatible-modules="facets.types.length > 0"
                />
                <button
                    v-else-if="!scheme.completed && activeSlot !== slot.id"
                    type="button"
                    class="btn btn-secondary justify-self-start"
                    @click="selectSlot(slot.id)"
                >
                    Выбрать модуль для крепления
                </button>
            </SlotCard>
        </section>

        <p
            v-if="$page.props.errors.scheme"
            role="alert"
            class="text-(--color-error)"
        >
            {{ $page.props.errors.scheme }}
        </p>
        <section
            v-if="!scheme.shared || scheme.completed"
            class="grid gap-3 rounded-2xl bg-(--color-surface) p-6"
            aria-labelledby="constructor-completion"
        >
            <h2 id="constructor-completion" class="text-h3">
                Состояние сборки
            </h2>
            <p v-if="confirming && !scheme.completed" class="text-small">
                Сборка станет завершённой, и её состав больше нельзя будет
                менять без возврата в черновик.
            </p>
            <p v-if="hasActiveOrders" class="text-small">
                Состав сборки нельзя изменить, пока по ней есть активные заказы.
            </p>
            <p v-else-if="scheme.published" class="text-small">
                Снимите схему с публикации, чтобы вернуть её в черновик.
            </p>
            <p
                v-if="$page.props.auth.canOrder"
                class="text-small text-(--color-second)"
            >
                Рост, вес и другие мерки указываются при оформлении заказа
                отдельно для каждого экзоскелета.
            </p>
            <div class="flex flex-wrap gap-3">
                <template v-if="scheme.completed">
                    <Button
                        v-if="$page.props.auth.canOrder"
                        :href="createOrder.url(scheme.id)"
                        >Заказать</Button
                    >
                    <Button
                        v-if="!hasActiveOrders && !scheme.published"
                        variant="secondary"
                        :disabled="completion.processing"
                        @click="completion.submit(reopen(scheme.id))"
                        >Вернуть в черновик</Button
                    >
                </template>
                <template v-else-if="confirming">
                    <Button
                        :disabled="completion.processing"
                        @click="
                            completion.submit(complete(scheme.id), {
                                onSuccess: () => (confirming = false),
                            })
                        "
                        >Подтвердить завершение</Button
                    >
                    <Button
                        variant="secondary"
                        :disabled="completion.processing"
                        @click="confirming = false"
                        >Отмена</Button
                    >
                </template>
                <Button v-else @click="confirming = true"
                    >Завершить сборку</Button
                >
            </div>
        </section>
        <section
            class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-(--color-surface) p-6"
        >
            <div>
                <strong class="text-p">Сборка сохраняется автоматически</strong>
                <p class="text-small">
                    Вы можете вернуться к ней в любое время.
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <Button :href="schemesUrl" variant="secondary">
                    {{ scheme.shared ? 'К списку схем' : 'К моим сборкам' }}
                </Button>
                <template v-if="canDeleteScheme">
                    <p
                        v-if="hasActiveOrders"
                        class="text-small self-center text-(--color-second)"
                    >
                        Удаление недоступно: по сборке есть активные заказы.
                    </p>
                    <Button
                        v-else
                        variant="ghost"
                        class="text-(--color-error)"
                        :disabled="deletion.processing"
                        @click="deleteScheme"
                    >
                        Удалить сборку
                    </Button>
                </template>
            </div>
        </section>
    </div>
</template>
