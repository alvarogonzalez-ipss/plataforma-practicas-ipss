<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Verifica que el usuario autenticado mantenga su cuenta institucional activa.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->activo) {
            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Tu cuenta institucional se encuentra desactivada.',
                ], 403);
            }

            return redirect()
                ->route('login')
                ->withErrors(['auth' => 'Tu cuenta institucional se encuentra desactivada. Contacta a Coordinación.']);
        }

        return $next($request);
    }
}
