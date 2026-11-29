<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\User;
use App\Support\Normalizador;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'identificacion' => Normalizador::digitos($request->input('identificacion')),
            'telefono' => Normalizador::telefono($request->input('telefono')),
        ]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class, 'unique:clientes,correo'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'identificacion' => ['required', 'regex:/^(\d{11}|\d{9})$/', 'unique:clientes,identificacion'],
            'telefono' => ['required', 'regex:/^(809|829|849)\d{7}$/'],
        ], [
            'identificacion.regex' => 'La identificación debe ser una cédula (11 dígitos) o un RNC (9 dígitos).',
            'identificacion.unique' => 'Ya existe un cliente con esa identificación.',
            'telefono.regex' => 'El teléfono debe ser dominicano: 809, 829 o 849 seguido de 7 dígitos.',
        ]);

        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            Cliente::create([
                'user_id' => $user->id,
                'nombre' => $request->name,
                'identificacion' => $request->identificacion,
                'telefono' => $request->telefono,
                'correo' => $request->email,
            ]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}