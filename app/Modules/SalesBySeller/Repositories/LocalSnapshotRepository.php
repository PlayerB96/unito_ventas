<?php

namespace App\Modules\SalesBySeller\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LocalSnapshotRepository
{
    /**
     * @return Collection<int, object{usuario_infosap: string, usuario_ppto: string, usuario_global: string}>
     */
    public function allCatalogoUsuario(): Collection
    {
        return DB::table('catalogo_usuario')
            ->select(['usuario_infosap', 'usuario_ppto', 'usuario_global'])
            ->get();
    }

    /**
     * @param  list<string>|null  $usuariosPpto
     * @return Collection<int, object{fecha: string, usuario_ppto: string, monto: float}>
     */
    public function presupuestoUsuarioBetween(
        string $localCode,
        CarbonInterface $from,
        CarbonInterface $to,
        ?array $usuariosPpto = null,
    ): Collection {
        $query = DB::table('sync_presupuesto_usuario')
            ->select(['fecha', 'usuario_ppto', 'monto'])
            ->where('local_code', $localCode)
            ->whereBetween('fecha', [$from->toDateString(), $to->toDateString()]);

        if ($usuariosPpto !== null) {
            $query->whereIn('usuario_ppto', $usuariosPpto);
        }

        return $query->get()->map(function (object $row): object {
            return (object) [
                'fecha' => (string) $row->fecha,
                'usuario_ppto' => (string) $row->usuario_ppto,
                'monto' => (float) $row->monto,
            ];
        });
    }

    public function presupuestoHoy(
        string $localCode,
        CarbonInterface $day,
        ?array $usuariosPpto = null,
    ): float {
        $query = DB::table('sync_presupuesto_usuario')
            ->where('local_code', $localCode)
            ->whereDate('fecha', $day->toDateString());

        if ($usuariosPpto !== null) {
            $query->whereIn('usuario_ppto', $usuariosPpto);
        }

        return (float) $query->sum('monto');
    }

    /**
     * @param  Collection<int, object{usuario_ppto: string, fecha: string, monto: float}>  $rows
     */
    public function replacePresupuestoUsuario(
        string $localCode,
        CarbonInterface $from,
        CarbonInterface $to,
        Collection $rows,
        CarbonInterface $syncedAt,
    ): int {
        return DB::transaction(function () use ($localCode, $from, $to, $rows, $syncedAt): int {
            DB::table('sync_presupuesto_usuario')
                ->where('local_code', $localCode)
                ->whereBetween('fecha', [$from->toDateString(), $to->toDateString()])
                ->delete();

            if ($rows->isEmpty()) {
                return 0;
            }

            $payload = $rows->map(function (object $row) use ($localCode, $syncedAt): array {
                return [
                    'local_code' => $localCode,
                    'usuario_ppto' => $row->usuario_ppto,
                    'fecha' => $row->fecha,
                    'monto' => $row->monto,
                    'synced_at' => $syncedAt,
                    'created_at' => $syncedAt,
                    'updated_at' => $syncedAt,
                ];
            })->all();

            foreach (array_chunk($payload, 500) as $chunk) {
                DB::table('sync_presupuesto_usuario')->insert($chunk);
            }

            return count($payload);
        });
    }

    /**
     * @return Collection<int, object{fecha: string, usuario_infosap: string, monto: float}>
     */
    public function ventaDiariaBetween(
        CarbonInterface $from,
        CarbonInterface $to,
    ): Collection {
        return DB::table('snapshot_venta_diaria')
            ->select(['fecha', 'usuario_infosap', 'monto'])
            ->whereBetween('fecha', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->map(function (object $row): object {
                return (object) [
                    'fecha' => (string) $row->fecha,
                    'usuario_infosap' => (string) $row->usuario_infosap,
                    'monto' => (float) $row->monto,
                ];
            });
    }

    /**
     * @param  Collection<int, object{fecha: string, usuario_infosap: string, monto: float}>  $rows
     */
    public function replaceVentaDiaria(
        CarbonInterface $from,
        CarbonInterface $to,
        Collection $rows,
        CarbonInterface $syncedAt,
    ): int {
        return DB::transaction(function () use ($from, $to, $rows, $syncedAt): int {
            DB::table('snapshot_venta_diaria')
                ->whereBetween('fecha', [$from->toDateString(), $to->toDateString()])
                ->delete();

            if ($rows->isEmpty()) {
                return 0;
            }

            $payload = $rows->map(function (object $row) use ($syncedAt): array {
                return [
                    'fecha' => $row->fecha,
                    'usuario_infosap' => $row->usuario_infosap,
                    'monto' => $row->monto,
                    'synced_at' => $syncedAt,
                    'created_at' => $syncedAt,
                    'updated_at' => $syncedAt,
                ];
            })->all();

            foreach (array_chunk($payload, 500) as $chunk) {
                DB::table('snapshot_venta_diaria')->insert($chunk);
            }

            return count($payload);
        });
    }

    public function markSyncSuccess(string $clave, int $rowsSynced, CarbonInterface $at): void
    {
        DB::table('sync_meta')->updateOrInsert(
            ['clave' => $clave],
            [
                'last_success_at' => $at,
                'last_error' => null,
                'rows_synced' => $rowsSynced,
                'updated_at' => $at,
                'created_at' => $at,
            ],
        );
    }

    public function markSyncFailure(string $clave, string $error, CarbonInterface $at): void
    {
        $existing = DB::table('sync_meta')->where('clave', $clave)->first();

        DB::table('sync_meta')->updateOrInsert(
            ['clave' => $clave],
            [
                'last_success_at' => $existing->last_success_at ?? null,
                'last_error' => $error,
                'rows_synced' => (int) ($existing->rows_synced ?? 0),
                'updated_at' => $at,
                'created_at' => $existing->created_at ?? $at,
            ],
        );
    }

    /**
     * @return array{last_success_at: string|null, last_error: string|null, rows_synced: int}|null
     */
    public function syncMeta(string $clave): ?array
    {
        $row = DB::table('sync_meta')->where('clave', $clave)->first();

        if ($row === null) {
            return null;
        }

        return [
            'last_success_at' => $row->last_success_at !== null ? (string) $row->last_success_at : null,
            'last_error' => $row->last_error !== null ? (string) $row->last_error : null,
            'rows_synced' => (int) $row->rows_synced,
        ];
    }
}
