@csrf

<div>
    <x-input-label for="nombre" value="Nombre" />
    <x-text-input id="nombre" name="nombre" type="text" class="mt-1 block w-full" :value="old('nombre', $cliente->nombre)" data-regla="requerido|min:3|max:255" required />
    <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="identificacion" value="Identificación (cédula o RNC)" />
    <x-text-input id="identificacion" name="identificacion" type="text" class="mt-1 block w-full" placeholder="001-1234567-8" data-regla="requerido|cedula"
                  :value="old('identificacion', $cliente->identificacion_formateada)" required />
    <x-input-error :messages="$errors->get('identificacion')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="telefono" value="Teléfono" />
    <x-text-input id="telefono" name="telefono" type="tel" class="mt-1 block w-full" placeholder="809-555-1234" data-regla="requerido|telefono"
                  :value="old('telefono', $cliente->telefono_formateado)" required />
    <x-input-error :messages="$errors->get('telefono')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="correo" value="Correo (opcional)" />
    <x-text-input id="correo" name="correo" type="email" class="mt-1 block w-full" :value="old('correo', $cliente->correo)" data-regla="email" />
    <x-input-error :messages="$errors->get('correo')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="direccion" value="Dirección (opcional)" />
    <x-text-input id="direccion" name="direccion" type="text" class="mt-1 block w-full" :value="old('direccion', $cliente->direccion)" />
    <x-input-error :messages="$errors->get('direccion')" class="mt-2" />
</div>

<div class="mt-6 flex items-center gap-3">
    <x-primary-button>Guardar</x-primary-button>
    <a href="{{ route('clientes.index') }}" class="text-gray-600 hover:underline">Cancelar</a>
</div>