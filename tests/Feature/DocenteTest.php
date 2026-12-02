<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Mail\Aviso;
use App\Models\Docente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** RF-A02: registro de docentes. */
class DocenteTest extends TestCase
{
    use RefreshDatabase;

    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'dni' => '41234567', 'nombres' => ' Julio  César ', 'apellidos' => 'Mamani Quispe',
            'email' => 'JMamani@Gmail.com', 'telefono' => '987654321', 'condicion' => 'nombrado', 'especialidad' => 'Redes',
        ];
    }

    public function test_el_jefe_registra_un_docente_y_este_crea_su_contrasena(): void
    {
        Mail::fake();
        $jefe = $this->usuario(Rol::JEFE_ACADEMICO);

        $this->actingAs($jefe)->get('/docentes/create')->assertOk();
        $this->post('/docentes', $this->datos())->assertRedirect('/docentes')->assertSessionHas('success');

        $docente = Docente::with('user')->firstOrFail();
        $this->assertSame('Julio César', $docente->nombres);
        $this->assertSame('jmamani@gmail.com', $docente->user->email);
        $this->assertSame(Rol::DOCENTE, $docente->user->role);
        $this->assertDatabaseHas('auditoria', ['accion' => 'crear_docente', 'user_id' => $jefe->id]);

        $enlace = null;
        Mail::assertSent(Aviso::class, function ($m) use (&$enlace) {
            $enlace = $m->url;

            return $m->hasTo('jmamani@gmail.com') && $m->boton === 'Crear mi contraseña';
        });

        // El docente usa el enlace, crea su contraseña e ingresa.
        auth()->logout();
        preg_match('#/password/reset/([^?]+)#', $enlace, $t);
        $this->post('/password/reset', ['token' => $t[1], 'email' => 'jmamani@gmail.com', 'password' => 'Docente2026', 'password_confirmation' => 'Docente2026'])
            ->assertRedirect('/login');
        $this->post('/login', ['email' => 'jmamani@gmail.com', 'password' => 'Docente2026'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Mamani Quispe, Julio César');
    }

    public function test_validaciones_del_formulario(): void
    {
        $existente = $this->docente(['dni' => '41234567']);
        $this->actingAs($this->usuario(Rol::ADMIN))
            ->post('/docentes', $this->datos(['nombres' => 'J0hn', 'telefono' => '123', 'condicion' => 'otro', 'email' => $existente->user->email]))
            ->assertSessionHasErrors(['dni', 'nombres', 'telefono', 'condicion', 'email']);
        $this->assertSame(1, Docente::count());
    }

    public function test_editar_actualiza_tambien_la_cuenta(): void
    {
        $docente = $this->docente();
        $this->actingAs($this->usuario(Rol::ADMIN))
            ->put('/docentes/'.$docente->id, $this->datos(['dni' => $docente->dni, 'email' => 'nuevo@gmail.com']))
            ->assertRedirect('/docentes');

        $this->assertSame('nuevo@gmail.com', $docente->user->refresh()->email);
        $this->assertSame('Julio César Mamani Quispe', $docente->user->name);
        $this->assertDatabaseHas('auditoria', ['accion' => 'actualizar_docente']);
    }

    public function test_desactivar_impide_ingresar_y_buscar_filtra(): void
    {
        $activo = $this->docente(['apellidos' => 'Condori']);
        $inactivo = $this->docente(['apellidos' => 'Ccahuana']);
        $admin = $this->usuario(Rol::ADMIN);

        $this->actingAs($admin)->patch('/docentes/'.$inactivo->id.'/estado')->assertSessionHas('success');
        $this->assertFalse($inactivo->user->refresh()->estado);
        $this->actingAs($inactivo->user)->get('/dashboard')->assertRedirect('/login');

        $this->actingAs($admin)->get('/docentes?estado=activo')->assertSee('Condori')->assertDontSee('Ccahuana');
        $this->get('/docentes?buscar='.$inactivo->dni)->assertSee('Ccahuana')->assertDontSee('Condori');

        $this->patch('/docentes/'.$inactivo->id.'/estado');
        $this->assertTrue($inactivo->user->refresh()->estado);
        $this->assertSame(1, Docente::activos()->whereKey($activo->id)->count());
    }

    public function test_reenviar_el_enlace(): void
    {
        Mail::fake();
        $docente = $this->docente();
        $this->actingAs($this->usuario(Rol::JEFE_ACADEMICO))->post('/docentes/'.$docente->id.'/enlace')->assertSessionHas('success');
        Mail::assertSent(Aviso::class, fn ($m) => $m->hasTo($docente->user->email));
    }

    public function test_usuarios_no_crea_ni_cambia_cuentas_de_docente(): void
    {
        $admin = $this->usuario(Rol::ADMIN);
        $this->actingAs($admin)->post('/usuarios', ['name' => 'X', 'email' => 'x@gmail.com', 'role' => 'docente', 'password' => 'Clave1234', 'password_confirmation' => 'Clave1234', 'estado' => 1])
            ->assertSessionHasErrors('role');

        $docente = $this->docente();
        $this->put('/usuarios/'.$docente->user_id, ['name' => 'X', 'email' => $docente->user->email, 'role' => 'admin', 'estado' => 1])
            ->assertSessionHasErrors('role');
        $this->get('/usuarios')->assertSee(route('docentes.edit', $docente));
    }

    public function test_el_administrador_crea_un_jefe_academico(): void
    {
        $this->actingAs($this->usuario(Rol::ADMIN))
            ->post('/usuarios', ['name' => 'Rosa Huamán', 'email' => 'jefa@gmail.com', 'role' => 'jefe_academico', 'password' => 'Clave1234', 'password_confirmation' => 'Clave1234', 'estado' => 1])
            ->assertRedirect('/usuarios');
        $this->assertSame(Rol::JEFE_ACADEMICO, User::where('email', 'jefa@gmail.com')->value('role'));
    }

    public function test_comando_crea_el_primer_administrador(): void
    {
        $this->artisan('academico:admin', ['email' => 'Admin@Instituto.edu.pe'])->expectsOutputToContain('cámbiela al ingresar')->assertSuccessful();
        $admin = User::where('email', 'admin@instituto.edu.pe')->firstOrFail();
        $this->assertSame(Rol::ADMIN, $admin->role);
        $this->assertFalse(Hash::check('password', $admin->password));

        $docente = $this->docente();
        $this->artisan('academico:admin', ['email' => $docente->user->email])->assertFailed();
    }
}
