<?php

namespace Tests\Feature;

use App\Mail\Aviso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_usuario_cambia_su_contrasena(): void
    {
        $u = User::factory()->create(['password' => 'Antigua123']);

        $this->actingAs($u)->get('/perfil')->assertOk()->assertSee('Cambiar contraseña');
        $this->put('/perfil/password', ['password_actual' => 'equivocada', 'password' => 'Nueva2026x', 'password_confirmation' => 'Nueva2026x'])
            ->assertSessionHasErrors('password_actual');
        $this->put('/perfil/password', ['password_actual' => 'Antigua123', 'password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors('password');
        $this->put('/perfil/password', ['password_actual' => 'Antigua123', 'password' => 'Nueva2026x', 'password_confirmation' => 'Nueva2026x'])
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('Nueva2026x', $u->refresh()->password));
        $this->assertDatabaseHas('auditoria', ['accion' => 'cambiar_password', 'user_id' => $u->id]);
    }

    public function test_recuperacion_por_correo_de_punta_a_punta(): void
    {
        Mail::fake();
        $u = User::factory()->create(['email' => 'docente@gmail.com']);

        $this->post('/password/email', ['email' => 'docente@gmail.com'])->assertSessionHas('status');
        $enlace = null;
        Mail::assertSent(Aviso::class, function ($m) use (&$enlace) {
            $enlace = $m->url;

            return $m->hasTo('docente@gmail.com') && $m->asunto === 'Restablecer contraseña';
        });
        preg_match('#/password/reset/([^?]+)#', $enlace, $t);

        $this->get($enlace)->assertOk();
        $this->post('/password/reset', ['token' => $t[1], 'email' => 'docente@gmail.com', 'password' => 'Recuperada9', 'password_confirmation' => 'Recuperada9'])
            ->assertRedirect('/login');
        $this->assertTrue(Hash::check('Recuperada9', $u->refresh()->password));
    }

    public function test_no_revela_si_el_correo_existe(): void
    {
        Mail::fake();
        $this->post('/password/email', ['email' => 'nadie@gmail.com'])->assertSessionHas('status');
        Mail::assertNothingSent();
    }
}
