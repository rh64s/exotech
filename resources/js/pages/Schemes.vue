<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { frames } from '@/routes/catalog';
import { destroy, show } from '@/routes/schemes';
import { formatPrice } from '@/widgets/catalog/modules';

defineProps<{
    schemes: {
        id: number;
        name: string;
        frame_name: string;
        frame_price: string | number;
        installations_count: number;
    }[];
    limit: number;
}>();

function deleteScheme(id: number) {
    if (
        window.confirm(
            'Удалить эту сборку со всеми установленными аксессуарами?',
        )
    ) {
        router.delete(destroy.url(id));
    }
}
</script>

<template>
    <main class="schemes-page">
        <Head title="Мои схемы" />

        <header class="schemes-page__header">
            <div>
                <p class="schemes-page__eyebrow">Ваши проекты</p>
                <h1 class="schemes-page__title">Мои сборки</h1>
                <p class="schemes-page__description">
                    Продолжайте работу над сохранённой схемой или создайте
                    новую.
                </p>
            </div>
            <Link
                v-if="schemes.length < limit"
                :href="frames()"
                class="schemes-page__create"
            >
                <span aria-hidden="true">＋</span>
                Начать сборку
            </Link>
        </header>

        <p class="schemes-page__counter">
            Сохранено сборок:
            <strong>{{ schemes.length }} из {{ limit }}</strong>
        </p>

        <section
            v-if="schemes.length"
            class="schemes-grid"
            aria-label="Список сборок"
        >
            <article
                v-for="(scheme, index) in schemes"
                :key="scheme.id"
                class="scheme-card"
            >
                <div class="scheme-card__top">
                    <span class="scheme-card__number">
                        СБОРКА {{ String(index + 1).padStart(2, '0') }}
                    </span>
                    <button
                        type="button"
                        class="scheme-card__delete"
                        :aria-label="`Удалить сборку ${scheme.name}`"
                        @click="deleteScheme(scheme.id)"
                    >
                        Удалить
                    </button>
                </div>

                <div class="scheme-card__content">
                    <div class="scheme-card__icon" aria-hidden="true">EXO</div>
                    <div class="scheme-card__details">
                        <h2 class="scheme-card__title">{{ scheme.name }}</h2>
                        <p class="scheme-card__frame">
                            {{ scheme.frame_name }}
                        </p>
                    </div>
                </div>

                <dl class="scheme-card__summary">
                    <div>
                        <dt>Основа</dt>
                        <dd>{{ formatPrice(scheme.frame_price) }} ₽</dd>
                    </div>
                    <div>
                        <dt>Добавлено компонентов</dt>
                        <dd>{{ scheme.installations_count }}</dd>
                    </div>
                </dl>

                <Link :href="show(scheme.id)" class="scheme-card__continue">
                    Продолжить сборку
                    <span aria-hidden="true">→</span>
                </Link>
            </article>
        </section>

        <section v-else class="schemes-empty">
            <div class="schemes-empty__illustration" aria-hidden="true">
                <span>EXO</span>
                <i></i>
            </div>
            <p class="schemes-empty__step">Начните с основы</p>
            <h2 class="schemes-empty__title">Здесь появятся ваши сборки</h2>
            <p class="schemes-empty__description">
                Выберите подходящий каркас — затем добавьте совместимые модули и
                сохраните свою конфигурацию.
            </p>
            <Link
                v-if="limit > 0"
                :href="frames()"
                class="schemes-page__create schemes-empty__action"
            >
                Начать сборку
                <span aria-hidden="true">→</span>
            </Link>
            <p v-else class="schemes-empty__limit">
                Пока нельзя создать сборку. Обратитесь к администратору.
            </p>
        </section>

        <p v-if="schemes.length >= limit" class="schemes-page__limit-note">
            Достигнут лимит сохранённых сборок. Удалите ненужную, чтобы создать
            новую.
        </p>
    </main>
</template>

<style scoped>
.schemes-page {
    display: grid;
    width: var(--content-width);
    gap: 2.4rem;
    padding: 3.2rem 0 6.4rem;
}

.schemes-page__header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 2.4rem;
}

.schemes-page__eyebrow,
.scheme-card__number,
.schemes-empty__step {
    color: var(--color-accent);
    font-size: 1.2rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    line-height: 1.6rem;
    text-transform: uppercase;
}

.schemes-page__title {
    margin-top: 0.8rem;
    color: var(--color-primary);
    font-family: 'Manrope', 'Arial', sans-serif;
    font-size: clamp(3rem, 4vw, 4.4rem);
    font-weight: 600;
    line-height: 1.15;
}

.schemes-page__description {
    margin-top: 1.2rem;
    color: var(--color-second);
    font-size: 1.5rem;
    line-height: 1.6;
}

.schemes-page__create {
    display: inline-flex;
    min-height: 4.8rem;
    flex: none;
    align-items: center;
    justify-content: center;
    gap: 0.8rem;
    padding: 0 2rem;
    border: 0;
    border-radius: 1.2rem;
    background: var(--color-accent);
    color: var(--color-text-light);
    font-family: 'Manrope', 'Arial', sans-serif;
    font-size: 1.4rem;
    font-weight: 700;
    text-decoration: none;
    transition:
        background-color 0.2s ease,
        transform 0.2s ease;
}

.schemes-page__create:hover {
    transform: translateY(-1px);
    background: var(--color-hover);
}

.schemes-page__create:focus-visible,
.scheme-card__continue:focus-visible,
.scheme-card__delete:focus-visible {
    outline: 2px solid var(--color-accent);
    outline-offset: 3px;
}

.schemes-page__create > span {
    font-size: 2rem;
    line-height: 1;
}

.schemes-page__counter {
    color: var(--color-second);
    font-size: 1.3rem;
}

.schemes-page__counter strong {
    color: var(--color-primary);
}

.schemes-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.6rem;
}

.scheme-card {
    display: grid;
    gap: 2rem;
    padding: 2.4rem;
    border: 1px solid var(--color-disabled);
    border-radius: 1.8rem;
    background: var(--color-surface);
    transition:
        border-color 0.2s ease,
        box-shadow 0.2s ease,
        transform 0.2s ease;
}

.scheme-card:hover {
    transform: translateY(-2px);
    border-color: var(--color-stroke-soft);
    box-shadow: var(--shadow);
}

.scheme-card__top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.6rem;
}

.scheme-card__number {
    color: var(--color-second);
    font-size: 1.1rem;
}

.scheme-card__delete {
    padding: 0.4rem 0;
    border: 0;
    background: transparent;
    color: var(--color-second);
    font: inherit;
    font-size: 1.2rem;
    cursor: pointer;
}

.scheme-card__delete:hover {
    color: var(--color-error);
}

.scheme-card__content {
    display: flex;
    align-items: center;
    gap: 1.6rem;
}

.scheme-card__icon {
    display: grid;
    width: 6.4rem;
    height: 6.4rem;
    flex: none;
    place-items: center;
    border-radius: 1.4rem;
    background: var(--color-mid);
    color: var(--color-accent);
    font-family: 'Manrope', 'Arial', sans-serif;
    font-size: 1.4rem;
    font-weight: 800;
    letter-spacing: 0.08em;
}

.scheme-card__details {
    min-width: 0;
}

.scheme-card__title {
    overflow-wrap: anywhere;
    color: var(--color-primary);
    font-family: 'Manrope', 'Arial', sans-serif;
    font-size: 2rem;
    font-weight: 600;
    line-height: 1.3;
}

.scheme-card__frame {
    margin-top: 0.6rem;
    color: var(--color-second);
    font-size: 1.3rem;
    line-height: 1.5;
}

.scheme-card__summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.2rem;
    padding: 1.6rem 0;
    border-top: 1px solid var(--color-disabled);
    border-bottom: 1px solid var(--color-disabled);
}

.scheme-card__summary dt {
    color: var(--color-second);
    font-size: 1.2rem;
}

.scheme-card__summary dd {
    margin-top: 0.6rem;
    color: var(--color-primary);
    font-size: 1.5rem;
    font-weight: 700;
}

.scheme-card__continue {
    display: flex;
    min-height: 4.8rem;
    align-items: center;
    justify-content: space-between;
    gap: 1.2rem;
    padding: 0 1.6rem;
    border-radius: 1.1rem;
    background: var(--color-mid);
    color: var(--color-accent);
    font-size: 1.4rem;
    font-weight: 700;
    text-decoration: none;
    transition:
        background-color 0.2s ease,
        color 0.2s ease;
}

.scheme-card__continue:hover {
    background: var(--color-accent);
    color: var(--color-text-light);
}

.scheme-card__continue span {
    font-size: 2rem;
}

.schemes-empty {
    display: grid;
    justify-items: center;
    gap: 1.6rem;
    padding: clamp(3.2rem, 8vw, 7.2rem) 2.4rem;
    border: 1px solid var(--color-disabled);
    border-radius: 2.4rem;
    background:
        radial-gradient(ellipse at 50% 0%, var(--color-mid), transparent 65%),
        var(--color-surface);
    text-align: center;
}

.schemes-empty__illustration {
    display: grid;
    width: 9.6rem;
    height: 9.6rem;
    position: relative;
    place-items: center;
    border: 1px solid var(--color-disabled);
    border-radius: 2.4rem;
    background: var(--color-base);
    color: var(--color-accent);
    font-family: 'Manrope', 'Arial', sans-serif;
    font-size: 2rem;
    font-weight: 800;
}

.schemes-empty__illustration i {
    position: absolute;
    right: 1.2rem;
    bottom: 1.2rem;
    width: 1.2rem;
    height: 1.2rem;
    border: 3px solid var(--color-surface);
    border-radius: 50%;
    background: var(--color-accent);
}

.schemes-empty__title {
    color: var(--color-primary);
    font-family: 'Manrope', 'Arial', sans-serif;
    font-size: clamp(2.2rem, 3vw, 3rem);
    font-weight: 600;
    line-height: 1.25;
}

.schemes-empty__description {
    max-width: 52rem;
    color: var(--color-second);
    font-size: 1.5rem;
    line-height: 1.7;
}

.schemes-empty__action {
    margin-top: 0.8rem;
}

.schemes-empty__limit,
.schemes-page__limit-note {
    color: var(--color-second);
    font-size: 1.3rem;
    line-height: 1.6;
}

.schemes-page__limit-note {
    padding: 1.4rem 1.6rem;
    border-radius: 1rem;
    background: var(--color-mid);
}

@media (max-width: 760px) {
    .schemes-page {
        gap: 1.8rem;
        padding: 2.4rem 0 4.8rem;
    }

    .schemes-page__header {
        align-items: flex-start;
        flex-direction: column;
    }

    .schemes-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 420px) {
    .scheme-card {
        padding: 1.8rem;
    }

    .scheme-card__summary {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
