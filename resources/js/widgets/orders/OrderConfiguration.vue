<script setup lang="ts">
export type OrderConfiguration = {
    frame: { id: number; name: string };
    parts: {
        slot_id: number;
        module_id: number;
        name: string;
        zone: string;
        interface: string;
        quantity: number;
    }[];
};

defineProps<{ configuration: OrderConfiguration }>();
</script>

<template>
    <section class="grid gap-3 rounded-2xl bg-(--color-surface) p-6">
        <h2 class="text-h3">Комплектация одной сборки</h2>
        <p>
            Каркас: <strong>{{ configuration.frame.name }}</strong>
        </p>
        <ul v-if="configuration.parts.length" class="grid gap-2">
            <li
                v-for="part in configuration.parts"
                :key="`${part.slot_id}:${part.module_id}`"
                class="text-small rounded-xl bg-(--color-base) p-3"
            >
                {{ part.name }} × {{ part.quantity }} — {{ part.zone }},
                {{ part.interface }}
            </li>
        </ul>
        <p v-else class="text-small text-(--color-second)">
            Без дополнительных модулей.
        </p>
    </section>
</template>
