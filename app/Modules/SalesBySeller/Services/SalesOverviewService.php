<?php

namespace App\Modules\SalesBySeller\Services;

use App\Core\Services\StoreConfigService;
use App\Modules\SalesBySeller\Repositories\LocalSnapshotRepository;
use App\Modules\SalesBySeller\Repositories\TiendaSalesRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Throwable;

class SalesOverviewService
{
    /** @var list<string> */
    private const SEGMENTS = ['CABALLERO', 'DAMA', 'NIÑOS'];

    public function __construct(
        private readonly StoreConfigService $storeConfig,
        private readonly TiendaSalesRepository $tiendaSalesRepository,
        private readonly LocalSnapshotRepository $localSnapshotRepository,
    ) {}

    /**
     * @return array{
     *     updatedAtLabel: string,
     *     monthLabel: string,
     *     segments: list<string>,
     *     datasets: array<string, array{
     *         kpis: array{venta_7d: int|null, presupuesto_7d: int, diferencia: int|null, presupuesto_hoy: int},
     *         days: list<array{dow: string, day: string, presupuesto: int, venta: int|null, diferencia: int|null, diferencia_pct: int|null}>
     *     }>,
     *     errors: array{venta: string|null},
     *     sources: array{
     *         venta_7d: array{rows: list<array{label: string, value: string}>},
     *         presupuesto_7d: array{rows: list<array{label: string, value: string}>},
     *         diferencia: array{rows: list<array{label: string, value: string}>},
     *         presupuesto_hoy: array{rows: list<array{label: string, value: string}>}
     *     },
     *     sync: array{
     *         last_success_at: string|null,
     *         last_success_label: string|null,
     *         is_stale: bool,
     *         has_budget: bool,
     *         alert_hours: int,
     *         last_error: string|null
     *     }
     * }
     */
    public function getOverviewData(?Carbon $now = null): array
    {
        $now = ($now ?? now('America/Lima'))->copy()->locale('es');
        $from = $now->copy()->subDays(7)->startOfDay();
        $to = $now->copy()->subDay()->startOfDay();
        $localCode = $this->storeConfig->resolveLocalCode();

        $catalog = $this->localSnapshotRepository->allCatalogoUsuario();
        $infosapToGlobal = $this->mapInfosapToGlobal($catalog);
        $pptoByGlobal = $this->mapPptoToGlobal($catalog);

        $ventaLoad = $this->loadVentas($from, $to);
        $ventas = $ventaLoad['rows'];
        $ventaError = $ventaLoad['error'];
        $presupuestos = $this->localSnapshotRepository->presupuestoUsuarioBetween($localCode, $from, $to);

        $dayKeys = [];
        for ($cursor = $from->copy(); $cursor->lte($to); $cursor->addDay()) {
            $dayKeys[] = $cursor->toDateString();
        }

        $datasets = [
            'ALL' => $this->buildDataset(
                $dayKeys,
                $ventas,
                $presupuestos,
                null,
                null,
                $localCode,
                $now,
                $ventaError !== null,
            ),
        ];

        foreach (self::SEGMENTS as $segment) {
            $infosapFilter = $infosapToGlobal
                ->filter(fn (string $global): bool => $global === $segment)
                ->keys()
                ->all();
            $pptoFilter = $pptoByGlobal
                ->filter(fn (string $global): bool => $global === $segment)
                ->keys()
                ->all();

            $datasets[$segment] = $this->buildDataset(
                $dayKeys,
                $ventas,
                $presupuestos,
                $infosapFilter,
                $pptoFilter,
                $localCode,
                $now,
                $ventaError !== null,
            );
        }

        $syncStatus = $this->buildSyncStatus($presupuestos->isNotEmpty());

        return [
            'updatedAtLabel' => $now->translatedFormat('l, d \\d\\e F \\d\\e Y · h:i A'),
            'monthLabel' => $now->translatedFormat('F'),
            'segments' => self::SEGMENTS,
            'datasets' => $datasets,
            'errors' => [
                'venta' => $ventaError,
            ],
            'sources' => $this->buildKpiSources($syncStatus),
            'sync' => $syncStatus,
        ];
    }

    /**
     * @param  array{
     *     last_success_at: string|null,
     *     last_success_label: string|null,
     *     is_stale: bool,
     *     has_budget: bool,
     *     alert_hours: int,
     *     last_error: string|null
     * }  $sync
     * @return array{
     *     venta_7d: array{rows: list<array{label: string, value: string}>},
     *     presupuesto_7d: array{rows: list<array{label: string, value: string}>},
     *     diferencia: array{rows: list<array{label: string, value: string}>},
     *     presupuesto_hoy: array{rows: list<array{label: string, value: string}>}
     * }
     */
    private function buildKpiSources(array $sync): array
    {
        $tienda = Config::get('database.connections.sqlsrv_tienda', []);
        $sqlitePath = (string) Config::get('database.connections.sqlite.database', database_path('database.sqlite'));
        $central = Config::get('database.connections.sqlsrv_central', []);
        $sqliteDb = basename($sqlitePath);
        $origenHost = sprintf(
            '%s / %s',
            (string) ($central['host'] ?? '-'),
            (string) ($central['database'] ?? '-'),
        );
        $ultimoSync = $sync['last_success_label'] ?? 'Sin sync';

        return [
            'venta_7d' => [
                'rows' => [
                    ['label' => 'Motor', 'value' => 'SQL Server'],
                    ['label' => 'Host', 'value' => (string) ($tienda['host'] ?? '-')],
                    ['label' => 'BD', 'value' => (string) ($tienda['database'] ?? '-')],
                    ['label' => 'SP', 'value' => TiendaSalesRepository::SP_VENTA_DIARIA_USUARIO],
                    ['label' => 'Frecuencia', 'value' => 'En vivo'],
                ],
            ],
            'presupuesto_7d' => [
                'rows' => [
                    ['label' => 'Motor', 'value' => 'SQLite'],
                    ['label' => 'Host', 'value' => 'local'],
                    ['label' => 'BD', 'value' => $sqliteDb],
                    ['label' => 'Tabla', 'value' => 'sync_presupuesto_usuario'],
                    ['label' => 'Rango', 'value' => 'hoy−7 … hoy−1'],
                    ['label' => 'Origen', 'value' => $origenHost],
                    ['label' => 'Origen tabla', 'value' => 'dbo.PPTOXBASE_2019'],
                    ['label' => 'Sync', 'value' => 'reports:sync · lun 06:00'],
                    ['label' => 'Último sync', 'value' => $ultimoSync],
                ],
            ],
            'diferencia' => [
                'rows' => [
                    ['label' => 'Tipo', 'value' => 'Cálculo app'],
                    ['label' => 'Fórmula', 'value' => 'Venta 7d − Ppto 7d'],
                    ['label' => 'Venta', 'value' => TiendaSalesRepository::SP_VENTA_DIARIA_USUARIO],
                    ['label' => 'Ppto', 'value' => 'sync_presupuesto_usuario'],
                    ['label' => 'Tabla/SP', 'value' => 'Ninguno'],
                ],
            ],
            'presupuesto_hoy' => [
                'rows' => [
                    ['label' => 'Motor', 'value' => 'SQLite'],
                    ['label' => 'Host', 'value' => 'local'],
                    ['label' => 'BD', 'value' => $sqliteDb],
                    ['label' => 'Tabla', 'value' => 'sync_presupuesto_usuario'],
                    ['label' => 'Rango', 'value' => 'Solo hoy'],
                    ['label' => 'Origen', 'value' => $origenHost],
                    ['label' => 'Origen tabla', 'value' => 'dbo.PPTOXBASE_2019'],
                    ['label' => 'Sync', 'value' => 'reports:sync · lun 06:00'],
                    ['label' => 'Último sync', 'value' => $ultimoSync],
                ],
            ],
        ];
    }

    /**
     * @param  list<string>  $dayKeys
     * @param  Collection<int, object{fecha: string, usuario_infosap: string, monto: float}>  $ventas
     * @param  Collection<int, object{fecha: string, usuario_ppto: string, monto: float}>  $presupuestos
     * @param  list<string>|null  $infosapFilter
     * @param  list<string>|null  $pptoFilter
     * @return array{
     *     kpis: array{venta_7d: int|null, presupuesto_7d: int, diferencia: int|null, presupuesto_hoy: int},
     *     days: list<array{dow: string, day: string, presupuesto: int, venta: int|null, diferencia: int|null, diferencia_pct: int|null}>
     * }
     */
    private function buildDataset(
        array $dayKeys,
        Collection $ventas,
        Collection $presupuestos,
        ?array $infosapFilter,
        ?array $pptoFilter,
        string $localCode,
        Carbon $now,
        bool $ventaUnavailable = false,
    ): array {
        $days = [];
        $venta7d = 0;
        $presupuesto7d = 0;

        foreach ($dayKeys as $fecha) {
            $venta = $ventaUnavailable
                ? null
                : (int) round(
                    $ventas
                        ->filter(function (object $row) use ($fecha, $infosapFilter): bool {
                            if ($row->fecha !== $fecha) {
                                return false;
                            }

                            if ($infosapFilter === null) {
                                return true;
                            }

                            return in_array($row->usuario_infosap, $infosapFilter, true);
                        })
                        ->sum(fn (object $row): float => $row->monto)
                );

            $presupuesto = (int) round(
                $presupuestos
                    ->filter(function (object $row) use ($fecha, $pptoFilter): bool {
                        if ($row->fecha !== $fecha) {
                            return false;
                        }

                        if ($pptoFilter === null) {
                            return true;
                        }

                        return in_array($row->usuario_ppto, $pptoFilter, true);
                    })
                    ->sum(fn (object $row): float => $row->monto)
            );

            $diff = $venta === null ? null : $venta - $presupuesto;
            $pct = ($venta === null || $presupuesto <= 0)
                ? null
                : (int) round(($diff / $presupuesto) * 100);
            $date = Carbon::parse($fecha, 'America/Lima');

            if ($venta !== null) {
                $venta7d += $venta;
            }
            $presupuesto7d += $presupuesto;

            $days[] = [
                'dow' => $this->shortDow($date),
                'day' => $date->format('d'),
                'presupuesto' => $presupuesto,
                'venta' => $venta,
                'diferencia' => $diff,
                'diferencia_pct' => $pct,
            ];
        }

        $presupuestoHoy = (int) round(
            $this->localSnapshotRepository->presupuestoHoy($localCode, $now, $pptoFilter)
        );

        return [
            'kpis' => [
                'venta_7d' => $ventaUnavailable ? null : $venta7d,
                'presupuesto_7d' => $presupuesto7d,
                'diferencia' => $ventaUnavailable ? null : $venta7d - $presupuesto7d,
                'presupuesto_hoy' => $presupuestoHoy,
            ],
            'days' => $days,
        ];
    }

    /**
     * @param  Collection<int, object{usuario_infosap: string, usuario_ppto: string, usuario_global: string}>  $catalog
     * @return Collection<string, string>
     */
    private function mapInfosapToGlobal(Collection $catalog): Collection
    {
        return $catalog->mapWithKeys(
            fn (object $row): array => [(string) $row->usuario_infosap => (string) $row->usuario_global],
        );
    }

    /**
     * @param  Collection<int, object{usuario_infosap: string, usuario_ppto: string, usuario_global: string}>  $catalog
     * @return Collection<string, string>
     */
    private function mapPptoToGlobal(Collection $catalog): Collection
    {
        $map = collect();

        foreach ($catalog as $row) {
            $map->put((string) $row->usuario_ppto, (string) $row->usuario_global);
        }

        return $map;
    }

    /**
     * @return array{
     *     rows: Collection<int, object{fecha: string, usuario_infosap: string, monto: float}>,
     *     error: string|null
     * }
     */
    private function loadVentas(Carbon $from, Carbon $to): array
    {
        try {
            return [
                'rows' => $this->tiendaSalesRepository->ventaDiariaPorUsuario($from, $to),
                'error' => null,
            ];
        } catch (Throwable $e) {
            return [
                'rows' => collect(),
                'error' => $this->formatSourceError('Venta (tienda)', $e),
            ];
        }
    }

    private function formatSourceError(string $label, Throwable $e): string
    {
        $message = trim($e->getMessage());
        $message = preg_replace('/\s+/', ' ', $message) ?? $message;

        if (mb_strlen($message) > 280) {
            $message = mb_substr($message, 0, 277).'...';
        }

        return "{$label}: {$message}";
    }

    private function shortDow(Carbon $date): string
    {
        return match ($date->dayOfWeekIso) {
            1 => 'lu',
            2 => 'ma',
            3 => 'mi',
            4 => 'ju',
            5 => 'vi',
            6 => 'sá',
            default => 'do',
        };
    }

    /**
     * @return array{
     *     last_success_at: string|null,
     *     last_success_label: string|null,
     *     is_stale: bool,
     *     has_budget: bool,
     *     alert_hours: int,
     *     last_error: string|null
     * }
     */
    private function buildSyncStatus(bool $hasBudget): array
    {
        $meta = $this->localSnapshotRepository->syncMeta(ReportsSyncService::META_PRESUPUESTO_USUARIO);
        $alertHours = (int) config('store.reports_sync_alert_hours', 192);
        $lastSuccess = $meta['last_success_at'] ?? null;
        $isStale = true;
        $label = null;

        if ($lastSuccess !== null) {
            $at = Carbon::parse($lastSuccess, 'America/Lima')->locale('es');
            $label = $at->translatedFormat('d/m/Y H:i');
            $isStale = $at->diffInHours(now('America/Lima')) >= $alertHours;
        }

        return [
            'last_success_at' => $lastSuccess,
            'last_success_label' => $label,
            'is_stale' => $isStale || ! $hasBudget,
            'has_budget' => $hasBudget,
            'alert_hours' => $alertHours,
            'last_error' => $meta['last_error'] ?? null,
        ];
    }
}
