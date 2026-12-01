<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>AppWeb · Gestión de servicios</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900">
        <a href="#contenido" class="skip-link">Saltar al contenido</a>

        <header class="max-w-6xl mx-auto flex items-center justify-between px-4 py-5 sm:px-6">
            <a href="/" class="flex items-center gap-2" aria-label="AppWeb, inicio">
                <x-application-logo class="h-9 w-9 fill-current text-indigo-600" />
                <span class="text-lg font-semibold tracking-tight">AppWeb</span>
            </a>
            <nav aria-label="Cuenta" class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primario">Ir al inicio</a>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-medium text-gray-700 hover:text-gray-900">Iniciar sesión</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="btn btn-primario">Registrarse</a>
                    @endif
                @endauth
            </nav>
        </header>

        <main id="contenido" tabindex="-1" class="max-w-6xl mx-auto px-4 sm:px-6">
            <section class="py-14 sm:py-24 text-center">
                <h1 class="mx-auto max-w-3xl text-4xl font-bold tracking-tight sm:text-5xl">
                    Todos los servicios de tu empresa, en un solo lugar
                </h1>
                <p class="mx-auto mt-5 max-w-2xl text-lg text-gray-600">
                    Registra clientes, asigna el trabajo a tu equipo, sigue el estado de cada solicitud y consulta estadísticas, sin hojas de cálculo ni mensajes perdidos.
                </p>
                <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    @guest
                        <a href="{{ route('login') }}" class="btn btn-primario px-6 py-3">Iniciar sesión</a>
                    @endguest
                </div>
            </section>

            <section aria-labelledby="titulo-funciones" class="pb-20">
                <h2 id="titulo-funciones" class="sr-only">Qué puedes hacer</h2>
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['Clientes', 'Un registro único con búsqueda por nombre, identificación o teléfono.'],
                        ['Empleados', 'Especialidades, disponibilidad y las solicitudes de cada persona.'],
                        ['Solicitudes', 'Prioridad, responsable y estados con historial de cada cambio.'],
                        ['Reportes', 'Cifras y gráficos para saber cómo va el negocio.'],
                    ] as [$titulo, $texto])
                        <li class="tarjeta">
                            <h3 class="font-semibold text-gray-900">{{ $titulo }}</h3>
                            <p class="mt-2 text-sm text-gray-600">{{ $texto }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        </main>

        <footer class="border-t border-gray-200 py-6 text-center text-sm text-gray-500">
            Proyecto final de Programación Web · AppWeb
        </footer>
    </body>
</html>
