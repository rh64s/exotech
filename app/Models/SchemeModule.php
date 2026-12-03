<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $frame_slot_id
 * @property int $module_id
 */
#[Fillable(['module_id', 'frame_slot_id'])]
class SchemeModule extends Model
{
    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /** @return BelongsTo<FrameSlot, $this> */
    public function frameSlot(): BelongsTo
    {
        return $this->belongsTo(FrameSlot::class);
    }
}
