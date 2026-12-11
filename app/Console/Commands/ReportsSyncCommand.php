<?php

namespace App\Console\Commands;

use App\Modules\SalesBySeller\Services\ReportsSyncService;
use Illuminate\Console\Command;

class ReportsSyncCommand extends Command
{
    protected $signature = 'reports:sync
                            {--only=all : Qué sincronizar: all|venta|presupuesto}';

    protected $description = 'Sincroniza venta diaria (LAN tienda) y/o presupuesto central (PPTOXBASE_2019) hacia SQLite local';

    public function handle(ReportsSyncService $syncService): int
    {
        $only = strtolower((string) $this->option('only'));

        if (! in_array($only, ['all', 'venta', 'presupuesto'], true)) {
            $this->error('Opción --only inválida. Use: all, venta o presupuesto.');

            return self::FAILURE;
        }

        $this->info(match ($only) {
            'venta' => 'Iniciando reports:sync --only=venta (LAN tienda)…',
            'presupuesto' => 'Iniciando reports:sync --only=presupuesto (PPTOXBASE_2019)…',
            default => 'Iniciando reports:sync (venta LAN + presupuesto central)…',
        });

        $venta = $only === 'presupuesto'
            ? null
            : $syncService->syncVentaDiaria();

        $presupuesto = $only === 'venta'
            ? null
            : $syncService->syncPresupuestoUsuario();

        $ok = true;

        if ($venta !== null) {
            if ($venta['ok']) {
                $this->info('[venta] '.$venta['message']);
                $this->line("  Rango: {$venta['from']} → {$venta['to']}");
            } else {
                $ok = false;
                $this->error('[venta] Sync falló (se conserva el snapshot anterior).');
                $this->line('  '.$venta['message']);
            }
        }

        if ($presupuesto !== null) {
            if ($presupuesto['ok']) {
                $this->info('[presupuesto] '.$presupuesto['message']);
                $this->line("  Rango: {$presupuesto['from']} → {$presupuesto['to']}");
            } else {
                $ok = false;
                $this->error('[presupuesto] Sync falló (se conserva el snapshot anterior).');
                $this->line('  '.$presupuesto['message']);
            }
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
