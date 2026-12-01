<?php

namespace App\Http\Controllers;

use App\Support\Estadisticas;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Módulo 5: reportes y estadísticas. Solo el administrador (ver routes/web.php). */
class ReporteController extends Controller
{
    public function index(Request $request): View
    {
        [$desde, $hasta] = $this->rango($request);
        $reporte = Estadisticas::reporte($desde, $hasta);

        return view('reportes.index', [
            'reporte' => $reporte,
            'estados' => Estadisticas::ESTADOS,
            'desde' => $desde,
            'hasta' => $hasta,
        ]);
    }

    /** Descarga el mismo reporte en CSV (UTF-8 con BOM para que Excel respete las tildes). */
    public function exportar(Request $request): Response
    {
        [$desde, $hasta] = $this->rango($request);
        $r = Estadisticas::reporte($desde, $hasta, 100);

        $filas = [
            ['Reporte AppWeb'],
            ['Desde', $desde ?? 'inicio'],
            ['Hasta', $hasta ?? 'hoy'],
            [],
            ['Resumen'],
            ['Clientes registrados', $r['clientes']['total']],
            ['Clientes activos', $r['clientes']['activos']],
            ['Total de solicitudes', $r['solicitudes']['total']],
            ['Solicitudes pendientes', $r['solicitudes']['pendientes']],
            ['Solicitudes finalizadas', $r['solicitudes']['finalizadas']],
            [],
            ['Solicitudes por estado'],
        ];
        foreach ($r['por_estado'] as $estado => $total) {
            $filas[] = [Estadisticas::ESTADOS[$estado], $total];
        }
        $filas[] = [];
        $filas[] = ['Servicios más solicitados'];
        $filas[] = ['Servicio', 'Solicitudes'];
        foreach ($r['servicios_top'] as $s) {
            $filas[] = [$s['nombre'], $s['total']];
        }
        $filas[] = [];
        $filas[] = ['Rendimiento por empleado'];
        $filas[] = ['Empleado', 'Especialidad', 'Asignadas', 'Finalizadas', 'En curso', '% finalización'];
        foreach ($r['empleados'] as $e) {
            $filas[] = [$e['nombre'], $e['especialidad'], $e['asignadas'], $e['finalizadas'], $e['activas'], $e['tasa']];
        }

        $salida = fopen('php://temp', 'r+');
        foreach ($filas as $fila) {
            // Evita que Excel interprete texto del usuario como fórmula (=, +, -, @)
            fputcsv($salida, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $fila), ',', '"', '');
        }
        rewind($salida);
        $csv = "\xEF\xBB\xBF".stream_get_contents($salida);
        fclose($salida);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="reporte-appweb-'.now()->format('Y-m-d').'.csv"',
        ]);
    }

    /** Lee y valida el rango de fechas; si es inválido o viene al revés, lo ignora. */
    private function rango(Request $request): array
    {
        $datos = validator($request->only(['desde', 'hasta']), [
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
        ])->valid();

        $desde = $datos['desde'] ?? null;
        $hasta = $datos['hasta'] ?? null;

        if ($desde && $hasta && $desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return [$desde, $hasta];
    }
}
