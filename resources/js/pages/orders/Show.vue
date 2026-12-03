<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { show as showBuild } from '@/routes/catalog/builds';
import { index } from '@/routes/orders';
import { show as showScheme } from '@/routes/schemes';
import { formatPrice } from '@/widgets/catalog/modules';

defineProps<{
    order: {
        id: number;
        scheme_name: string | null;
        price: string;
        quantity: number;
        status: string;
    };
    source: { id: number; official: boolean } | null;
}>();
</script>

<template>
    <div class="grid w-full gap-6 pb-16">
        <Head :title="`Заказ №${order.id}`" />
        <Link :href="index()" class="justify-self-start underline"
            >Мои заказы</Link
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
            <p>Количество сборок: {{ order.quantity }}</p>
            <p>
                Итого: <strong>{{ formatPrice(order.price) }} ₽</strong>
            </p>
        </header>
        <Link
            v-if="source"
            :href="
                source.official ? showBuild(source.id) : showScheme(source.id)
            "
            class="justify-self-start underline"
        >
            К исходной сборке (текущая версия)
        </Link>
    </div>
</template>
