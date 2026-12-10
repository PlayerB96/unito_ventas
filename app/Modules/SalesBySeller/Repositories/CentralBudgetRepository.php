<?php

namespace App\Modules\SalesBySeller\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CentralBudgetRepository
{
    /**
     * Presupuesto por usuario/día desde PPTOXBASE_2019 (solo sync).
     *
     * @return Collection<int, object{usuario_ppto: string, fecha: string, monto: float}>
     */
    public function fetchPresupuestoUsuario(
        string $localCode,
        CarbonInterface $from,
        CarbonInterface $to,
    ): Collection {
        $rows = DB::connection('sqlsrv_central')->select(
            <<<'SQL'
                SELECT
                    LTRIM(RTRIM(USUARIO)) AS usuario_ppto,
                    CONVERT(date, Fecha) AS fecha,
                    CAST(PPTO AS float) AS monto
                FROM dbo.PPTOXBASE_2019
                WHERE Local = ?
                  AND CONVERT(date, Fecha) BETWEEN ? AND ?
                ORDER BY Fecha, USUARIO
            SQL,
            [
                $localCode,
                $from->toDateString(),
                $to->toDateString(),
            ],
        );

        return collect($rows)->map(function (object $row): object {
            $fecha = $row->fecha;
            if ($fecha instanceof \DateTimeInterface) {
                $fecha = $fecha->format('Y-m-d');
            }

            return (object) [
                'usuario_ppto' => (string) $row->usuario_ppto,
                'fecha' => (string) $fecha,
                'monto' => (float) $row->monto,
            ];
        });
    }
}
