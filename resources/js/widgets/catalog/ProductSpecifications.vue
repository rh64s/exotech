<script setup lang="ts">
import type { ModuleCharacteristic } from './modules';

defineProps<{ items: ModuleCharacteristic[] }>();
</script>

<template>
    <section
        class="grid gap-4 rounded-[1.8rem] border border-(--color-disabled) bg-(--color-surface) p-6 min-[900px]:w-1/2 sm:p-9"
        aria-labelledby="specifications-title"
    >
        <div class="grid gap-2">
            <p class="text-small font-semibold text-(--color-accent)">
                Параметры
            </p>
            <h2 id="specifications-title" class="text-h3">Характеристики</h2>
        </div>
        <dl class="divide-y divide-(--color-disabled)">
            <div
                v-for="item in items"
                :key="item.id"
                class="flex justify-between gap-4 py-4"
            >
                <dt class="text-small wrap-anywhere text-(--color-second)">
                    {{ item.name }}
                </dt>
                <dd class="text-small text-right font-semibold wrap-anywhere">
                    {{ item.value }}{{ item.unit ? ` ${item.unit}` : '' }}
                </dd>
            </div>
        </dl>
    </section>
</template>
