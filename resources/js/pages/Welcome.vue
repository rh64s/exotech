<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { frames } from '@/routes/catalog';
import { index as builds, show as showBuild } from '@/routes/catalog/builds';
import { index as chats } from '@/routes/chats';
import Button from '@/shared/ui/Button.vue';
import { ReadyBuildCard, SupportTypeCard } from '@/widgets/welcome';
import Arrow from '@/assets/svg/Arrow.vue';
import type { CatalogBuild } from '@/widgets/catalog/builds';

defineProps<{ featuredBuilds: CatalogBuild[] }>();
type Task = {
    index: string;
    title: string;
    description: string;
};

type SupportType = {
    index: string;
    label: string;
    title: string;
    subtitle: string;
    description: string;
    note: string;
    featured?: boolean;
};

const tasks: Task[] = [
    {
        index: '1',
        title: 'Под вашу задачу',
        description: 'Работа, движение, исследования',
    },
    {
        index: '2',
        title: 'Экзоскелет',
        description: 'Выбирайте аксессуары для свободных креплений',
    },
    {
        index: '3',
        title: 'От идеи к прототипу',
        description: 'Сохраняйте сборки и возвращайтесь к ним позже',
    },
];

const supportTypes: SupportType[] = [
    {
        index: '1',
        label: 'Passive',
        title: 'Пассивный',
        subtitle: 'Механическая поддержка',
        description:
            'Пружины и упругие элементы помогают перераспределять нагрузку. Такая система не требует питания для привода.',
        note: 'Без электропривода',
    },
    {
        index: '2',
        label: 'Active',
        title: 'Активный',
        subtitle: 'Управляемое усилие',
        description:
            'Двигатели создают дополнительное усилие, а датчики помогают системе реагировать на движение пользователя.',
        note: 'Двигатели + датчики',
    },
    {
        index: '3',
        label: 'Hybrid',
        title: 'Гибридный',
        subtitle: 'Сочетание подходов',
        description:
            'Объединяет пассивные элементы и активные модули для разных зон и сценариев использования.',
        note: 'Механика + электропривод',
    },
];
</script>

<template>
    <div class="welcome-page">
        <Head title="Главная" />

        <section class="welcome-hero-section">
            <div
                class="welcome-hero island island-gradient-light o-hidden relative"
            >
                <div class="welcome-hero__content">
                    <h1 class="text-h1 welcome-hero__title">
                        Модульный экзоскелет<br />под любую задачу.
                    </h1>
                    <p class="text-p welcome-hero__text">
                        Выберите основу и добавьте совместимые модули или
                        возьмите готовую конфигурацию за основу.
                    </p>
                    <div class="welcome-hero__actions">
                        <Button :href="frames.url()"
                            >Выбрать экзоскелет как основу</Button
                        >
                        <Button :href="builds.url()" variant="secondary"
                            >Готовые сборки экзоскелетов</Button
                        >
                    </div>
                </div>

                <div class="welcome-hero__image">
                    <img
                        src="/images/exo1.png"
                        alt="Человек в экзоскелете, его руки поднимают тяжёлый груз"
                    />
                </div>
            </div>

            <div class="welcome-tasks">
                <div
                    v-for="task in tasks"
                    :key="task.index"
                    class="welcome-tasks__item"
                >
                    <p class="welcome-tasks__index">{{ task.index }}</p>
                    <div class="welcome-tasks__text">
                        <p class="text-h3 welcome-tasks__title">
                            {{ task.title }}
                        </p>
                        <p class="welcome-tasks__description">
                            {{ task.description }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="configurator island">
            <div class="configurator__grid">
                <div class="configurator__content">
                    <h2 class="text-h2 configurator__title">
                        Соберите свой<br />экзоскелет
                    </h2>
                    <p class="text-p configurator__text">
                        Выберите экзоскелет и навесное оборудование.<br />
                        Конфигуратор поможет проверить совместимость,<br />
                        сохранит сборку как прототип и вы сможете<br />
                        оформить заявку.
                    </p>
                    <Button :href="frames.url()">Начать сборку</Button>
                </div>
                <div class="configurator__img">
                    <img
                        src="/images/configurator_preview.png"
                        alt="Превью конфигуратора, где человек добавляет модули в экзоскелет"
                    />
                </div>
            </div>
        </section>

        <section class="ready-builds">
            <div class="ready-builds__header">
                <div>
                    <h2 class="text-h2">Готовые сборки</h2>
                    <p class="text-p ready-builds__subtitle">
                        Готовые конфигурации для конструктора. Посмотрите состав
                        и настройте свою копию.
                    </p>
                </div>
                <Link :href="builds()" class="text-link"
                    >Все готовые сборки <Arrow
                /></Link>
            </div>

            <div v-if="featuredBuilds.length" class="ready-builds__grid">
                <ReadyBuildCard
                    v-for="build in featuredBuilds"
                    :key="build.id"
                    :href="showBuild.url(build.id)"
                    :label="
                        build.support_type_label ?? 'Тип поддержки не указан'
                    "
                    :title="build.name"
                    :description="build.description"
                    :image-url="build.frame_image_url"
                    :image-alt="`Каркас: ${build.frame_name}`"
                />
            </div>
            <p v-else class="ready-builds__note">
                Готовых конфигураций пока нет.
            </p>
        </section>

        <section class="support island">
            <div class="support__content">
                <h2 class="text-h2 support__title">
                    Какие экзоскелеты мы создаём
                </h2>

                <div class="support__grid">
                    <SupportTypeCard
                        v-for="type in supportTypes"
                        :key="type.title"
                        v-bind="type"
                    />
                </div>
            </div>
        </section>

        <section class="help island">
            <div class="help__content">
                <h2 class="text-h2 help__title">Поможем<br />с выбором</h2>

                <div class="help__side">
                    <p class="text-p help__text">
                        Расскажите о своей задаче. Поможем разобраться<br />
                        в типах экзоскелетов и выбрать основу для сборки.
                    </p>
                    <Button :href="chats.url()">Написать специалисту</Button>
                </div>
            </div>
        </section>
    </div>
</template>

<style scoped>
.welcome-page {
    display: flex;
    flex-direction: column;
    gap: 64px;
    width: 100%;
}

.welcome-hero-section {
    display: flex;
    flex-direction: column;
    gap: 64px;
}

.welcome-hero__content {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 32px;
}

.welcome-hero__title {
    letter-spacing: -0.02em;
    line-height: 1.13;
}

.welcome-hero__text {
    max-width: 610px;
    color: var(--color-second);
    line-height: 1.6;
}

.welcome-hero__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 24px;
}

.welcome-hero__image,
.configurator__img {
    width: 100%;
    aspect-ratio: 1;
    overflow: hidden;
    border-radius: 18px;
    background-color: var(--color-image-placeholder);
}
.configurator__img {
    aspect-ratio: 0;
}

.welcome-hero__image img,
.configurator__img img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.text-link {
    color: var(--color-primary);
    font-family: var(--font-heading);
    font-size: var(--text-p);
    font-weight: 600;
    line-height: 1.4;
    text-decoration: none;
    transition: color 0.2s ease;
}

.text-link:hover {
    color: var(--color-accent);
}

.welcome-tasks {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    padding-top: 40px;
    border-top: 1px solid var(--color-disabled);
}

.welcome-tasks__item {
    display: flex;
    gap: 24px;
    padding: 0 32px;
}

.welcome-tasks__item:first-child {
    padding-left: 0;
}

.welcome-tasks__item:last-child {
    padding-right: 0;
}

.welcome-tasks__item + .welcome-tasks__item {
    border-left: 1px solid var(--color-disabled);
}

.welcome-tasks__index {
    padding-top: 4px;
    color: var(--color-second);
    font-size: 2rem;
    font-weight: 600;
    line-height: 1.4rem;
}

.welcome-tasks__title {
    line-height: 1.3;
}

.welcome-tasks__description {
    margin-top: 6px;
    color: var(--color-second);
    font-size: 1.4rem;
    line-height: 1.8rem;
}

.configurator__grid {
    display: grid;
    grid-column: 1 / -1;
    grid-template-columns: minmax(0, 1fr) 594px;
    gap: 48px;
    align-items: center;
}

.configurator__content {
    display: flex;
    max-width: 620px;
    flex-direction: column;
    gap: 24px;
}

.configurator__title {
    line-height: 1.17;
}

.configurator__text {
    color: var(--color-second);
    line-height: 1.55;
}

.ready-builds {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.ready-builds__header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 24px;
}

.ready-builds__subtitle {
    margin-top: 16px;
    color: var(--color-second);
}

.ready-builds__grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
}

.ready-builds__note {
    color: var(--color-second);
    font-size: 1.2rem;
    line-height: 1.6rem;
}

.support__content {
    grid-column: 1 / -1;
}

.support__title {
    line-height: 1.2;
}

.support__grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
    margin-top: 32px;
}

.help__content {
    display: grid;
    grid-column: 1 / -1;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 64px;
    align-items: center;
}

.help__title {
    line-height: 1.15;
}

.help__side {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 24px;
}

.help__text {
    color: var(--color-primary);
    line-height: 1.5;
}
</style>
