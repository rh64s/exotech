<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Arrow from '@/assets/svg/Arrow.vue';
import ModuleImage from '@/widgets/catalog/ModuleImage.vue';

defineProps<{
    href: string;
    label: string;
    title: string;
    description: string;
    imageUrl: string | null;
    imageAlt: string;
}>();
</script>

<template>
    <article class="build-card">
        <ModuleImage
            v-if="imageUrl"
            :src="imageUrl"
            :alt="imageAlt"
            class="h-96 w-full"
        />
        <div class="build-card__body">
            <p class="build-card__label">{{ label }}</p>
            <h3 class="text-h3 build-card__title">{{ title }}</h3>
            <p class="build-card__description">{{ description }}</p>
            <Link :href="href" class="build-card__link"
                >Посмотреть сборку <Arrow
            /></Link>
        </div>
    </article>
</template>

<style scoped>
.build-card {
    display: flex;
    flex-direction: column;
    height: 100%;
    padding: 10px;
    border: 1px solid var(--color-disabled);
    border-radius: 18px;
    background-color: var(--color-surface);
    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease;
}

.build-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.build-card__body {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 8px;
    padding: 14px;
}

.build-card__label {
    color: var(--color-second);
    font-size: 1.1rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    line-height: 1.4rem;
    text-transform: uppercase;
}

.build-card__title {
    line-height: 1.25;
}

.build-card__description {
    color: var(--color-second);
    font-size: 1.4rem;
    line-height: 1.8rem;
}

.build-card__link {
    margin-top: auto;
    color: var(--color-primary);
    font-size: 1.4rem;
    font-weight: 600;
    line-height: 1.8rem;
    text-decoration: none;
    transition: color 0.2s ease;
}

.build-card__link:hover {
    color: var(--color-accent);
}
</style>
