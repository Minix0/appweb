<?php

namespace Tests\Feature;

use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicioTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol, bool $activo = true): User
    {
        return User::factory()->create(['rol' => $rol, 'activo' => $activo]);
    }

    public function test_invitado_es_enviado_al_login(): void
    {
        $this->get('/servicios')->assertRedirect('/login');
    }

    public function test_empleado_y_cliente_reciben_403(): void
    {
        foreach (['empleado', 'cliente'] as $rol) {
            $this->actingAs($this->usuario($rol))->get('/servicios')->assertForbidden();
            $this->actingAs($this->usuario($rol))->post('/servicios', ['nombre' => 'X', 'precio' => 1])->assertForbidden();
        }
        $this->assertDatabaseCount('servicios', 0);
    }

    public function test_administrador_ve_el_catalogo_y_busca(): void
    {
        Servicio::create(['nombre' => 'Soporte técnico', 'precio' => 1500, 'activo' => true]);
        Servicio::create(['nombre' => 'Desarrollo web', 'precio' => 35000, 'activo' => true]);

        $admin = $this->usuario('administrador');

        $this->actingAs($admin)->get('/servicios')->assertOk()->assertSee('Soporte técnico')->assertSee('RD$ 35,000.00');
        $this->actingAs($admin)->get('/servicios?q=web')->assertOk()->assertSee('Desarrollo web')->assertDontSee('Soporte técnico');
    }

    public function test_busqueda_ajax_devuelve_solo_el_fragmento(): void
    {
        Servicio::create(['nombre' => 'Soporte técnico', 'precio' => 1500, 'activo' => true]);

        $respuesta = $this->actingAs($this->usuario('administrador'))
            ->get('/servicios?q=soporte', ['X-Requested-With' => 'XMLHttpRequest']);

        $respuesta->assertOk()->assertSee('Soporte técnico')->assertDontSee('<html', false);
    }

    public function test_administrador_crea_un_servicio_y_el_precio_acepta_separador_de_miles(): void
    {
        $this->actingAs($this->usuario('administrador'))
            ->post('/servicios', ['nombre' => '  Cámaras  ', 'descripcion' => 'CCTV', 'precio' => '12,500.50'])
            ->assertRedirect('/servicios');

        $this->assertDatabaseHas('servicios', ['nombre' => 'Cámaras', 'precio' => 12500.50, 'activo' => true]);
    }

    public function test_validaciones_del_servidor(): void
    {
        Servicio::create(['nombre' => 'Redes', 'precio' => 100, 'activo' => true]);
        $admin = $this->usuario('administrador');

        $this->actingAs($admin)->post('/servicios', ['nombre' => '', 'precio' => ''])
            ->assertSessionHasErrors(['nombre', 'precio']);
        $this->actingAs($admin)->post('/servicios', ['nombre' => 'Redes', 'precio' => 5])
            ->assertSessionHasErrors('nombre');
        $this->actingAs($admin)->post('/servicios', ['nombre' => 'Nuevo', 'precio' => -5])
            ->assertSessionHasErrors('precio');
        $this->actingAs($admin)->post('/servicios', ['nombre' => 'Nuevo', 'precio' => '10.999'])
            ->assertSessionHasErrors('precio');
        $this->actingAs($admin)->post('/servicios', ['nombre' => 'Nuevo', 'precio' => 'abc'])
            ->assertSessionHasErrors('precio');

        $this->assertDatabaseCount('servicios', 1);
    }

    public function test_actualizar_permite_conservar_el_mismo_nombre(): void
    {
        $servicio = Servicio::create(['nombre' => 'Redes', 'precio' => 100, 'activo' => true]);

        $this->actingAs($this->usuario('administrador'))
            ->put("/servicios/{$servicio->id}", ['nombre' => 'Redes', 'precio' => 250])
            ->assertRedirect('/servicios');

        $this->assertEquals(250, $servicio->fresh()->precio);
    }

    public function test_desactivar_y_reactivar(): void
    {
        $servicio = Servicio::create(['nombre' => 'Redes', 'precio' => 100, 'activo' => true]);
        $admin = $this->usuario('administrador');

        $this->actingAs($admin)->patch("/servicios/{$servicio->id}/estado")->assertSessionHas('status');
        $this->assertFalse($servicio->fresh()->activo);

        $this->actingAs($admin)->patch("/servicios/{$servicio->id}/estado");
        $this->assertTrue($servicio->fresh()->activo);
    }

    public function test_no_existe_ruta_para_eliminar(): void
    {
        $servicio = Servicio::create(['nombre' => 'Redes', 'precio' => 100, 'activo' => true]);

        $this->actingAs($this->usuario('administrador'))->delete("/servicios/{$servicio->id}")->assertStatus(405);
        $this->assertDatabaseHas('servicios', ['id' => $servicio->id]);
    }
}
