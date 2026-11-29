<?php

namespace App\Http\Requests;

use App\Support\Normalizador;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El acceso ya está restringido por el middleware de rol en las rutas.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'identificacion' => Normalizador::digitos($this->input('identificacion')),
            'telefono' => Normalizador::telefono($this->input('telefono')),
        ]);
    }

    public function rules(): array
    {
        $cliente = $this->route('cliente');

        return [
            'nombre' => ['required', 'string', 'max:255'],
            'identificacion' => ['required', 'regex:/^(\d{11}|\d{9})$/', Rule::unique('clientes', 'identificacion')->ignore($cliente)],
            'telefono' => ['required', 'regex:/^(809|829|849)\d{7}$/'],
            'correo' => ['nullable', 'email', 'max:255', Rule::unique('clientes', 'correo')->ignore($cliente)],
            'direccion' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'identificacion.regex' => 'La identificación debe ser una cédula (11 dígitos) o un RNC (9 dígitos).',
            'identificacion.unique' => 'Ya existe un cliente con esa identificación.',
            'telefono.regex' => 'El teléfono debe ser dominicano: 809, 829 o 849 seguido de 7 dígitos.',
            'correo.unique' => 'Ya existe un cliente con ese correo.',
        ];
    }
}