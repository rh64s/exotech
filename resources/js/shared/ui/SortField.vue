<script setup lang="ts">
withDefaults(
    defineProps<{
        id: string;
        label?: string;
        options: ReadonlyArray<{ value: string; label: string }>;
        error?: string;
    }>(),
    { label: 'Сортировка' },
);

const value = defineModel<string>({ required: true });
</script>

<template>
    <div class="grid gap-2">
        <label :for="id" class="text-p font-semibold">{{ label }}</label>
        <select
            :id="id"
            v-model="value"
            class="select-field text-p rounded-xl border border-(--color-mid) bg-(--color-base)"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? `${id}-error` : undefined"
        >
            <option
                v-for="option in options"
                :key="option.value"
                :value="option.value"
            >
                {{ option.label }}
            </option>
        </select>
        <p
            v-if="error"
            :id="`${id}-error`"
            class="text-small text-(--color-error)"
            role="alert"
        >
            {{ error }}
        </p>
    </div>
</template>

<style scoped>
.select-field {
    padding: 13px 16px; /* 13 потому что если ставить 12 оно ниже чем FormField */
    border-radius: 12px;
}
.select-field > option {
    font-size: var(--text-p);
}
.select-field > option:active {
    background: var(--color-accent);
}
</style>
