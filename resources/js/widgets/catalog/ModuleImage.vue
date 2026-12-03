<script setup lang="ts">
import { ref } from 'vue';
import ProductPlaceholder from '@/assets/svg/ProductPlaceholder.vue';

withDefaults(
    defineProps<{
        src: string | null;
        alt: string;
        loading?: 'lazy' | 'eager';
    }>(),
    {
        loading: 'lazy',
    },
);

const failedSrc = ref<string | null>(null);
</script>

<template>
    <div
        class="relative grid min-w-0 place-items-center overflow-hidden rounded-[1.2rem] bg-(--color-image-placeholder)"
    >
        <img
            v-if="src && src !== failedSrc"
            :src="src"
            :alt="alt"
            :loading="loading"
            decoding="async"
            class="absolute inset-0 size-full object-contain p-2"
            @error="failedSrc = src"
        />
        <ProductPlaceholder
            v-else
            aria-hidden="true"
            class="aspect-square h-auto w-1/2 max-w-24 text-(--color-stroke-soft)"
        />
        <slot />
    </div>
</template>
