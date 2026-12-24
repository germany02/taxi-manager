<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $username
 * @property UserRole $role
 * @property int|null $driver_id
 * @property int|null $owner_id
 * @property array<string, bool>|null $permissions
 * @property bool $is_active
 * @property bool $must_change_password
 * @property string|null $access_code_fingerprint
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'username', 'role', 'driver_id', 'owner_id', 'permissions', 'is_active', 'must_change_password', 'access_code_fingerprint', 'password'])]
#[Hidden(['password', 'remember_token', 'access_code_fingerprint'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'permissions' => 'array',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function usesAccessCode(): bool
    {
        return $this->isDriver() || $this->isAccountant();
    }

    public static function hasAnotherActiveAdmin(User $user): bool
    {
        return static::query()
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->exists();
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    public function isManager(): bool
    {
        return $this->role === UserRole::Manager;
    }

    public function isAccountant(): bool
    {
        return $this->role === UserRole::Accountant;
    }

    public function isDriver(): bool
    {
        return $this->role === UserRole::Driver;
    }

    public function canManageUsers(): bool
    {
        return $this->isAdmin() || $this->isOwner();
    }

    public function canWriteFleet(): bool
    {
        if ($this->isAdmin() || $this->isOwner() || $this->isManager()) {
            return true;
        }

        return $this->isAccountant() && $this->permission('can_manage_fleet');
    }

    public function canWriteFinance(): bool
    {
        if ($this->isAdmin() || $this->isOwner() || $this->isManager()) {
            return true;
        }

        return $this->isAccountant() && $this->permission('can_write_finance');
    }

    public function permission(string $key): bool
    {
        return (bool) ($this->permissions[$key] ?? false);
    }

    public function homeRoute(): string
    {
        return $this->isDriver() ? 'driver.space' : 'home';
    }

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(self::class, 'owner_id');
    }

    /**
     * @return HasMany<User, $this>
     */
    public function collaborators(): HasMany
    {
        return $this->hasMany(self::class, 'owner_id');
    }

    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
