<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { show as showBuild } from '@/routes/catalog/builds';
import { store } from '@/routes/orders';
import { show as showScheme } from '@/routes/schemes';
import { Button } from '@/shared/ui';
import { formatPrice } from '@/widgets/catalog/modules';
import OrderConfiguration, {
    type OrderConfiguration as Configuration,
} from '@/widgets/orders/OrderConfiguration.vue';

const props = defineProps<{
    scheme: { id: number; name: string };
    official: boolean;
    configuration: Configuration;
    unitPrice: number;
    quote: string;
    maxQuantity: number;
}>();

const form = useForm({ quantity: 1, quote: props.quote });
const quantity = computed(() => Number(form.quantity));
const validQuantity = computed(
    () =>
        Number.isInteger(quantity.value) &&
        quantity.value >= 1 &&
        quantity.value <= props.maxQuantity,
);

function submit() {
    form.quote = props.quote;
    form.submit(store(props.scheme.id));
}
</script>

<template>
    <div class="grid w-full gap-6 pb-16">
        <Head title="Оформление заказа" />
        <Link
            :href="official ? showBuild(scheme.id) : showScheme(scheme.id)"
            class="justify-self-start underline"
        >
            К исходной сборке
        </Link>
        <header class="island island-gradient-light grid gap-2">
            <h1 class="text-h2">Оформление заказа</h1>
            <p class="text-p wrap-anywhere">{{ scheme.name }}</p>
        </header>
        <OrderConfiguration :configuration="configuration" />
        <form
            class="grid gap-4 rounded-2xl bg-(--color-surface) p-6"
            @submit.prevent="submit"
        >
            <p>
                Цена за одну сборку:
                <strong>{{ formatPrice(unitPrice / 100) }} ₽</strong>
            </p>
            <div class="grid justify-items-start gap-2">
                <label for="order-quantity" class="font-semibold"
                    >Количество сборок</label
                >
                <input
                    id="order-quantity"
                    v-model.number="form.quantity"
                    type="number"
                    min="1"
                    :max="maxQuantity"
                    step="1"
                    required
                    :aria-invalid="!!form.errors.quantity"
                    :aria-describedby="
                        form.errors.quantity
                            ? 'order-quantity-error'
                            : undefined
                    "
                    class="w-32 rounded-xl border border-(--color-mid) bg-(--color-base) p-3"
                />
                <p
                    v-if="form.errors.quantity"
                    id="order-quantity-error"
                    role="alert"
                    class="text-(--color-error)"
                >
                    {{ form.errors.quantity }}
                </p>
            </div>
            <p v-if="validQuantity" aria-live="polite">
                Итого:
                <strong
                    >{{ formatPrice((unitPrice * quantity) / 100) }} ₽</strong
                >
            </p>
            <p
                v-if="form.errors.quote || $page.props.errors.scheme"
                role="alert"
                class="text-(--color-error)"
            >
                {{ form.errors.quote || $page.props.errors.scheme }}
            </p>
            <Button
                type="submit"
                :disabled="form.processing || !validQuantity"
                class="justify-self-start"
            >
                Отправить заказ
            </Button>
        </form>
    </div>
</template>
