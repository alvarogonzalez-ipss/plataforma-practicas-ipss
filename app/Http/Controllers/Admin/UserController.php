<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $filtros = [
            'rol' => $request->input('rol'),
            'activo' => $request->input('activo'),
            'buscar' => trim((string) $request->input('buscar')),
        ];

        $query = User::query();

        if (in_array($filtros['rol'], User::ROLES, true)) {
            $query->where('rol', $filtros['rol']);
        }

        if ($filtros['activo'] === '1' || $filtros['activo'] === '0') {
            $query->where('activo', $filtros['activo'] === '1');
        }

        if ($filtros['buscar'] !== '') {
            $termino = '%'.$filtros['buscar'].'%';
            $query->where(function ($q) use ($termino): void {
                $q->where('name', 'like', $termino)
                    ->orWhere('email', 'like', $termino)
                    ->orWhere('rut', 'like', $termino);
            });
        }

        return view('admin.usuarios.index', [
            'usuarios' => $query->orderBy('name')->paginate(15)->withQueryString(),
            'filtros' => $filtros,
            'roles' => User::ROLES,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.usuarios.create', [
            'roles' => User::ROLES,
            'niveles' => User::NIVELES_FORMATIVOS,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $usuario = User::create([
            'rut' => $datos['rut'] ?? null,
            'name' => trim($datos['name']),
            'email' => strtolower(trim($datos['email'])),
            'rol' => $datos['rol'],
            'carrera' => $datos['carrera'] ?? null,
            'nivel_formativo' => $datos['nivel_formativo'] ?? null,
            'activo' => (bool) ($datos['activo'] ?? true),
            'password' => ! empty($datos['password']) ? Hash::make($datos['password']) : null,
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('admin.usuarios.index')
            ->with('status', "Usuario '{$usuario->name}' registrado con rol {$usuario->rol}.");
    }

    public function edit(User $usuario): View
    {
        Gate::authorize('update', $usuario);

        return view('admin.usuarios.edit', [
            'usuario' => $usuario,
            'roles' => User::ROLES,
            'niveles' => User::NIVELES_FORMATIVOS,
        ]);
    }

    public function update(UpdateUserRequest $request, User $usuario): RedirectResponse
    {
        $datos = $request->validated();

        $usuario->update([
            'rut' => $datos['rut'] ?? null,
            'name' => trim($datos['name']),
            'rol' => $datos['rol'],
            'carrera' => $datos['carrera'] ?? null,
            'nivel_formativo' => $datos['nivel_formativo'] ?? null,
            'activo' => (bool) $datos['activo'],
        ]);

        return redirect()
            ->route('admin.usuarios.index')
            ->with('status', "Perfil de '{$usuario->name}' actualizado correctamente.");
    }

    public function toggleActivo(Request $request, User $usuario): RedirectResponse
    {
        if (! $request->user()->can('toggleActive', $usuario)) {
            return back()->withErrors(['usuario' => 'No es posible desactivar tu propia cuenta administradora.']);
        }

        $usuario->activo = ! $usuario->activo;
        $usuario->save();

        $accion = $usuario->activo ? 'activada' : 'desactivada';

        return redirect()
            ->route('admin.usuarios.index')
            ->with('status', "Cuenta de '{$usuario->name}' {$accion}.");
    }
}
