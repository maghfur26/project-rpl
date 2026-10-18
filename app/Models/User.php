<?php

namespace App\Models;

use App\Enums\AktifStatus;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

/**
 * @property Role $role
 * @property AktifStatus $status
 */
#[Fillable(['nama', 'no_hp', 'email', 'password'])]
#[Hidden(['password_hash', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the name of the password column (legacy `password` writes alias to it).
     */
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    /**
     * Legacy alias: reads/writes of `password` map onto `password_hash`.
     *
     * @return Attribute<string, mixed>
     */
    protected function password(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                $value = $this->attributes['password_hash'] ?? null;

                return is_string($value) ? $value : null;
            },
            set: function (mixed $value): array {
                return [
                    'password_hash' => is_string($value) && ! Hash::isHashed($value) ? Hash::make($value) : $value,
                ];
            },
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'status' => AktifStatus::class,
            'password_hash' => 'hashed',
        ];
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return HasMany<InAppNotification, $this> */
    public function inAppNotifications(): HasMany
    {
        return $this->hasMany(InAppNotification::class);
    }
}
