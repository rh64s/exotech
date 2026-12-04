export type MeasurementFields = Record<
    string,
    {
        label: string;
        unit: string;
        min: number;
        max: number;
        required: boolean;
    }
>;

export type OrderItem = {
    position: number;
} & Record<string, number | null>;

export function measurementLabel(field: MeasurementFields[string]): string {
    return `${field.label}, ${field.unit}`;
}
