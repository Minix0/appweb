<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServicioRequest;
use App\Models\Servicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Catálogo de servicios. Solo el administrador entra (ver routes/web.php).
 * Un servicio con solicitudes no se borra: se desactiva y deja de ofrecerse en solicitudes nuevas.
 */
class ServicioController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $estado = $request->query('estado');

        $servicios = Servicio::query()
            ->withCount('solicitudes')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('nombre', 'like', $like)->orWhere('descripcion', 'like', $like));
            })
            ->when(in_array($estado, ['1', '0'], true), fn ($query) => $query->where('activo', $estado === '1'))
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        // La búsqueda dinámica pide solo el fragmento de la tabla
        if ($request->ajax()) {
            return view('servicios._tabla', compact('servicios'));
        }

        return view('servicios.index', compact('servicios'));
    }

    public function create(): View
    {
        return view('servicios.create', ['servicio' => new Servicio(['activo' => true])]);
    }

    public function store(ServicioRequest $request): RedirectResponse
    {
        Servicio::create($request->validated() + ['activo' => true]);

        return redirect()->route('servicios.index')->with('status', 'Servicio registrado correctamente.');
    }

    public function edit(Servicio $servicio): View
    {
        return view('servicios.edit', compact('servicio'));
    }

    public function update(ServicioRequest $request, Servicio $servicio): RedirectResponse
    {
        $servicio->update($request->validated());

        return redirect()->route('servicios.index')->with('status', 'Servicio actualizado correctamente.');
    }

    public function cambiarEstado(Servicio $servicio): RedirectResponse
    {
        $servicio->update(['activo' => ! $servicio->activo]);

        $accion = $servicio->activo ? 'reactivado' : 'desactivado';

        return back()->with('status', "Servicio {$accion} correctamente.");
    }
}
