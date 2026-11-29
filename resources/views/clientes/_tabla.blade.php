<div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50 text-left text-gray-600">
            <tr>
                <th class="px-4 py-3">Nombre</th>
                <th class="px-4 py-3">Identificación</th>
                <th class="px-4 py-3">Teléfono</th>
                <th class="px-4 py-3">Correo</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3 text-right">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @forelse ($clientes as $cliente)
                <tr>
                    <td class="px-4 py-3">{{ $cliente->nombre }}</td>
                    <td class="px-4 py-3">{{ $cliente->identificacion_formateada }}</td>
                    <td class="px-4 py-3">{{ $cliente->telefono_formateado }}</td>
                    <td class="px-4 py-3">{{ $cliente->correo ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 rounded-full text-xs {{ $cliente->activo ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                            {{ $cliente->activo ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right space-x-3">
                        <a href="{{ route('clientes.edit', $cliente) }}" class="text-indigo-600 hover:underline">Editar</a>

                        @if (auth()->user()->rol === 'administrador')
                            <form method="POST" action="{{ route('clientes.estado', $cliente) }}" class="inline"
                                  data-confirmar="{{ $cliente->activo ? '¿Desactivar' : '¿Reactivar' }} a {{ $cliente->nombre }}?">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="{{ $cliente->activo ? 'text-red-600' : 'text-green-700' }} hover:underline">
                                    {{ $cliente->activo ? 'Desactivar' : 'Reactivar' }}
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron clientes.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $clientes->links() }}
</div>