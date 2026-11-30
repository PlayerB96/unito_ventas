<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $catalog = [
            [
                'name' => 'modulo.ventas_vendedor',
                'label' => 'Módulo Ventas por Vendedor',
                'description' => 'Habilita el acceso general al módulo BI de Ventas por Vendedor.',
                'category' => 'modulo',
                'coordinator_default' => true,
            ],
            [
                'name' => 'vista.ventas_vendedor.inicio',
                'label' => 'Inicio (Últimos 7 días)',
                'description' => 'Página 01: Venta Últimos 7 días vs Presupuesto, filtros por segmento y gráficos.',
                'category' => 'vista',
                'coordinator_default' => true,
            ],
            [
                'name' => 'vista.ventas_vendedor.ppto_vendedor',
                'label' => 'Ppto por Vendedor (Hoy)',
                'description' => 'Página 02: Cumplimiento en tiempo real, proyección A/B y las 4 pestañas operativas.',
                'category' => 'vista',
                'coordinator_default' => true,
            ],
            [
                'name' => 'accion.ventas_vendedor.exportar_reporte',
                'label' => 'Exportar imagen para WhatsApp',
                'description' => 'Permite copiar o descargar la imagen compacta de la pestaña Reporte.',
                'category' => 'accion',
                'coordinator_default' => true,
            ],
            [
                'name' => 'accion.sistema.forzar_refresco',
                'label' => 'Forzar recarga de caché central',
                'description' => 'Permite limpiar la caché local LAN y consultar nuevamente las bases centrales.',
                'category' => 'accion',
                'coordinator_default' => false,
            ],
        ];

        $allPermissionNames = [];
        $coordinatorPermissionNames = [];

        foreach ($catalog as $item) {
            $permission = Permission::updateOrCreate(
                ['name' => $item['name'], 'guard_name' => 'web'],
                [
                    'label' => $item['label'],
                    'description' => $item['description'],
                    'category' => $item['category'],
                ],
            );

            $allPermissionNames[] = $permission->name;

            if ($item['coordinator_default']) {
                $coordinatorPermissionNames[] = $permission->name;
            }
        }

        $adminRole = Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $coordinatorRole = Role::firstOrCreate(['name' => 'coordinador', 'guard_name' => 'web']);

        $adminRole->syncPermissions($allPermissionNames);
        $coordinatorRole->syncPermissions($coordinatorPermissionNames);

        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrador Tienda',
                'email' => 'admin@unito.local',
                'password' => Hash::make('admin123'),
            ],
        );
        $admin->syncRoles([$adminRole]);

        $coordinator = User::updateOrCreate(
            ['username' => 'coordinador'],
            [
                'name' => 'Carlos Mendoza',
                'email' => 'coordinador@unito.local',
                'password' => Hash::make('coord123'),
            ],
        );
        $coordinator->syncRoles([$coordinatorRole]);
    }
}
