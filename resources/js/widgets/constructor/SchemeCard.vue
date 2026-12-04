<script setup lang="ts">
import { show } from '@/routes/schemes';
import { Button } from '@/shared/ui';
import ModuleImage from '@/widgets/catalog/ModuleImage.vue';
import { formatPrice } from '@/widgets/catalog/modules';

export type SavedScheme = {
    id: number;
    name: string;
    frame_name: string;
    frame_image_url: string | null;
    frame_price: string | number;
    installations_count: number;
};

defineProps<{ scheme: SavedScheme; number?: number; canDelete?: boolean }>();
defineEmits<{ remove: [] }>();
</script>

<template>
    <article
        class="grid min-w-0 gap-6 rounded-[1.8rem] border border-(--color-disabled) bg-(--color-surface) p-7 transition-shadow hover:border-(--color-stroke-soft) hover:shadow-(--shadow) sm:p-9"
    >
        <div class="flex items-center justify-between gap-4">
            <span
                class="text-small font-semibold tracking-wide text-(--color-second)"
            >
                <slot name="label">
                    СБОРКА {{ String(number).padStart(2, '0') }}
                </slot>
            </span>
            <Button
                v-if="canDelete"
                variant="ghost"
                low-padding
                :aria-label="`Удалить сборку ${scheme.name}`"
                @click="$emit('remove')"
            >
                Удалить
            </Button>
        </div>

        <div class="flex items-center gap-6">
            <ModuleImage
                :src="scheme.frame_image_url"
                alt=""
                class="size-24 shrink-0"
            />
            <div class="grid min-w-0 gap-2">
                <h2 class="text-h3 wrap-anywhere">{{ scheme.name }}</h2>
                <p class="text-small wrap-anywhere text-(--color-second)">
                    {{ scheme.frame_name }}
                </p>
            </div>
        </div>

        <dl
            class="grid gap-4 border-y border-(--color-disabled) py-6 min-[420px]:grid-cols-2"
        >
            <div>
                <dt class="text-small text-(--color-second)">Основа</dt>
                <dd class="text-p font-semibold">
                    {{ formatPrice(scheme.frame_price) }} ₽
                </dd>
            </div>
            <div>
                <dt class="text-small text-(--color-second)">
                    Добавлено компонентов
                </dt>
                <dd class="text-p font-semibold">
                    {{ scheme.installations_count }}
                </dd>
            </div>
        </dl>

        <Button :href="show.url(scheme.id)" variant="secondary" class="w-full">
            Продолжить сборку <span class="text-p" aria-hidden="true">→</span>
        </Button>
    </article>
</template>
