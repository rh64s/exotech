<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { show as showBuild } from '@/routes/catalog/builds';
import { store } from '@/routes/orders';
import { show as showScheme } from '@/routes/schemes';
import { Button, FormField } from '@/shared/ui';
import { formatPrice } from '@/widgets/catalog/modules';
import {
    measurementLabel,
    type MeasurementFields,
} from '@/widgets/orders/measurements';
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
    measurementFields: MeasurementFields;
}>();

const form = useForm({
    quantity: 1 as number | '',
    quote: props.quote,
    items: Array.from(
        { length: props.maxQuantity },
        (): Record<string, number | ''> =>
            Object.fromEntries(
                Object.keys(props.measurementFields).map((field) => [
                    field,
                    '',
                ]),
            ),
    ),
});
const quantity = computed(() => Number(form.quantity));
const validQuantity = computed(
    () =>
        Number.isInteger(quantity.value) &&
        quantity.value >= 1 &&
        quantity.value <= props.maxQuantity,
);
const visibleItems = computed(() =>
    validQuantity.value ? form.items.slice(0, quantity.value) : [],
);

function submit() {
    if (!validQuantity.value) {
        return;
    }

    form.transform((data) => ({
        ...data,
        quote: props.quote,
        items: data.items.slice(0, quantity.value),
    })).submit(store(props.scheme.id), { preserveScroll: true });
}
</script>

<template>
    <div class="grid w-full gap-6 pb-16">
        <Head title="Оформление заказа" />
        <Link
            :href="official ? showBuild(scheme.id) : showScheme(scheme.id)"
            class="text-p justify-self-start underline"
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
                Цена за один экзоскелет:
                <strong>{{ formatPrice(unitPrice / 100) }} ₽</strong>
            </p>
            <div class="max-w-64">
                <FormField
                    id="order-quantity"
                    v-model="form.quantity"
                    label="Количество экзоскелетов"
                    type="number"
                    :min="1"
                    :max="maxQuantity"
                    :step="1"
                    required
                    :error="form.errors.quantity"
                />
            </div>
            <p v-if="validQuantity" aria-live="polite">
                Итого:
                <strong
                    >{{ formatPrice((unitPrice * quantity) / 100) }} ₽</strong
                >
            </p>
            <section
                v-if="visibleItems.length"
                class="flex flex-col gap-7"
                aria-labelledby="order-measurements"
            >
                <br />
                <hr />
                <br />
                <h2 id="order-measurements" class="text-h3">
                    Мерки пользователей
                </h2>
                <p class="text-small text-(--color-second)">
                    Для каждого экзоскелета укажите рост его будущего
                    пользователя. Остальные мерки необязательны.
                </p>
                <fieldset
                    v-for="(item, index) in visibleItems"
                    :key="index"
                    class="grid min-w-0 gap-4 rounded-xl border border-(--color-mid) p-4 sm:grid-cols-2"
                >
                    <legend class="text-p px-2 font-semibold">
                        Экзоскелет № {{ index + 1 }}
                    </legend>
                    <p
                        v-if="form.errors[`items.${index}`]"
                        role="alert"
                        class="text-(--color-error) sm:col-span-2"
                    >
                        {{ form.errors[`items.${index}`] }}
                    </p>
                    <FormField
                        v-for="(field, key) in measurementFields"
                        :id="`order-item-${index + 1}-${key}`"
                        :key="key"
                        v-model="item[key]"
                        :label="measurementLabel(field)"
                        type="number"
                        :min="field.min"
                        :max="field.max"
                        :step="1"
                        :required="field.required"
                        :error="form.errors[`items.${index}.${key}`]"
                    />
                </fieldset>
            </section>
            <p
                v-if="
                    form.errors.items ||
                    form.errors.quote ||
                    $page.props.errors.scheme
                "
                role="alert"
                class="text-(--color-error)"
            >
                {{
                    form.errors.items ||
                    form.errors.quote ||
                    $page.props.errors.scheme
                }}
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
