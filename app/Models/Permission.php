<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'slug', 'description', 'module', 'action', 'is_system'])]
class Permission extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'view' => 'Consulter',
            'create' => 'Ajouter',
            'update' => 'Modifier',
            'delete' => 'Supprimer',
            default => $this->action,
        };
    }

    public function moduleLabel(): string
    {
        return match ($this->module) {
            'fleet' => 'Chauffeurs, véhicules et affectations',
            'receipts' => 'Recettes',
            'remittances' => 'Versements',
            'expenses' => 'Dépenses',
            'reports' => 'Rapports',
            'users' => 'Utilisateurs',
            'roles' => 'Rôles',
            'permissions' => 'Permissions',
            default => $this->module,
        };
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
