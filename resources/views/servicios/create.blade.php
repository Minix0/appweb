<x-app-layout titulo="Nuevo servicio">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">Nuevo servicio</h1>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('servicios.store') }}" data-validar>
                    @include('servicios._form')
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
