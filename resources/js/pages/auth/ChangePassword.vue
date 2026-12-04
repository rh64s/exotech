<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

import { update } from '@/actions/App/Http/Controllers/ProfilePasswordController';
import { index as showProfile } from '@/actions/App/Http/Controllers/ProfileController';
import { Button, FormField } from '@/shared/ui';
import HeaderTitle from '@/widgets/HeaderTitle.vue';

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.put(update.url(), {
        onFinish: () => form.reset(),
    });
}
</script>

<template>
    <Head title="Изменение пароля" />
    <main class="password-page">
        <HeaderTitle
            title="Изменение пароля"
            description="Для защиты аккаунта сначала подтвердите текущий пароль."
        />
        <section class="password-card">
            <form class="password-form" @submit.prevent="submit">
                <FormField
                    id="current_password"
                    v-model="form.current_password"
                    label="Текущий пароль"
                    type="password"
                    autocomplete="current-password"
                    :error="form.errors.current_password"
                    required
                />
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
                <div class="password-actions">
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Сохраняем…' : 'Изменить пароль' }}
                    </Button>
                    <Link :href="showProfile.url()" class="profile-link text-p"
                        >Вернуться в профиль</Link
                    >
                </div>
            </form>
        </section>
    </main>
</template>

<style scoped>
.password-page {
    display: flex;
    flex-direction: column;
    gap: 28px;
    max-width: 760px;
    padding: 32px 0 56px;
}

.password-card {
    padding: 28px;
    border: 1px solid var(--color-mid);
    border-radius: 20px;
    background: var(--gradient-primary);
    box-shadow: var(--shadow);
}

.password-form,
.password-actions {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 18px;
}

.profile-link {
    color: var(--color-accent);
    text-decoration: underline;
}
</style>
