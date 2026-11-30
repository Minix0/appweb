<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Historial;
use App\Models\Servicio;
use App\Models\Solicitud;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SolicitudController extends Controller
{
    private const TRANSICIONES = [
        'pendiente' => ['en_proceso', 'en_espera'],
        'en_proceso' => ['en_espera', 'finalizada'],
        'en_espera' => ['en_proceso', 'finalizada'],
        'finalizada' => [],
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $filtros = $request->only(['q', 'estado', 'prioridad', 'empleado_id', 'desde', 'hasta']);
        $solicitudes = Solicitud::with(['cliente', 'servicio', 'empleado.user'])
            ->when($user->rol === 'empleado', fn ($query) => $query->where('empleado_id', $user->empleado?->id ?? 0))
            ->when(trim((string) ($filtros['q'] ?? '')) !== '', function ($query) use ($filtros) {
                $term = '%'.addcslashes(trim($filtros['q']), '%_\\').'%';
                $query->where(fn ($w) => $w->where('descripcion', 'like', $term)
                    ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', $term))
                    ->orWhereHas('servicio', fn ($s) => $s->where('nombre', 'like', $term)));
            })
            ->when(in_array($filtros['estado'] ?? null, array_keys(self::TRANSICIONES), true), fn ($q) => $q->where('estado', $filtros['estado']))
            ->when(in_array($filtros['prioridad'] ?? null, ['baja', 'media', 'alta'], true), fn ($q) => $q->where('prioridad', $filtros['prioridad']))
            ->when($user->rol === 'administrador' && ctype_digit((string) ($filtros['empleado_id'] ?? '')), fn ($q) => $q->where('empleado_id', $filtros['empleado_id']))
            ->when(!empty($filtros['desde']), fn ($q) => $q->whereDate('fecha', '>=', $filtros['desde']))
            ->when(!empty($filtros['hasta']), fn ($q) => $q->whereDate('fecha', '<=', $filtros['hasta']))
            ->orderByDesc('fecha')->orderByDesc('id')->paginate(12)->withQueryString();

        if ($request->ajax()) return view('solicitudes._tabla', compact('solicitudes'));

        $empleados = $user->rol === 'administrador' ? Empleado::with('user')->whereIn('estado', ['disponible', 'ocupado'])->orderBy('id')->get() : collect();
        return view('solicitudes.index', compact('solicitudes', 'filtros', 'empleados'));
    }

    public function create(): View
    {
        return view('solicitudes.create', [
            'clientes' => Cliente::where('activo', true)->orderBy('nombre')->get(),
            'servicios' => Servicio::where('activo', true)->orderBy('nombre')->get(),
            'empleados' => Empleado::with('user')->where('estado', 'disponible')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cliente_id' => ['required', 'exists:clientes,id'],
            'servicio_id' => ['required', 'exists:servicios,id'],
            'empleado_id' => ['nullable', 'exists:empleados,id'],
            'descripcion' => ['required', 'string', 'max:5000'],
            'fecha' => ['required', 'date'],
            'prioridad' => ['required', 'in:baja,media,alta'],
        ]);

        $solicitud = DB::transaction(function () use ($data, $request) {
            if (! Cliente::whereKey($data['cliente_id'])->where('activo', true)->exists()) throw ValidationException::withMessages(['cliente_id' => 'El cliente seleccionado está inactivo.']);
            if (! Servicio::whereKey($data['servicio_id'])->where('activo', true)->exists()) throw ValidationException::withMessages(['servicio_id' => 'El servicio seleccionado está inactivo.']);
            if (!empty($data['empleado_id']) && ! Empleado::whereKey($data['empleado_id'])->where('estado', 'disponible')->exists()) throw ValidationException::withMessages(['empleado_id' => 'El empleado seleccionado no está disponible.']);

            $solicitud = Solicitud::create($data + ['estado' => 'pendiente']);
            Historial::create(['solicitud_id' => $solicitud->id, 'usuario_id' => $request->user()->id, 'estado_anterior' => null, 'estado_nuevo' => 'pendiente']);
            if ($solicitud->empleado_id) Empleado::whereKey($solicitud->empleado_id)->update(['estado' => 'ocupado']);
            return $solicitud;
        });

        return redirect()->route('solicitudes.show', $solicitud)->with('status', 'Solicitud creada correctamente.');
    }

    public function show(Request $request, Solicitud $solicitud): View
    {
        $this->authorizeSolicitud($request, $solicitud);
        $solicitud->load(['cliente', 'servicio', 'empleado.user', 'historial.usuario']);
        $empleados = $request->user()->rol === 'administrador' ? Empleado::with('user')->whereIn('estado', ['disponible', 'ocupado'])->orderBy('id')->get() : collect();
        $transiciones = self::TRANSICIONES[$solicitud->estado] ?? [];
        return view('solicitudes.show', compact('solicitud', 'empleados', 'transiciones'));
    }

    public function asignar(Request $request, Solicitud $solicitud): RedirectResponse
    {
        $data = $request->validate(['empleado_id' => ['nullable', 'exists:empleados,id']]);
        DB::transaction(function () use ($data, $solicitud) {
            $solicitud = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            $nuevo = $data['empleado_id'] ?: null;
            if ($nuevo && ! Empleado::whereKey($nuevo)->whereIn('estado', ['disponible', 'ocupado'])->exists()) throw ValidationException::withMessages(['empleado_id' => 'El empleado seleccionado está inactivo.']);
            $anterior = $solicitud->empleado_id;
            $solicitud->update(['empleado_id' => $nuevo]);
            $this->actualizarDisponibilidad($anterior);
            $this->actualizarDisponibilidad($nuevo);
        });
        return back()->with('status', 'Responsable de la solicitud actualizado.');
    }

    public function cambiarEstado(Request $request, Solicitud $solicitud): RedirectResponse
    {
        $this->authorizeSolicitud($request, $solicitud);
        $data = $request->validate(['estado' => ['required', 'in:pendiente,en_proceso,en_espera,finalizada']]);
        DB::transaction(function () use ($data, $request, $solicitud) {
            $actual = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            if (! in_array($data['estado'], self::TRANSICIONES[$actual->estado] ?? [], true)) {
                throw ValidationException::withMessages(['estado' => 'Ese cambio de estado no está permitido.']);
            }
            Historial::create(['solicitud_id' => $actual->id, 'usuario_id' => $request->user()->id, 'estado_anterior' => $actual->estado, 'estado_nuevo' => $data['estado']]);
            $actual->update(['estado' => $data['estado']]);
            if ($data['estado'] === 'finalizada') $this->actualizarDisponibilidad($actual->empleado_id);
        });
        return back()->with('status', 'Estado actualizado y guardado en el historial.');
    }

    public function historialCliente(Request $request, Cliente $cliente): View
    {
        $solicitudes = Solicitud::with(['servicio', 'empleado.user', 'historial.usuario'])
            ->where('cliente_id', $cliente->id)
            ->when($request->user()->rol === 'empleado', fn ($q) => $q->where('empleado_id', $request->user()->empleado?->id ?? 0))
            ->orderByDesc('fecha')->orderByDesc('id')->get();
        return view('solicitudes.historial', compact('cliente', 'solicitudes'));
    }

    private function authorizeSolicitud(Request $request, Solicitud $solicitud): void
    {
        if ($request->user()->rol === 'empleado' && $solicitud->empleado_id !== $request->user()->empleado?->id) abort(403);
    }

    private function actualizarDisponibilidad(?int $empleadoId): void
    {
        if (!$empleadoId) return;
        $empleado = Empleado::find($empleadoId);
        if (!$empleado || $empleado->estado === 'inactivo') return;
        $tieneActivas = Solicitud::where('empleado_id', $empleadoId)->whereIn('estado', ['pendiente', 'en_proceso', 'en_espera'])->exists();
        $empleado->update(['estado' => $tieneActivas ? 'ocupado' : 'disponible']);
    }
}
