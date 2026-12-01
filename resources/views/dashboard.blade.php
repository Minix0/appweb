@php
    $rol = Auth::user()->rol;
    $enlaces = match ($rol) {
        'administrador' => [
            ['Registrar cliente', route('clientes.create')],
            ['Nueva solicitud', route('solicitudes.create')],
            ['Ver reportes', route('reportes.index')],
            ['Catálogo de servicios', route('servicios.index')],
        ],
        'empleado' => [
            ['Mis solicitudes', route('solicitudes.index')],
            ['Clientes', route('clientes.index')],
        ],
        default => [],
    };
@endphp
<x-app-layout titulo="Inicio">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Inicio</h1>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <p class="text-gray-700 px-4 sm:px-0">
                Hola, <strong>{{ Auth::user()->name }}</strong>.
                @if ($rol === 'administrador') Este es el estado actual de la empresa.
                @elseif ($rol === 'empleado') Este es el resumen de las solicitudes que tienes asignadas.
                @endif
            </p>

            @if ($rol === 'cliente')
                <div class="tarjeta">
                    <h2 class="tarjeta-titulo">Tu cuenta de cliente</h2>
                    <p class="mt-2 text-gray-600">
                        Tu cuenta está activa. El personal de la empresa registra y da seguimiento a tus solicitudes de servicio;
                        si necesitas algo, comunícate por teléfono o visita nuestras oficinas.
                    </p>
                </div>
            @else
                <section aria-labelledby="titulo-resumen" class="space-y-3">
                    <h2 id="titulo-resumen" class="sr-only">Resumen</h2>
                    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4 px-4 sm:px-0">
                        @if ($rol === 'administrador')
                            <div class="tarjeta"><dt class="kpi-etiqueta">Clientes activos</dt><dd class="kpi-valor">{{ $resumen['clientes_activos'] }}</dd></div>
                            <div class="tarjeta"><dt class="kpi-etiqueta">Empleados disponibles</dt><dd class="kpi-valor">{{ $resumen['empleados_disponibles'] }}</dd></div>
                        @endif
                        <div class="tarjeta"><dt class="kpi-etiqueta">{{ $rol === 'administrador' ? 'Total de solicitudes' : 'Solicitudes asignadas' }}</dt><dd class="kpi-valor">{{ $resumen['solicitudes_total'] }}</dd></div>
                        @foreach ($estados as $clave => $etiqueta)
                            <div class="tarjeta">
                                <dt class="kpi-etiqueta"><span class="insignia insignia-{{ $clave }}">{{ $etiqueta }}</span></dt>
                                <dd class="kpi-valor">{{ $resumen['por_estado'][$clave] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                <section aria-labelledby="titulo-accesos" class="px-4 sm:px-0">
                    <h2 id="titulo-accesos" class="tarjeta-titulo mb-3">Accesos rápidos</h2>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($enlaces as [$texto, $url])
                            <a href="{{ $url }}" class="btn btn-secundario">{{ $texto }}</a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
