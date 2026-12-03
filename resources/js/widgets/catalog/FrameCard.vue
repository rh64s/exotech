<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Arrow from '@/assets/svg/Arrow.vue';
import { show } from '@/routes/modules';
import { prepare, store as createScheme } from '@/routes/schemes';
import { Button } from '@/shared/ui';
import ModuleImage from './ModuleImage.vue';
import { formatPrice, type CatalogFrame } from './modules';

defineProps<{ frame: CatalogFrame }>();
</script>

<template>
    <article
        class="flex w-full min-w-0 gap-8 rounded-[1.8rem] border border-(--color-disabled) bg-(--color-surface) p-6 transition-shadow hover:border-(--color-stroke-soft) hover:shadow-(--shadow) max-md:flex-col max-md:p-5"
    >
        <ModuleImage
            :src="frame.image_url"
            :alt="frame.name"
            class="h-[16.4rem] w-80 shrink-0 max-md:h-72 max-md:w-full"
        />

        <div class="flex min-w-0 flex-1 flex-col justify-between gap-6">
            <div class="grid gap-3">
                <h3 class="text-h3 font-medium wrap-anywhere">
                    <Link :href="show(frame.id)">{{ frame.name }}</Link>
                </h3>
                <p
                    v-if="frame.description"
                    class="text-small line-clamp-1 text-(--color-second)"
                >
                    {{ frame.description }}
                </p>
                <div class="flex flex-wrap gap-2">
                    <span
                        class="text-small rounded-full bg-(--color-chip) px-4 py-1 text-(--color-accent)"
                    >
                        Масса: {{ frame.weight_g }} г
                    </span>
                    <span
                        class="text-small rounded-full bg-(--color-chip) px-4 py-1 text-(--color-accent)"
                    >
                        {{
                            frame.support_type_label ??
                            'Тип поддержки не указан'
                        }}
                    </span>
                </div>
            </div>

            <div
                class="flex flex-wrap items-center gap-x-6 gap-y-3 border-t border-(--color-disabled) pt-4"
            >
                <p class="text-p mr-auto font-semibold">
                    {{ formatPrice(frame.price) }} ₽
                </p>
                <Link
                    v-if="$page.props.auth.user"
                    :href="createScheme(frame.frame_id)"
                    as="button"
                    class="btn btn-primary"
                >
                    Выбрать экзоскелет <Arrow aria-hidden="true" />
                </Link>
                <Button v-else :href="prepare.url(frame.frame_id)">
                    Войти для сборки <Arrow aria-hidden="true" />
                </Button>
                <Link
                    :href="show(frame.id)"
                    class="text-small font-semibold text-(--color-accent) hover:underline"
                >
                    Подробнее
                </Link>
            </div>
        </div>
    </article>
</template>
