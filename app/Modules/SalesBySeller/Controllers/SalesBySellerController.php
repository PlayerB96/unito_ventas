<?php

namespace App\Modules\SalesBySeller\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SalesBySeller\Services\DailyBudgetMockService;
use App\Modules\SalesBySeller\Services\SalesOverviewService;
use Inertia\Inertia;
use Inertia\Response;

class SalesBySellerController extends Controller
{
    public function __construct(
        private readonly SalesOverviewService $overviewService,
        private readonly DailyBudgetMockService $dailyBudgetMockService,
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
}
