<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { show } from "@/routes/modules";
import { filterQuery, type FrameDetails, type PreviewFilters } from "./modules";

const props = defineProps<{
    frame: FrameDetails;
    moduleId: number;
    filters: PreviewFilters;
}>();

function selectSlot(slotId: number): void {
    if (slotId === props.frame.activeSlot) {
        return;
    }

    router.visit(
        show(props.moduleId, {
            query: filterQuery({ ...props.filters, active_slot: slotId }),
        }),
        {
            only: ["frame", "compatibleModules"],
            reset: ["compatibleModules"],
            preserveScroll: true,
            preserveState: true,
        },
    );
}
</script>

<template>
    <div class="grid gap-5 gap-4 p-6 sm:p-9" aria-labelledby="frame-title">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="grid gap-2">
                <p class="text-small font-semibold text-(--color-accent)">
                    Совместимость
                </p>
                <h2 id="frame-title" class="text-h3">Совместимые модули</h2>
            </div>
            <div class="grid gap-1">
                <p class="text-small text-(--color-second)">
                    Лимит сборки:
                    <strong class="text-small"
                        >{{ frame.weightLimit }} г</strong
                    >
                </p>
                <p
                    v-if="frame.maxPowerOutput !== null"
                    class="text-small text-(--color-second)"
                >
                    Выходная мощность:
                    <strong class="text-small"
                        >{{ frame.maxPowerOutput }} Вт</strong
                    >
                </p>
            </div>
        </div>

        <p v-if="frame.slots.length" class="text-small text-(--color-second)">
            Выберите крепление, чтобы посмотреть совместимые модули.
        </p>
        <ul v-if="frame.slots.length" class="grid gap-3">
            <li v-for="slot in frame.slots" :key="slot.id">
                <button
                    type="button"
                    :aria-pressed="slot.id === frame.activeSlot"
                    aria-controls="compatible-modules"
                    class="grid w-full grid-cols-[auto_minmax(0,1fr)] items-center gap-3 rounded-[1.2rem] border border-(--color-disabled) bg-(--color-base) p-5 text-left hover:border-(--color-accent) aria-pressed:border-(--color-accent) min-[700px]:grid-cols-[auto_minmax(0,1fr)_minmax(0,1fr)_auto]"
                    @click="selectSlot(slot.id)"
                >
                    <span
                        class="text-p grid size-11 place-items-center rounded-full bg-(--color-chip) text-(--color-accent)"
                        aria-hidden="true"
                        >{{ slot.id === frame.activeSlot ? "✓" : "+" }}</span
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
                </button>
            </li>
        </ul>
        <p v-else class="text-small text-(--color-second)">
            У экзоскелета пока нет креплений для аксессуаров.
        </p>
    </div>
</template>
