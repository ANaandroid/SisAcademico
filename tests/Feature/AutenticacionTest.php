<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_valido_e_invalido(): void
    {
        $user = User::factory()->create(['password' => 'Secreto_123']);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'Secreto_123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_usuario_desactivado_no_ingresa_y_pierde_la_sesion(): void
    {
        $user = User::factory()->create(['password' => 'Secreto_123', 'estado' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'Secreto_123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
    }

    public function test_bloqueo_tras_cinco_intentos_fallidos(): void
    {
        $user = User::factory()->create(['password' => 'Secreto_123']);
        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => $user->email, 'password' => 'mala'.$i]);
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'Secreto_123'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Demasiados intentos fallidos', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_logout_cierra_la_sesion(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_cada_rol_solo_accede_a_sus_rutas(): void
    {
        $docente = $this->docente()->user;
        $this->actingAs($docente)->get('/docentes')->assertForbidden();
        $this->actingAs($docente)->get('/usuarios')->assertForbidden();

        $jefe = $this->usuario(Rol::JEFE_ACADEMICO);
        $this->actingAs($jefe)->get('/docentes')->assertOk();
        $this->actingAs($jefe)->get('/usuarios')->assertForbidden();
        $this->actingAs($jefe)->get('/auditoria')->assertForbidden();

        $admin = $this->usuario(Rol::ADMIN);
        $this->actingAs($admin)->get('/usuarios')->assertOk();
        $this->actingAs($admin)->get('/auditoria')->assertOk();
    }

    public function test_el_menu_del_docente_no_muestra_la_gestion(): void
    {
        $this->actingAs($this->docente()->user)->get('/dashboard')->assertOk()
            ->assertDontSee('Usuarios y roles')->assertDontSee(route('docentes.index'));
    }

    public function test_el_menu_del_administrador_muestra_todo(): void
    {
        $this->actingAs($this->usuario(Rol::ADMIN))->get('/dashboard')->assertOk()
            ->assertSee('Docentes activos')->assertSee('Usuarios y roles')->assertSee('<html lang="es"', false);
    }

    public function test_login_con_identidad_del_sistema_academico(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Sistema Académico')
            ->assertSee('img/logo-iestp.png')
            ->assertSee('data-ver-contrasena', false)
            ->assertSee(route('password.request'))
            ->assertDontSee('Matricúlate');
    }

    public function test_cabeceras_de_seguridad_y_privacidad(): void
    {
        $this->get('/login')->assertHeader('X-Frame-Options')->assertHeader('Content-Security-Policy');
        $this->get('/privacidad')->assertOk()->assertSee('Ley N.° 29733')->assertSee('No se reciben su correo ni su teléfono');
    }
}
