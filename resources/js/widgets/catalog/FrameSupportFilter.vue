<script setup lang="ts">
import type { FrameSupportOption } from './modules';

defineProps<{ id: string; options: FrameSupportOption[]; error?: string }>();

const value = defineModel<string>({ required: true });
</script>

<template>
    <div class="grid min-w-0 gap-2">
        <label :for="id" class="text-p font-semibold">Тип поддержки</label>
        <select
            :id="id"
            v-model="value"
            class="text-p w-full min-w-0 rounded-xl border border-(--color-mid) bg-(--color-base) p-3"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? `${id}-error` : undefined"
        >
            <option value="">Все типы</option>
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
