<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Arrow from '@/assets/svg/Arrow.vue';
import { frames } from '@/routes/catalog';
import { show as showModule } from '@/routes/modules';
import {
    index as schemes,
    install,
    prepare,
    show as showScheme,
    store as createScheme,
} from '@/routes/schemes';
import { index as staffSchemes } from '@/routes/staff/schemes';
import { Button } from '@/shared/ui';
import CompatibleModules from '@/widgets/catalog/CompatibleModules.vue';
import FrameMounts from '@/widgets/catalog/FrameMounts.vue';
import ModuleImage from '@/widgets/catalog/ModuleImage.vue';
import ProductSpecifications from '@/widgets/catalog/ProductSpecifications.vue';
import {
    filterQuery,
    formatPrice,
    type CatalogFilterState,
    type CatalogProduct,
    type FrameDetails,
    type PreviewFilters,
    type ProductDetails,
} from '@/widgets/catalog/modules';

const props = defineProps<{
    product: ProductDetails;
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
    previewContext: { module_id: number; name: string; slot_id: number } | null;
    frame: FrameDetails | null;
    compatibleModules: { data: CatalogProduct[] } | null;
    previewFilters: PreviewFilters | null;
}>();

const installation = useForm({ frame_slot_id: 0, module_id: props.product.id });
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
        : props.previewContext
          ? `${showModule.url(props.previewContext.module_id, {
                query: { active_slot: props.previewContext.slot_id },
            })}#frame-title`
          : frames.url(),
);
const backLabel = computed(() =>
    props.assemblyContext
        ? 'Вернуться к сборке'
        : props.previewContext
          ? 'Вернуться к экзоскелету'
          : 'Каталог экзоскелетов',
);
const installationError = computed(
    () => installation.errors.module_id || installation.errors.frame_slot_id,
);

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
                        : (previewContext?.name ?? backLabel)
                }}
            </Link>
            <span aria-hidden="true">/</span>
            <span class="text-small">{{ product.module_type.name }}</span>
        </nav>

        <section
            class="product-hero island island-gradient-light border border-(--color-disabled)"
            aria-labelledby="product-title"
        >
            <ModuleImage
                :src="product.image_url"
                :alt="product.name"
                loading="eager"
                class="min-h-96 self-stretch rounded-[1.8rem] min-[900px]:min-h-[42rem] sm:min-h-[32rem]"
            >
                <span
                    class="text-small absolute right-6 bottom-6 rounded-full bg-(--color-base)/80 px-4 py-2 font-semibold text-(--color-accent)"
                >
                    {{
                        frame
                            ? (product.support_type_label ??
                              'Тип поддержки не указан')
                            : product.module_type.name
                    }}
                </span>
            </ModuleImage>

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
                    <template v-if="frame">
                        <div>
                            <dt>Максимальный вес конструкции</dt>
                            <dd>{{ frame.weightLimit }} г</dd>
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

                <div class="flex flex-wrap items-center justify-between gap-4">
                    <p class="text-h3 mr-auto font-semibold max-sm:w-full">
                        {{ formatPrice(product.price) }} ₽
                    </p>
                    <Button
                        v-if="frame && !$page.props.auth.user"
                        :href="prepare.url(frame.id)"
                    >
                        Войти, чтобы создать сборку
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
                        {{
                            $page.props.auth.canAccessStaffPanel
                                ? 'Создать служебную схему'
                                : 'Выбрать экзоскелет'
                        }}
                        <Arrow aria-hidden="true" />
                    </Link>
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
        <section
            class="flex-col gap-4 rounded-[1.8rem] border border-(--color-disabled) bg-(--color-surface)"
        >
            <FrameMounts
                v-if="frame && previewFilters"
                :frame="frame"
                :module-id="product.id"
                :filters="previewFilters"
            />
            <CompatibleModules
                v-if="
                    frame?.activeSlot != null &&
                    compatibleModules &&
                    previewFilters
                "
                :items="compatibleModules.data"
                :slot-id="frame.activeSlot"
                :module-id="product.id"
                :filters="previewFilters"
            />
        </section>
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
                        : frame
                          ? 'Выберите экзоскелет, чтобы собрать свою конфигурацию.'
                          : 'Посмотрите характеристики модуля перед выбором.'
                }}
            </p>
            <Button :href="backUrl" variant="ghost" low-padding>
                {{ backLabel }}
                <Arrow aria-hidden="true" />
            </Button>
            <Button
                v-if="$page.props.auth.user"
                :href="
                    $page.props.auth.canAccessStaffPanel
                        ? staffSchemes.url()
                        : schemes.url()
                "
                variant="ghost"
                low-padding
                >{{
                    $page.props.auth.canAccessStaffPanel ? 'Схемы' : 'Мои схемы'
                }}</Button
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
