<?php

namespace App\Support;

use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Solicitud;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cálculos del módulo de reportes y del dashboard.
 * Usa solo consultas agregadas (GROUP BY / COUNT), válidas en MySQL y SQLite.
 */
class Estadisticas
{
    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'en_proceso' => 'En proceso',
        'en_espera' => 'En espera',
        'finalizada' => 'Finalizada',
    ];

    public const PRIORIDADES = ['alta' => 'Alta', 'media' => 'Media', 'baja' => 'Baja'];

    /** Solicitudes cuya fecha cae dentro del rango (ambos extremos opcionales). */
    private static function enRango(Builder $query, ?string $desde, ?string $hasta, string $columna = 'fecha'): Builder
    {
        return $query
            ->when($desde, fn ($q) => $q->whereDate($columna, '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate($columna, '<=', $hasta));
    }

    /** Reporte completo para el administrador. */
    public static function reporte(?string $desde = null, ?string $hasta = null, int $topServicios = 5): array
    {
        $base = fn () => self::enRango(Solicitud::query(), $desde, $hasta);

        $porEstado = self::rellenar(
            $base()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado')->all(),
            self::ESTADOS
        );

        $porPrioridad = self::rellenar(
            $base()->selectRaw('prioridad, count(*) as total')->groupBy('prioridad')->pluck('total', 'prioridad')->all(),
            self::PRIORIDADES
        );

        $servicios = $base()
            ->join('servicios', 'servicios.id', '=', 'solicitudes.servicio_id')
            ->selectRaw('servicios.nombre as nombre, count(*) as total')
            ->groupBy('servicios.id', 'servicios.nombre')
            ->orderByDesc('total')
            ->orderBy('servicios.nombre')
            ->limit($topServicios)
            ->get()
            ->map(fn ($f) => ['nombre' => $f->nombre, 'total' => (int) $f->total])
            ->all();

        $filtro = fn ($q) => self::enRango($q, $desde, $hasta);
        $empleados = Empleado::with('user:id,name')
            ->withCount([
                'solicitudes as asignadas' => $filtro,
                'solicitudes as finalizadas' => fn ($q) => $filtro($q)->where('estado', 'finalizada'),
                'solicitudes as activas' => fn ($q) => $filtro($q)->whereIn('estado', ['pendiente', 'en_proceso', 'en_espera']),
            ])
            ->get()
            ->map(fn ($e) => [
                'id' => $e->id,
                'nombre' => $e->user?->name ?? 'Empleado #'.$e->id,
                'especialidad' => $e->especialidad,
                'asignadas' => (int) $e->asignadas,
                'finalizadas' => (int) $e->finalizadas,
                'activas' => (int) $e->activas,
                'tasa' => $e->asignadas > 0 ? round($e->finalizadas / $e->asignadas * 100, 1) : 0.0,
            ])
            ->sortBy([['finalizadas', 'desc'], ['asignadas', 'desc'], ['nombre', 'asc']])
            ->values()
            ->all();

        $total = array_sum($porEstado);

        return [
            'rango' => ['desde' => $desde, 'hasta' => $hasta],
            'clientes' => ['total' => Cliente::count(), 'activos' => Cliente::where('activo', true)->count()],
            'solicitudes' => [
                'total' => $total,
                'pendientes' => $porEstado['pendiente'],
                'finalizadas' => $porEstado['finalizada'],
                'tasa_finalizacion' => $total > 0 ? round($porEstado['finalizada'] / $total * 100, 1) : 0.0,
            ],
            'por_estado' => $porEstado,
            'por_prioridad' => $porPrioridad,
            'servicios_top' => $servicios,
            'empleados' => $empleados,
        ];
    }

    /** Números para las tarjetas del dashboard, según el rol. */
    public static function resumenInicio(\App\Models\User $user): array
    {
        if ($user->rol === 'administrador') {
            $porEstado = self::rellenar(
                Solicitud::selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado')->all(),
                self::ESTADOS
            );

            return [
                'clientes_activos' => Cliente::where('activo', true)->count(),
                'empleados_disponibles' => Empleado::where('estado', 'disponible')->count(),
                'solicitudes_total' => array_sum($porEstado),
                'por_estado' => $porEstado,
            ];
        }

        if ($user->rol === 'empleado') {
            $porEstado = self::rellenar(
                Solicitud::where('empleado_id', $user->empleado?->id ?? 0)
                    ->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado')->all(),
                self::ESTADOS
            );

            return ['solicitudes_total' => array_sum($porEstado), 'por_estado' => $porEstado];
        }

        return [];
    }

    /** Asegura que existan todas las claves (con 0) y respeta el orden definido. */
    private static function rellenar(array $datos, array $claves): array
    {
        $resultado = [];
        foreach (array_keys($claves) as $clave) {
            $resultado[$clave] = (int) ($datos[$clave] ?? 0);
        }

        return $resultado;
    }
}
