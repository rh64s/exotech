<script setup lang="ts">
import { formatPrice } from '@/widgets/catalog';

defineProps<{
    frameName: string;
    framePrice: string | number;
    installedCount: number;
    totalWeight: number;
    weightLimit: number;
}>();
</script>

<template>
    <dl
        class="grid gap-5 rounded-3xl bg-(--color-surface) p-6 sm:grid-cols-2 lg:grid-cols-4"
        aria-label="Сводка сборки"
    >
        <div>
            <dt class="text-small text-(--color-second)">Выбранный каркас</dt>
            <dd class="text-p font-semibold">{{ frameName }}</dd>
        </div>
        <div>
            <dt class="text-small text-(--color-second)">Стоимость каркаса</dt>
            <dd class="text-p font-semibold">
                {{ formatPrice(framePrice) }} ₽
            </dd>
        </div>
        <div>
            <dt class="text-small text-(--color-second)">Добавлено модулей</dt>
            <dd class="text-p font-semibold">{{ installedCount }}</dd>
        </div>
        <div>
            <dt class="text-small text-(--color-second)">Вес сборки</dt>
            <dd class="text-p font-semibold">
                {{ totalWeight }} / {{ weightLimit }} г
            </dd>
            <dd>
                <progress
                    :value="totalWeight"
                    :max="weightLimit || 1"
                    aria-label="Заполнение лимита веса"
                    class="h-3 w-full accent-(--color-accent)"
                />
            </dd>
        </div>
    </dl>
</template>
