<?php

use App\Core\Support\ReportRegistry;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Auth\LoginController;
use App\Modules\SalesBySeller\Controllers\SalesBySellerController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', function (Request $request, ReportRegistry $registry): RedirectResponse {
        $user = $request->user();
        $firstRoute = $user ? $registry->firstAccessibleRouteFor($user) : null;

        if ($firstRoute !== null) {
            return redirect()->route($firstRoute);
        }

        if ($user?->hasRole('administrador')) {
            return redirect()->route('admin.settings.index');
        }

        return redirect()->route('no-access');
    })->name('home');

    Route::get('/sin-acceso', fn (): Response => Inertia::render('Auth/NoAccess'))->name('no-access');

    Route::prefix('reportes/ventas-vendedor')
        ->name('reports.sales-by-seller.')
        ->group(function (): void {
            Route::get('/inicio', [SalesBySellerController::class, 'overview'])
                ->middleware('role_or_permission:administrador|vista.ventas_vendedor.inicio')
                ->name('overview');

            Route::get('/inicio/plantilla-presupuesto.csv', [SalesBySellerController::class, 'downloadPresupuestoTemplate'])
                ->middleware('role_or_permission:administrador|vista.ventas_vendedor.inicio')
                ->name('overview.presupuesto-template');

            Route::post('/inicio/importar-presupuesto', [SalesBySellerController::class, 'importPresupuesto'])
                ->middleware('role_or_permission:administrador|vista.ventas_vendedor.inicio')
                ->name('overview.presupuesto-import');

            Route::get('/ppto-vendedor', [SalesBySellerController::class, 'dailyBudget'])
                ->middleware('role_or_permission:administrador|vista.ventas_vendedor.ppto_vendedor')
                ->name('daily-budget');
        });

    Route::prefix('configuraciones')
        ->name('admin.settings.')
        ->middleware('role:administrador')
        ->group(function (): void {
            Route::get('/', [SettingsController::class, 'index'])->name('index');
            Route::post('/permisos', [SettingsController::class, 'storePermission'])->name('permissions.store');
            Route::patch('/permisos/{permission}/coordinador', [SettingsController::class, 'toggleCoordinator'])
                ->name('permissions.toggle-coordinator');
            Route::delete('/permisos/{permission}', [SettingsController::class, 'destroyPermission'])
                ->name('permissions.destroy');
        });
});
