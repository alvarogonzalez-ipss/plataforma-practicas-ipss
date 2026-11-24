<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Restringe el acceso a la ruta verificando que el usuario autenticado esté activo
     * y posea alguno de los roles institucionales permitidos.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $user->activo) {
            abort(403, 'Tu cuenta institucional se encuentra desactivada.');
        }

        if ($roles !== [] && ! $user->tieneRol(...$roles)) {
            abort(403, 'No cuentas con permisos suficientes para acceder a este módulo.');
        }

        return $next($request);
    }
}
