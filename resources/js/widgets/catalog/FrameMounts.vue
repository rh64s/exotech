<script setup lang="ts">
import type { FrameDetails } from './modules';

defineProps<{ frame: FrameDetails }>();
</script>

<template>
    <section
        class="grid gap-5 rounded-[1.8rem] border border-(--color-disabled) bg-(--color-surface) p-6 sm:p-9"
        aria-labelledby="frame-title"
    >
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div class="grid gap-2">
                <p class="text-small font-semibold text-(--color-accent)">
                    Совместимость
                </p>
                <h2 id="frame-title" class="text-h3">Крепления каркаса</h2>
            </div>
            <p class="text-small text-(--color-second)">
                Лимит сборки:
                <strong class="text-small">{{ frame.weightLimit }} г</strong>
            </p>
        </header>

        <ul v-if="frame.slots.length" class="grid gap-3">
            <li
                v-for="slot in frame.slots"
                :key="slot.id"
                class="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-3 rounded-[1.2rem] border border-(--color-disabled) bg-(--color-base) p-5 min-[700px]:grid-cols-[auto_minmax(0,1fr)_minmax(0,1fr)_auto]"
            >
                <span
                    class="text-p grid size-11 place-items-center rounded-full bg-(--color-chip) text-(--color-accent)"
                    aria-hidden="true"
                    >+</span
                >
                <strong class="text-small wrap-anywhere">{{
                    slot.zone
                }}</strong>
                <span
                    class="text-small wrap-anywhere text-(--color-second) max-[699px]:col-start-2"
                    >{{ slot.interface }}</span
                >
                <span
                    class="text-small text-(--color-second) max-[699px]:col-start-2"
                    >Мест: {{ slot.quantity }}</span
                >
            </li>
        </ul>
        <p v-else class="text-small text-(--color-second)">
            У каркаса пока нет креплений для аксессуаров.
        </p>
    </section>
</template>
