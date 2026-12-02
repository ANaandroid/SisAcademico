<?php

namespace App\Http\Controllers;

use App\Http\Requests\CambiarPasswordRequest;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\SesionService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as ReglaPassword;
use Illuminate\View\View;

/** RF-26: cambio de contraseña (usuario autenticado) y recuperación por correo. */
class PasswordController extends Controller
{
    public function __construct(private AuditoriaService $auditoria, private SesionService $sesiones) {}

    // ---- Mi cuenta ----

    public function perfil(Request $request): View
    {
        return view('perfil', ['usuario' => $request->user()]);
    }

    public function cambiar(CambiarPasswordRequest $request): RedirectResponse
    {
        $usuario = $request->user();
        $usuario->forceFill(['password' => $request->input('password')])->save();
        $this->sesiones->cerrar($usuario, $request->session()->getId());
        $this->auditoria->registrar('cambiar_password', $usuario, null, $usuario);

        return back()->with('success', 'Su contraseña fue actualizada. Se cerró la sesión en sus otros dispositivos.');
    }

    // ---- ¿Olvidó su contraseña? ----

    public function solicitar(): View
    {
        return view('auth.passwords.email');
    }

    public function enviarEnlace(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $usuario = User::where('email', $request->input('email'))->where('estado', true)->first();
        if ($usuario) {
            Password::broker()->sendResetLink(['email' => $usuario->email]);
        }

        // Mismo mensaje exista o no la cuenta: no revela qué correos están registrados.
        return back()->with('status', 'Si el correo está registrado, le enviamos un enlace para restablecer su contraseña. Revise también la carpeta de spam.');
    }

    public function formulario(Request $request, string $token): View
    {
        if (! $request->session()->hasOldInput('email')) {
            $request->session()->flashInput(['email' => (string) $request->query('email')]);
        }

        return view('auth.passwords.reset', ['token' => $token]);
    }

    public function restablecer(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', ReglaPassword::defaults()],
        ], [], ['password' => 'nueva contraseña']);

        $estado = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $usuario, string $password) {
                $usuario->forceFill(['password' => $password])->save();
                $this->sesiones->cerrar($usuario); // quien tenía la cuenta abierta pierde el acceso
                event(new PasswordReset($usuario));
                $this->auditoria->registrar('restablecer_password', $usuario, null, $usuario);
            }
        );

        return $estado === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Su contraseña fue restablecida. Ya puede iniciar sesión.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'El enlace no es válido o ya venció. Solicite uno nuevo.']);
    }
}
