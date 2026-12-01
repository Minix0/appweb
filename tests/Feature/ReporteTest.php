<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Servicio;
use App\Models\Solicitud;
use App\Models\User;
use App\Support\Estadisticas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReporteTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        return User::factory()->create(['rol' => $rol, 'activo' => true]);
    }

    /** Escenario: 2 servicios, 2 empleados y 5 solicitudes con fechas distintas. */
    private function escenario(): void
    {
        $c1 = Cliente::create(['nombre' => 'Ana', 'identificacion' => '00112345678', 'telefono' => '8095551001', 'activo' => true]);
        Cliente::create(['nombre' => 'Beto', 'identificacion' => '00198765432', 'telefono' => '8295551002', 'activo' => false]);

        $web = Servicio::create(['nombre' => 'Desarrollo web', 'precio' => 100, 'activo' => true]);
        $red = Servicio::create(['nombre' => 'Redes', 'precio' => 50, 'activo' => true]);

        $e1 = Empleado::create(['user_id' => $this->usuario('empleado')->id, 'especialidad' => 'Web', 'estado' => 'ocupado']);
        $e2 = Empleado::create(['user_id' => $this->usuario('empleado')->id, 'especialidad' => 'Redes', 'estado' => 'disponible']);

        $nueva = fn ($servicio, $empleado, $estado, $fecha) => Solicitud::create([
            'cliente_id' => $c1->id, 'servicio_id' => $servicio->id, 'empleado_id' => $empleado?->id,
            'descripcion' => 'x', 'fecha' => $fecha, 'estado' => $estado, 'prioridad' => 'media',
        ]);

        $nueva($web, $e1, 'finalizada', '2026-01-10');
        $nueva($web, $e1, 'finalizada', '2026-01-20');
        $nueva($web, $e1, 'en_proceso', '2026-02-05');
        $nueva($red, $e2, 'pendiente', '2026-02-10');
        $nueva($red, null, 'pendiente', '2026-03-01');
    }

    public function test_solo_el_administrador_accede(): void
    {
        $this->get('/reportes')->assertRedirect('/login');
        $this->actingAs($this->usuario('empleado'))->get('/reportes')->assertForbidden();
        $this->actingAs($this->usuario('cliente'))->get('/reportes')->assertForbidden();
        $this->actingAs($this->usuario('empleado'))->get('/reportes/exportar')->assertForbidden();
        $this->actingAs($this->usuario('administrador'))->get('/reportes')->assertOk();
    }

    public function test_calcula_los_indicadores(): void
    {
        $this->escenario();
        $r = Estadisticas::reporte();

        $this->assertSame(['total' => 2, 'activos' => 1], $r['clientes']);
        $this->assertSame(5, $r['solicitudes']['total']);
        $this->assertSame(2, $r['solicitudes']['pendientes']);
        $this->assertSame(2, $r['solicitudes']['finalizadas']);
        $this->assertSame(40.0, $r['solicitudes']['tasa_finalizacion']);
        $this->assertSame(['pendiente' => 2, 'en_proceso' => 1, 'en_espera' => 0, 'finalizada' => 2], $r['por_estado']);
        $this->assertSame([['nombre' => 'Desarrollo web', 'total' => 3], ['nombre' => 'Redes', 'total' => 2]], $r['servicios_top']);

        $primero = $r['empleados'][0];
        $this->assertSame(3, $primero['asignadas']);
        $this->assertSame(2, $primero['finalizadas']);
        $this->assertSame(1, $primero['activas']);
        $this->assertSame(66.7, $primero['tasa']);
    }

    public function test_el_rango_de_fechas_filtra_las_solicitudes(): void
    {
        $this->escenario();
        $r = Estadisticas::reporte('2026-02-01', '2026-02-28');

        $this->assertSame(2, $r['solicitudes']['total']);
        $this->assertSame(0, $r['solicitudes']['finalizadas']);
        $this->assertSame(2, $r['clientes']['total'], 'los clientes no dependen del rango');
        $this->assertSame(0, $r['empleados'][1]['finalizadas'] ?? 0);
    }

    public function test_sin_datos_no_falla_ni_divide_entre_cero(): void
    {
        $r = Estadisticas::reporte();
        $this->assertSame(0, $r['solicitudes']['total']);
        $this->assertSame(0.0, $r['solicitudes']['tasa_finalizacion']);

        $this->actingAs($this->usuario('administrador'))->get('/reportes')
            ->assertOk()->assertSee('No hay solicitudes en el período seleccionado.');
    }

    public function test_la_pagina_muestra_cifras_y_tablas_alternativas(): void
    {
        $this->escenario();

        $this->actingAs($this->usuario('administrador'))->get('/reportes')
            ->assertOk()
            ->assertSee('Servicios más solicitados')
            ->assertSee('Desarrollo web')
            ->assertSee('66.7%')
            ->assertSee('id="datos-reportes"', false);
    }

    public function test_fechas_invalidas_se_ignoran_y_las_invertidas_se_corrigen(): void
    {
        $this->escenario();
        $admin = $this->usuario('administrador');

        $this->actingAs($admin)->get('/reportes?desde=no-es-fecha&hasta=%27%3B--')->assertOk();
        $this->actingAs($admin)->get('/reportes?desde=2026-02-28&hasta=2026-02-01')->assertOk()->assertViewHas('desde', '2026-02-01');
    }

    public function test_exporta_csv_con_bom_y_datos(): void
    {
        $this->escenario();

        $respuesta = $this->actingAs($this->usuario('administrador'))->get('/reportes/exportar');

        $respuesta->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename="reporte-appweb-', $respuesta->headers->get('Content-Disposition'));
        $cuerpo = $respuesta->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $cuerpo);
        $this->assertStringContainsString('"Total de solicitudes",5', $cuerpo);
        $this->assertStringContainsString('"Desarrollo web",3', $cuerpo);
    }

    public function test_el_csv_neutraliza_formulas_en_nombres(): void
    {
        $this->escenario();
        Servicio::create(['nombre' => '=CMD()', 'precio' => 1, 'activo' => true])
            ->solicitudes()->create(['cliente_id' => Cliente::first()->id, 'descripcion' => 'x', 'fecha' => '2026-01-01', 'estado' => 'pendiente', 'prioridad' => 'baja']);

        $cuerpo = $this->actingAs($this->usuario('administrador'))->get('/reportes/exportar')->getContent();

        $this->assertStringContainsString("'=CMD()", $cuerpo);
        $this->assertStringNotContainsString("\n=CMD()", $cuerpo);
    }

    public function test_dashboard_segun_el_rol(): void
    {
        $this->escenario();

        $this->actingAs($this->usuario('administrador'))->get('/dashboard')
            ->assertOk()->assertSee('Total de solicitudes')->assertSee('Clientes activos');

        $this->actingAs($this->usuario('cliente'))->get('/dashboard')
            ->assertOk()->assertSee('Tu cuenta de cliente')->assertDontSee('Total de solicitudes');

        $emp = Empleado::first();
        $this->actingAs($emp->user)->get('/dashboard')
            ->assertOk()->assertSee('Solicitudes asignadas');
    }
}
