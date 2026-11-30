<?php

namespace App\Modules\SalesBySeller\Services;

class DailyBudgetMockService
{
    /**
     * Devuelve datos mock completos para Página 02 (Ppto por Vendedor - Hoy)
     * con las 4 vistas: Por Vendedor, Por Usuario, Participación y Reporte.
     *
     * @return array{
     *     updatedAtLabel: string,
     *     kpis: array{
     *         presupuesto: float,
     *         venta_total: float,
     *         venta_sin_bolsas: float,
     *         cumplimiento_pct: float
     *     },
     *     projection: array{
     *         expected_now_pct: float,
     *         estimated_close_pct: float
     *     },
     *     sellers: list<array{
     *         rank: int,
     *         name: string,
     *         presupuesto: float,
     *         venta: float,
     *         cumplimiento_pct: float|null,
     *         atenciones: int
     *     }>,
     *     categories: list<array{
     *         category: string,
     *         presupuesto: float,
     *         venta_total: float,
     *         venta_sin_bolsas: float,
     *         cumplimiento_pct: float
     *     }>
     * }
     */
    public function getDailyBudgetData(): array
    {
        $sellersRaw = [
            ['name' => 'Montero, Perla', 'presupuesto' => 1300.00, 'venta' => 1768.60, 'atenciones' => 21],
            ['name' => 'Tuanama, Anlly', 'presupuesto' => 1300.00, 'venta' => 1204.30, 'atenciones' => 14],
            ['name' => 'Farroñan, Maria', 'presupuesto' => 1200.00, 'venta' => 1031.00, 'atenciones' => 19],
            ['name' => 'Pelileo, Semira', 'presupuesto' => 2400.00, 'venta' => 1842.50, 'atenciones' => 23],
            ['name' => 'Oroche, Nicol', 'presupuesto' => 2100.00, 'venta' => 1289.30, 'atenciones' => 18],
            ['name' => 'Huanaco, Margot', 'presupuesto' => 2500.00, 'venta' => 1065.10, 'atenciones' => 8],
            ['name' => 'Sanchez, Alexandra', 'presupuesto' => 2500.00, 'venta' => 885.80, 'atenciones' => 10],
            ['name' => 'Chavez, Jackelin', 'presupuesto' => 2100.00, 'venta' => 600.70, 'atenciones' => 7],
            ['name' => 'Romaina, Lorena', 'presupuesto' => 2100.00, 'venta' => 504.40, 'atenciones' => 11],
            ['name' => 'Da Silva, Angela', 'presupuesto' => 2500.00, 'venta' => 416.40, 'atenciones' => 6],
            ['name' => 'Diaz, Diosi', 'presupuesto' => 2100.00, 'venta' => 304.60, 'atenciones' => 9],
            ['name' => 'Yumbo, Jandria', 'presupuesto' => 2500.00, 'venta' => 625.40, 'atenciones' => 14],
            ['name' => 'Venta Tienda', 'presupuesto' => 0.00, 'venta' => 366.00, 'atenciones' => 10],
        ];

        $sellers = [];
        $totalPpto = 0.0;
        $totalVenta = 0.0;

        foreach ($sellersRaw as $index => $row) {
            $totalPpto += $row['presupuesto'];
            $totalVenta += $row['venta'];
            $pct = $row['presupuesto'] > 0
                ? round(($row['venta'] / $row['presupuesto']) * 100, 1)
                : null;

            $sellers[] = [
                'rank' => $index + 1,
                'name' => $row['name'],
                'presupuesto' => $row['presupuesto'],
                'venta' => $row['venta'],
                'cumplimiento_pct' => $pct,
                'atenciones' => $row['atenciones'],
            ];
        }

        $ventaSinBolsas = round($totalVenta - 21.90, 2);
        $cumplimientoPct = round(($ventaSinBolsas / $totalPpto) * 100, 1);
        $expectedNowPct = 56.9;
        $estimatedClosePct = round(($cumplimientoPct / $expectedNowPct) * 100, 1);

        $categories = [
            [
                'category' => 'NIÑO',
                'presupuesto' => 3814.50,
                'venta_total' => 2258.20,
                'venta_sin_bolsas' => 2258.20,
                'cumplimiento_pct' => 59.2,
            ],
            [
                'category' => 'NIÑA',
                'presupuesto' => 3650.00,
                'venta_total' => 1883.40,
                'venta_sin_bolsas' => 1880.10,
                'cumplimiento_pct' => 51.6,
            ],
            [
                'category' => 'CABALLERO',
                'presupuesto' => 8600.00,
                'venta_total' => 4231.20,
                'venta_sin_bolsas' => 4221.50,
                'cumplimiento_pct' => 49.2,
            ],
            [
                'category' => 'DAMA',
                'presupuesto' => 7835.50,
                'venta_total' => 3063.70,
                'venta_sin_bolsas' => 3055.80,
                'cumplimiento_pct' => 39.1,
            ],
            [
                'category' => 'BEBE',
                'presupuesto' => 700.00,
                'venta_total' => 0.00,
                'venta_sin_bolsas' => 0.00,
                'cumplimiento_pct' => 0.0,
            ],
        ];

        return [
            'updatedAtLabel' => now('America/Lima')->locale('es')->translatedFormat('l, d \\d\\e F \\d\\e Y · h:i A'),
            'kpis' => [
                'presupuesto' => round($totalPpto, 2),
                'venta_total' => round($totalVenta, 2),
                'venta_sin_bolsas' => $ventaSinBolsas,
                'cumplimiento_pct' => $cumplimientoPct,
            ],
            'projection' => [
                'expected_now_pct' => $expectedNowPct,
                'estimated_close_pct' => $estimatedClosePct,
            ],
            'sellers' => $sellers,
            'categories' => $categories,
        ];
    }
}
