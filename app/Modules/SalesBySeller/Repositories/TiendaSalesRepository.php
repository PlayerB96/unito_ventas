<?php

namespace App\Modules\SalesBySeller\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TiendaSalesRepository
{
    public const SP_VENTA_DIARIA_USUARIO_NAME = 'usp_unito_ventas_venta_diaria_usuario';

    /**
     * Nombre calificado schema.sp según DB_TIENDA_SCHEMA (default unito_ventas).
     */
    public static function spVentaDiariaUsuario(): string
    {
        $schema = (string) config('database.connections.sqlsrv_tienda.unito_schema', 'unito_ventas');

        if ($schema === '' || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $schema) !== 1) {
            throw new InvalidArgumentException('DB_TIENDA_SCHEMA inválido: use un identificador SQL simple (ej. unito_ventas).');
        }

        return $schema.'.'.self::SP_VENTA_DIARIA_USUARIO_NAME;
    }

    /**
     * Venta diaria por Usuario Infosap (hoy-7 … hoy-1), sin bolsas.
     * Origen: SP Unito en sqlsrv_tienda (schema unito_ventas).
     *
     * @return Collection<int, object{fecha: string, usuario_infosap: string, monto: float}>
     */
    public function ventaDiariaPorUsuario(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $rows = DB::connection('sqlsrv_tienda')->select(
            'EXEC '.self::spVentaDiariaUsuario().' @from = ?, @to = ?',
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
