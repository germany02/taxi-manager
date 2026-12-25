<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Services\RoleCatalog;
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
 * @property int|null $role_id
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
#[Fillable(['name', 'email', 'username', 'role', 'role_id', 'driver_id', 'owner_id', 'permissions', 'is_active', 'must_change_password', 'access_code_fingerprint', 'password'])]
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

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if ($user->role_id !== null) {
                return;
            }

            $roleId = Role::query()->where('slug', $user->role->value)->value('id');

            if (is_numeric($roleId)) {
                $user->role_id = (int) $roleId;
            }
        });

        static::created(function (User $user): void {
            if ($user->owner_id !== null || (! $user->isAdmin() && ! $user->isOwner())) {
                return;
            }

            $user->forceFill(['owner_id' => $user->id])->saveQuietly();
        });
    }

    public function hasOwnSpace(): bool
    {
        return $this->isAdmin() || $this->isOwner();
    }

    public function roleLabel(): string
    {
        $this->loadMissing('accessRole');

        $accessRole = $this->accessRole;

        return $accessRole instanceof Role ? $accessRole->name : $this->role->label();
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
        return $this->allows('users.view');
    }

    public function canManageRoles(): bool
    {
        return $this->isAdmin();
    }

    public function canOperate(): bool
    {
        if ($this->isAdmin() || $this->isOwner() || $this->isManager() || $this->isAccountant()) {
            return true;
        }

        return $this->allows('fleet.view')
            || $this->allows('receipts.view')
            || $this->allows('remittances.view')
            || $this->allows('expenses.view')
            || $this->allows('reports.view');
    }

    public function canWriteFleet(): bool
    {
        return $this->allows('fleet.create') || $this->allows('fleet.update') || $this->allows('fleet.delete');
    }

    public function canWriteFinance(): bool
    {
        return $this->allows('receipts.create') || $this->allows('receipts.update') || $this->allows('receipts.delete')
            || $this->allows('remittances.create') || $this->allows('remittances.update') || $this->allows('remittances.delete')
            || $this->allows('expenses.create') || $this->allows('expenses.update') || $this->allows('expenses.delete');
    }

    public function canViewFleet(): bool
    {
        return $this->allows('fleet.view') || $this->canWriteFleet();
    }

    public function canViewReceipts(): bool
    {
        return $this->allows('receipts.view') || $this->allows('receipts.create') || $this->allows('receipts.update');
    }

    public function canViewRemittances(): bool
    {
        return $this->allows('remittances.view') || $this->allows('remittances.create') || $this->allows('remittances.update');
    }

    public function canViewExpenses(): bool
    {
        return $this->allows('expenses.view') || $this->allows('expenses.create') || $this->allows('expenses.update');
    }

    public function canViewReports(): bool
    {
        return $this->allows('reports.view');
    }

    public function canViewFinance(): bool
    {
        return $this->canViewReceipts() || $this->canViewRemittances() || $this->canViewExpenses() || $this->canViewReports();
    }

    public function allows(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isOwner()) {
            return ! str_starts_with($permission, 'roles.') && ! str_starts_with($permission, 'permissions.');
        }

        if ($this->isDriver()) {
            return false;
        }

        if ($this->isAccountant() && is_array($this->permissions)) {
            $legacy = RoleCatalog::legacyKey($permission);

            if ($legacy !== null && array_key_exists($legacy, $this->permissions)) {
                return (bool) $this->permissions[$legacy];
            }
        }

        if ($this->role_id !== null) {
            $this->loadMissing('accessRole.permissions');

            return $this->accessRole?->permissions->contains('slug', $permission) ?? false;
        }

        if ($this->isManager()) {
            return ! str_starts_with($permission, 'users.')
                && ! str_starts_with($permission, 'roles.')
                && ! str_starts_with($permission, 'permissions.');
        }

        if ($this->isAccountant()) {
            return in_array($permission, [
                'fleet.view',
                'receipts.view',
                'remittances.view',
                'expenses.view',
                'reports.view',
            ], true);
        }

        return false;
    }

    public function permission(string $key): bool
    {
        return (bool) ($this->permissions[$key] ?? false);
    }

    public function accountantAllows(string $key, bool $default = true): bool
    {
        if (! $this->isAccountant()) {
            return false;
        }

        if ($this->permissions === null || ! array_key_exists($key, $this->permissions)) {
            return $default;
        }

        return (bool) $this->permissions[$key];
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
     * @return BelongsTo<Role, $this>
     */
    public function accessRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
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
