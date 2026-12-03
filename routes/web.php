<?php

use App\Http\Controllers\ActaController;
use App\Http\Controllers\AsignacionController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvanceController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocenteController;
use App\Http\Controllers\EstudianteController;
use App\Http\Controllers\EvaluacionController;
use App\Http\Controllers\HorarioController;
use App\Http\Controllers\IntegracionController;
use App\Http\Controllers\MatriculadoController;
use App\Http\Controllers\MisCursosController;
use App\Http\Controllers\NotaController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PeriodoController;
use App\Http\Controllers\ProgramaController;
use App\Http\Controllers\RecuperacionController;
use App\Http\Controllers\RegistroController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\SilaboController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::view('/privacidad', 'privacidad')->name('privacidad'); // Ley 29733

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');

    // Recuperación de contraseña (también sirve para que el docente cree la suya)
    Route::get('/password/reset', [PasswordController::class, 'solicitar'])->name('password.request');
    Route::post('/password/email', [PasswordController::class, 'enviarEnlace'])->middleware('throttle:recuperar')->name('password.email');
    Route::get('/password/reset/{token}', [PasswordController::class, 'formulario'])->name('password.reset');
    Route::post('/password/reset', [PasswordController::class, 'restablecer'])->middleware('throttle:20,1')->name('password.update');
});

Route::middleware(['auth', 'activo'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/perfil', [PasswordController::class, 'perfil'])->name('perfil');
    Route::put('/perfil/password', [PasswordController::class, 'cambiar'])->middleware('throttle:5,1')->name('perfil.password');

    // RF-A09: cursos del docente (RA-05: cada acción revisa la AsignacionPolicy)
    Route::get('/mis-cursos', [MisCursosController::class, 'index'])->middleware('role:docente')->name('mis-cursos.index');
    Route::get('/mis-cursos/{asignacion}', [MisCursosController::class, 'show'])->name('mis-cursos.show');
    Route::get('/mis-cursos/{asignacion}/evaluaciones', [EvaluacionController::class, 'index'])->name('evaluaciones.index');
    Route::post('/mis-cursos/{asignacion}/evaluaciones', [EvaluacionController::class, 'store'])->name('evaluaciones.store');
    Route::post('/mis-cursos/{asignacion}/evaluaciones/plantilla', [EvaluacionController::class, 'plantilla'])->name('evaluaciones.plantilla');
    Route::get('/mis-cursos/{asignacion}/notas', [NotaController::class, 'edit'])->name('notas.edit');
    Route::put('/mis-cursos/{asignacion}/notas', [NotaController::class, 'update'])->middleware('throttle:30,1')->name('notas.update');
    Route::get('/mis-cursos/{asignacion}/asistencia', [AsistenciaController::class, 'index'])->name('asistencia.index');
    Route::get('/mis-cursos/{asignacion}/asistencia/nueva', [AsistenciaController::class, 'create'])->name('asistencia.create');
    Route::post('/mis-cursos/{asignacion}/asistencia', [AsistenciaController::class, 'store'])->name('asistencia.store');
    Route::get('/sesiones/{sesion}/edit', [AsistenciaController::class, 'edit'])->name('asistencia.edit');
    Route::put('/sesiones/{sesion}', [AsistenciaController::class, 'update'])->name('asistencia.update');
    Route::delete('/sesiones/{sesion}', [AsistenciaController::class, 'destroy'])->name('asistencia.destroy');
    Route::get('/mis-cursos/{asignacion}/actas', [ActaController::class, 'curso'])->name('actas.curso');
    Route::post('/mis-cursos/{asignacion}/cerrar', [ActaController::class, 'cerrar'])->middleware('throttle:10,1')->name('actas.cerrar');
    Route::put('/mis-cursos/{asignacion}/recuperacion', [RecuperacionController::class, 'guardar'])->name('recuperacion.guardar');
    Route::post('/mis-cursos/{asignacion}/recuperacion/cerrar', [RecuperacionController::class, 'cerrar'])->middleware('throttle:10,1')->name('recuperacion.cerrar');
    Route::get('/actas/{acta}/pdf', [ActaController::class, 'pdf'])->middleware('throttle:30,1')->name('actas.pdf');
    Route::get('/mis-cursos/{asignacion}/registro.pdf', [RegistroController::class, 'pdf'])->middleware('throttle:20,1')->name('registro.pdf');
    Route::put('/evaluaciones/{evaluacion}', [EvaluacionController::class, 'update'])->name('evaluaciones.update');
    Route::delete('/evaluaciones/{evaluacion}', [EvaluacionController::class, 'destroy'])->name('evaluaciones.destroy');

    // RF-A07: sílabos (cada rol ve lo suyo; el docente solo sus cursos)
    Route::get('/silabos', [SilaboController::class, 'index'])->name('silabos.index');
    Route::get('/silabos/{silabo}/pdf', [SilaboController::class, 'ver'])->name('silabos.ver');
    Route::post('/asignaciones/{asignacion}/silabo', [SilaboController::class, 'store'])->middleware(['role:docente', 'throttle:10,1'])->name('silabos.store');

    // Unidad Académica: Administrador y Jefe de Unidad Académica
    Route::middleware('role:admin,jefe_academico')->group(function () {
        Route::resource('docentes', DocenteController::class)->except(['show', 'destroy']);
        Route::patch('/docentes/{docente}/estado', [DocenteController::class, 'estado'])->name('docentes.estado');
        Route::post('/docentes/{docente}/enlace', [DocenteController::class, 'enlace'])->middleware('throttle:10,1')->name('docentes.enlace');

        Route::get('/avance', AvanceController::class)->name('avance');
        // RF-A17: reportes (pantalla, PDF y CSV)
        Route::prefix('reportes')->name('reportes.')->middleware('throttle:30,1')->group(function () {
            Route::get('/', [ReporteController::class, 'index'])->name('index');
            Route::get('/notas', [ReporteController::class, 'notas'])->name('notas');
            Route::get('/carga-docente', [ReporteController::class, 'carga'])->name('carga');
            Route::get('/asistencia', [ReporteController::class, 'asistencia'])->name('asistencia');
        });
        // RF-A05: asignación de cursos a docentes
        Route::resource('asignaciones', AsignacionController::class)->except('show')->parameters(['asignaciones' => 'asignacion']);
        // RF-A06: horarios (cruces de docente y aula, RA-07)
        Route::get('/horarios', [HorarioController::class, 'index'])->name('horarios.index');
        Route::get('/asignaciones/{asignacion}/horario', [HorarioController::class, 'edit'])->name('horarios.edit');
        Route::post('/asignaciones/{asignacion}/horario', [HorarioController::class, 'store'])->name('horarios.store');
        Route::delete('/horarios/{horario}', [HorarioController::class, 'destroy'])->name('horarios.destroy');
        // RA-06: revisión y envío de actas
        Route::get('/actas', [ActaController::class, 'index'])->name('actas.index');
        Route::patch('/actas/{acta}/aprobar', [ActaController::class, 'aprobar'])->middleware('throttle:30,1')->name('actas.aprobar');
        Route::patch('/actas/{acta}/observar', [ActaController::class, 'observar'])->name('actas.observar');
        Route::get('/asignaciones/{asignacion}/rectificar', [ActaController::class, 'rectificar'])->name('actas.rectificar');
        Route::post('/asignaciones/{asignacion}/rectificar', [ActaController::class, 'guardarRectificacion'])->middleware('throttle:10,1')->name('actas.rectificar.guardar');
        Route::post('/actas/{acta}/enviar', [ActaController::class, 'enviar'])->middleware('throttle:10,1')->name('actas.enviar');
        Route::patch('/silabos/{silabo}/aprobar', [SilaboController::class, 'aprobar'])->name('silabos.aprobar');
        Route::patch('/silabos/{silabo}/observar', [SilaboController::class, 'observar'])->name('silabos.observar');

        Route::get('/integracion', [IntegracionController::class, 'index'])->name('integracion.index');
        // Datos académicos: lo importado de Matrícula es de solo lectura; lo local se edita (sin conexión).
        Route::resource('periodos', PeriodoController::class)->except('show');
        Route::resource('programas', ProgramaController::class)->except('show');
        Route::resource('cursos', CursoController::class)->except('show');
        Route::resource('estudiantes', EstudianteController::class);
        Route::resource('matriculados', MatriculadoController::class)->only(['index', 'create', 'store', 'destroy']);

        Route::post('/integracion/sincronizar', [IntegracionController::class, 'sincronizar'])->middleware('throttle:3,1')->name('integracion.sincronizar');
    });

    // Administración
    Route::middleware('role:admin')->group(function () {
        Route::resource('usuarios', UserController::class)->except(['show'])->parameters(['usuarios' => 'usuario']);
        Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
    });
});
