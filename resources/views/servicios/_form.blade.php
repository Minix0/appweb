@csrf

<div>
    <x-input-label for="nombre" value="Nombre del servicio" />
    <x-text-input id="nombre" name="nombre" type="text" class="mt-1 block w-full" :value="old('nombre', $servicio->nombre)"
                  data-regla="requerido|min:3|max:120" required />
    <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="descripcion" value="Descripción (opcional)" />
    <textarea id="descripcion" name="descripcion" rows="3" data-regla="max:1000"
              class="campo">{{ old('descripcion', $servicio->descripcion) }}</textarea>
    <x-input-error :messages="$errors->get('descripcion')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="precio" value="Precio (RD$)" />
    <x-text-input id="precio" name="precio" type="text" inputmode="decimal" class="mt-1 block w-full" placeholder="1500.00"
                  :value="old('precio', $servicio->exists ? number_format((float) $servicio->precio, 2, '.', '') : '')"
                  data-regla="requerido|precio" required />
    <x-input-error :messages="$errors->get('precio')" class="mt-2" />
</div>

<div class="mt-6 flex items-center gap-3">
    <x-primary-button>Guardar</x-primary-button>
    <a href="{{ route('servicios.index') }}" class="text-gray-600 hover:underline">Cancelar</a>
</div>
