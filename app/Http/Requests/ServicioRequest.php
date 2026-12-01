<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServicioRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El acceso ya está restringido por el middleware de rol en las rutas.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $precio = $this->input('precio');

        // Acepta "1,500.50": se quitan los separadores de miles y los espacios.
        if (is_string($precio)) {
            $this->merge(['precio' => str_replace([',', ' '], '', $precio)]);
        }

        $this->merge(['nombre' => trim((string) $this->input('nombre'))]);
    }

    public function rules(): array
    {
        $servicio = $this->route('servicio');

        return [
            'nombre' => ['required', 'string', 'max:120', Rule::unique('servicios', 'nombre')->ignore($servicio)],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'precio' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del servicio es obligatorio.',
            'nombre.unique' => 'Ya existe un servicio con ese nombre.',
            'precio.required' => 'El precio es obligatorio.',
            'precio.numeric' => 'El precio debe ser un número.',
            'precio.min' => 'El precio no puede ser negativo.',
            'precio.decimal' => 'El precio admite máximo 2 decimales.',
        ];
    }
}
