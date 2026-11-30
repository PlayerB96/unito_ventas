<?php

namespace App\Modules\SalesBySeller\Services;

class SalesOverviewMockService
{
    /**
     * Devuelve datos mock estructurados para Página 01 (Últimos 7 días)
     * con desglose por segmento (ALL, CABALLERO, DAMA, NIÑOS).
     *
     * @return array{
     *     updatedAtLabel: string,
     *     monthLabel: string,
     *     segments: list<string>,
     *     datasets: array<string, array{
     *         kpis: array{
     *             venta_7d: int,
     *             presupuesto_7d: int,
     *             diferencia: int,
     *             presupuesto_hoy: int
     *         },
     *         days: list<array{
     *             dow: string,
     *             day: string,
     *             presupuesto: int,
     *             venta: int,
     *             diferencia: int,
     *             diferencia_pct: int
     *         }>
     *     }>
     * }
     */
    public function getOverviewData(): array
    {
        $allDays = [
            ['dow' => 'lu', 'day' => '23', 'presupuesto' => 24608, 'venta' => 15564],
            ['dow' => 'ma', 'day' => '24', 'presupuesto' => 20850, 'venta' => 17950],
            ['dow' => 'mi', 'day' => '25', 'presupuesto' => 21344, 'venta' => 17508],
            ['dow' => 'ju', 'day' => '26', 'presupuesto' => 18902, 'venta' => 15113],
            ['dow' => 'vi', 'day' => '27', 'presupuesto' => 32243, 'venta' => 21339],
            ['dow' => 'sá', 'day' => '28', 'presupuesto' => 48566, 'venta' => 35545],
            ['dow' => 'do', 'day' => '29', 'presupuesto' => 30920, 'venta' => 19262],
        ];

        $caballeroDays = [
            ['dow' => 'lu', 'day' => '23', 'presupuesto' => 10200, 'venta' => 6120],
            ['dow' => 'ma', 'day' => '24', 'presupuesto' => 8650, 'venta' => 7210],
            ['dow' => 'mi', 'day' => '25', 'presupuesto' => 8900, 'venta' => 6980],
            ['dow' => 'ju', 'day' => '26', 'presupuesto' => 7800, 'venta' => 5940],
            ['dow' => 'vi', 'day' => '27', 'presupuesto' => 13400, 'venta' => 8560],
            ['dow' => 'sá', 'day' => '28', 'presupuesto' => 20100, 'venta' => 14250],
            ['dow' => 'do', 'day' => '29', 'presupuesto' => 12800, 'venta' => 7640],
        ];

        $damaDays = [
            ['dow' => 'lu', 'day' => '23', 'presupuesto' => 9408, 'venta' => 6444],
            ['dow' => 'ma', 'day' => '24', 'presupuesto' => 7900, 'venta' => 8420],
            ['dow' => 'mi', 'day' => '25', 'presupuesto' => 8144, 'venta' => 7328],
            ['dow' => 'ju', 'day' => '26', 'presupuesto' => 7202, 'venta' => 7650],
            ['dow' => 'vi', 'day' => '27', 'presupuesto' => 12343, 'venta' => 8979],
            ['dow' => 'sá', 'day' => '28', 'presupuesto' => 18566, 'venta' => 14895],
            ['dow' => 'do', 'day' => '29', 'presupuesto' => 11820, 'venta' => 8122],
        ];

        $ninosDays = [
            ['dow' => 'lu', 'day' => '23', 'presupuesto' => 5000, 'venta' => 3000],
            ['dow' => 'ma', 'day' => '24', 'presupuesto' => 4300, 'venta' => 2320],
            ['dow' => 'mi', 'day' => '25', 'presupuesto' => 4300, 'venta' => 3200],
            ['dow' => 'ju', 'day' => '26', 'presupuesto' => 3900, 'venta' => 1523],
            ['dow' => 'vi', 'day' => '27', 'presupuesto' => 6500, 'venta' => 3800],
            ['dow' => 'sá', 'day' => '28', 'presupuesto' => 9900, 'venta' => 6400],
            ['dow' => 'do', 'day' => '29', 'presupuesto' => 6300, 'venta' => 3500],
        ];

        return [
            'updatedAtLabel' => now('America/Lima')->locale('es')->translatedFormat('l, d \\d\\e F \\d\\e Y · h:i A'),
            'monthLabel' => 'noviembre',
            'segments' => ['CABALLERO', 'DAMA', 'NIÑOS'],
            'datasets' => [
                'ALL' => $this->buildDataset($allDays, 24599),
                'CABALLERO' => $this->buildDataset($caballeroDays, 10250),
                'DAMA' => $this->buildDataset($damaDays, 9420),
                'NIÑOS' => $this->buildDataset($ninosDays, 4929),
            ],
        ];
    }

    /**
     * @param  list<array{dow: string, day: string, presupuesto: int, venta: int}>  $rawDays
     * @return array{
     *     kpis: array{venta_7d: int, presupuesto_7d: int, diferencia: int, presupuesto_hoy: int},
     *     days: list<array{dow: string, day: string, presupuesto: int, venta: int, diferencia: int, diferencia_pct: int}>
     * }
     */
    private function buildDataset(array $rawDays, int $presupuestoHoy): array
    {
        $days = [];
        $venta7d = 0;
        $presupuesto7d = 0;

        foreach ($rawDays as $item) {
            $diff = $item['venta'] - $item['presupuesto'];
            $pct = $item['presupuesto'] > 0
                ? (int) round(($diff / $item['presupuesto']) * 100)
                : 0;

            $venta7d += $item['venta'];
            $presupuesto7d += $item['presupuesto'];

            $days[] = [
                'dow' => $item['dow'],
                'day' => $item['day'],
                'presupuesto' => $item['presupuesto'],
                'venta' => $item['venta'],
                'diferencia' => $diff,
                'diferencia_pct' => $pct,
            ];
        }

        return [
            'kpis' => [
                'venta_7d' => $venta7d,
                'presupuesto_7d' => $presupuesto7d,
                'diferencia' => $venta7d - $presupuesto7d,
                'presupuesto_hoy' => $presupuestoHoy,
            ],
            'days' => $days,
        ];
    }
}
