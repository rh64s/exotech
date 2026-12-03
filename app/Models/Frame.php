<?php

namespace App\Models;

use App\Enums\FrameSupportType;
use Database\Factories\FrameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $module_id
 * @property int $max_total_weight_g
 * @property int|null $max_power_output
 * @property FrameSupportType $support_type
 */
#[Table(timestamps: false)]
#[Fillable(['module_id', 'max_total_weight_g', 'max_power_output', 'support_type'])]
class Frame extends Model
{
    /** @use HasFactory<FrameFactory> */
    use HasFactory;

    /** @return array{support_type: class-string<FrameSupportType>} */
    protected function casts(): array
    {
        return ['support_type' => FrameSupportType::class];
    }

    /** @return HasMany<FrameSlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(FrameSlot::class);
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}
