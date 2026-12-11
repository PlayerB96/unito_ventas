<?php

namespace Tests\Unit;

use App\Core\Services\StoreConfigService;
use App\Modules\SalesBySeller\Repositories\CentralBudgetRepository;
use App\Modules\SalesBySeller\Repositories\LocalSnapshotRepository;
use App\Modules\SalesBySeller\Repositories\TiendaSalesRepository;
use App\Modules\SalesBySeller\Services\ReportsSyncService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class ReportsSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_venta_replace_is_idempotent(): void
    {
        $now = Carbon::parse('2026-12-10 06:00:00', 'America/Lima');
        $from = $now->copy()->subDays(7)->startOfDay();
        $to = $now->copy()->subDay()->startOfDay();

        $rows = new Collection([
            (object) ['fecha' => '2026-12-03', 'usuario_infosap' => 'CABALLERO', 'monto' => 100.0],
            (object) ['fecha' => '2026-12-04', 'usuario_infosap' => 'DAMA', 'monto' => 50.0],
        ]);

        $tienda = Mockery::mock(TiendaSalesRepository::class);
        $tienda->shouldReceive('ventaDiariaPorUsuario')
            ->twice()
            ->withArgs(fn ($f, $t) => $f->toDateString() === $from->toDateString()
                && $t->toDateString() === $to->toDateString())
            ->andReturn($rows);

        $central = Mockery::mock(CentralBudgetRepository::class);
        $store = Mockery::mock(StoreConfigService::class);
        $store->shouldReceive('resolveLocalCode')->andReturn('BASE 06');

        $local = app(LocalSnapshotRepository::class);
        $service = new ReportsSyncService($store, $central, $tienda, $local);

        $first = $service->syncVentaDiaria($now);
        $second = $service->syncVentaDiaria($now);

        $this->assertTrue($first['ok']);
        $this->assertTrue($second['ok']);
        $this->assertSame(2, $first['rows']);
        $this->assertSame(2, $second['rows']);
        $this->assertSame(2, DB::table('snapshot_venta_diaria')->count());

        $meta = $local->syncMeta(ReportsSyncService::META_VENTA_DIARIA);
        $this->assertNotNull($meta);
        $this->assertNull($meta['last_error']);
        $this->assertSame(2, $meta['rows_synced']);
    }

    public function test_sync_venta_failure_preserves_previous_snapshot(): void
    {
        $now = Carbon::parse('2026-12-10 06:00:00', 'America/Lima');

        $tienda = Mockery::mock(TiendaSalesRepository::class);
        $tienda->shouldReceive('ventaDiariaPorUsuario')
            ->once()
            ->andReturn(new Collection([
                (object) ['fecha' => '2026-12-03', 'usuario_infosap' => 'CABALLERO', 'monto' => 100.0],
            ]));
        $tienda->shouldReceive('ventaDiariaPorUsuario')
            ->once()
            ->andThrow(new \RuntimeException('LAN tienda no disponible'));

        $central = Mockery::mock(CentralBudgetRepository::class);
        $store = Mockery::mock(StoreConfigService::class);
        $store->shouldReceive('resolveLocalCode')->andReturn('BASE 06');

        $local = app(LocalSnapshotRepository::class);
        $service = new ReportsSyncService($store, $central, $tienda, $local);

        $this->assertTrue($service->syncVentaDiaria($now)['ok']);
        $this->assertSame(1, DB::table('snapshot_venta_diaria')->count());

        $failed = $service->syncVentaDiaria($now->copy()->addHour());
        $this->assertFalse($failed['ok']);
        $this->assertSame(1, DB::table('snapshot_venta_diaria')->count());

        $meta = $local->syncMeta(ReportsSyncService::META_VENTA_DIARIA);
        $this->assertNotNull($meta);
        $this->assertStringContainsString('LAN tienda', (string) $meta['last_error']);
        $this->assertSame(1, $meta['rows_synced']);
        $this->assertNotNull($meta['last_success_at']);
    }

    public function test_sync_all_partial_ok_when_one_source_fails(): void
    {
        $now = Carbon::parse('2026-12-10 06:00:00', 'America/Lima');

        $tienda = Mockery::mock(TiendaSalesRepository::class);
        $tienda->shouldReceive('ventaDiariaPorUsuario')
            ->once()
            ->andReturn(new Collection([
                (object) ['fecha' => '2026-12-03', 'usuario_infosap' => 'CABALLERO', 'monto' => 10.0],
            ]));

        $central = Mockery::mock(CentralBudgetRepository::class);
        $central->shouldReceive('fetchPresupuestoUsuario')
            ->once()
            ->andThrow(new \RuntimeException('Central offline'));

        $store = Mockery::mock(StoreConfigService::class);
        $store->shouldReceive('resolveLocalCode')->andReturn('BASE 06');

        $local = app(LocalSnapshotRepository::class);
        $service = new ReportsSyncService($store, $central, $tienda, $local);

        $result = $service->syncAll($now);

        $this->assertFalse($result['ok']);
        $this->assertTrue($result['venta']['ok']);
        $this->assertFalse($result['presupuesto']['ok']);
        $this->assertSame(1, DB::table('snapshot_venta_diaria')->count());
    }
}
