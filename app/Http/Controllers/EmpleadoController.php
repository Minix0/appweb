<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmpleadoRequest;
use App\Models\Empleado;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmpleadoController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $estado = $request->query('estado');
        $empleados = Empleado::with('user')
            ->when($q !== '', fn ($query) => $query->where(function ($matches) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $matches->where('especialidad', 'like', $like)
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $like)->orWhere('email', 'like', $like));
            }))
            ->when(in_array($estado, ['disponible', 'ocupado', 'inactivo'], true), fn ($query) => $query->where('estado', $estado))
            ->orderBy('id')->paginate(10)->withQueryString();

        return view('empleados.index', compact('empleados', 'q', 'estado'));
    }

    public function create(): View
    {
        return view('empleados.create', ['empleado' => new Empleado(), 'user' => new User()]);
    }

    public function store(EmpleadoRequest $request): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($data) {
            $user = new User();
            // Las cuentas creadas por el administrador son cuentas internas y no
            // dependen del enlace de verificación por correo para poder acceder.
            $user->forceFill([
                'name' => $data['nombre'],
                'email' => $data['email'],
                'password' => $data['password'],
                'rol' => 'empleado',
                'activo' => $data['estado'] !== 'inactivo',
                'email_verified_at' => now(),
            ])->save();
            $user->empleado()->create(['especialidad' => $data['especialidad'], 'estado' => $data['estado']]);
        });

        return redirect()->route('empleados.index')->with('status', 'Empleado registrado correctamente.');
    }

    public function edit(Empleado $empleado): View
    {
        return view('empleados.edit', ['empleado' => $empleado->load('user'), 'user' => $empleado->user]);
    }

    public function update(EmpleadoRequest $request, Empleado $empleado): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($empleado, $data) {
            $userData = ['name' => $data['nombre'], 'email' => $data['email'], 'activo' => $data['estado'] !== 'inactivo'];
            if (! empty($data['password'])) $userData['password'] = $data['password'];
            $empleado->user->forceFill($userData)->save();
            $empleado->update(['especialidad' => $data['especialidad'], 'estado' => $data['estado']]);
        });

        return redirect()->route('empleados.index')->with('status', 'Empleado actualizado correctamente.');
    }

    public function cambiarEstado(Empleado $empleado): RedirectResponse
    {
        $nuevoEstado = $empleado->estado === 'inactivo' ? 'disponible' : 'inactivo';
        DB::transaction(function () use ($empleado, $nuevoEstado) {
            $empleado->update(['estado' => $nuevoEstado]);
            $empleado->user->forceFill(['activo' => $nuevoEstado !== 'inactivo'])->save();
        });

        return back()->with('status', 'Disponibilidad del empleado actualizada.');
    }
}
