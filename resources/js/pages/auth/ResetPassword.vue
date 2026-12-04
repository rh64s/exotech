<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { request as requestPasswordReset, update } from '@/routes/password';
import { Button, FormField } from '@/shared/ui';
import PasswordRecoveryCard from '@/widgets/PasswordRecoveryCard.vue';

const props = defineProps<{
    token: string;
    email: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post(update.url(), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <PasswordRecoveryCard
        title="Новый пароль"
        description="Введите и подтвердите новый пароль для аккаунта."
    >
        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <FormField
                id="password"
                v-model="form.password"
                label="Новый пароль"
                type="password"
                autocomplete="new-password"
                :error="form.errors.password"
                required
            />

            <FormField
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Повторите новый пароль"
                type="password"
                autocomplete="new-password"
                required
            />

            <p
                v-if="form.errors.token"
                class="text-(--color-error)"
                role="alert"
            >
                {{ form.errors.token }}
            </p>

            <Button type="submit" :disabled="form.processing">
                {{ form.processing ? 'Сохраняем…' : 'Сохранить пароль' }}
            </Button>
        </form>

        <Link
            :href="requestPasswordReset.url()"
            class="text-(--color-accent) underline hover:text-(--color-hover)"
        >
            Запросить новую ссылку
        </Link>
    </PasswordRecoveryCard>
</template>
