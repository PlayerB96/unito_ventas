<?php

namespace Tests\Unit;

use App\Core\Services\StoreConfigService;
use App\Modules\SalesBySeller\Repositories\LocalSnapshotRepository;
use App\Modules\SalesBySeller\Repositories\TiendaSalesRepository;
use App\Modules\SalesBySeller\Services\ReportsSyncService;
use App\Modules\SalesBySeller\Services\SalesOverviewService;
use Carbon\Carbon;
use Database\Seeders\CatalogoUsuarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class SalesOverviewServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_builds_seven_day_datasets_from_sqlite_snapshots(): void
    {
        $this->seed(CatalogoUsuarioSeeder::class);

        $now = Carbon::parse('2026-12-10 12:00:00', 'America/Lima');

        $local = Mockery::mock(LocalSnapshotRepository::class)->makePartial();
        $local->shouldReceive('allCatalogoUsuario')->andReturn(
            DB::table('catalogo_usuario')->get()
        );
        $local->shouldReceive('ventaDiariaBetween')->andReturn(new Collection([
            (object) ['fecha' => '2026-12-03', 'usuario_infosap' => 'CABALLERO', 'monto' => 1000.0],
            (object) ['fecha' => '2026-12-03', 'usuario_infosap' => 'DAMA', 'monto' => 500.0],
            (object) ['fecha' => '2026-12-09', 'usuario_infosap' => 'NIÑO', 'monto' => 250.0],
        ]));
        $local->shouldReceive('presupuestoUsuarioBetween')->andReturn(new Collection([
            (object) ['fecha' => '2026-12-03', 'usuario_ppto' => 'CABALLERO', 'monto' => 800.0],
            (object) ['fecha' => '2026-12-03', 'usuario_ppto' => 'DAMA', 'monto' => 400.0],
            (object) ['fecha' => '2026-12-09', 'usuario_ppto' => 'NIÑO', 'monto' => 200.0],
        ]));
        $local->shouldReceive('presupuestoHoy')->andReturn(1200.0);
        $local->shouldReceive('syncMeta')
            ->with(ReportsSyncService::META_PRESUPUESTO_USUARIO)
            ->andReturn([
                'last_success_at' => '2026-12-10 10:00:00',
                'last_error' => null,
                'rows_synced' => 3,
            ]);
        $local->shouldReceive('syncMeta')
            ->with(ReportsSyncService::META_VENTA_DIARIA)
            ->andReturn([
                'last_success_at' => '2026-12-10 06:15:00',
                'last_error' => null,
                'rows_synced' => 3,
            ]);

        $store = Mockery::mock(StoreConfigService::class);
        $store->shouldReceive('resolveLocalCode')->andReturn('BASE 06');

        $service = new SalesOverviewService($store, $local);
        $data = $service->getOverviewData($now);

        $this->assertSame(['CABALLERO', 'DAMA', 'NIÑOS'], $data['segments']);
        $this->assertCount(7, $data['datasets']['ALL']['days']);
        $this->assertSame(1750, $data['datasets']['ALL']['kpis']['venta_7d']);
        $this->assertSame(1400, $data['datasets']['ALL']['kpis']['presupuesto_7d']);
        $this->assertSame(350, $data['datasets']['ALL']['kpis']['diferencia']);
        $this->assertTrue($data['sync']['has_budget']);
        $this->assertTrue($data['sync']['has_venta']);
        $this->assertFalse($data['sync']['is_stale']);
        $this->assertFalse($data['sync']['venta_is_stale']);
        $this->assertSame(1000, $data['datasets']['CABALLERO']['kpis']['venta_7d']);
        $this->assertSame(250, $data['datasets']['NIÑOS']['kpis']['venta_7d']);
        $this->assertNull($data['errors']['venta']);
        $ventaRows = collect($data['sources']['venta_7d']['rows'])->keyBy('label');
        $pptoRows = collect($data['sources']['presupuesto_7d']['rows'])->keyBy('label');
        $this->assertSame('SQLite', $ventaRows['Motor']['value']);
        $this->assertSame('snapshot_venta_diaria', $ventaRows['Tabla']['value']);
        $this->assertSame(TiendaSalesRepository::spVentaDiariaUsuario(), $ventaRows['Origen SP']['value']);
        $this->assertSame('reports:sync --only=venta · diario 06:00', $ventaRows['Sync']['value']);
        $this->assertSame('sync_presupuesto_usuario', $pptoRows['Tabla']['value']);
        $this->assertSame('reports:sync --only=presupuesto · días 1–3 06:00', $pptoRows['Sync']['value']);
        $this->assertSame('Fin de mes (29/30/31) → mes siguiente', $pptoRows['Carga origen']['value']);
        $this->assertSame(960, $data['sync']['ppto_alert_hours']);
        $this->assertSame('10/12/2026 10:00', $pptoRows['Último sync']['value']);
        $this->assertSame('10/12/2026 06:15', $ventaRows['Último sync']['value']);
        $chartRows = collect($data['sources']['charts']['rows'])->keyBy('label');
        $this->assertSame('snapshot_venta_diaria', $chartRows['Venta']['value']);
        $this->assertSame('catalogo_usuario.usuario_global', $chartRows['Filtro']['value']);
    }

    public function test_missing_venta_snapshot_returns_null_kpis_and_message(): void
    {
        $this->seed(CatalogoUsuarioSeeder::class);

        $now = Carbon::parse('2026-12-10 12:00:00', 'America/Lima');

        $local = Mockery::mock(LocalSnapshotRepository::class)->makePartial();
        $local->shouldReceive('allCatalogoUsuario')->andReturn(
            DB::table('catalogo_usuario')->get()
        );
        $local->shouldReceive('ventaDiariaBetween')->andReturn(new Collection);
        $local->shouldReceive('presupuestoUsuarioBetween')->andReturn(new Collection([
            (object) ['fecha' => '2026-12-03', 'usuario_ppto' => 'CABALLERO', 'monto' => 800.0],
        ]));
        $local->shouldReceive('presupuestoHoy')->andReturn(100.0);
        $local->shouldReceive('syncMeta')
            ->with(ReportsSyncService::META_PRESUPUESTO_USUARIO)
            ->andReturn([
                'last_success_at' => '2026-12-10 10:00:00',
                'last_error' => null,
                'rows_synced' => 1,
            ]);
        $local->shouldReceive('syncMeta')
            ->with(ReportsSyncService::META_VENTA_DIARIA)
            ->andReturn(null);

        $store = Mockery::mock(StoreConfigService::class);
        $store->shouldReceive('resolveLocalCode')->andReturn('BASE 06');

        $service = new SalesOverviewService($store, $local);
        $data = $service->getOverviewData($now);

        $this->assertNull($data['datasets']['ALL']['kpis']['venta_7d']);
        $this->assertNull($data['datasets']['ALL']['kpis']['diferencia']);
        $this->assertSame(800, $data['datasets']['ALL']['kpis']['presupuesto_7d']);
        $this->assertFalse($data['sync']['has_venta']);
        $this->assertNotNull($data['errors']['venta']);
        $this->assertStringContainsString('sin venta sincronizada', $data['errors']['venta']);
    }
}
