<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { show as showBuild } from '@/routes/catalog/builds';
import { index } from '@/routes/orders';
import { show as showScheme } from '@/routes/schemes';
import { formatPrice } from '@/widgets/catalog/modules';
import {
    measurementLabel,
    type MeasurementFields,
    type OrderItem,
} from '@/widgets/orders/measurements';

defineProps<{
    order: {
        id: number;
        scheme_name: string | null;
        price: string;
        quantity: number;
        status: string;
    };
    source: { id: number; official: boolean } | null;
    items: OrderItem[];
    measurementFields: MeasurementFields;
}>();
</script>

<template>
    <div class="grid w-full gap-6 pb-16">
        <Head :title="`Заказ №${order.id}`" />
        <Link :href="index()" class="text-p justify-self-start underline"
            >Вернуться к моим заказам</Link
        >
        <p
            v-if="$page.props.flash?.success"
            class="rounded-xl bg-(--color-chip) p-4"
            role="status"
        >
            {{ $page.props.flash.success }}
        </p>
        <header class="island island-gradient-light grid gap-2">
            <h1 class="text-h2">Заказ №{{ order.id }}</h1>
            <p v-if="order.scheme_name" class="text-p wrap-anywhere">
                {{ order.scheme_name }}
            </p>
            <p>Статус: {{ order.status }}</p>
            <p>Количество экзоскелетов: {{ order.quantity }}</p>
            <p>
                Итого: <strong>{{ formatPrice(order.price) }} ₽</strong>
            </p>
        </header>
        <section
            class="grid gap-3 rounded-2xl rounded-3xl bg-(--color-surface) p-9"
            aria-labelledby="order-measurements"
        >
            <h2 id="order-measurements" class="text-h3">Мерки пользователей</h2>
            <ul v-if="items.length" class="grid gap-3 sm:grid-cols-2">
                <li
                    v-for="item in items"
                    :key="item.position"
                    class="text-p grid gap-2 rounded-xl bg-(--color-base) p-4"
                >
                    <h3 class="font-semibold">
                        Экзоскелет № {{ item.position }}
                    </h3>
                    <dl class="flex w-full flex-col gap-2">
                        <template
                            v-for="(field, key) in measurementFields"
                            :key="key"
                        >
                            <div
                                v-if="item[key] != null"
                                class="items flex w-full flex-row justify-between"
                            >
                                <dt>
                                    {{ measurementLabel(field) }}
                                </dt>
                                <dd class="font-semibold">
                                    {{ item[key] }}
                                </dd>
                            </div>
                            <hr v-if="item[key] != null" />
                        </template>
                    </dl>
                </li>
            </ul>
            <p v-else class="text-small text-(--color-second)">
                Для этого заказа мерки не указаны.
            </p>
        </section>
        <Link
            v-if="source"
            :href="
                source.official ? showBuild(source.id) : showScheme(source.id)
            "
            class="text-p justify-self-start underline"
        >
            К исходной сборке (текущая версия)
        </Link>
    </div>
</template>
