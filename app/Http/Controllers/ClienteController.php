<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClienteRequest;
use App\Models\Cliente;
use App\Support\Normalizador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $estado = $request->query('estado');
        $esNumerico = $q !== '' && preg_match('/^[\d\s\-\+\(\)]+$/', $q) === 1;
        $digitos = Normalizador::digitos($q);

        $clientes = Cliente::query()
            ->when($q !== '', function ($query) use ($q, $esNumerico, $digitos) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                $query->where(function ($w) use ($like, $esNumerico, $digitos) {
                    $w->where('nombre', 'like', $like);

                    if ($esNumerico && $digitos !== '') {
                        $w->orWhere('identificacion', 'like', "%{$digitos}%")
                          ->orWhere('telefono', 'like', "%{$digitos}%");
                    }
                });
            })
            ->when(in_array($estado, ['1', '0'], true), fn ($query) => $query->where('activo', $estado === '1'))
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        // La búsqueda dinámica pide solo el fragmento de la tabla
        if ($request->ajax()) {
            return view('clientes._tabla', compact('clientes'));
        }

        return view('clientes.index', compact('clientes'));
    }

    public function create(): View
    {
        return view('clientes.create', ['cliente' => new Cliente()]);
    }

    public function store(ClienteRequest $request): RedirectResponse
    {
        Cliente::create($request->validated());

        return redirect()->route('clientes.index')->with('status', 'Cliente registrado correctamente.');
    }

    public function edit(Cliente $cliente): View
    {
        return view('clientes.edit', compact('cliente'));
    }

    public function update(ClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $cliente->update($request->validated());

        return redirect()->route('clientes.index')->with('status', 'Cliente actualizado correctamente.');
    }

    public function cambiarEstado(Cliente $cliente): RedirectResponse
    {
        DB::transaction(function () use ($cliente) {
            $cliente->update(['activo' => ! $cliente->activo]);

            // Si el cliente tiene cuenta, se bloquea o reactiva también su acceso
            $cliente->user()->update(['activo' => $cliente->activo]);
        });

        $accion = $cliente->activo ? 'reactivado' : 'desactivado';

        return back()->with('status', "Cliente {$accion} correctamente.");
    }
}