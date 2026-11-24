<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\MicrosoftAuthController;
use App\Models\User;
use App\Services\AutenticacionInstitucionalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Autenticación Institucional Microsoft 365 y acceso local de desarrollo (RF_01)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'loginLocal'])->name('login.local');
    Route::get('/auth/microsoft/redirect', [MicrosoftAuthController::class, 'redirect'])->name('auth.microsoft.redirect');
    Route::get('/auth/microsoft/callback', [MicrosoftAuthController::class, 'callback'])->name('auth.microsoft.callback');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Despachador y rutas protegidas por rol (RBAC)
Route::middleware(['auth', 'activo'])->group(function (): void {
    Route::get('/dashboard', function (Request $request, AutenticacionInstitucionalService $authService) {
        return redirect()->route($authService->rutaPanelPorRol($request->user()));
    })->name('dashboard');

    Route::get('/estudiante/panel', fn () => response('Panel Estudiante IPSS', 200))
        ->middleware('rol:'.User::ROL_ESTUDIANTE)
        ->name('estudiante.panel');

    Route::get('/coordinador/panel', fn () => response('Panel Coordinador IPSS', 200))
        ->middleware('rol:'.User::ROL_COORDINADOR.','.User::ROL_ADMIN)
        ->name('coordinador.panel');

    Route::get('/supervisor/panel', fn () => response('Panel Supervisor IPSS', 200))
        ->middleware('rol:'.User::ROL_SUPERVISOR.','.User::ROL_ADMIN)
        ->name('supervisor.panel');

    Route::get('/admin/panel', fn () => response('Panel Administrador IPSS', 200))
        ->middleware('rol:'.User::ROL_ADMIN)
        ->name('admin.panel');
});
