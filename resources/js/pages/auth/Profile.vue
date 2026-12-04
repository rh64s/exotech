<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useTemplateRef } from 'vue';

import { update as updateProfile } from '@/actions/App/Http/Controllers/ProfileController';
import { updateAvatar } from '@/actions/App/Http/Controllers/ProfileController';
import { edit as editPassword } from '@/actions/App/Http/Controllers/ProfilePasswordController';
import { Button, FormField } from '@/shared/ui';
import HeaderTitle from '@/widgets/HeaderTitle.vue';

type Profile = {
    name: string;
    surname: string;
    patronymic: string | null;
    phone: string | null;
    email: string;
    avatar_url: string | null;
};

const props = defineProps<{ user: Profile }>();

const profileForm = useForm({
    surname: props.user.surname,
    name: props.user.name,
    patronymic: props.user.patronymic ?? '',
    phone: props.user.phone ?? '',
    email: props.user.email,
});

const avatarForm = useForm<{ avatar: File | null }>({ avatar: null });
const avatarInput = useTemplateRef<HTMLInputElement>('avatarInput');

function saveProfile(): void {
    profileForm
        .transform((data) => ({
            ...data,
            phone: data.phone.replace(/\D/g, ''),
            patronymic: data.patronymic || null,
        }))
        .put(updateProfile.url());
}

function saveAvatar(): void {
    avatarForm.post(updateAvatar.url(), {
        forceFormData: true,
        onSuccess: () => {
            avatarForm.reset();

            if (avatarInput.value) {
                avatarInput.value.value = '';
            }
        },
    });
}
</script>

<template>
    <Head title="Профиль" />
    <main class="profile-page">
        <HeaderTitle
            title="Профиль"
            description="Публичные данные аккаунта и фотография профиля."
        />

        <section class="profile-card">
            <h2>Аватар</h2>
            <div class="avatar-section">
                <img
                    v-if="user.avatar_url"
                    :src="user.avatar_url"
                    alt="Аватар пользователя"
                    class="avatar-preview"
                />
                <div v-else class="avatar-preview avatar-placeholder">
                    {{ user.name.slice(0, 1) }}
                </div>
                <form
                    class="profile-form avatar-form"
                    @submit.prevent="saveAvatar"
                >
                    <p id="avatar-hint" class="text-small avatar-hint">
                        Изображение PNG или JPEG, до 2 МБ, не более 500 × 500 px
                    </p>
                    <input
                        ref="avatarInput"
                        type="file"
                        accept="image/png,image/jpeg"
                        hidden
                        @change="
                            avatarForm.avatar =
                                ($event.target as HTMLInputElement)
                                    .files?.[0] ?? null
                        "
                    />
                    <Button
                        type="button"
                        aria-describedby="avatar-hint"
                        :disabled="avatarForm.processing"
                        @click="avatarInput?.click()"
                    >
                        Выбрать аватар
                    </Button>
                    <p
                        v-if="avatarForm.avatar"
                        class="text-small wrap-anywhere"
                    >
                        {{ avatarForm.avatar.name }}
                    </p>
                    <p v-if="avatarForm.errors.avatar" class="field-error">
                        {{ avatarForm.errors.avatar }}
                    </p>
                    <Button
                        type="submit"
                        :disabled="avatarForm.processing || !avatarForm.avatar"
                    >
                        {{
                            avatarForm.processing
                                ? 'Загружаем…'
                                : 'Сохранить аватар'
                        }}
                    </Button>
                </form>
            </div>
        </section>

        <section class="profile-card">
            <div class="section-heading">
                <div>
                    <h2>Личные данные</h2>
                    <p>Эти данные видны в вашем профиле.</p>
                </div>
                <Button :href="editPassword.url()">
                    Изменить пароль
                </Button>
            </div>

            <form class="profile-form" @submit.prevent="saveProfile">
                <div class="profile-row">
                    <FormField
                        id="surname"
                        v-model="profileForm.surname"
                        label="Фамилия"
                        autocomplete="family-name"
                        :error="profileForm.errors.surname"
                        required
                    />
                    <FormField
                        id="name"
                        v-model="profileForm.name"
                        label="Имя"
                        autocomplete="given-name"
                        :error="profileForm.errors.name"
                        required
                    />
                </div>
                <FormField
                    id="patronymic"
                    v-model="profileForm.patronymic"
                    label="Отчество"
                    autocomplete="additional-name"
                    :error="profileForm.errors.patronymic"
                />
                <FormField
                    id="phone"
                    v-model="profileForm.phone"
                    label="Телефон"
                    type="tel"
                    mask="+7 (###) ###-##-##"
                    autocomplete="tel"
                    :error="profileForm.errors.phone"
                    required
                />
                <FormField
                    id="email"
                    v-model="profileForm.email"
                    label="Email"
                    type="email"
                    autocomplete="email"
                    :error="profileForm.errors.email"
                    required
                />
                <Button type="submit" :disabled="profileForm.processing">
                    {{
                        profileForm.processing
                            ? 'Сохраняем…'
                            : 'Сохранить данные'
                    }}
                </Button>
            </form>
        </section>
    </main>
</template>

<style scoped>
.profile-page {
    display: flex;
    flex-direction: column;
    gap: 28px;
    padding: 32px 0 56px;
}

.profile-card {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 28px;
    border: 1px solid var(--color-mid);
    border-radius: 20px;
    background: var(--gradient-primary);
    box-shadow: var(--shadow);
}

.profile-card h2 {
    color: var(--color-primary);
    font-size: 2.4rem;
    font-weight: 600;
}

.section-heading,
.avatar-section {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
}

.section-heading p,
.avatar-hint {
    color: var(--color-second);
}

.profile-form {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.profile-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.avatar-section {
    justify-content: flex-start;
}

.avatar-preview {
    width: 112px;
    height: 112px;
    flex: 0 0 112px;
    border-radius: 50%;
    object-fit: cover;
}

.avatar-placeholder {
    display: grid;
    place-items: center;
    background: var(--color-mid);
    color: var(--color-primary);
    font-size: 4rem;
}

.avatar-form {
    align-items: flex-start;
    min-width: 0;
    max-width: 100%;
}

.profile-link {
    color: var(--color-accent);
    text-decoration: underline;
}

.field-error {
    color: var(--color-error);
}

@media (max-width: 640px) {
    .profile-card {
        padding: 20px;
    }

    .profile-row {
        grid-template-columns: 1fr;
    }

    .section-heading,
    .avatar-section {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
