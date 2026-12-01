<div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
    <table class="tabla-datos">
        <caption class="sr-only">Lista de servicios</caption>
        <thead>
            <tr>
                <th scope="col">Servicio</th>
                <th scope="col">Descripción</th>
                <th scope="col" class="text-right">Precio</th>
                <th scope="col" class="text-right">Solicitudes</th>
                <th scope="col">Estado</th>
                <th scope="col" class="text-right">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($servicios as $servicio)
                <tr>
                    <td class="font-medium text-gray-900">{{ $servicio->nombre }}</td>
                    <td class="max-w-xs truncate text-gray-600" title="{{ $servicio->descripcion }}">{{ $servicio->descripcion ?: '—' }}</td>
                    <td class="text-right tabular-nums">{{ $servicio->precio_formateado }}</td>
                    <td class="text-right tabular-nums">{{ $servicio->solicitudes_count }}</td>
                    <td>
                        <span class="insignia {{ $servicio->activo ? 'insignia-activo' : 'insignia-inactivo' }}">
                            {{ $servicio->activo ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td class="text-right space-x-3 whitespace-nowrap">
                        <a href="{{ route('servicios.edit', $servicio) }}" class="text-indigo-600 hover:underline">Editar</a>
                        <form method="POST" action="{{ route('servicios.estado', $servicio) }}" class="inline"
                              data-confirmar="{{ $servicio->activo ? '¿Desactivar' : '¿Reactivar' }} el servicio «{{ $servicio->nombre }}»?{{ $servicio->activo ? ' Dejará de ofrecerse en solicitudes nuevas.' : '' }}"
                              data-confirmar-titulo="{{ $servicio->activo ? 'Desactivar servicio' : 'Reactivar servicio' }}"
                              data-confirmar-boton="{{ $servicio->activo ? 'Desactivar' : 'Reactivar' }}"
                              @if ($servicio->activo) data-confirmar-peligro @endif>
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="{{ $servicio->activo ? 'text-red-600' : 'text-green-700' }} hover:underline">
                                {{ $servicio->activo ? 'Desactivar' : 'Reactivar' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron servicios.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $servicios->links() }}
</div>
