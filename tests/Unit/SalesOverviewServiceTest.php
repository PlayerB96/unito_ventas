<?php

namespace Tests\Unit;

use App\Core\Services\StoreConfigService;
use App\Modules\SalesBySeller\Repositories\LocalSnapshotRepository;
use App\Modules\SalesBySeller\Repositories\TiendaSalesRepository;
use App\Modules\SalesBySeller\Services\ReportsSyncService;
use App\Modules\SalesBySeller\Services\SalesOverviewService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Mockery;
use Tests\TestCase;

class SalesOverviewServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_builds_seven_day_datasets_with_sync_status(): void
    {
        $this->seed(\Database\Seeders\CatalogoUsuarioSeeder::class);

        $now = Carbon::parse('2026-12-10 12:00:00', 'America/Lima');

        $tienda = Mockery::mock(TiendaSalesRepository::class);
        $tienda->shouldReceive('ventaDiariaPorUsuario')
            ->once()
            ->andReturn(new Collection([
                (object) ['fecha' => '2026-12-03', 'usuario_infosap' => 'CABALLERO', 'monto' => 1000.0],
                (object) ['fecha' => '2026-12-03', 'usuario_infosap' => 'DAMA', 'monto' => 500.0],
                (object) ['fecha' => '2026-12-09', 'usuario_infosap' => 'NIÑO', 'monto' => 250.0],
            ]));

        $local = Mockery::mock(LocalSnapshotRepository::class)->makePartial();
        $local->shouldReceive('allCatalogoUsuario')->andReturn(
            \Illuminate\Support\Facades\DB::table('catalogo_usuario')->get()
        );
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

        $store = Mockery::mock(StoreConfigService::class);
        $store->shouldReceive('resolveLocalCode')->andReturn('BASE 06');

        $service = new SalesOverviewService($store, $tienda, $local);
        $data = $service->getOverviewData($now);

        $this->assertSame(['CABALLERO', 'DAMA', 'NIÑOS'], $data['segments']);
        $this->assertCount(7, $data['datasets']['ALL']['days']);
        $this->assertSame(1750, $data['datasets']['ALL']['kpis']['venta_7d']);
        $this->assertSame(1400, $data['datasets']['ALL']['kpis']['presupuesto_7d']);
        $this->assertSame(350, $data['datasets']['ALL']['kpis']['diferencia']);
        $this->assertTrue($data['sync']['has_budget']);
        $this->assertFalse($data['sync']['is_stale']);
        $this->assertSame(1000, $data['datasets']['CABALLERO']['kpis']['venta_7d']);
        $this->assertSame(250, $data['datasets']['NIÑOS']['kpis']['venta_7d']);
        $this->assertNull($data['errors']['venta']);
        $ventaRows = collect($data['sources']['venta_7d']['rows'])->keyBy('label');
        $pptoRows = collect($data['sources']['presupuesto_7d']['rows'])->keyBy('label');
        $this->assertSame('SQL Server', $ventaRows['Motor']['value']);
        $this->assertSame(TiendaSalesRepository::SP_VENTA_DIARIA_USUARIO, $ventaRows['SP']['value']);
        $this->assertSame('En vivo', $ventaRows['Frecuencia']['value']);
        $this->assertSame('sync_presupuesto_usuario', $pptoRows['Tabla']['value']);
        $this->assertSame('reports:sync · lun 06:00', $pptoRows['Sync']['value']);
        $this->assertSame('10/12/2026 10:00', $pptoRows['Último sync']['value']);
    }

    public function test_venta_error_returns_null_kpis_and_message(): void
    {
        $this->seed(\Database\Seeders\CatalogoUsuarioSeeder::class);

        $now = Carbon::parse('2026-12-10 12:00:00', 'America/Lima');

        $tienda = Mockery::mock(TiendaSalesRepository::class);
        $tienda->shouldReceive('ventaDiariaPorUsuario')
            ->once()
            ->andThrow(new \RuntimeException("No se encontró el procedimiento almacenado 'dbo.usp_demo'."));

        $local = Mockery::mock(LocalSnapshotRepository::class)->makePartial();
        $local->shouldReceive('allCatalogoUsuario')->andReturn(
            \Illuminate\Support\Facades\DB::table('catalogo_usuario')->get()
        );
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

        $store = Mockery::mock(StoreConfigService::class);
        $store->shouldReceive('resolveLocalCode')->andReturn('BASE 06');

        $service = new SalesOverviewService($store, $tienda, $local);
        $data = $service->getOverviewData($now);

        $this->assertNull($data['datasets']['ALL']['kpis']['venta_7d']);
        $this->assertNull($data['datasets']['ALL']['kpis']['diferencia']);
        $this->assertSame(800, $data['datasets']['ALL']['kpis']['presupuesto_7d']);
        $this->assertNotNull($data['errors']['venta']);
        $this->assertStringContainsString('Venta (tienda)', $data['errors']['venta']);
    }
}
