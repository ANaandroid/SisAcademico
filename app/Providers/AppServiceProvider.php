<?php

namespace App\Providers;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Límites por IP holgados (laboratorios detrás de una sola IP); el bloqueo fino es por cuenta (AuthController).
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('recuperar', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perHour(3)->by('recuperar:'.Str::lower((string) $request->input('email'))),
        ]);

        // Una sola política de contraseñas para altas, cambios y recuperación.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // En las pruebas automáticas falla cualquier consulta N+1 o atributo inexistente.
        Model::shouldBeStrict($this->app->runningUnitTests());

        // IDs numéricos en las URLs: /docentes/abc responde 404 y no 405.
        foreach (['docente', 'usuario', 'user', 'periodo', 'programa', 'curso', 'estudiante', 'matriculado', 'asignacion', 'horario', 'silabo', 'evaluacion', 'sesion', 'acta'] as $parametro) {
            Route::pattern($parametro, '[0-9]+');
        }

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Gates del menú lateral: cada rol ve solo sus opciones.
        Gate::define('menu-docente', fn (User $u) => $u->tieneRol(Rol::DOCENTE));
        Gate::define('menu-gestion', fn (User $u) => $u->tieneRol(Rol::JEFE_ACADEMICO, Rol::ADMIN));
        Gate::define('menu-admin', fn (User $u) => $u->tieneRol(Rol::ADMIN));

        config([
            'adminlte.title' => 'Académico IESTP-ESPINAR',
            'adminlte.logo' => '<b>IESTP</b> Académico',
            'adminlte.logo_img_alt' => 'IESTP-ESPINAR',
            // Identidad institucional compartida con el Sistema de Matrículas (public/css|js/iestp.*).
            'adminlte.logo_img' => 'img/logo-iestp.png',
            'adminlte.logo_img_class' => 'brand-image',
            'adminlte.auth_logo.enabled' => true,
            'adminlte.auth_logo.img.path' => 'img/logo-iestp.png',
            'adminlte.auth_logo.img.alt' => 'Escudo del IESTP Espinar',
            'adminlte.auth_logo.img.width' => 56,
            'adminlte.auth_logo.img.height' => 64,
            'adminlte.preloader.img.path' => 'img/logo-iestp.png',
            'adminlte.preloader.img.alt' => 'IESTP Espinar',
            'adminlte.use_ico_only' => true,
            'adminlte.classes_sidebar' => 'sidebar-iestp shadow',
            'adminlte.plugins.iestp' => [
                'active' => true,
                'files' => [
                    ['type' => 'css', 'asset' => true, 'location' => 'css/iestp.css?v=1.2'],
                    ['type' => 'js', 'asset' => true, 'location' => 'js/iestp.js?v=1.0'],
                ],
            ],
            'adminlte.dashboard_url' => 'dashboard',
            'adminlte.login_url' => 'login',
            'adminlte.logout_url' => 'logout',
            'adminlte.logout_method' => 'POST',
            'adminlte.register_url' => null,
            'adminlte.password_reset_url' => 'password/reset',
            'adminlte.assets.cdn_fallback' => false, // assets locales; la CSP bloquearía un CDN
            'adminlte.color_mode.default' => 'light',
            'adminlte.color_mode.remember' => true,
            // Las opciones de las fases siguientes (cursos, asignaciones, notas, actas) se agregan al construirlas.
            'adminlte.menu' => [
                ['type' => 'darkmode-widget', 'topnav_right' => true],
                ['text' => 'Inicio', 'route' => 'dashboard', 'icon' => 'bi bi-speedometer2'],

                ['header' => 'MIS CURSOS', 'can' => 'menu-docente'],
                ['text' => 'Mis cursos', 'route' => 'mis-cursos.index', 'icon' => 'bi bi-journal-bookmark', 'can' => 'menu-docente', 'active' => ['mis-cursos*']],
                ['text' => 'Mis sílabos', 'route' => 'silabos.index', 'icon' => 'bi bi-file-earmark-pdf', 'can' => 'menu-docente'],

                ['header' => 'UNIDAD ACADÉMICA', 'can' => 'menu-gestion'],
                ['text' => 'Avance del período', 'route' => 'avance', 'icon' => 'bi bi-graph-up-arrow', 'can' => 'menu-gestion'],
                ['text' => 'Asignación de cursos', 'route' => 'asignaciones.index', 'icon' => 'bi bi-diagram-3', 'can' => 'menu-gestion', 'active' => ['asignaciones*']],
                ['text' => 'Horarios', 'route' => 'horarios.index', 'icon' => 'bi bi-calendar-week', 'can' => 'menu-gestion'],
                ['text' => 'Sílabos', 'route' => 'silabos.index', 'icon' => 'bi bi-file-earmark-pdf', 'can' => 'menu-gestion'],
                ['text' => 'Actas', 'route' => 'actas.index', 'icon' => 'bi bi-file-earmark-check', 'can' => 'menu-gestion'],
                ['text' => 'Reportes', 'route' => 'reportes.index', 'icon' => 'bi bi-bar-chart-line', 'can' => 'menu-gestion', 'active' => ['reportes*']],
                ['text' => 'Docentes', 'route' => 'docentes.index', 'icon' => 'bi bi-person-video3', 'can' => 'menu-gestion'],
                ['text' => 'Sincronizar con Matrícula', 'route' => 'integracion.index', 'icon' => 'bi bi-arrow-repeat', 'can' => 'menu-gestion'],

                ['header' => 'DATOS ACADÉMICOS', 'can' => 'menu-gestion'],
                ['text' => 'Matriculados por curso', 'route' => 'matriculados.index', 'icon' => 'bi bi-people', 'can' => 'menu-gestion'],
                ['text' => 'Estudiantes', 'route' => 'estudiantes.index', 'icon' => 'bi bi-person-badge', 'can' => 'menu-gestion'],
                ['text' => 'Cursos', 'route' => 'cursos.index', 'icon' => 'bi bi-book', 'can' => 'menu-gestion'],
                ['text' => 'Programas de estudio', 'route' => 'programas.index', 'icon' => 'bi bi-mortarboard', 'can' => 'menu-gestion'],
                ['text' => 'Períodos lectivos', 'route' => 'periodos.index', 'icon' => 'bi bi-calendar3', 'can' => 'menu-gestion'],

                ['header' => 'ADMINISTRACIÓN', 'can' => 'menu-admin'],
                ['text' => 'Usuarios y roles', 'route' => 'usuarios.index', 'icon' => 'bi bi-person-gear', 'can' => 'menu-admin'],
                ['text' => 'Auditoría', 'route' => 'auditoria.index', 'icon' => 'bi bi-shield-check', 'can' => 'menu-admin'],

                ['header' => 'MI CUENTA'],
                ['text' => 'Cambiar contraseña', 'route' => 'perfil', 'icon' => 'bi bi-key'],
            ],
        ]);
    }
}
