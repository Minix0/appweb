<x-app-layout titulo="Reportes">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-semibold text-xl text-gray-800 leading-tight">Reportes y estadísticas</h1>
            <a href="{{ route('reportes.exportar', array_filter(['desde' => $desde, 'hasta' => $hasta])) }}" class="btn btn-secundario">
                Descargar CSV
            </a>
        </div>
    </x-slot>

    <div id="reportes" class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <form method="GET" action="{{ route('reportes.index') }}" class="tarjeta flex flex-col gap-3 sm:flex-row sm:items-end">
                <div>
                    <label for="desde" class="block text-sm font-medium text-gray-700">Desde</label>
                    <input id="desde" type="date" name="desde" value="{{ $desde }}" class="campo">
                </div>
                <div>
                    <label for="hasta" class="block text-sm font-medium text-gray-700">Hasta</label>
                    <input id="hasta" type="date" name="hasta" value="{{ $hasta }}" class="campo">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn btn-primario">Aplicar</button>
                    @if ($desde || $hasta)
                        <a href="{{ route('reportes.index') }}" class="btn btn-secundario">Quitar filtro</a>
                    @endif
                </div>
                <p class="text-xs text-gray-500 sm:ml-auto">El rango filtra por la fecha de la solicitud. Los clientes se cuentan en total.</p>
            </form>

            <dl class="grid grid-cols-2 gap-4 lg:grid-cols-5 px-4 sm:px-0">
                <div class="tarjeta"><dt class="kpi-etiqueta">Clientes registrados</dt><dd class="kpi-valor">{{ $reporte['clientes']['total'] }}</dd><dd class="text-xs text-gray-500">{{ $reporte['clientes']['activos'] }} activos</dd></div>
                <div class="tarjeta"><dt class="kpi-etiqueta">Total de solicitudes</dt><dd class="kpi-valor">{{ $reporte['solicitudes']['total'] }}</dd></div>
                <div class="tarjeta"><dt class="kpi-etiqueta">Pendientes</dt><dd class="kpi-valor">{{ $reporte['solicitudes']['pendientes'] }}</dd></div>
                <div class="tarjeta"><dt class="kpi-etiqueta">Finalizadas</dt><dd class="kpi-valor">{{ $reporte['solicitudes']['finalizadas'] }}</dd></div>
                <div class="tarjeta"><dt class="kpi-etiqueta">% de finalización</dt><dd class="kpi-valor">{{ number_format($reporte['solicitudes']['tasa_finalizacion'], 1) }}%</dd></div>
            </dl>

            @if ($reporte['solicitudes']['total'] === 0)
                <div class="tarjeta text-center text-gray-600">No hay solicitudes en el período seleccionado.</div>
            @else
                <div class="grid gap-6 lg:grid-cols-2 px-4 sm:px-0">
                    <section class="tarjeta" aria-labelledby="g-estado">
                        <h2 id="g-estado" class="tarjeta-titulo">Solicitudes por estado</h2>
                        <div class="relative mt-3 h-64"><canvas id="grafico-estados" role="img" aria-label="Gráfico de barras de solicitudes por estado. Los mismos datos están en la tabla siguiente."></canvas></div>
                        <table class="tabla-datos mt-4">
                            <caption class="sr-only">Solicitudes por estado</caption>
                            <thead><tr><th scope="col">Estado</th><th scope="col" class="text-right">Solicitudes</th></tr></thead>
                            <tbody>
                                @foreach ($estados as $clave => $etiqueta)
                                    <tr><td><span class="insignia insignia-{{ $clave }}">{{ $etiqueta }}</span></td><td class="text-right tabular-nums">{{ $reporte['por_estado'][$clave] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </section>

                    <section class="tarjeta" aria-labelledby="g-servicios">
                        <h2 id="g-servicios" class="tarjeta-titulo">Servicios más solicitados</h2>
                        <div class="relative mt-3 h-64"><canvas id="grafico-servicios" role="img" aria-label="Gráfico de barras de los servicios más solicitados. Los mismos datos están en la tabla siguiente."></canvas></div>
                        <table class="tabla-datos mt-4">
                            <caption class="sr-only">Servicios más solicitados</caption>
                            <thead><tr><th scope="col">Servicio</th><th scope="col" class="text-right">Solicitudes</th></tr></thead>
                            <tbody>
                                @forelse ($reporte['servicios_top'] as $s)
                                    <tr><td>{{ $s['nombre'] }}</td><td class="text-right tabular-nums">{{ $s['total'] }}</td></tr>
                                @empty
                                    <tr><td colspan="2" class="text-gray-500">Sin datos.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </section>
                </div>
            @endif

            <section class="tarjeta mx-4 sm:mx-0" aria-labelledby="g-empleados">
                <h2 id="g-empleados" class="tarjeta-titulo">Rendimiento por empleado</h2>
                @if (count($reporte['empleados']) > 0 && collect($reporte['empleados'])->sum('asignadas') > 0)
                    <div class="relative mt-3" style="height: {{ max(14, count($reporte['empleados']) * 3 + 6) }}rem"><canvas id="grafico-empleados" role="img" aria-label="Gráfico de barras apiladas: solicitudes finalizadas y en curso por empleado. Los mismos datos están en la tabla siguiente."></canvas></div>
                @endif
                <div class="mt-4 overflow-x-auto">
                    <table class="tabla-datos">
                        <caption class="sr-only">Rendimiento por empleado</caption>
                        <thead>
                            <tr>
                                <th scope="col">Empleado</th>
                                <th scope="col">Especialidad</th>
                                <th scope="col" class="text-right">Asignadas</th>
                                <th scope="col" class="text-right">Finalizadas</th>
                                <th scope="col" class="text-right">En curso</th>
                                <th scope="col" class="text-right">% finalización</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($reporte['empleados'] as $e)
                                <tr>
                                    <td class="font-medium text-gray-900">{{ $e['nombre'] }}</td>
                                    <td>{{ $e['especialidad'] }}</td>
                                    <td class="text-right tabular-nums">{{ $e['asignadas'] }}</td>
                                    <td class="text-right tabular-nums">{{ $e['finalizadas'] }}</td>
                                    <td class="text-right tabular-nums">{{ $e['activas'] }}</td>
                                    <td class="text-right tabular-nums">{{ number_format($e['tasa'], 1) }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-6 text-center text-gray-500">No hay empleados registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <script type="application/json" id="datos-reportes">@json(['estados' => $estados, 'reporte' => $reporte])</script>
</x-app-layout>
