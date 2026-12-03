<?php

namespace App\Http\Resources;

use App\Enums\CharacteristicsType;
use App\Models\Characteristic;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin Module
 */
class ModuleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'image_url' => $this->imageUrl(),
            'price' => $this->price,
            'weight_g' => $this->weight_g,
            'frame_id' => $this->whenHas('frame_id', fn (mixed $id): int => (int) $id),
            'support_type' => $this->whenLoaded('frame', fn () => $this->frame->support_type->value),
            'support_type_label' => $this->whenLoaded('frame', fn () => $this->frame->support_type->toString()),
            'module_type' => [
                'name' => $this->moduleType->name,
            ],
            'attachment_interface' => $this->whenLoaded('attachmentInterface', fn () => [
                'name' => $this->attachmentInterface->name,
            ]),
            'body_zone' => $this->whenLoaded('bodyZone', fn () => [
                'name' => $this->bodyZone->name,
            ]),
            'characteristics' => $this->whenLoaded('characteristics', fn () => $this->characteristics
                ->map(fn (Characteristic $characteristic): array => [
                    'id' => $characteristic->id,
                    'name' => $characteristic->name,
                    'value' => $this->displayValue($characteristic),
                    'unit' => $characteristic->unit,
                ])
                ->filter(fn (array $characteristic): bool => $characteristic['value'] !== '')
                ->values()),
        ];
    }

    private function displayValue(Characteristic $characteristic): string
    {
        $value = $characteristic->pivot->getAttribute($characteristic->data_type->valueColumn());

        if ($characteristic->data_type === CharacteristicsType::Boolean && $value !== null) {
            return $value ? 'Да' : 'Нет';
        }

        return Str::trim((string) $value);
    }
}
