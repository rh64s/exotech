<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $surname
 * @property string|null $patronymic
 * @property string|null $phone
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property int $role_id
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property bool $blocked
 */
#[Fillable([
    'surname',
    'name',
    'patronymic',
    'email',
    'password',
    'phone',
    'role_id',
    'blocked',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const SUPPORT_ROLES = ['expert', 'admin'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public const PASSWORD_REGEX_VALIDATION = 'regex:/^[0-9a-zA-Z%:\.,\(\)\[\]\{\};\*\!\/<>\_\-\–@#\$\?\&\^]+$/';
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the role assigned to the user.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Get the support tickets opened by the user.
     *
     * @return HasMany<Chat, $this>
     */
    public function chats(): HasMany
    {
        return $this->hasMany(Chat::class, 'client_id');
    }

    /**
     * Get the messages posted by the user.
     *
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Get the schemes owned by the user.
     *
     * @return HasMany<Scheme, $this>
     */
    public function schemes(): HasMany
    {
        return $this->hasMany(Scheme::class);
    }

    /**
     * Get the orders placed by the user.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get user wishlist
     *
     * @return BelongsToMany<Module, $this>
     */
    public function wishlist(): BelongsToMany
    {
        return $this->belongsToMany(
            Module::class,
            'wishlist',
            'user_id',
            'module_id',
        )->withTimestamps();
    }

    public function hasRole(string $role): bool
    {
        return $this->role?->name === $role;
    }

    public function isSupportStaff(): bool
    {
        return in_array($this->role?->name, self::SUPPORT_ROLES, true);
    }
}
