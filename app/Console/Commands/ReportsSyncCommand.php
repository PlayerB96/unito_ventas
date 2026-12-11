<?php

namespace App\Console\Commands;

use App\Modules\SalesBySeller\Services\ReportsSyncService;
use Illuminate\Console\Command;

class ReportsSyncCommand extends Command
{
    protected $signature = 'reports:sync';

    protected $description = 'Sincroniza venta diaria (LAN tienda) y presupuesto central (PPTOXBASE_2019) hacia SQLite local';

    public function handle(ReportsSyncService $syncService): int
    {
        $this->info('Iniciando reports:sync (venta LAN + presupuesto central)…');

        $result = $syncService->syncAll();

        $venta = $result['venta'];
        $presupuesto = $result['presupuesto'];

        if ($venta['ok']) {
            $this->info('[venta] '.$venta['message']);
            $this->line("  Rango: {$venta['from']} → {$venta['to']}");
        } else {
            $this->error('[venta] Sync falló (se conserva el snapshot anterior).');
            $this->line('  '.$venta['message']);
        }

        if ($presupuesto['ok']) {
            $this->info('[presupuesto] '.$presupuesto['message']);
            $this->line("  Rango: {$presupuesto['from']} → {$presupuesto['to']}");
        } else {
            $this->error('[presupuesto] Sync falló (se conserva el snapshot anterior).');
            $this->line('  '.$presupuesto['message']);
        }

        if ($result['ok']) {
            return self::SUCCESS;
        }

        // Parcial o total: failure para que cron/monitoreo lo vea, pero snapshots previos intactos.
        return self::FAILURE;
    }
}
