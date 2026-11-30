<?php

namespace App\Core\Services;

use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionCatalogService
{
    /**
     * @return list<array{
     *     id: int,
     *     name: string,
     *     label: string,
     *     description: string,
     *     category: string,
     *     assigned_to_coordinator: bool
     * }>
     */
    public function listCatalog(): array
    {
        $coordinator = Role::where('name', 'coordinador')->where('guard_name', 'web')->first();
        $coordinatorPermissions = $coordinator
            ? $coordinator->permissions()->pluck('name')->all()
            : [];

        return Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(function (Permission $permission) use ($coordinatorPermissions): array {
                return [
                    'id' => (int) $permission->getKey(),
                    'name' => $permission->name,
                    'label' => (string) ($permission->getAttribute('label') ?: $permission->name),
                    'description' => (string) ($permission->getAttribute('description') ?: ''),
                    'category' => (string) ($permission->getAttribute('category') ?: 'vista'),
                    'assigned_to_coordinator' => in_array($permission->name, $coordinatorPermissions, true),
                ];
            })
            ->values()
            ->all();
    }

    public function setCoordinatorPermission(int $permissionId, bool $enabled): void
    {
        $permission = Permission::query()->findOrFail($permissionId);
        $coordinator = Role::firstOrCreate(['name' => 'coordinador', 'guard_name' => 'web']);

        if ($enabled) {
            $coordinator->givePermissionTo($permission);
        } else {
            $coordinator->revokePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function createPermission(string $name, string $label, string $description, string $category, bool $assignToCoordinator): PermissionContract
    {
        $permission = Permission::create([
            'name' => $name,
            'guard_name' => 'web',
            'label' => $label,
            'description' => $description,
            'category' => $category,
        ]);

        $admin = Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $admin->givePermissionTo($permission);

        if ($assignToCoordinator) {
            $coordinator = Role::firstOrCreate(['name' => 'coordinador', 'guard_name' => 'web']);
            $coordinator->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $permission;
    }

    public function deletePermission(int $permissionId): void
    {
        $permission = Permission::query()->findOrFail($permissionId);
        $permission->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
