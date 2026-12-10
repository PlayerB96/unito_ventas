<?php

namespace App\Modules\SalesBySeller\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TiendaSalesRepository
{
    public const SP_VENTA_DIARIA_USUARIO = 'dbo.usp_unito_ventas_venta_diaria_usuario';

    /**
     * Venta diaria por Usuario Infosap (hoy-7 … hoy-1), sin bolsas.
     * Origen: SP Unito en sqlsrv_tienda.
     *
     * @return Collection<int, object{fecha: string, usuario_infosap: string, monto: float}>
     */
    public function ventaDiariaPorUsuario(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $rows = DB::connection('sqlsrv_tienda')->select(
            'EXEC '.self::SP_VENTA_DIARIA_USUARIO.' @from = ?, @to = ?',
            [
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
                'fecha' => (string) $fecha,
                'usuario_infosap' => (string) $row->usuario_infosap,
                'monto' => (float) $row->monto,
            ];
        });
    }
}
