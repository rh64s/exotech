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

export type CharacteristicFilterOption = FilterOption & {
    unit: string | null;
    values: { id: number; label: string }[];
};

export type CatalogFilterState = {
    search: string;
    types: number[];
    characteristic_values: number[];
    min_price: number | null;
    max_price: number | null;
    max_weight_g?: number | null;
    min_total_weight_g?: number | null;
    sort?: 'name' | 'price_asc' | 'price_desc';
};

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
    /** Поле появится, когда у модулей будут изображения. */
    image_url?: string | null;
};

export type CatalogFrame = CatalogProduct & { frame_id: number };

export type FrameDetails = {
    id: number;
    weightLimit: number;
    slots: { id: number; zone: string; interface: string; quantity: number }[];
};

export type ProductDetails = CatalogProduct & {
    body_zone?: NamedItem | null;
    attachment_interface?: NamedItem | null;
    characteristics: ModuleCharacteristic[];
};

const priceFormatter = new Intl.NumberFormat('ru-RU', {
    maximumFractionDigits: 0,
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
