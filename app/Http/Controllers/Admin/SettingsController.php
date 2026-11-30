<?php

namespace App\Http\Controllers\Admin;

use App\Core\Services\PermissionCatalogService;
use App\Core\Services\StoreConfigService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePermissionRequest;
use App\Http\Requests\Admin\ToggleCoordinatorPermissionRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __construct(
        private readonly PermissionCatalogService $catalogService,
        private readonly StoreConfigService $storeConfig,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Settings', [
            'permissions' => $this->catalogService->listCatalog(),
            'systemConfig' => $this->storeConfig->getConfig(),
        ]);
    }

    public function toggleCoordinator(ToggleCoordinatorPermissionRequest $request, int $permission): RedirectResponse
    {
        $this->catalogService->setCoordinatorPermission($permission, $request->boolean('enabled'));

        return back()->with('success', 'Permiso actualizado para el rol Coordinador.');
    }

    public function storePermission(StorePermissionRequest $request): RedirectResponse
    {
        $this->catalogService->createPermission(
            name: (string) $request->string('name'),
            label: (string) $request->string('label'),
            description: (string) $request->string('description', ''),
            category: (string) $request->string('category'),
            assignToCoordinator: $request->boolean('assign_to_coordinator'),
        );

        return back()->with('success', 'Permiso creado correctamente.');
    }

    public function destroyPermission(int $permission): RedirectResponse
    {
        $this->catalogService->deletePermission($permission);

        return back()->with('success', 'Permiso eliminado del catálogo.');
    }
}
