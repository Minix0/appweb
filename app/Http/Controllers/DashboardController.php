<?php

namespace App\Http\Controllers;

use App\Support\Estadisticas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'resumen' => Estadisticas::resumenInicio($user),
            'estados' => Estadisticas::ESTADOS,
        ]);
    }
}
