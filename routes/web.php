<?php

use App\Http\Controllers\Admin\PanelController as AdminPanelController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\MicrosoftAuthController;
use App\Http\Controllers\Coordinador\GrupoTallerController as CoordinadorGrupoTallerController;
use App\Http\Controllers\Coordinador\RevisionSolicitudController;
use App\Http\Controllers\DocumentoSolicitudController;
use App\Http\Controllers\Estudiante\GrupoTallerController as EstudianteGrupoTallerController;
use App\Http\Controllers\Estudiante\SolicitudController as EstudianteSolicitudController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\Supervisor\PanelController as SupervisorPanelController;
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

// Rutas autenticadas con control de acceso por rol (RBAC)
Route::middleware(['auth', 'activo'])->group(function (): void {
    Route::get('/dashboard', function (Request $request, AutenticacionInstitucionalService $authService) {
        return redirect()->route($authService->rutaPanelPorRol($request->user()));
    })->name('dashboard');

    // Descarga privada autenticada de PDFs (ISO/IEC 25010)
    Route::get('/documentos/{documento}/descargar', [DocumentoSolicitudController::class, 'descargar'])
        ->name('documentos.descargar');

    Route::post('/notificaciones/leer', [NotificacionController::class, 'marcarTodasLeidas'])
        ->name('notificaciones.leer');

    // Módulo Estudiante
    Route::prefix('estudiante')
        ->name('estudiante.')
        ->middleware('rol:'.User::ROL_ESTUDIANTE)
        ->group(function (): void {
            Route::get('/panel', [EstudianteSolicitudController::class, 'index'])->name('panel');
            Route::get('/solicitudes/crear', [EstudianteSolicitudController::class, 'create'])->name('solicitudes.create');
            Route::post('/solicitudes', [EstudianteSolicitudController::class, 'store'])->name('solicitudes.store');
            Route::get('/solicitudes/{solicitud}', [EstudianteSolicitudController::class, 'show'])->name('solicitudes.show');
            Route::post('/solicitudes/{solicitud}/subsanar', [EstudianteSolicitudController::class, 'subsanar'])->name('solicitudes.subsanar');
            Route::post('/solicitudes/{solicitud}/anular', [EstudianteSolicitudController::class, 'anular'])->name('solicitudes.anular');

            Route::get('/grupos', [EstudianteGrupoTallerController::class, 'index'])->name('grupos.index');
            Route::post('/grupos', [EstudianteGrupoTallerController::class, 'store'])->name('grupos.store');
            Route::post('/grupos/{grupo}/unirse', [EstudianteGrupoTallerController::class, 'unirse'])->name('grupos.unirse');
            Route::post('/grupos/{grupo}/salir', [EstudianteGrupoTallerController::class, 'salir'])->name('grupos.salir');
        });

    // Módulo Coordinador (y Administrador)
    Route::prefix('coordinador')
        ->name('coordinador.')
        ->middleware('rol:'.User::ROL_COORDINADOR.','.User::ROL_ADMIN)
        ->group(function (): void {
            Route::get('/panel', [RevisionSolicitudController::class, 'index'])->name('panel');
            Route::get('/solicitudes/exportar', [RevisionSolicitudController::class, 'exportar'])->name('solicitudes.exportar');
            Route::get('/solicitudes/{solicitud}', [RevisionSolicitudController::class, 'show'])->name('solicitudes.show');
            Route::post('/solicitudes/{solicitud}/estado', [RevisionSolicitudController::class, 'transicionar'])->name('solicitudes.transicionar');

            Route::get('/grupos', [CoordinadorGrupoTallerController::class, 'index'])->name('grupos.index');
            Route::get('/grupos/exportar', [CoordinadorGrupoTallerController::class, 'exportar'])->name('grupos.exportar');
            Route::post('/grupos/{grupo}/validar', [CoordinadorGrupoTallerController::class, 'validar'])->name('grupos.validar');
        });

    // Módulo Supervisor
    Route::prefix('supervisor')
        ->name('supervisor.')
        ->middleware('rol:'.User::ROL_SUPERVISOR.','.User::ROL_ADMIN)
        ->group(function (): void {
            Route::get('/panel', [SupervisorPanelController::class, 'index'])->name('panel');
            Route::get('/solicitudes/{solicitud}', [SupervisorPanelController::class, 'show'])->name('solicitudes.show');
        });

    // Módulo Administrador
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('rol:'.User::ROL_ADMIN)
        ->group(function (): void {
            Route::get('/panel', [AdminPanelController::class, 'index'])->name('panel');
            Route::get('/usuarios', [AdminUserController::class, 'index'])->name('usuarios.index');
            Route::get('/usuarios/crear', [AdminUserController::class, 'create'])->name('usuarios.create');
            Route::post('/usuarios', [AdminUserController::class, 'store'])->name('usuarios.store');
            Route::get('/usuarios/{usuario}/editar', [AdminUserController::class, 'edit'])->name('usuarios.edit');
            Route::put('/usuarios/{usuario}', [AdminUserController::class, 'update'])->name('usuarios.update');
            Route::patch('/usuarios/{usuario}/estado', [AdminUserController::class, 'toggleActivo'])->name('usuarios.toggle');
        });
});
