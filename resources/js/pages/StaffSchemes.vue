<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import { frames } from '@/routes/catalog';
import { index } from '@/routes/staff/schemes';
import { Button, FormField } from '@/shared/ui';
import SortField from '@/shared/ui/SortField.vue';
import SchemeCard, {
    type SavedScheme,
} from '@/widgets/constructor/SchemeCard.vue';

type PublicationStatus = 'published' | 'unpublished';

const props = defineProps<{
    schemes: {
        data: (SavedScheme & { published: boolean })[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: { search: string; status: PublicationStatus | null };
    panelUrl: string;
}>();

const form = useForm({
    search: props.filters.search,
    status: props.filters.status ?? '',
});
const statusOptions = [
    { value: '', label: 'Все схемы' },
    { value: 'published', label: 'Опубликованные' },
    { value: 'unpublished', label: 'Не опубликованные' },
];

watch(
    () => props.filters,
    ({ search, status }) => {
        form.search = search;
        form.status = status ?? '';
    },
);

function filterSchemes() {
    form.submit(index(), { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <div class="grid w-full gap-10 pb-16">
        <Head title="Готовые сборки экзоскелетов" />
        <header class="island island-gradient-light island-banner">
            <div class="grid gap-3">
                <p class="text-small font-semibold text-(--color-accent)">
                    Рабочий раздел
                </p>
                <h1 class="text-h2">Схемы</h1>
                <p class="text-p text-(--color-second)">
                    Создавайте служебные сборки и публикуйте их в общем
                    каталоге.
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <Button :href="frames.url()">Создать схему</Button>
                <Button :href="panelUrl" external variant="secondary">
                    Сборки в админ-панели
                </Button>
            </div>
        </header>

        <form @submit.prevent="filterSchemes">
            <fieldset
                :disabled="form.processing"
                class="flex flex-wrap items-end gap-3"
            >
                <div class="w-full sm:w-68">
                    <FormField
                        id="shared-scheme-search"
                        v-model="form.search"
                        label="Поиск по названию"
                        type="search"
                        :maxlength="100"
                        :error="form.errors.search"
                    />
                </div>
                <SortField
                    id="shared-scheme-status"
                    v-model="form.status"
                    label="Публикация"
                    :options="statusOptions"
                    :error="form.errors.status"
                />
                <Button type="submit" variant="secondary">Применить</Button>
            </fieldset>
        </form>

        <section
            v-if="schemes.data.length"
            class="grid gap-6 md:grid-cols-2"
            aria-label="Список служебных схем"
        >
            <SchemeCard
                v-for="scheme in schemes.data"
                :key="scheme.id"
                :scheme="scheme"
            >
                <template #label>
                    {{ scheme.published ? 'Опубликована' : 'Не опубликована' }}
                </template>
            </SchemeCard>
        </section>
        <p v-else class="island p-6 text-(--color-second)">
            {{
                filters.search || filters.status
                    ? 'По этим условиям схем не найдено.'
                    : 'Служебных схем пока нет. Выберите экзоскелет, чтобы создать первую.'
            }}
        </p>

        <nav
            v-if="schemes.prev_page_url || schemes.next_page_url"
            class="flex flex-wrap gap-3"
            aria-label="Страницы схем"
        >
            <Button
                v-if="schemes.prev_page_url"
                :href="schemes.prev_page_url"
                variant="secondary"
            >
                Назад
            </Button>
            <Button
                v-if="schemes.next_page_url"
                :href="schemes.next_page_url"
                variant="secondary"
            >
                Далее
            </Button>
        </nav>
    </div>
</template>
