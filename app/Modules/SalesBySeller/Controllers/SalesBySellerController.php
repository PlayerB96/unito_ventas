<?php

namespace App\Modules\SalesBySeller\Controllers;

use App\Core\Services\StoreConfigService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\ImportPresupuestoUsuarioCsvRequest;
use App\Modules\SalesBySeller\Services\DailyBudgetMockService;
use App\Modules\SalesBySeller\Services\ImportPresupuestoUsuarioCsvService;
use App\Modules\SalesBySeller\Services\SalesOverviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesBySellerController extends Controller
{
    public function __construct(
        private readonly SalesOverviewService $overviewService,
        private readonly DailyBudgetMockService $dailyBudgetMockService,
        private readonly ImportPresupuestoUsuarioCsvService $importPresupuestoUsuarioCsvService,
        private readonly StoreConfigService $storeConfig,
    ) {}

    public function overview(): Response
    {
        $overview = $this->overviewService->getOverviewData();

        return Inertia::render('Reports/SalesBySeller/Overview', [
            'updatedAt' => now('America/Lima')->format('d/m/Y h:i A'),
            'overview' => $overview,
        ]);
    }

    public function dailyBudget(): Response
    {
        return Inertia::render('Reports/SalesBySeller/DailyBudget', [
            'updatedAt' => now('America/Lima')->format('d/m/Y h:i A'),
            'dailyBudget' => $this->dailyBudgetMockService->getDailyBudgetData(),
        ]);
    }

    public function downloadPresupuestoTemplate(): StreamedResponse
    {
        $localCode = $this->storeConfig->resolveLocalCode();
        $contents = $this->importPresupuestoUsuarioCsvService->templateContents($localCode);
        $filename = 'presupuesto_usuario_manual.csv';

        return response()->streamDownload(function () use ($contents): void {
            echo $contents;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importPresupuesto(ImportPresupuestoUsuarioCsvRequest $request): RedirectResponse
    {
        try {
            $result = $this->importPresupuestoUsuarioCsvService->import($request->file('file'));
        } catch (ValidationException $e) {
            $messages = $e->errors()['file'] ?? ['No se pudo importar el CSV.'];
            $first = is_array($messages) ? implode(' · ', array_slice($messages, 0, 5)) : (string) $messages;

            return redirect()
                ->route('reports.sales-by-seller.overview')
                ->with('error', $first);
        }

        return redirect()
            ->route('reports.sales-by-seller.overview')
            ->with(
                'success',
                "Presupuesto importado: {$result['rows']} filas ({$result['local_code']}, {$result['from']} → {$result['to']}).",
            );
    }
}
