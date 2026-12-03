export type CatalogBuild = {
    id: number;
    name: string;
    description: string;
    frame_name: string;
    frame_image_url: string | null;
    type: string;
    support_type_label: string | null;
    total_weight_g: number;
    total_price: number;
    modules: {
        id: number;
        name: string;
        image_url: string | null;
        quantity: number;
    }[];
};
