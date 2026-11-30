<?php

namespace App\Http\Controllers\Auth;

use App\Core\Support\ReportRegistry;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function __construct(
        private readonly ReportRegistry $reportRegistry,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'devQuickLogin' => app()->isLocal() ? [
                [
                    'role' => 'Administrador',
                    'username' => 'admin',
                    'password' => 'admin123',
                    'variant' => 'primary',
                ],
                [
                    'role' => 'Coordinador',
                    'username' => 'coordinador',
                    'password' => 'coord123',
                    'variant' => 'accent',
                ],
            ] : [],
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = [
            'username' => trim((string) $request->string('username')),
            'password' => (string) $request->string('password'),
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'username' => 'Usuario o contraseña incorrectos.',
            ]);
        }

        $request->session()->regenerate();

        $user = $request->user();
        $firstRoute = $user ? $this->reportRegistry->firstAccessibleRouteFor($user) : null;

        if ($firstRoute !== null) {
            return redirect()->intended(route($firstRoute));
        }

        if ($user?->hasRole('administrador')) {
            return redirect()->route('admin.settings.index');
        }

        return redirect()->route('no-access');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
