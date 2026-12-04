<?php

namespace App\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property int $position
 */
#[Fillable(['position', 'height_cm', 'weight_kg', 'inseam_cm', 'torso_length_cm', 'waist_circumference_cm', 'shoulder_width_cm', 'hip_circumference_cm'])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    public const array MEASUREMENT_FIELDS = [
        'height_cm' => ['label' => 'Рост', 'unit' => 'см', 'min' => 80, 'max' => 250, 'required' => true],
        'weight_kg' => ['label' => 'Вес', 'unit' => 'кг', 'min' => 15, 'max' => 300, 'required' => false],
        'inseam_cm' => ['label' => 'Длина ноги по внутреннему шву', 'unit' => 'см', 'min' => 25, 'max' => 130, 'required' => false],
        'torso_length_cm' => ['label' => 'Длина туловища', 'unit' => 'см', 'min' => 20, 'max' => 100, 'required' => false],
        'waist_circumference_cm' => ['label' => 'Обхват талии', 'unit' => 'см', 'min' => 35, 'max' => 250, 'required' => false],
        'shoulder_width_cm' => ['label' => 'Ширина плеч', 'unit' => 'см', 'min' => 15, 'max' => 90, 'required' => false],
        'hip_circumference_cm' => ['label' => 'Обхват бёдер', 'unit' => 'см', 'min' => 35, 'max' => 250, 'required' => false],
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return array_fill_keys(['position', ...array_keys(self::MEASUREMENT_FIELDS)], 'integer');
    }
}
