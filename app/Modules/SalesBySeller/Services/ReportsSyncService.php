<?php

namespace App\Modules\SalesBySeller\Services;

use App\Core\Services\StoreConfigService;
use App\Modules\SalesBySeller\Repositories\CentralBudgetRepository;
use App\Modules\SalesBySeller\Repositories\LocalSnapshotRepository;
use Carbon\Carbon;
use Throwable;

class ReportsSyncService
{
    public const META_PRESUPUESTO_USUARIO = 'presupuesto_usuario';

    public function __construct(
        private readonly StoreConfigService $storeConfig,
        private readonly CentralBudgetRepository $centralBudgetRepository,
        private readonly LocalSnapshotRepository $localSnapshotRepository,
    ) {}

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
