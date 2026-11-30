<x-app-layout>
    <x-slot name="header"><div class="flex items-center justify-between"><h2 class="font-semibold text-xl text-gray-800">{{ Auth::user()->rol==='administrador'?'Solicitudes':'Mis solicitudes' }}</h2>@if(Auth::user()->rol==='administrador')<a href="{{ route('solicitudes.create') }}" class="px-4 py-2 bg-gray-800 text-white rounded-md">Nueva solicitud</a>@endif</div></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-4 bg-green-100 text-green-800 rounded-md">{{ session('status') }}</div>@endif
        <form id="filtros-solicitudes" method="GET" action="{{ route('solicitudes.index') }}" class="grid gap-3 md:grid-cols-3 lg:grid-cols-6">
            <input name="q" value="{{ $filtros['q']??'' }}" placeholder="Cliente, servicio o descripción" class="rounded-md border-gray-300 lg:col-span-2">
            <select name="estado" class="rounded-md border-gray-300"><option value="">Todos los estados</option>@foreach(['pendiente'=>'Pendiente','en_proceso'=>'En proceso','en_espera'=>'En espera','finalizada'=>'Finalizada'] as $key=>$label)<option value="{{ $key }}" @selected(($filtros['estado']??'')===$key)>{{ $label }}</option>@endforeach</select>
            <select name="prioridad" class="rounded-md border-gray-300"><option value="">Toda prioridad</option>@foreach(['baja'=>'Baja','media'=>'Media','alta'=>'Alta'] as $key=>$label)<option value="{{ $key }}" @selected(($filtros['prioridad']??'')===$key)>{{ $label }}</option>@endforeach</select>
            @if(Auth::user()->rol==='administrador')<select name="empleado_id" class="rounded-md border-gray-300"><option value="">Todos los empleados</option>@foreach($empleados as $empleado)<option value="{{ $empleado->id }}" @selected(($filtros['empleado_id']??'')==$empleado->id)>{{ $empleado->user->name }}</option>@endforeach</select>@endif
            <input type="date" name="desde" value="{{ $filtros['desde']??'' }}" aria-label="Desde" class="rounded-md border-gray-300"><input type="date" name="hasta" value="{{ $filtros['hasta']??'' }}" aria-label="Hasta" class="rounded-md border-gray-300">
            <button class="px-4 py-2 bg-gray-800 text-white rounded-md">Filtrar</button>
        </form>
        <div id="tabla-solicitudes">@include('solicitudes._tabla')</div>
    </div></div>
</x-app-layout>
