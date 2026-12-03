<script setup lang="ts">
defineProps<{
    id: string;
    options: ReadonlyArray<{ value: string; label: string }>;
    error?: string;
}>();

const value = defineModel<string>({ required: true });
</script>

<template>
    <div class="grid gap-2">
        <label :for="id" class="text-p font-semibold">Сортировка</label>
        <select
            :id="id"
            v-model="value"
            class="text-p rounded-xl border border-(--color-mid) bg-(--color-base) p-3"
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
