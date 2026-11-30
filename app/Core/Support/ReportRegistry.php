<?php

namespace App\Core\Support;

use App\Models\User;

class ReportRegistry
{
    /**
     * Registro central de módulos BI disponibles en la plataforma de tienda.
     *
     * @return list<array{
     *     key: string,
     *     label: string,
     *     permission: string,
     *     items: list<array{label: string, route: string, permission: string}>
     * }>
     */
    public function modules(): array
    {
        return [
            [
                'key' => 'sales-by-seller',
                'label' => 'Ventas por Vendedor',
                'permission' => 'modulo.ventas_vendedor',
                'items' => [
                    [
                        'label' => 'Inicio (Últ. 7 días)',
                        'route' => 'reports.sales-by-seller.overview',
                        'permission' => 'vista.ventas_vendedor.inicio',
                    ],
                    [
                        'label' => 'Ppto por Vendedor',
                        'route' => 'reports.sales-by-seller.daily-budget',
                        'permission' => 'vista.ventas_vendedor.ppto_vendedor',
                    ],
                ],
            ],
        ];
    }

    /**
     * Filtra módulos y vistas según los permisos del usuario autenticado.
     * El rol administrador siempre ve todos los reportes.
     *
     * @return list<array{
     *     key: string,
     *     label: string,
     *     items: list<array{label: string, route: string}>
     * }>
     */
    public function modulesFor(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $isAdmin = $user->hasRole('administrador');
        $result = [];

        foreach ($this->modules() as $module) {
            if (! $isAdmin && ! $user->can($module['permission'])) {
                continue;
            }

            $visibleItems = [];
            foreach ($module['items'] as $item) {
                if ($isAdmin || $user->can($item['permission'])) {
                    $visibleItems[] = [
                        'label' => $item['label'],
                        'route' => $item['route'],
                    ];
                }
            }

            if ($visibleItems !== []) {
                $result[] = [
                    'key' => $module['key'],
                    'label' => $module['label'],
                    'items' => $visibleItems,
                ];
            }
        }

        return $result;
    }

    public function firstAccessibleRouteFor(User $user): ?string
    {
        $modules = $this->modulesFor($user);

        return $modules[0]['items'][0]['route'] ?? null;
    }
}
