export type ModuleCharacteristic = {
    id: number;
    name: string;
    value: string;
    unit: string | null;
};

type NamedItem = {
    name: string;
};

export type FilterOption = NamedItem & { id: number };
export type FrameSupportOption = { value: string; label: string };

export type CharacteristicFilterOption = FilterOption & {
    unit: string | null;
    values: { id: number; label: string }[];
};

export type CatalogFilterState = {
    search: string;
    support_type?: string | null;
    types: number[];
    characteristic_values: number[];
    min_price: number | null;
    max_price: number | null;
    max_weight_g?: number | null;
    min_total_weight_g?: number | null;
    sort?: string;
};

export const productSortOptions = [
    { value: 'name', label: 'По названию' },
    { value: 'price_asc', label: 'Сначала дешевле' },
    { value: 'price_desc', label: 'Сначала дороже' },
    { value: 'weight_asc', label: 'Сначала легче' },
    { value: 'weight_desc', label: 'Сначала тяжелее' },
];

export type PreviewFilters = { search: string; sort: string };

export type ConstructorFilters = CatalogFilterState & {
    sort: NonNullable<CatalogFilterState['sort']>;
    active_slot: number | null;
};

export type FilterQuery = Record<string, string | number | number[]>;

export function filterQuery(
    filters: Record<string, FilterQuery[string] | null | undefined>,
): FilterQuery {
    return Object.fromEntries(
        Object.entries(filters).filter(
            (entry): entry is [string, FilterQuery[string]] => {
                const [, value] = entry;
                return (
                    value != null &&
                    value !== '' &&
                    (!Array.isArray(value) || value.length > 0)
                );
            },
        ),
    );
}

export type CatalogProduct = {
    id: number;
    name: string;
    description: string | null;
    price: string | number;
    weight_g: number;
    module_type: NamedItem;
    image_url: string | null;
    support_type_label?: string | null;
};

export type CatalogFrame = CatalogProduct & { frame_id: number };

export type FrameDetails = {
    id: number;
    weightLimit: number;
    maxPowerOutput: number | null;
    activeSlot: number | null;
    slots: { id: number; zone: string; interface: string; quantity: number }[];
};

export type ProductDetails = CatalogProduct & {
    body_zone?: NamedItem | null;
    attachment_interface?: NamedItem | null;
    characteristics: ModuleCharacteristic[];
};

const priceFormatter = new Intl.NumberFormat('ru-RU', {
    maximumFractionDigits: 2,
});

/**
 * Форматирует цену из decimal-строки бэкенда в читаемый вид.
 */
export function formatPrice(value: string | number): string {
    const price = Number(value);

    return Number.isFinite(price)
        ? priceFormatter.format(price)
        : String(value);
}
