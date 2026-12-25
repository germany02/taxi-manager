<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class RoleCatalog
{
    /**
     * @return list<array{name: string, slug: string, description: string, module: string, action: string}>
     */
    public static function permissions(): array
    {
        $modules = [
            'fleet' => 'Chauffeurs, véhicules et affectations',
            'receipts' => 'Recettes',
            'remittances' => 'Versements',
            'expenses' => 'Dépenses',
            'reports' => 'Rapports',
            'users' => 'Utilisateurs',
            'roles' => 'Rôles',
            'permissions' => 'Permissions',
        ];

        $actions = [
            'view' => 'Consulter',
            'create' => 'Ajouter',
            'update' => 'Modifier',
            'delete' => 'Supprimer',
        ];

        $permissions = [];

        foreach ($modules as $module => $label) {
            foreach ($actions as $action => $actionLabel) {
                if ($module === 'reports' && $action !== 'view') {
                    continue;
                }

                $permissions[] = [
                    'name' => $actionLabel.' '.$label,
                    'slug' => $module.'.'.$action,
                    'description' => $actionLabel.' la rubrique '.$label.'.',
                    'module' => $module,
                    'action' => $action,
                ];
            }
        }

        return $permissions;
    }

    /**
     * @return list<array{name: string, slug: string, description: string, system_key: string, locked: bool, permissions: list<string>}>
     */
    public static function roles(): array
    {
        $operationalView = [
            'fleet.view',
            'receipts.view',
            'remittances.view',
            'expenses.view',
            'reports.view',
        ];

        $operationalWrite = [
            'fleet.create', 'fleet.update', 'fleet.delete',
            'receipts.create', 'receipts.update', 'receipts.delete',
            'remittances.create', 'remittances.update', 'remittances.delete',
            'expenses.create', 'expenses.update', 'expenses.delete',
        ];

        $administration = [
            'users.view', 'users.create', 'users.update', 'users.delete',
            'roles.view', 'roles.create', 'roles.update', 'roles.delete',
            'permissions.view', 'permissions.create', 'permissions.update', 'permissions.delete',
        ];

        return [
            [
                'name' => 'Administrateur',
                'slug' => 'admin',
                'description' => 'Gère la plateforme et les comptes propriétaires, et exploite uniquement son propre espace.',
                'system_key' => 'admin',
                'locked' => true,
                'permissions' => array_merge($administration, $operationalView, $operationalWrite, [
                    'users.view', 'users.create', 'users.update', 'users.delete',
                ]),
            ],
            [
                'name' => 'Propriétaire',
                'slug' => 'owner',
                'description' => 'Accès complet et exclusif à son propre espace.',
                'system_key' => 'owner',
                'locked' => true,
                'permissions' => array_merge($operationalView, $operationalWrite, [
                    'users.view', 'users.create', 'users.update', 'users.delete',
                ]),
            ],
            [
                'name' => 'Gestionnaire',
                'slug' => 'manager',
                'description' => 'Gère le parc et les finances de l\'espace propriétaire.',
                'system_key' => 'manager',
                'locked' => false,
                'permissions' => array_merge($operationalView, $operationalWrite),
            ],
            [
                'name' => 'Comptable',
                'slug' => 'accountant',
                'description' => 'Consulte les informations financières autorisées, sans écriture par défaut.',
                'system_key' => 'accountant',
                'locked' => false,
                'permissions' => $operationalView,
            ],
            [
                'name' => 'Chauffeur',
                'slug' => 'driver',
                'description' => 'Accède uniquement à ses informations personnelles et professionnelles.',
                'system_key' => 'driver',
                'locked' => true,
                'permissions' => [],
            ],
        ];
    }

    public static function seed(): void
    {
        $now = now();

        foreach (self::permissions() as $permission) {
            $existing = DB::table('permissions')->where('slug', $permission['slug'])->first();

            if ($existing === null) {
                DB::table('permissions')->insert([
                    ...$permission,
                    'is_system' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach (self::roles() as $role) {
            $existing = DB::table('roles')->where('slug', $role['slug'])->first();

            if ($existing === null) {
                $roleId = DB::table('roles')->insertGetId([
                    'name' => $role['name'],
                    'slug' => $role['slug'],
                    'description' => $role['description'],
                    'system_key' => $role['system_key'],
                    'is_system' => true,
                    'permissions_locked' => $role['locked'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $roleId = $existing->id;
            }

            $permissionIds = DB::table('permissions')->whereIn('slug', $role['permissions'])->pluck('id');

            foreach ($permissionIds as $permissionId) {
                $linked = DB::table('permission_role')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permissionId)
                    ->exists();

                if (! $linked) {
                    DB::table('permission_role')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                    ]);
                }
            }
        }

        foreach (DB::table('users')->select('id', 'role', 'role_id')->get() as $user) {
            if ($user->role_id !== null) {
                continue;
            }

            $roleId = DB::table('roles')->where('slug', $user->role)->value('id');

            if ($roleId !== null) {
                DB::table('users')->where('id', $user->id)->update(['role_id' => $roleId]);
            }
        }
    }

    public static function legacyKey(string $slug): ?string
    {
        return match (true) {
            $slug === 'receipts.view' => 'can_view_receipts',
            $slug === 'remittances.view' => 'can_view_remittances',
            $slug === 'expenses.view' => 'can_view_expenses',
            $slug === 'reports.view' => 'can_view_reports',
            $slug === 'fleet.view' => 'can_view_fleet',
            str_starts_with($slug, 'fleet.') => 'can_manage_fleet',
            str_starts_with($slug, 'receipts.'),
            str_starts_with($slug, 'remittances.'),
            str_starts_with($slug, 'expenses.') => 'can_write_finance',
            default => null,
        };
    }
}
