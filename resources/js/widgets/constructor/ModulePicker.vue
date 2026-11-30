<script setup lang="ts">
import { InfiniteScroll, useForm } from '@inertiajs/vue3';
import { show } from '@/routes/modules';
import { install } from '@/routes/schemes';
import { Button } from '@/shared/ui';
import {
    formatPrice,
    type FilterQuery,
    type ProductDetails,
} from '@/widgets/catalog';

const props = defineProps<{
    items: ProductDetails[];
    schemeId: number;
    slotId: number;
    query: FilterQuery;
    remainingWeight: number;
    full: boolean;
    hasCompatibleModules: boolean;
}>();

const form = useForm({ frame_slot_id: props.slotId, module_id: 0 });

function addModule(moduleId: number) {
    form.module_id = moduleId;
    form.submit(install(props.schemeId, { query: props.query }), {
        errorBag: 'installation',
        only: ['slots', 'totalWeight', 'flash'],
        preserveScroll: true,
    });
}

function detailsUrl(moduleId: number) {
    return show.url(moduleId, {
        query: {
            ...props.query,
            scheme_id: props.schemeId,
            slot_id: props.slotId,
        },
    });
}
</script>

<template>
    <InfiniteScroll
        data="items"
        items-element=".module-options"
        only-next
        preserve-url
        class="grid gap-4"
    >
        <h4 class="text-p font-semibold">Совместимые модули</h4>
        <p
            v-if="form.errors.frame_slot_id"
            class="text-small text-(--color-error)"
            role="alert"
        >
            {{ form.errors.frame_slot_id }}
        </p>
        <ul class="module-options grid gap-3">
            <li
                v-for="item in items"
                :key="item.id"
                class="flex flex-wrap items-start justify-between gap-4 rounded-2xl bg-(--color-surface) p-4"
            >
                <div class="grid min-w-0 gap-2">
                    <strong class="text-p">{{ item.name }}</strong>
                    <p class="text-small text-(--color-second)">
                        {{ item.module_type.name }} · {{ item.weight_g }} г ·
                        {{ formatPrice(item.price) }} ₽
                    </p>
                    <p v-if="item.description" class="text-small">
                        {{ item.description }}
                    </p>
                    <p
                        v-for="characteristic in item.characteristics.slice(
                            0,
                            2,
                        )"
                        :key="characteristic.id"
                        class="text-small"
                    >
                        {{ characteristic.name }}: {{ characteristic.value }}
                        {{ characteristic.unit }}
                    </p>
                    <p
                        v-if="item.weight_g > remainingWeight"
                        class="text-small text-(--color-error)"
                    >
                        Превышается вес
                    </p>
                    <p
                        v-if="
                            form.module_id === item.id && form.errors.module_id
                        "
                        class="text-small text-(--color-error)"
                        role="alert"
                    >
                        {{ form.errors.module_id }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <Button
                        :href="detailsUrl(item.id)"
                        variant="secondary"
                        preserve-scroll
                        >Подробнее</Button
                    >
                    <Button
                        :disabled="
                            form.processing ||
                            full ||
                            item.weight_g > remainingWeight
                        "
                        @click="addModule(item.id)"
                    >
                        {{
                            form.processing && form.module_id === item.id
                                ? 'Добавляем…'
                                : 'Добавить'
                        }}
                    </Button>
                </div>
            </li>
        </ul>
        <p v-if="!items.length" class="text-small text-(--color-second)">
            {{
                hasCompatibleModules
                    ? 'Ничего не найдено по текущим фильтрам.'
                    : 'Для этого крепления пока нет совместимых модулей.'
            }}
        </p>
    </InfiniteScroll>
</template>
