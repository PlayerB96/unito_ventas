<?php

namespace App\Modules\SalesBySeller\Services;

use App\Core\Services\StoreConfigService;
use App\Modules\SalesBySeller\Repositories\LocalSnapshotRepository;
use App\Modules\SalesBySeller\Repositories\TiendaSalesRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;

class SalesOverviewService
{
    public function __construct(
        private readonly StoreConfigService $storeConfig,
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
     *         presupuesto_hoy: array{rows: list<array{label: string, value: string}>},
     *         charts: array{rows: list<array{label: string, value: string}>}
     *     },
     *     sync: array{
     *         last_success_at: string|null,
     *         last_success_label: string|null,
     *         data_updated_label: string|null,
     *         is_stale: bool,
     *         has_budget: bool,
     *         has_venta: bool,
     *         venta_last_success_label: string|null,
     *         venta_is_stale: bool,
     *         venta_last_error: string|null,
     *         alert_hours: int,
     *         ppto_alert_hours: int,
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
        $segments = $this->segmentsFromCatalog($catalog);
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

        foreach ($segments as $segment) {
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

        $syncStatus = $this->buildSyncStatus($presupuestos->isNotEmpty(), $ventas->isNotEmpty());

        return [
            'updatedAtLabel' => $now->translatedFormat('l, d \\d\\e F \\d\\e Y · h:i A'),
            'monthLabel' => $now->translatedFormat('F'),
            'segments' => $segments,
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
     *     has_venta: bool,
     *     venta_last_success_label: string|null,
     *     venta_is_stale: bool,
     *     venta_last_error: string|null,
     *     alert_hours: int,
     *     ppto_alert_hours: int,
     *     last_error: string|null
     * }  $sync
     * @return array{
     *     venta_7d: array{rows: list<array{label: string, value: string}>},
     *     presupuesto_7d: array{rows: list<array{label: string, value: string}>},
     *     diferencia: array{rows: list<array{label: string, value: string}>},
     *     presupuesto_hoy: array{rows: list<array{label: string, value: string}>},
     *     charts: array{rows: list<array{label: string, value: string}>}
     * }
     */
    private function buildKpiSources(array $sync): array
    {
        $tienda = Config::get('database.connections.sqlsrv_tienda', []);
        $sqlitePath = (string) Config::get('database.connections.sqlite.database', database_path('database.sqlite'));
        $central = Config::get('database.connections.sqlsrv_central', []);
        $sqliteDb = basename($sqlitePath);
        $origenCentral = sprintf(
            '%s / %s',
            (string) ($central['host'] ?? '-'),
            (string) ($central['database'] ?? '-'),
        );
        $origenTienda = sprintf(
            '%s / %s',
            (string) ($tienda['host'] ?? '-'),
            (string) ($tienda['database'] ?? '-'),
        );
        $ultimoPpto = $sync['last_success_label'] ?? 'Sin sync';
        $ultimoVenta = $sync['venta_last_success_label'] ?? 'Sin sync';

        return [
            'venta_7d' => [
                'rows' => [
                    ['label' => 'Motor', 'value' => 'SQLite'],
                    ['label' => 'Host', 'value' => 'local'],
                    ['label' => 'BD', 'value' => $sqliteDb],
                    ['label' => 'Tabla', 'value' => 'snapshot_venta_diaria'],
                    ['label' => 'Rango', 'value' => 'hoy−7 … hoy−1'],
                    ['label' => 'Origen', 'value' => $origenTienda],
                    ['label' => 'Origen SP', 'value' => TiendaSalesRepository::spVentaDiariaUsuario()],
                    ['label' => 'Sync', 'value' => 'reports:sync --only=venta · diario 06:00'],
                    ['label' => 'Último sync', 'value' => $ultimoVenta],
                ],
            ],
            'presupuesto_7d' => [
                'rows' => [
                    ['label' => 'Motor', 'value' => 'SQLite'],
                    ['label' => 'Host', 'value' => 'local'],
                    ['label' => 'BD', 'value' => $sqliteDb],
                    ['label' => 'Tabla', 'value' => 'sync_presupuesto_usuario'],
                    ['label' => 'Rango', 'value' => 'hoy−7 … hoy−1'],
                    ['label' => 'Origen', 'value' => $origenCentral],
                    ['label' => 'Origen tabla', 'value' => 'dbo.PPTOXBASE_2019'],
                    ['label' => 'Carga origen', 'value' => 'Fin de mes (29/30/31) → mes siguiente'],
                    ['label' => 'Sync', 'value' => 'reports:sync --only=presupuesto · días 1–3 06:00'],
                    ['label' => 'Último sync', 'value' => $ultimoPpto],
                ],
            ],
            'diferencia' => [
                'rows' => [
                    ['label' => 'Tipo', 'value' => 'Cálculo app'],
                    ['label' => 'Fórmula', 'value' => 'Venta 7d − Ppto 7d'],
                    ['label' => 'Venta', 'value' => 'snapshot_venta_diaria'],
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
                    ['label' => 'Origen', 'value' => $origenCentral],
                    ['label' => 'Origen tabla', 'value' => 'dbo.PPTOXBASE_2019'],
                    ['label' => 'Carga origen', 'value' => 'Fin de mes (29/30/31) → mes siguiente'],
                    ['label' => 'Sync', 'value' => 'reports:sync --only=presupuesto · días 1–3 06:00'],
                    ['label' => 'Último sync', 'value' => $ultimoPpto],
                ],
            ],
            'charts' => [
                'rows' => [
                    ['label' => 'Motor', 'value' => 'SQLite'],
                    ['label' => 'BD', 'value' => $sqliteDb],
                    ['label' => 'Venta', 'value' => 'snapshot_venta_diaria'],
                    ['label' => 'Ppto', 'value' => 'sync_presupuesto_usuario'],
                    ['label' => 'Filtro', 'value' => 'catalogo_usuario.usuario_global'],
                    ['label' => 'Diff', 'value' => 'Cálculo: venta − ppto / día'],
                    ['label' => 'Sync venta', 'value' => 'LAN '.$origenTienda.' · diario 06:00'],
                    ['label' => 'Sync ppto', 'value' => 'Central '.$origenCentral.' · días 1–3 06:00'],
                    ['label' => 'Últ. venta', 'value' => $ultimoVenta],
                    ['label' => 'Últ. ppto', 'value' => $ultimoPpto],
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
     * Botones del filtro = Usuario Global distintos del catálogo (Excel → catalogo_usuario).
     *
     * @param  Collection<int, object{usuario_infosap: string, usuario_ppto: string, usuario_global: string}>  $catalog
     * @return list<string>
     */
    private function segmentsFromCatalog(Collection $catalog): array
    {
        return $catalog
            ->pluck('usuario_global')
            ->map(fn (mixed $global): string => trim((string) $global))
            ->filter(fn (string $global): bool => $global !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();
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
        $rows = $this->localSnapshotRepository->ventaDiariaBetween($from, $to);

        if ($rows->isEmpty()) {
            return [
                'rows' => collect(),
                'error' => 'Venta (local): sin venta sincronizada. Ejecuta php artisan reports:sync.',
            ];
        }

        return [
            'rows' => $rows,
            'error' => null,
        ];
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
     *     data_updated_label: string|null,
     *     is_stale: bool,
     *     has_budget: bool,
     *     has_venta: bool,
     *     venta_last_success_label: string|null,
     *     venta_is_stale: bool,
     *     venta_last_error: string|null,
     *     alert_hours: int,
     *     ppto_alert_hours: int,
     *     last_error: string|null
     * }
     */
    private function buildSyncStatus(bool $hasBudget, bool $hasVenta): array
    {
        $ventaAlertHours = (int) config('store.reports_sync_alert_hours', 192);
        $pptoAlertHours = (int) config('store.reports_sync_ppto_alert_hours', 960);
        $pptoMeta = $this->localSnapshotRepository->syncMeta(ReportsSyncService::META_PRESUPUESTO_USUARIO);
        $ventaMeta = $this->localSnapshotRepository->syncMeta(ReportsSyncService::META_VENTA_DIARIA);

        [$pptoLabel, $pptoStale] = $this->formatMetaTiming($pptoMeta['last_success_at'] ?? null, $pptoAlertHours);
        [$ventaLabel, $ventaStale] = $this->formatMetaTiming($ventaMeta['last_success_at'] ?? null, $ventaAlertHours);

        return [
            'last_success_at' => $pptoMeta['last_success_at'] ?? null,
            'last_success_label' => $pptoLabel,
            'data_updated_label' => $this->resolveDataUpdatedLabel(
                $ventaMeta['last_success_at'] ?? null,
                $pptoMeta['last_success_at'] ?? null,
            ),
            'is_stale' => $pptoStale || ! $hasBudget,
            'has_budget' => $hasBudget,
            'has_venta' => $hasVenta,
            'venta_last_success_label' => $ventaLabel,
            'venta_is_stale' => $ventaStale || ! $hasVenta,
            'venta_last_error' => $ventaMeta['last_error'] ?? null,
            'alert_hours' => $ventaAlertHours,
            'ppto_alert_hours' => $pptoAlertHours,
            'last_error' => $pptoMeta['last_error'] ?? null,
        ];
    }

    /**
     * Una sola marca de tiempo: el sync más antiguo entre venta y ppto (dato local “completo”).
     */
    private function resolveDataUpdatedLabel(?string $ventaSuccessAt, ?string $pptoSuccessAt): ?string
    {
        $candidates = array_values(array_filter([$ventaSuccessAt, $pptoSuccessAt]));

        if ($candidates === []) {
            return null;
        }

        $oldest = collect($candidates)
            ->map(fn (string $at): Carbon => Carbon::parse($at, 'America/Lima'))
            ->sortBy(fn (Carbon $at): int => $at->getTimestamp())
            ->first();

        return $oldest->locale('es')->translatedFormat('l, d \\d\\e F \\d\\e Y · h:i A');
    }

    /**
     * @return array{0: string|null, 1: bool}
     */
    private function formatMetaTiming(?string $lastSuccess, int $alertHours): array
    {
        if ($lastSuccess === null) {
            return [null, true];
        }

        $at = Carbon::parse($lastSuccess, 'America/Lima')->locale('es');

        return [
            $at->translatedFormat('d/m/Y H:i'),
            $at->diffInHours(now('America/Lima')) >= $alertHours,
        ];
    }
}
