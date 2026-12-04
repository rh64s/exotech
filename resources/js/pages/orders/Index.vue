<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { index as catalog } from '@/routes/catalog/builds';
import { frames } from '@/routes/catalog';
import { index, show } from '@/routes/orders';
import { formatPrice } from '@/widgets/catalog/modules';

defineProps<{
    orders: {
        data: {
            id: number;
            scheme_name: string | null;
            price: string;
            quantity: number;
            status: string;
        }[];
        current_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();
</script>

<template>
    <div class="grid w-full gap-6 pb-16">
        <Head title="Мои заказы" />
        <h1 class="text-h2">Мои заказы</h1>
        <ul v-if="orders.data.length" class="grid gap-3">
            <li
                v-for="order in orders.data"
                :key="order.id"
                class="grid gap-2 rounded-2xl bg-(--color-surface) p-5"
            >
                <Link
                    :href="show(order.id)"
                    class="justify-self-start font-semibold underline text-p"
                >
                    Заказ №{{ order.id
                    }}<template v-if="order.scheme_name">
                        · {{ order.scheme_name }}</template
                    >
                </Link>
                <p>
                    {{ order.status }} · {{ order.quantity }} шт. ·
                    {{ formatPrice(order.price) }} ₽
                </p>
            </li>
        </ul>
        <p v-else>
            На этой странице нет заказов.
            <Link :href="catalog()" class="underline"
                >Посмотреть готовые сборки экзоскелетов</Link
            >
            или
            <Link :href="frames()" class="underline"
                >посмотреть каталог экзоскелетов</Link
            >
        </p>
        <nav
            v-if="orders.prev_page_url || orders.next_page_url"
            class="flex gap-4"
            aria-label="Страницы заказов"
        >
            <Link
                v-if="orders.prev_page_url"
                :href="index({ query: { page: orders.current_page - 1 } })"
                class="underline"
                >Назад</Link
            >
            <Link
                v-if="orders.next_page_url"
                :href="index({ query: { page: orders.current_page + 1 } })"
                class="underline"
                >Далее</Link
            >
        </nav>
    </div>
</template>
