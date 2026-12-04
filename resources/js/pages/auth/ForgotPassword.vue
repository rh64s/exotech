<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { login } from '@/routes';
import { email as sendResetLink } from '@/routes/password';
import { Button, FormField } from '@/shared/ui';
import PasswordRecoveryCard from '@/widgets/PasswordRecoveryCard.vue';

const form = useForm({ email: '' });

function submit(): void {
    form.post(sendResetLink.url());
}
</script>

<template>
    <PasswordRecoveryCard
        title="Восстановление пароля"
        description="Укажите почту аккаунта, чтобы получить ссылку для сброса пароля."
    >
        <p v-if="$page.props.flash?.success" role="status">
            {{ $page.props.flash.success }}
        </p>

        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <FormField
                id="email"
                v-model="form.email"
                label="Почта"
                type="email"
                autocomplete="email"
                :error="form.errors.email"
                required
                autofocus
            />

            <Button type="submit" :disabled="form.processing">
                {{ form.processing ? 'Отправляем…' : 'Отправить ссылку' }}
            </Button>
        </form>

        <Link
            :href="login.url()"
            class="text-(--color-accent) underline hover:text-(--color-hover)"
        >
            Вернуться ко входу
        </Link>
    </PasswordRecoveryCard>
</template>
