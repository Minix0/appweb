<x-app-layout titulo="Servicios">
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h1 class="font-semibold text-xl text-gray-800 leading-tight">Catálogo de servicios</h1>
            <a href="{{ route('servicios.create') }}" class="btn btn-primario">Nuevo servicio</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="alerta-ok" role="status">{{ session('status') }}</div>
            @endif

            <form id="form-servicios" method="GET" action="{{ route('servicios.index') }}" class="flex flex-col sm:flex-row gap-3" role="search">
                <label for="q" class="sr-only">Buscar servicios</label>
                <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Buscar por nombre o descripción" class="campo mt-0 flex-1">
                <label for="estado" class="sr-only">Filtrar por estado</label>
                <select id="estado" name="estado" class="rounded-md border-gray-300 shadow-sm">
                    <option value="">Todos</option>
                    <option value="1" @selected(request('estado') === '1')>Activos</option>
                    <option value="0" @selected(request('estado') === '0')>Inactivos</option>
                </select>
                <button type="submit" class="btn btn-primario">Buscar</button>
            </form>

            <div id="tabla-servicios">
                @include('servicios._tabla')
            </div>
        </div>
    </div>
</x-app-layout>
