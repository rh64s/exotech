<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { remove } from '@/routes/schemes';
import type { FilterQuery } from '@/widgets/catalog';
import ModuleImage from '@/widgets/catalog/ModuleImage.vue';

export type ConstructorSlot = {
    id: number;
    zone: string;
    interface: string;
    quantity: number;
    installed: { id: number; name: string; image_url: string | null }[];
};

defineProps<{
    slot: ConstructorSlot;
    schemeId: number;
    query: FilterQuery;
    readOnly?: boolean;
}>();
</script>

<template>
    <article
        class="grid scroll-mt-24 gap-5 rounded-3xl border border-(--color-mid) p-6 sm:p-8"
    >
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-small text-(--color-second)">
                    {{ slot.interface }}
                </p>
                <h3 class="text-h3">{{ slot.zone }}</h3>
            </div>
            <p class="text-small rounded-full bg-(--color-chip) px-4 py-2">
                {{ slot.installed.length }} из {{ slot.quantity }} мест
            </p>
        </header>

        <ul v-if="slot.installed.length" class="grid gap-2">
            <li
                v-for="item in slot.installed"
                :key="item.id"
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-(--color-surface) px-4 py-2"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <ModuleImage
                        :src="item.image_url"
                        alt=""
                        class="size-16 shrink-0"
                    />
                    <span class="text-p min-w-0 wrap-anywhere">{{
                        item.name
                    }}</span>
                </div>
                <Link
                    v-if="!readOnly"
                    :href="remove([schemeId, item.id], { query })"
                    as="button"
                    preserve-scroll
                    :only="['slots', 'totalWeight', 'totalPrice', 'flash']"
                    class="btn btn-ghost low-padding"
                >
                    Убрать
                </Link>
            </li>
        </ul>
        <p v-else class="text-small text-(--color-second)">
            На этом креплении пока нет модулей.
        </p>

        <slot />
    </article>
</template>
