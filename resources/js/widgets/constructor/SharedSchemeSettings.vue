<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { show } from '@/routes/catalog/builds';
import { publish, unpublish, update } from '@/routes/staff/schemes';
import { Button, FormField } from '@/shared/ui';

const props = defineProps<{
    scheme: {
        id: number;
        name: string;
        description: string;
        published: boolean;
    };
}>();

const details = useForm({
    name: props.scheme.name,
    description: props.scheme.description,
});
const publication = useForm({});

function saveDetails() {
    details.submit(update(props.scheme.id), {
        preserveScroll: true,
        onSuccess: () =>
            details
                .defaults({
                    name: props.scheme.name,
                    description: props.scheme.description,
                })
                .reset(),
    });
}

function changePublication() {
    const action = props.scheme.published ? unpublish : publish;
    publication.submit(action(props.scheme.id), { preserveScroll: true });
}
</script>

<template>
    <section
        class="grid gap-5 rounded-2xl bg-(--color-surface) p-6"
        aria-labelledby="scheme-settings-title"
    >
        <h2 id="scheme-settings-title" class="text-h3">Настройки схемы</h2>
        <form @submit.prevent="saveDetails">
            <fieldset :disabled="details.processing" class="grid gap-4">
                <FormField
                    id="shared-scheme-name"
                    v-model="details.name"
                    label="Название"
                    :maxlength="255"
                    :error="details.errors.name"
                    required
                />
                <div class="grid gap-2">
                    <label
                        for="shared-scheme-description"
                        class="text-p font-semibold"
                        >Описание</label
                    >
                    <textarea
                        id="shared-scheme-description"
                        v-model="details.description"
                        class="text-p rounded-xl border border-(--color-mid) bg-(--color-base) px-4 py-3"
                        :aria-invalid="
                            details.errors.description ? 'true' : undefined
                        "
                        :aria-describedby="
                            details.errors.description
                                ? 'shared-scheme-description-error'
                                : undefined
                        "
                        rows="3"
                        maxlength="5000"
                    ></textarea>
                    <p
                        v-if="details.errors.description"
                        id="shared-scheme-description-error"
                        class="text-small text-(--color-error)"
                        role="alert"
                    >
                        {{ details.errors.description }}
                    </p>
                </div>
                <Button
                    type="submit"
                    variant="secondary"
                    class="justify-self-start"
                    :disabled="!details.isDirty || publication.processing"
                >
                    Сохранить название и описание
                </Button>
            </fieldset>
        </form>
        <p class="text-small text-(--color-second)">
            {{
                scheme.published
                    ? 'Схема видна в общем каталоге.'
                    : 'Публикация завершает сборку и делает её доступной в общем каталоге.'
            }}
        </p>
        <div class="flex flex-wrap gap-3">
            <Button
                :variant="scheme.published ? 'secondary' : 'primary'"
                :disabled="
                    publication.processing ||
                    details.processing ||
                    (!scheme.published && details.isDirty)
                "
                @click="changePublication"
            >
                {{ scheme.published ? 'Снять с публикации' : 'Опубликовать' }}
            </Button>
            <Button
                v-if="scheme.published"
                :href="show.url(scheme.id)"
                variant="ghost"
            >
                Открыть в каталоге
            </Button>
        </div>
    </section>
</template>
