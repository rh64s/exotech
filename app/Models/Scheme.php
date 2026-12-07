<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'frame_id', 'name', 'description', 'official', 'completed'])]
class Scheme extends Model
{
    use HasFactory;

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->shared()->where('schemes.official', true)->where('schemes.completed', true);
    }

    #[Scope]
    protected function shared(Builder $query): void
    {
        $query->whereNull('schemes.user_id');
    }

    public function isShared(): bool
    {
        return $this->user_id === null;
    }

    public function isPublished(): bool
    {
        return $this->isShared() && $this->official && $this->completed;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function hasActiveOrders(): bool
    {
        return $this->orders()->whereIn('status', OrderStatus::active())->exists();
    }

    public function frame(): BelongsTo
    {
        return $this->belongsTo(Frame::class);
    }

    public function installations(): HasMany
    {
        return $this->hasMany(SchemeModule::class);
    }

    public function totalWeightGrams(): int
    {
        return $this->frame->module->weight_g + (int) $this->modules()->sum('modules.weight_g');
    }

    protected function casts(): array
    {
        return [
            'official' => 'boolean',
            'completed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(
            Module::class,
            'scheme_modules',
            'scheme_id',
            'module_id',
        )->withPivot('id', 'frame_slot_id');
    }
}
