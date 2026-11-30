<?php

namespace App\Http\Middleware;

use App\Core\Services\StoreConfigService;
use App\Core\Support\ReportRegistry;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        private readonly StoreConfigService $storeConfig,
        private readonly ReportRegistry $reportRegistry,
    ) {}

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'role' => $user->getRoleNames()->first() ?? 'coordinador',
                    'is_admin' => $user->hasRole('administrador'),
                    'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                ] : null,
            ],
            'store' => $this->storeConfig->getConfig(),
            'navigation' => $this->reportRegistry->modulesFor($user),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
