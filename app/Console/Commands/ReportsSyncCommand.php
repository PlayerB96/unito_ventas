<?php

namespace App\Console\Commands;

use App\Modules\SalesBySeller\Services\ReportsSyncService;
use Illuminate\Console\Command;

class ReportsSyncCommand extends Command
{
    protected $signature = 'reports:sync';

    protected $description = 'Sincroniza presupuesto central (PPTOXBASE_2019) hacia SQLite local';

    public function handle(ReportsSyncService $syncService): int
    {
        $this->info('Iniciando sync de presupuesto por usuario…');

        $result = $syncService->syncPresupuestoUsuario();

        if (! $result['ok']) {
            $this->error('Sync falló (se conserva el snapshot anterior).');
            $this->line($result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);
        $this->line("Rango: {$result['from']} → {$result['to']}");

        return self::SUCCESS;
    }
}
