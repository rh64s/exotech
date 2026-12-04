<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    title: string;
    description: string;
}>();
</script>

<template>
    <section class="flex justify-center py-12">
        <Head :title="title" />

        <div
            class="flex w-full max-w-[440px] flex-col gap-4 rounded-3xl border border-(--color-mid) bg-(image:--gradient-primary) p-6 text-(--color-primary) shadow-(--shadow) sm:p-10"
        >
            <h1 class="text-h3">{{ title }}</h1>
            <p class="text-(--color-second)">{{ description }}</p>
            <slot />
        </div>
    </section>
</template>
