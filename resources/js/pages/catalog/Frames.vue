<script setup lang="ts">
import { Head, InfiniteScroll, Link } from '@inertiajs/vue3';
import { frames } from '@/routes/catalog';
import { index as schemes } from '@/routes/schemes';
import HeaderTitle from '@/widgets/HeaderTitle.vue';
import type { FrameSupportOption } from '@/widgets/catalog/modules';
import {
    CatalogFilters,
    FrameCard,
    type CatalogFilterState,
    type CatalogFrame,
    type CharacteristicFilterOption,
    type FilterOption,
} from '@/widgets/catalog';

defineProps<{
    items: { data: CatalogFrame[] };
    types: FilterOption[];
    support_types: FrameSupportOption[];
    characteristic_options: CharacteristicFilterOption[];
    price_bounds: { min: number | null; max: number | null };
    filters: CatalogFilterState;
}>();
</script>

<template>
    <div class="frames-page">
        <Head title="Каталог экзоскелетов" />
        <HeaderTitle
            title="Каталог экзоскелетов"
            description="Выберите экзоскелет и посмотрите, какие модули к нему подходят."
        />
        <p v-if="$page.props.errors.scheme_limit" role="alert">
            {{ $page.props.errors.scheme_limit }}
            <Link :href="schemes()" class="underline">Мои схемы</Link>
        </p>

        <div class="frames-page__layout">
            <CatalogFilters
                class="frames-page__filters"
                variant="frames"
                :action="frames.url()"
                :types="types"
                :support-types="support_types"
                :characteristics="characteristic_options"
                :price-bounds="price_bounds"
                :filters="filters"
                search-label="Поиск по названию экзоскелета"
            />
            <div class="frames-page__list">
                <InfiniteScroll data="items" preserve-url>
                    <div v-if="items.data.length" class="frames-page__list">
                        <FrameCard
                            v-for="frame in items.data"
                            :key="frame.id"
                            :frame="frame"
                        />
                    </div>
                    <p v-else>
                        {{
                            price_bounds.min === null
                                ? 'В каталоге пока нет экзоскелетов.'
                                : 'По заданным фильтрам экзоскелетов не найдено.'
                        }}
                    </p>
                </InfiniteScroll>
            </div>
        </div>
    </div>
</template>

<style scoped>
.frames-page,
.frames-page__list {
    display: flex;
    flex-direction: column;
    gap: 1.6rem;
}

.frames-page {
    width: 100%;
    gap: 2.4rem;
    padding-bottom: 4rem;
}

.frames-page__layout {
    display: flex;
    align-items: flex-start;
    gap: 3.2rem;
}

.frames-page__list {
    flex: 1;
    min-width: 0;
    width: 100%;
}

.frames-page__filters {
    flex: none;
    width: min(100%, 35rem);
}

@media (max-width: 980px) {
    .frames-page__layout {
        flex-direction: column;
    }

    .frames-page__filters {
        width: 100%;
    }
}
</style>
