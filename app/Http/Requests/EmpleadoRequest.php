<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmpleadoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $empleado = $this->route('empleado');
        $userId = $empleado?->user_id;
        $emailRule = Rule::unique('users', 'email');
        if ($userId) $emailRule->ignore($userId);

        return [
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', $emailRule],
            'especialidad' => ['required', 'string', 'max:120'],
            'estado' => ['required', Rule::in(['disponible', 'ocupado', 'inactivo'])],
            'password' => [$empleado ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
