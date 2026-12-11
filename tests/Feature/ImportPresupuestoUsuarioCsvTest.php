<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\SalesBySeller\Services\ReportsSyncService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportPresupuestoUsuarioCsvTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'America/Lima'));
        config(['store.base_code' => 'Base 03']);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_cannot_import_presupuesto_csv(): void
    {
        $file = $this->csvFile("local_code,usuario_ppto,fecha,monto\nBASE 03,CABALLERO,2026-12-10,100\n");

        $this->post(route('reports.sales-by-seller.overview.presupuesto-import'), [
            'file' => $file,
        ])->assertRedirect(route('login'));
    }

    public function test_imports_valid_presupuesto_csv_and_marks_sync_success(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $file = $this->csvFile(
            "local_code,usuario_ppto,fecha,monto\n".
            "BASE 03,CABALLERO,2026-12-10,1500.5\n".
            "BASE 03,DAMA,2026-12-10,900\n",
        );

        $response = $this->actingAs($admin)->post(
            route('reports.sales-by-seller.overview.presupuesto-import'),
            ['file' => $file],
        );

        $response->assertRedirect(route('reports.sales-by-seller.overview'));
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('sync_presupuesto_usuario', 2);
        $this->assertDatabaseHas('sync_presupuesto_usuario', [
            'local_code' => 'BASE 03',
            'usuario_ppto' => 'CABALLERO',
            'fecha' => '2026-12-10',
            'monto' => 1500.5,
        ]);

        $meta = DB::table('sync_meta')
            ->where('clave', ReportsSyncService::META_PRESUPUESTO_USUARIO)
            ->first();

        $this->assertNotNull($meta);
        $this->assertNotNull($meta->last_success_at);
        $this->assertSame(2, (int) $meta->rows_synced);
        $this->assertNull($meta->last_error);
    }

    public function test_rejects_csv_with_wrong_local_code_without_writing_rows(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $file = $this->csvFile(
            "local_code,usuario_ppto,fecha,monto\n".
            "BASE 99,CABALLERO,2026-12-10,100\n",
        );

        $response = $this->actingAs($admin)->post(
            route('reports.sales-by-seller.overview.presupuesto-import'),
            ['file' => $file],
        );

        $response->assertRedirect(route('reports.sales-by-seller.overview'));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('sync_presupuesto_usuario', 0);
        $this->assertDatabaseMissing('sync_meta', [
            'clave' => ReportsSyncService::META_PRESUPUESTO_USUARIO,
        ]);
    }

    public function test_rejects_csv_with_invalid_header(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $file = $this->csvFile("a,b,c,d\nBASE 03,CABALLERO,2026-12-10,100\n");

        $response = $this->actingAs($admin)->post(
            route('reports.sales-by-seller.overview.presupuesto-import'),
            ['file' => $file],
        );

        $response->assertRedirect(route('reports.sales-by-seller.overview'));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('sync_presupuesto_usuario', 0);
    }

    public function test_admin_can_download_presupuesto_template(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)->get(
            route('reports.sales-by-seller.overview.presupuesto-template'),
        );

        $response->assertOk();
        $response->assertHeader('content-disposition');
        $this->assertStringContainsString('local_code,usuario_ppto,fecha,monto', $response->streamedContent());
        $this->assertStringContainsString('BASE 03', $response->streamedContent());
    }

    private function csvFile(string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('presupuesto.csv', $contents);
    }
}
