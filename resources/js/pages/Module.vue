<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Arrow from '@/assets/svg/Arrow.vue';
import ProductPlaceholder from '@/assets/svg/ProductPlaceholder.vue';
import { login } from '@/routes';
import { frames } from '@/routes/catalog';
import {
    index as schemes,
    install,
    show as showScheme,
    store as createScheme,
} from '@/routes/schemes';
import { destroy, store } from '@/routes/wishlist';
import { Button } from '@/shared/ui';
import FrameMounts from '@/widgets/catalog/FrameMounts.vue';
import ProductSpecifications from '@/widgets/catalog/ProductSpecifications.vue';
import {
    filterQuery,
    formatPrice,
    type CatalogFilterState,
    type FrameDetails,
    type ProductDetails,
} from '@/widgets/catalog/modules';

const props = defineProps<{
    product: ProductDetails;
    isSaved?: boolean;
    assemblyContext: {
        scheme_id: number;
        scheme_name: string;
        slot_id: number;
        zone: string;
        interface: string;
        can_add: boolean;
        reason: string | null;
        filters: CatalogFilterState;
    } | null;
    frame: FrameDetails | null;
}>();

const installation = useForm({ frame_slot_id: 0, module_id: props.product.id });
const wishlist = useForm({});
const constructorQuery = computed(() =>
    filterQuery({
        ...props.assemblyContext?.filters,
        active_slot: props.assemblyContext?.slot_id,
    }),
);
const backUrl = computed(() =>
    props.assemblyContext
        ? showScheme.url(props.assemblyContext.scheme_id, {
              query: constructorQuery.value,
          })
        : frames.url(),
);
const installationError = computed(
    () => installation.errors.module_id || installation.errors.frame_slot_id,
);

function changeSaved(): void {
    wishlist.submit(
        props.isSaved ? destroy(props.product.id) : store(props.product.id),
        { preserveScroll: true },
    );
}

function addToAssembly(): void {
    const context = props.assemblyContext;
    if (!context) {
        return;
    }

    installation.frame_slot_id = context.slot_id;
    installation.module_id = props.product.id;
    installation.submit(
        install(context.scheme_id, { query: constructorQuery.value }),
        { preserveScroll: true },
    );
}
</script>

<template>
    <div class="grid w-full gap-8 pb-16">
        <Head :title="product.name" />

        <nav
            class="text-small flex flex-wrap items-center gap-3 text-(--color-second)"
            aria-label="Навигация"
        >
            <Link
                :href="backUrl"
                class="text-p text-(--color-accent) hover:underline"
            >
                {{
                    assemblyContext
                        ? `Сборка: ${assemblyContext.scheme_name}`
                        : 'Каталог каркасов'
                }}
            </Link>
            <span aria-hidden="true">/</span>
            <span class="text-small">{{ product.module_type.name }}</span>
        </nav>

        <section
            class="product-hero island island-gradient-light border border-(--color-disabled)"
            aria-labelledby="product-title"
        >
            <div
                class="relative grid min-h-96 place-items-center self-stretch overflow-hidden rounded-[1.8rem] bg-(--color-image-placeholder) min-[900px]:min-h-[42rem] sm:min-h-[32rem]"
            >
                <img
                    v-if="product.image_url"
                    :src="product.image_url"
                    :alt="product.name"
                    class="absolute inset-0 h-full w-full object-cover"
                />
                <div
                    v-else
                    class="grid justify-items-center gap-5 text-(--color-stroke-soft)"
                    aria-hidden="true"
                >
                    <ProductPlaceholder class="size-40" />
                    <span class="text-small font-semibold tracking-wider"
                        >EXO / MODULE</span
                    >
                </div>
                <span
                    class="text-small absolute right-6 bottom-6 rounded-full bg-(--color-base)/80 px-4 py-2 font-semibold text-(--color-accent)"
                >
                    {{ product.module_type.name }}
                </span>
            </div>

            <div class="grid min-w-0 gap-5">
                <div class="grid gap-3">
                    <h1 id="product-title" class="text-h2 wrap-anywhere">
                        {{ product.name }}
                    </h1>
                    <p class="text-p text-(--color-second)">
                        {{ product.module_type.name }}
                    </p>
                    <p
                        v-if="product.description"
                        class="text-p wrap-anywhere text-(--color-second)"
                    >
                        {{ product.description }}
                    </p>
                </div>

                <dl
                    class="product-facts grid gap-3 min-[700px]:grid-cols-3"
                    aria-label="Основные характеристики"
                >
                    <div>
                        <dt>Масса</dt>
                        <dd>{{ product.weight_g }} г</dd>
                    </div>
                    <template v-if="!frame">
                        <div>
                            <dt>Зона</dt>
                            <dd>
                                {{ product.body_zone?.name ?? 'Универсальная' }}
                            </dd>
                        </div>
                        <div>
                            <dt>Интерфейс</dt>
                            <dd>
                                {{
                                    product.attachment_interface?.name ??
                                    'Не указан'
                                }}
                            </dd>
                        </div>
                    </template>
                </dl>

                <section
                    v-if="assemblyContext"
                    class="grid gap-2 rounded-[1.8rem] border border-(--color-disabled) bg-(--color-surface) p-5"
                    aria-label="Куда будет добавлен модуль"
                >
                    <p class="text-small font-semibold text-(--color-accent)">
                        Вы добавляете модуль в сборку
                    </p>
                    <p class="text-p font-semibold">
                        {{ assemblyContext.scheme_name }}
                    </p>
                    <p class="text-small text-(--color-second)">
                        {{ assemblyContext.zone }} ·
                        {{ assemblyContext.interface }}
                    </p>
                </section>

                <div class="flex flex-wrap items-center gap-4">
                    <p class="text-h3 mr-auto font-semibold max-sm:w-full">
                        {{ formatPrice(product.price) }} ₽
                    </p>
                    <Button v-if="!$page.props.auth.user" :href="login.url()">
                        {{
                            frame
                                ? 'Войти, чтобы создать сборку'
                                : 'Войти, чтобы сохранить'
                        }}
                        <Arrow aria-hidden="true" />
                    </Button>
                    <Button
                        v-else-if="assemblyContext"
                        :disabled="
                            installation.processing || !assemblyContext.can_add
                        "
                        @click="addToAssembly"
                    >
                        {{
                            installation.processing
                                ? 'Добавляем…'
                                : 'Добавить в сборку'
                        }}
                        <Arrow aria-hidden="true" />
                    </Button>
                    <Link
                        v-else-if="frame"
                        :href="createScheme(frame.id)"
                        as="button"
                        class="btn btn-primary"
                    >
                        Выбрать этот каркас <Arrow aria-hidden="true" />
                    </Link>
                    <Button
                        v-else
                        variant="secondary"
                        :disabled="wishlist.processing"
                        :aria-pressed="isSaved"
                        @click="changeSaved"
                    >
                        {{
                            isSaved
                                ? 'Удалить из списка для сборки'
                                : 'Использовать для сборок'
                        }}
                    </Button>
                </div>

                <p
                    v-if="assemblyContext && !assemblyContext.can_add"
                    class="text-small text-(--color-error)"
                    role="status"
                >
                    {{ assemblyContext.reason }}
                </p>
                <p
                    v-if="installationError"
                    class="text-small text-(--color-error)"
                    role="alert"
                >
                    {{ installationError }}
                </p>
                <p
                    v-if="$page.props.errors.scheme_limit"
                    class="text-small text-(--color-error)"
                    role="alert"
                >
                    {{ $page.props.errors.scheme_limit }}
                </p>
            </div>
        </section>

        <FrameMounts v-if="frame" :frame="frame" />
        <ProductSpecifications
            v-if="product.characteristics.length"
            :items="product.characteristics"
        />

        <section
            class="flex flex-wrap items-center gap-x-8 gap-y-4 rounded-[1.8rem] bg-(--color-mid) p-7 max-sm:flex-col max-sm:items-start"
        >
            <p class="text-p mr-auto">
                {{
                    assemblyContext
                        ? 'Проверьте совместимость и добавьте только нужные компоненты.'
                        : 'Выберите каркас или вернитесь к своим сохранённым сборкам.'
                }}
            </p>
            <Button :href="backUrl" variant="ghost" low-padding>
                {{
                    assemblyContext ? 'Вернуться к сборке' : 'Каталог каркасов'
                }}
                <Arrow aria-hidden="true" />
            </Button>
            <Button
                v-if="$page.props.auth.user"
                :href="schemes.url()"
                variant="ghost"
                low-padding
                >Мои схемы</Button
            >
        </section>
    </div>
</template>

<style scoped>
.product-hero {
    grid-template: auto / minmax(0, 1fr);
    padding: clamp(1.6rem, 3vw, 3.2rem);
}

@media (min-width: 900px) {
    .product-hero {
        grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.05fr);
        gap: 4.8rem;
    }
}

.product-facts > div {
    min-width: 0;
    padding: 1.2rem;
    border: 1px solid var(--color-disabled);
    border-radius: 1.2rem;
    background: var(--color-base);
}

.product-facts dt,
.product-facts dd {
    font-size: var(--text-small);
    line-height: 1.4;
}

.product-facts dt {
    color: var(--color-second);
}

.product-facts dd {
    margin-top: 0.4rem;
    font-weight: 600;
    overflow-wrap: anywhere;
}
</style>
