<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginLocalRequest;
use App\Services\AutenticacionInstitucionalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AutenticacionInstitucionalService $authService
    ) {}

    public function showLogin(): View
    {
        return view('auth.login', [
            'permiteLoginLocal' => app()->environment(['local', 'testing']),
        ]);
    }

    /**
     * Acceso local exclusivo para ambientes de desarrollo y pruebas (RF_01 exige MS365 en QA/Producción).
     */
    public function loginLocal(LoginLocalRequest $request): RedirectResponse
    {
        $credenciales = $request->validated();

        if (! Auth::attempt([
            'email' => strtolower(trim($credenciales['email'])),
            'password' => $credenciales['password'],
            'activo' => true,
        ], $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Credenciales inválidas o cuenta desactivada.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route($this->authService->rutaPanelPorRol($request->user())));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
