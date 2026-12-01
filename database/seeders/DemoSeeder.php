<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Historial;
use App\Models\Servicio;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración para probar los módulos y mostrar los reportes.
 *   php artisan db:seed --class=DemoSeeder
 * Es idempotente: puedes ejecutarlo varias veces. No se llama desde DatabaseSeeder a propósito.
 * Todas las cuentas demo usan la contraseña "Demo2026!" (solo para uso local).
 */
class DemoSeeder extends Seeder
{
    private const FLUJO = [
        'pendiente' => [],
        'en_proceso' => ['en_proceso'],
        'en_espera' => ['en_espera'],
        'finalizada' => ['en_proceso', 'finalizada'],
    ];

    public function run(): void
    {
        $admin = User::where('rol', 'administrador')->first();

        $servicios = collect([
            ['Soporte técnico', 'Diagnóstico y reparación de equipos', 1500],
            ['Instalación de redes', 'Cableado estructurado y configuración de WiFi', 8500],
            ['Mantenimiento preventivo', 'Limpieza y revisión de computadoras', 2200],
            ['Desarrollo web', 'Sitios y aplicaciones a la medida', 35000],
            ['Respaldo de datos', 'Copias de seguridad y recuperación', 3000],
            ['Cámaras de seguridad', 'Instalación y configuración de CCTV', 12000],
        ])->map(fn ($s) => Servicio::firstOrCreate(['nombre' => $s[0]], ['descripcion' => $s[1], 'precio' => $s[2], 'activo' => true]));

        $empleados = collect([
            ['Luis Martínez', 'luis.martinez@appweb.test', 'Redes'],
            ['Carla Peña', 'carla.pena@appweb.test', 'Soporte técnico'],
            ['Rafael Núñez', 'rafael.nunez@appweb.test', 'Desarrollo web'],
        ])->map(function ($e) {
            $user = User::firstOrNew(['email' => $e[1]]);
            $user->forceFill(['name' => $e[0], 'password' => 'Demo2026!', 'rol' => 'empleado', 'activo' => true, 'email_verified_at' => now()])->save();

            return Empleado::firstOrCreate(['user_id' => $user->id], ['especialidad' => $e[2], 'estado' => 'disponible']);
        });

        $clientes = collect([
            ['María Fernández', '00112345678', '8095551001'],
            ['Juan Pérez', '00198765432', '8295551002'],
            ['Ferretería El Progreso', '131234567', '8495551003'],
            ['Ana Rosario', '40212345678', '8095551004'],
            ['Colegio San Rafael', '101555123', '8295551005'],
            ['Pedro Santana', '00211223344', '8495551006'],
            ['Clínica Dental Sonrisa', '130987654', '8095551007'],
            ['Carmen Ureña', '00155667788', '8295551008'],
        ])->map(fn ($c) => Cliente::firstOrCreate(['identificacion' => $c[1]], ['nombre' => $c[0], 'telefono' => $c[2], 'activo' => true]));

        if (Solicitud::where('descripcion', 'like', '[demo]%')->exists()) {
            return; // ya sembrado
        }

        // (servicio, estado, prioridad, empleado, días atrás): reparto intencionalmente desigual
        $datos = [
            [0, 'finalizada', 'media', 1, 40], [0, 'finalizada', 'alta', 1, 33], [0, 'en_proceso', 'alta', 1, 5],
            [0, 'pendiente', 'baja', null, 1], [1, 'finalizada', 'media', 0, 38], [1, 'finalizada', 'alta', 0, 25],
            [1, 'en_proceso', 'media', 0, 6], [2, 'finalizada', 'baja', 1, 20], [2, 'en_espera', 'media', 1, 9],
            [3, 'en_proceso', 'alta', 2, 12], [3, 'finalizada', 'media', 2, 30], [4, 'pendiente', 'media', null, 2],
            [4, 'finalizada', 'baja', 2, 15], [5, 'en_espera', 'alta', 0, 8], [0, 'finalizada', 'baja', 1, 18],
            [2, 'pendiente', 'alta', null, 0],
        ];

        foreach ($datos as $i => [$s, $estado, $prioridad, $e, $dias]) {
            $fecha = now()->subDays($dias)->startOfDay();
            $solicitud = Solicitud::create([
                'cliente_id' => $clientes[$i % $clientes->count()]->id,
                'servicio_id' => $servicios[$s]->id,
                'empleado_id' => $e === null ? null : $empleados[$e]->id,
                'descripcion' => '[demo] '.$servicios[$s]->nombre.' solicitado por el cliente',
                'fecha' => $fecha,
                'estado' => $estado,
                'prioridad' => $prioridad,
            ]);

            $anterior = null;
            foreach (['pendiente', ...self::FLUJO[$estado]] as $paso) {
                Historial::create([
                    'solicitud_id' => $solicitud->id, 'usuario_id' => $admin?->id,
                    'estado_anterior' => $anterior, 'estado_nuevo' => $paso,
                ]);
                $anterior = $paso;
            }
        }

        // Disponibilidad coherente con el flujo del módulo de solicitudes
        foreach ($empleados as $empleado) {
            $activas = Solicitud::where('empleado_id', $empleado->id)->whereIn('estado', ['pendiente', 'en_proceso', 'en_espera'])->exists();
            $empleado->update(['estado' => $activas ? 'ocupado' : 'disponible']);
        }
    }
}
