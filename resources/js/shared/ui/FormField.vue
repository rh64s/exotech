<script setup lang="ts" generic="T extends string | number = string">
import { computed } from 'vue';
import { vMaska } from 'maska/vue';

const model = defineModel<T>();

const props = withDefaults(
    defineProps<{
        /** Подпись поля. */
        label: string;
        /** Уникальный id поля (нужен для label и ошибок). */
        id: string;
        type?: string;
        inputmode?: 'decimal' | 'numeric';
        maxlength?: number;
        min?: number;
        max?: number;
        step?: number;
        /** маска на текст */
        mask?: string;
        /** Текст ошибки валидации. */
        error?: string;
        autocomplete?: string;
        placeholder?: string;
        required?: boolean;
        autofocus?: boolean;
    }>(),
    {
        type: 'text',
        required: false,
        autofocus: false,
    },
);

const errorId = computed(() => `${props.id}-error`);
</script>

<template>
    <div class="form-field">
        <label :for="id" class="form-field__label text-p">
            {{ label }}
            <span v-if="required" class="form-field__required">*</span>
        </label>
        <input
            :id="id"
            v-model="model"
            v-maska="mask"
            :type="type"
            :inputmode="inputmode"
            :maxlength="maxlength"
            :min="min"
            :max="max"
            :step="step"
            :autocomplete="autocomplete"
            :placeholder="placeholder"
            :required="required"
            :autofocus="autofocus"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? errorId : undefined"
            class="form-field__input text-p"
            :class="{ 'form-field__input_error': error }"
        />
        <p
            v-if="error"
            :id="errorId"
            class="form-field__error text-small"
            role="alert"
        >
            {{ error }}
        </p>
    </div>
</template>

<style scoped>
.form-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
    width: 100%;
}

.form-field__label {
    font-weight: 600;
    color: var(--color-primary);
}

.form-field__required {
    color: var(--color-error);
}

.form-field__input {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid var(--color-mid);
    border-radius: 12px;
    background-color: var(--color-base);
    color: var(--color-primary);
    outline: none;
    transition:
        border-color 0.2s ease,
        box-shadow 0.2s ease;
}

.form-field__input::placeholder {
    color: var(--color-second);
    opacity: 0.8;
}

.form-field__input:focus {
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px rgb(44 83 100 / 20%);
}

.form-field__input_error {
    border-color: var(--color-error);
}

.form-field__error {
    color: var(--color-error);
}
</style>
