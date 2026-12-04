<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import { frames } from '@/routes/catalog';
import { destroy, index } from '@/routes/schemes';
import { Button } from '@/shared/ui';
import SortField from '@/shared/ui/SortField.vue';
import SchemeCard, {
    type SavedScheme,
} from '@/widgets/constructor/SchemeCard.vue';

const props = defineProps<{
    schemes: SavedScheme[];
    limit: number;
    sort: string;
}>();

const form = useForm({ sort: props.sort });
const sortOptions = [
    { value: 'newest', label: 'Сначала новые' },
    { value: 'oldest', label: 'Сначала старые' },
    { value: 'name', label: 'По названию' },
];

watch(
    () => props.sort,
    (sort) => {
        form.sort = sort;
    },
);

function sortSchemes() {
    form.get(index.url(), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}

function deleteScheme(id: number): void {
    if (
        window.confirm(
            'Удалить эту сборку со всеми установленными аксессуарами?',
        )
    ) {
        router.delete(destroy.url(id, { query: { sort: props.sort } }));
    }
}
</script>

<template>
    <div class="grid w-full gap-10 pb-16">
        <Head title="Мои схемы" />

        <header class="island island-gradient-light island-banner">
            <div class="grid gap-3">
                <p class="text-small font-semibold text-(--color-accent)">
                    Ваши проекты
                </p>
                <h1 class="text-h2">Мои сборки</h1>
                <p class="text-p text-(--color-second)">
                    Продолжайте работу над сохранённой схемой или создайте
                    новую.
                </p>
            </div>
            <Button v-if="schemes.length < limit" :href="frames.url()">
                <span class="text-p" aria-hidden="true">＋</span> Начать сборку
            </Button>
        </header>

        <p
            v-if="$page.props.errors.scheme"
            class="text-(--color-error)"
            role="alert"
        >
            {{ $page.props.errors.scheme }}
        </p>

        <p class="text-small text-(--color-second)">
            Сохранено сборок:
            <strong class="text-small text-(--color-primary)"
                >{{ schemes.length }} из {{ limit }}</strong
            >
        </p>
        <form
            v-if="schemes.length"
            class="justify-self-start"
            @submit.prevent="sortSchemes"
        >
            <fieldset
                :disabled="form.processing"
                class="flex flex-wrap items-end gap-3"
            >
                <SortField
                    id="saved-scheme-sort"
                    v-model="form.sort"
                    :options="sortOptions"
                    :error="form.errors.sort"
                />
                <Button type="submit" variant="secondary">Применить</Button>
            </fieldset>
        </form>

        <section
            v-if="schemes.length"
            class="grid gap-6 md:grid-cols-2"
            aria-label="Список сборок"
        >
            <SchemeCard
                v-for="(scheme, index) in schemes"
                :key="scheme.id"
                :scheme="scheme"
                :number="index + 1"
                can-delete
                @remove="deleteScheme(scheme.id)"
            />
        </section>

        <section
            v-else
            class="schemes-empty grid justify-items-center gap-6 rounded-3xl border border-(--color-disabled) px-6 py-[clamp(3.2rem,8vw,7.2rem)] text-center"
        >
            <div
                class="relative grid size-36 place-items-center rounded-3xl border border-(--color-disabled) bg-(--color-base) text-[2rem] font-extrabold text-(--color-accent)"
                aria-hidden="true"
            >
                EXO
                <span
                    class="absolute right-4 bottom-4 size-4 rounded-full bg-(--color-accent)"
                />
            </div>
            <p class="text-small font-semibold text-(--color-accent)">
                Начните с основы
            </p>
            <h2 class="text-h3">Здесь появятся ваши сборки</h2>
            <p class="text-p max-w-[52rem] text-(--color-second)">
                Выберите подходящий экзоскелет — затем добавьте совместимые
                модули и сохраните свою конфигурацию.
            </p>
            <Button v-if="limit > 0" :href="frames.url()">
                Начать сборку <span class="text-p" aria-hidden="true">→</span>
            </Button>
            <p v-else class="text-small text-(--color-second)">
                Пока нельзя создать сборку. Обратитесь к администратору.
            </p>
        </section>

        <p
            v-if="schemes.length && schemes.length >= limit"
            class="text-small rounded-xl bg-(--color-mid) p-5 text-(--color-second)"
        >
            Достигнут лимит сохранённых сборок. Удалите ненужную, чтобы создать
            новую.
        </p>
    </div>
</template>

<style scoped>
.schemes-empty {
    background:
        radial-gradient(ellipse at 50% 0%, var(--color-mid), transparent 65%),
        var(--color-surface);
}
</style>
