<x-app-layout titulo="Editar servicio">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Editar servicio</h1>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('servicios.update', $servicio) }}" data-validar>
                    @method('PUT')
                    @include('servicios._form')
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
