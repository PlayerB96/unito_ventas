<?php

namespace App\Modules\SalesBySeller\Services;

use App\Core\Services\StoreConfigService;
use App\Modules\SalesBySeller\Repositories\CentralBudgetRepository;
use App\Modules\SalesBySeller\Repositories\LocalSnapshotRepository;
use App\Modules\SalesBySeller\Repositories\TiendaSalesRepository;
use Carbon\Carbon;
use Throwable;

class ReportsSyncService
{
    public const META_PRESUPUESTO_USUARIO = 'presupuesto_usuario';

    public const META_VENTA_DIARIA = 'venta_diaria';

    public function __construct(
        private readonly StoreConfigService $storeConfig,
        private readonly CentralBudgetRepository $centralBudgetRepository,
        private readonly TiendaSalesRepository $tiendaSalesRepository,
        private readonly LocalSnapshotRepository $localSnapshotRepository,
    ) {}

    /**
     * Sync venta (LAN) + presupuesto (central). Cada paso es independiente.
     *
     * @return array{
     *     ok: bool,
     *     venta: array{ok: bool, local_code: string, rows: int, from: string, to: string, message: string},
     *     presupuesto: array{ok: bool, local_code: string, rows: int, from: string, to: string, message: string}
     * }
     */
    public function syncAll(?Carbon $now = null): array
    {
        $now = ($now ?? now('America/Lima'))->copy();

        $venta = $this->syncVentaDiaria($now);
        $presupuesto = $this->syncPresupuestoUsuario($now);

        return [
            'ok' => $venta['ok'] && $presupuesto['ok'],
            'venta' => $venta,
            'presupuesto' => $presupuesto,
        ];
    }

    /**
     * @return array{ok: bool, local_code: string, rows: int, from: string, to: string, message: string}
     */
    public function syncVentaDiaria(?Carbon $now = null): array
    {
        $now = ($now ?? now('America/Lima'))->copy();
        $localCode = $this->storeConfig->resolveLocalCode();
        $from = $now->copy()->subDays(7)->startOfDay();
        $to = $now->copy()->subDay()->startOfDay();

        try {
            $rows = $this->tiendaSalesRepository->ventaDiariaPorUsuario($from, $to);
            $count = $this->localSnapshotRepository->replaceVentaDiaria($from, $to, $rows, $now);
            $this->localSnapshotRepository->markSyncSuccess(self::META_VENTA_DIARIA, $count, $now);

            return [
                'ok' => true,
                'local_code' => $localCode,
                'rows' => $count,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'message' => "Sincronizados {$count} registros de venta diaria (LAN).",
            ];
        } catch (Throwable $e) {
            $this->localSnapshotRepository->markSyncFailure(
                self::META_VENTA_DIARIA,
                $e->getMessage(),
                $now,
            );

            return [
                'ok' => false,
                'local_code' => $localCode,
                'rows' => 0,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * @return array{ok: bool, local_code: string, rows: int, from: string, to: string, message: string}
     */
    public function syncPresupuestoUsuario(?Carbon $now = null): array
    {
        $now = ($now ?? now('America/Lima'))->copy();
        $localCode = $this->storeConfig->resolveLocalCode();
        $from = $now->copy()->startOfMonth();
        $to = $now->copy()->addMonthNoOverflow()->endOfMonth();

        try {
            $rows = $this->centralBudgetRepository->fetchPresupuestoUsuario($localCode, $from, $to);
            $count = $this->localSnapshotRepository->replacePresupuestoUsuario(
                $localCode,
                $from,
                $to,
                $rows,
                $now,
            );
            $this->localSnapshotRepository->markSyncSuccess(self::META_PRESUPUESTO_USUARIO, $count, $now);

            return [
                'ok' => true,
                'local_code' => $localCode,
                'rows' => $count,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'message' => "Sincronizados {$count} registros de presupuesto para {$localCode}.",
            ];
        } catch (Throwable $e) {
            $this->localSnapshotRepository->markSyncFailure(
                self::META_PRESUPUESTO_USUARIO,
                $e->getMessage(),
                $now,
            );

            return [
                'ok' => false,
                'local_code' => $localCode,
                'rows' => 0,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'message' => $e->getMessage(),
            ];
        }
    }
}
