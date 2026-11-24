<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AutenticacionInstitucionalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class MicrosoftAuthController extends Controller
{
    public function __construct(
        private readonly AutenticacionInstitucionalService $authService
    ) {}

    public function redirect(): RedirectResponse
    {
        return Socialite::driver('microsoft')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $msUser = Socialite::driver('microsoft')->user();
            $user = $this->authService->autenticarDesdeMicrosoft($msUser);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('login')
                ->withErrors(['auth' => $e->getMessage()]);
        } catch (Throwable) {
            return redirect()
                ->route('login')
                ->withErrors(['auth' => 'No fue posible validar tu sesión con Microsoft 365. Intenta nuevamente.']);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route($this->authService->rutaPanelPorRol($user)));
    }
}
