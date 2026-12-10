# Tareas — Sistema Académico integrado con el Sistema de Matrículas

> **Archivo para retomar el trabajo en otra sesión.** Al empezar: leer este archivo, marcar lo hecho y seguir con la primera tarea sin marcar.
> Plan completo aprobado el 2026-12-02 (copiado abajo, sección «Plan aprobado»).
> Ubicación: `sistema-academico/docs/TAREAS_SISTEMA_ACADEMICO.md` (en el repo privado `ANaandroid/SisAcademico`); en la carpeta raíz hay un enlace con el mismo nombre.
> Bitácora de despliegues: `plan-mejoras.md` §19 en adelante. Registro de auditoría: `REGISTRO_AUDITORIA.md`.

## Cómo retomar (próxima sesión)

1. Leer este archivo completo (estado, bitácora y decisiones).
2. Comprobar que todo sigue en verde: `cd sistema-academico && php artisan test` (78 pruebas) y `cd sistema-matriculas && php artisan test` (105 pruebas).
3. Fases 0–7 terminadas y desplegadas el 2026-12-05. Ver la última entrada de la bitácora para lo que quede por comprobar.
4. Pendientes del usuario: rotar claves y confirmar el borrado del cron antiguo; limpiar datos de la demo en vivo; renovar el token de la API antes del 2027-03-05 (`DESPLIEGUE.md` §10).
5. Datos demo locales del Académico: `php artisan migrate:fresh --seed` (contraseña `Academico2026`). Para probar la integración en local: Matrícula en `:8000` con un token de `php artisan integracion:token`, y en el Académico `MATRICULA_API_URL=http://127.0.0.1:8000/api/v1` y `MATRICULA_API_TOKEN=...` en el `.env` (el `.env` no se sube a git).

## Fase 7 — Endurecimiento antes del despliegue (decidido el 2026-12-03, terminada el 2026-12-05)

**Contexto.** El 2026-12-02 se preparó el doc de consulta https://claude.ai/artifact/S8V6MeGyDC5S2MEzKLEsmx. El 2026-12-03 el usuario trajo la revisión de un profesional:
- Arquitectura **aprobada**: dos Laravel separados, dos subdominios, dos bases, API HTTPS + Sanctum, Matrícula dueña de los datos. No hace falta un VPS ahora.
- Pero **NO desplegar** hasta corregir lo de abajo. Todos sus puntos se verificaron en el código y son ciertos.

**Estado:** el usuario confirmó los 9 cambios el 2026-12-05 y la **Fase 7 quedó terminada** ese mismo día. Paquetes listos; el despliegue lo decide el usuario. No subir la act. 8 ni el Académico antes de terminarlos: los cambios 1–3 tocan Matrícula y deben ir dentro de la act. 8.

Tareas, por orden de importancia:
- [x] **7.1 Orden de actas (grave).** ✅ 2026-12-05
  - Fallo: `sistema-matriculas/app/Services/NotaService.php` guarda siempre la última nota recibida. Una regular reintentada después de una rectificatoria (o de una recuperación) **pisa la corrección**.
  - Matrícula: precedencia regular < recuperación < rectificatoria por estudiante, curso y período. Rechazar (409) un acta de menor precedencia si ya hay una superior.
  - Académico: no permitir recuperar ni rectificar mientras haya un acta anterior del curso aprobada sin enviar, y enviar siempre en orden.
  - Pruebas: rectificatoria primero y regular después nunca sobrescribe.
- [x] **7.2 `previa()` por cliente.** ✅ 2026-12-05 `sistema-matriculas/app/Services/ActaService.php:86` busca solo por código: filtrar también por `cliente_api_id` (otro cliente → 409).
- [x] **7.3 Seguridad de la API.** ✅ 2026-12-05
  - Allowlist de IP: config `API_IPS_PERMITIDAS` con 127.0.0.1 y 94.72.119.223, sin confiar en X-Forwarded-For. Prueba: otra IP → 403.
  - **Token con caducidad** (p. ej. 90 días): `createToken(..., expiresAt)` y opción en `integracion:token`.
  - Procedimiento de rotación: crear uno nuevo → `.env` → `optimize` → probar → revocar el viejo.
- [x] **7.4 Respaldo diario del Académico.** ✅ 2026-12-05 (falta probarlo en MariaDB: va en la 7.8) Adaptar `RespaldoService` de Matrícula (PHP puro), copia por correo fuera del hosting y **prueba de restauración** en otra base (`migrate:status` + conteos).
- [x] **7.5 Reintentos con límite.** ✅ 2026-12-05 `reenviarPendientes()` hoy reintenta todo, cada 15 min, para siempre.
  - Máximo de intentos y espera creciente (backoff) según `intentos` y `updated_at`.
  - Bloqueo global y aviso (correo al jefe o admin) cuando un acta supera N intentos.
- [x] **7.6 Paginación.** ✅ 2026-12-05 `MatriculaApiClient.php:54` corta en la página 100 sin avisar: debe fallar con un mensaje. Además:
  - sincronizar el curso antes de cerrar el acta (padrón al día);
  - opción de sincronizar cada 6 h durante la matrícula.
- [x] **7.7 Cron seguros** ✅ 2026-12-05 — en `docs/DESPLIEGUE.md`, `ANALISIS_DESPLIEGUE.md` y `plan-mejoras.md` §20:
  - `&&` en lugar de `;` (con `;` el `.ok` se crea aunque falle);
  - `flock -n` (o `mkdir` como bloqueo) y `set -e`;
  - `migrate --pretend` antes de migrar.
  - **Desde la 7.6:** con cron directos, la sincronización es `30 5 * * *`; durante la matrícula, `30 */6 * * *` (o `SINCRONIZAR_CADA_HORAS=6` si se usa `schedule:run`).
  - **Desde la 7.4:** cron diario `respaldo:crear` (02:15) y, en el `.env`, `RESPALDO_CORREO` y `RESPALDO_PRUEBA_DB_*` (otra base, vacía).
  - **Desde la 7.3:** el `.env` de Matrícula en el hosting necesita `API_IPS_PERMITIDAS=127.0.0.1,::1,94.72.119.223` (si falta, el Académico recibe 403) y el token se crea con vencimiento (rotación en `sistema-matriculas/docs/API.md`). Ponerlo en el paso de la act. 8 (`plan-mejoras.md` §19/§20) y en el paso 10 de `docs/DESPLIEGUE.md`.
  - **Matiz:** `--isolated` solo en actualizaciones. En la primera instalación falla porque la tabla de caché aún no existe.
- [x] **7.8 Prueba de punta a punta en MariaDB local** ✅ 2026-12-05 (MariaDB 11.8 en el puerto **3306**; el usuario `matriculas` solo tiene permisos sobre `bd_matriculas`, así que las bases de prueba las crea el usuario con root) con copia anonimizada en vez de SQLite. Es el «staging» local; nunca probar actas contra producción.
  - Agregar a `verificar-servidor.php` la prueba `CURLOPT_RESOLVE matriculas.navussync.com:443:127.0.0.1`: debe dar 401. Si falla, usar la URL pública + allowlist.
- [x] **7.9 Regenerar zips:** ✅ 2026-12-05 — act. 8 de Matrícula (con 7.1–7.3) y `sisacademico-deploy.zip`, más el registro de auditoría.

Matices propios sobre la revisión:
- Respaldos cifrados en S3 con retención 7/4/12 son ideales, pero quedan para después. El mínimo es diario + correo + restauración probada.
- Staging en el hosting solo si el plan lo permite. Si no, en local.

**Pendientes del usuario:**
- Confirmar los 9 cambios.
- Preguntar a SomosHosting si habilitan **SSH** y **`open_basedir` por subdominio**.
- Revisar los límites del plan en Webuzo.
- No subir nada todavía.
- De antes: rotación de claves, borrar el cron `produccion-v14` y los usuarios de prueba de la demo.

**Para después del despliegue** (recomendado por el profesional):
- Monitor externo de `/up` en ambos sistemas y alerta de certificados.
- healthchecks.io para los cron.
- `LOG_LEVEL=warning`.
- Alertas de actas atascadas y de respaldo fallido.
- Revisión semanal de la auditoría.
- Opcional: Sentry.
- A futuro: cuenta separada o VPS si Matrícula se vuelve crítica (misma cuenta = mismo usuario Unix: si alguien vulnera el Académico, puede leer el `.env` de Matrícula).

## Estado al 2026-12-05 (todo desplegado en producción)

| Fase | Qué | Estado |
|---|---|---|
| 0 | API v1 en el Sistema de Matrículas (RF-29, RF-30) | ✅ En producción (act. 8, tag `v1.5`) |
| 1 | Base del proyecto `sistema-academico/` (login, roles, docentes, diseño) | ✅ Hecha: repo propio en `sistema-academico/`, commit `1d0ebf4`, 21 pruebas. En GitHub: `ANaandroid/SisAcademico` (privado) |
| 2 | Integración e importación desde Matrícula | ✅ Hecha: commits `4cb25c1`, `c0fe1d6`, `0da7c3c`; 40 pruebas; probada contra la API real de Matrícula en local |
| 3 | Asignación de cursos, horarios y sílabos | ✅ Hecha: commits `e8c266b`, `2779d16`, `4228c93`, `fd16082`; 58 pruebas |
| 4 | Docente: evaluaciones, calificaciones y asistencia | ✅ Hecha: commits `1a130b3`, `ca6f868`, `c154365`, `9df219f`, `4850f0d`; 78 pruebas |
| 5 | Recuperación, actas y envío a Matrícula | ✅ Hecha: commits `5fe0a43`, `52893e2`, `bac7e1b`, `3f3f629`; 91 pruebas; probada de punta a punta contra la API real de Matrícula en local |
| 6 | Reportes, documentación, despliegue | ✅ En producción desde el 2026-12-05 (tag `v1.0`) |

## Lista de tareas

### Fase 0 — API en Matrícula
- [x] Sanctum + `ClienteApi` (tokens con habilidades `catalogos:leer`, `actas:enviar`)
- [x] `GET /api/v1/programas`, `/cursos`, `/periodos`, `/periodos/{id}/matriculados`
- [x] `POST /api/v1/actas` (todo o nada, idempotente, 409, `NotaService`)
- [x] `notas.origen` / `acta_codigo`, aviso de cursos sin notas al cerrar período
- [x] Comando `integracion:token`, `docs/API.md`, 12 pruebas nuevas
- [x] `git push` del commit `1ee5029` (2026-12-02)
- [ ] Usuario sube la actualización 8 y prueba → tag `v1.5`

### Fase 1 — Base del Sistema Académico ✅ (commit `1d0ebf4`)
- [x] Proyecto Laravel 12 en `sistema-academico/` (repo git propio; local con SQLite `database/database.sqlite`, pruebas en SQLite en memoria; en producción MySQL `bd_academico`)
- [x] AdminLTE 4 + diseño del IESTP (`iestp.css`, `iestp.js`, escudo, modo oscuro) copiado de Matrícula
- [x] Patrones copiados: `AuditoriaService`, `ReglaNegocioException`, `RoleMiddleware`, `EnsureUserIsActive`, `SecurityHeaders`, `EnumValues`, `SesionService`, menú por gates, política de contraseñas, bloqueo por cuenta+IP
- [x] Roles `admin`, `jefe_academico`, `docente`; login, recuperar/cambiar contraseña, perfil, aviso de privacidad propio
- [x] CRUD de usuarios (admin; no crea cuentas docentes) y de docentes (`DocenteService`: crea usuario docente + correo «Crear mi contraseña»; editar, activar/desactivar, reenviar enlace)
- [x] Auditoría, comando `academico:admin {email}`, seeder demo (clave `Academico2026`), `config/academico.php` con reglas RA
- [x] 21 pruebas + Pint + primer commit. Capturas de revisión en el scratchpad (no se guardan)
- [x] Crear repo en GitHub y hacer push → `ANaandroid/SisAcademico` (privado)

### Fase 2 — Integración ✅ (commits `4cb25c1`, `c0fe1d6`, `0da7c3c`)
- [x] `config/academico.php` (URL y token de Matrícula, reglas RA configurables) — hecho en Fase 1
- [x] `MatriculaApiClient` (`Http::withToken()->retry()->timeout()`) — commit `4cb25c1`
- [x] Tablas réplica con `ref_id`, `origen` (matricula|local), `sincronizado_en`: programas, cursos, periodos, estudiantes, matriculados — commit `4cb25c1`
- [x] Comando `academico:sincronizar` + botón + programación diaria; resumen de cambios — commit `c0fe1d6`
- [x] Pantallas de estudiantes, cursos y períodos (solo lectura si vienen de Matrícula; CRUD si son locales) — commit `0da7c3c`; también programas, matriculados por curso y matrícula local

### Fase 3 — Asignación de cursos ✅
- [x] Formulario período → programa → ciclo → curso → docente + sección (RA-08) — commit `e8c266b`
- [x] Horarios con validación de cruces de docente y aula, carga horaria máxima (RA-07) — commit `2779d16`
- [x] Sílabo en PDF (docente sube; jefe aprueba u observa) — commit `4228c93`
- [x] Panel «Avance» (cursos sin docente, sílabos pendientes, notas sin cerrar) — commit `fd16082`

### Fase 4 — Docente ✅
- [x] «Mis cursos» (solo sus asignaciones, RA-05) — commit `1a130b3`
- [x] Evaluaciones con pesos que suman 100 % (RA-02) — commit `ca6f868`
- [x] Grilla de calificaciones con guardado por lotes — commit `c154365`
- [x] Sesiones y asistencia; > 30 % de faltas → DPI nota 00 (RA-03) — commit `9df219f`
- [x] `CalculoNotasService` (promedio, redondeo ≥ 0,5, condición) + registro auxiliar PDF — commit `4850f0d`

### Fase 5 — Recuperación y actas ✅
- [x] Recuperación (rango configurable, por defecto 10–12; RA-04) — commit `52893e2`
- [x] Cierre de notas → acta PDF → aprobación del jefe → envío (`EnvioActaService`, idempotente, reintento) (RA-06) — commit `5fe0a43`
- [x] Acta rectificatoria (solo jefe, con motivo) — commit `bac7e1b`
- [x] Crear token en Matrícula con `php artisan integracion:token` al desplegar — commit `3f3f629`

### Fase 6 — Reportes y entrega
- [x] Consolidado de notas, carga docente, asistencia (PDF y CSV) — commit `4305021`
- [x] README, `docs/DESPLIEGUE.md`, Pint, pruebas, capturas — commit `f5f8a18`
- [x] Desplegar en subdominio (`https://academico.navussync.com`), tag `v1.0` — ✅ 2026-12-05 (6.3)
- [x] Actualizar `REGISTRO_AUDITORIA.md` — commit `985b5b5`

## Bitácora (una entrada por tarea terminada)

- **2026-12-02 · Fase 0** — API v1 en Matrícula. Commit `1ee5029` (sistema-matriculas). 105 pruebas. Zip `despliegue/sismatricula-actualizacion-8.zip`. Detalle en `plan-mejoras.md` §19.
- **2026-12-02 · Fase 1** — Base del Sistema Académico. Commit `1d0ebf4` (sistema-academico). 21 pruebas. Login, roles, docentes, usuarios, auditoría, `academico:admin`, seeder demo.

- **2026-12-02 · Fase 2.1 — Tablas réplica y cliente de la API.** Commit `4cb25c1`. 27 pruebas (6 nuevas).
  - Migración `2026_12_03_000001_create_catalogos_tables`: `programas`, `periodos`, `cursos`, `estudiantes`, `matriculados` (con `vigente`), `sincronizaciones`. Cada réplica tiene `ref_id` único, `origen` y `sincronizado_en`.
  - Modelos con el trait `App\Models\Concerns\EsReplica` (`esDeMatricula()`, scope `locales`). Enums `OrigenDato`, `EstadoPeriodo`, `EstadoEstudiante`, `TipoMatriculado`.
  - `App\Services\Integracion\MatriculaApiClient`: programas, cursos, periodos, matriculados (todas las páginas) y `enviarActa` (para la Fase 5). Reintenta 3 veces solo cortes y errores 5xx; mensajes en español para 401/403/429/sin configurar (`MatriculaApiException`).
  - Pruebas: `tests/Feature/MatriculaApiClientTest.php`.

- **2026-12-02 · Fase 2.2 — Sincronización.** Commit `c0fe1d6`. 35 pruebas (8 nuevas en `tests/Feature/SincronizacionTest.php`).
  - `App\Services\Integracion\SincronizacionService`: descarga programas, períodos, cursos y matriculados del período activo (o `--periodo=2026-1`) y escribe todo en una transacción. Empareja por `ref_id`; si no hay, **adopta** el registro local equivalente (mismo nombre / DNI / programa+ciclo+curso). Matriculados que ya no figuran → `vigente = false` (no se borran). Candado `Cache::lock` contra dos sincronizaciones a la vez. Cada ejecución queda en `sincronizaciones` y en la auditoría (`sincronizar` / `sincronizar_error`).
  - Comando `academico:sincronizar` y programación diaria a las 05:30 (`routes/console.php`; en el hosting hace falta el cron de `schedule:run`).
  - Pantalla **Sincronizar con Matrícula** (`/integracion`, Administrador y Jefe): estado de la conexión, botón «Sincronizar ahora» y historial.
  - Prueba real en local contra la API de Matrícula (base demo): 5 programas, 3 períodos, 180 cursos, 8 matriculados; la segunda pasada no cambió nada. El token de prueba solo existe en la base demo del scratchpad.

- **2026-12-02 · Fase 2.3 — Pantallas de datos académicos.** Commit `0da7c3c`. 40 pruebas (5 nuevas en `tests/Feature/DatosAcademicosTest.php`).
  - Controladores `PeriodoController`, `ProgramaController`, `CursoController`, `EstudianteController`, `MatriculadoController`, con sus FormRequests. Rutas solo para Administrador y Jefe. Menú «Datos académicos».
  - Regla: lo que viene de Matrícula se ve con la etiqueta «Matrícula» y «Solo lectura»; editarlo o borrarlo da 403 (`Controller::soloLocal`). Lo local tiene CRUD con auditoría; no se borra si tiene dependencias.
  - **Matrícula local** (`/matriculados/create`): solo en períodos locales y con cursos del programa del estudiante; los ciclos anteriores se marcan como repitencia; repetir no duplica. Se puede retirar solo lo local.
  - Solo un período activo a la vez; nombre con formato `2027-1`.
  - Componentes `x-origen`, `x-acciones-local`, `x-aviso-replica`. Revisión visual con capturas: se agrupó el selector de cursos por programa porque el nombre largo del programa tapaba el curso.
- **Fin de la Fase 2.** Pendiente al desplegar: poner `MATRICULA_API_URL` y `MATRICULA_API_TOKEN` en el `.env` del Académico y el cron de `schedule:run`.

- **2026-12-02 · Subida a GitHub.** `SisMatricula`: push de `1ee5029` (API v1). Nuevo repo **privado** `ANaandroid/SisAcademico` con todo lo de las fases 1 y 2 (commits `1d0ebf4` … `0da7c3c`) y esta lista movida a `docs/` (commit `6bd842d`). Sin `.env`, sin base de datos y sin `vendor/` en el repo.

- **2026-12-02 · Cierre de la sesión.** Todo guardado: bitácora y «Cómo retomar» en este archivo, `REGISTRO_AUDITORIA.md` §12 (raíz y `sistema-matriculas/docs/`), `plan-mejoras.md` §19 y memoria del asistente. Repos `SisMatricula` y `SisAcademico` al día en GitHub.

- **2026-12-02 · Fase 3.1 — Asignación de cursos.** Commit `e8c266b`. 46 pruebas (6 nuevas en `tests/Feature/AsignacionTest.php`).
  - Migración `2026_12_04_000001_create_asignaciones_table` (único período+curso+sección), enum `EstadoAsignacion` (abierta → notas cerradas → acta aprobada → enviada), modelo `Asignacion` (scope `conMatriculados` sin N+1).
  - `App\Services\Academico\AsignacionService`: asignar, cambiar docente/sección, eliminar; todo con auditoría (`asignar_curso`, `actualizar_asignacion`, `eliminar_asignacion`).
  - Reglas: **RA-08** solo período activo, docente activo y curso activo; **RA-07** la carga se controla ya al asignar (suma de las horas semanales de sus cursos ≤ `carga_horaria_maxima`, 24 h por defecto); sección A–D sin repetir; cambiar o quitar solo si la asignación está abierta.
  - Pantallas `/asignaciones` (filtro por período, programa y docente; aviso de cursos con estudiantes sin docente) y `/asignaciones/create` (período activo → programa → ciclo → tabla de cursos del ciclo con su docente + formulario curso, docente con «horas/máximo», sección). Menú «Asignación de cursos». Revisión con capturas (script CDP en el scratchpad).
- **2026-12-02 · Fase 3.2 — Horarios.** Commit `2779d16`. 52 pruebas (6 nuevas en `tests/Feature/HorarioTest.php`).
  - Migración `2026_12_04_000002_create_horarios_table` (día 1–6, horas «HH:MM» como texto para comparar igual en SQLite y MySQL, aula; se borra con la asignación). Modelo `Horario` (scopes `queCruzan`, `delPeriodo`).
  - `App\Services\Academico\HorarioService`: **RA-07** sin cruce del docente ni del aula en el período (los bloques contiguos, 10:00–11:00 y 11:00–12:00, no cruzan), el horario no supera las horas semanales del curso y la carga del docente no pasa el máximo. Aula normalizada en mayúsculas («lab  2» = «LAB 2»). Al cambiar el docente de una asignación se revisa que el nuevo no tenga cruces. Auditoría `agregar_horario` / `quitar_horario`.
  - Pantallas: `/asignaciones/{id}/horario` (bloques del curso, horas del curso y carga del docente, semana del docente con el curso resaltado) y `/horarios` (rejilla semanal por docente, aula o programa y ciclo). Botón de horario en la lista de asignaciones; menú «Horarios». Solo se modifica con la asignación abierta y el período activo.
- **2026-12-02 · Fase 3.3 — Sílabos.** Commit `4228c93`. 56 pruebas (4 nuevas en `tests/Feature/SilaboTest.php`).
  - Migración `2026_12_04_000003_create_silabos_table` (uno por asignación), enum `EstadoSilabo` (por revisar / aprobado / observado), modelo `Silabo`.
  - `App\Services\Academico\SilaboService`: el PDF va al disco privado `local` (`storage/app/private/silabos/<período>/`), con nombre aleatorio; se comprueba la firma `%PDF-` además de la extensión y el tamaño (máx. 10 MB). Reemplazar borra el archivo anterior y vuelve a «Por revisar». Aprobado = el docente ya no lo cambia (el jefe puede observarlo para reabrirlo). Aprobar u observar avisa al docente por correo; auditoría `subir_silabo`, `aprobar_silabo`, `observar_silabo`.
  - `/silabos`: el docente ve solo sus cursos (**RA-05**) y sube o reemplaza; el jefe filtra por período y estado, abre el PDF, aprueba u observa con motivo. El PDF (`/silabos/{id}/pdf`) solo lo ven la Unidad Académica y el docente del curso; sin caché. Menú «Mis sílabos» (docente) y «Sílabos» (gestión).
- **2026-12-02 · Fase 3.4 — Panel «Avance».** Commit `fd16082`. 58 pruebas (2 nuevas en `tests/Feature/AvanceTest.php`).
  - `App\Services\Academico\AvanceService::resumen(Periodo)`: cursos con estudiantes vigentes y sin docente, asignaciones sin horario, sílabos (sin subir / por revisar / observados / aprobados), notas abiertas o cerradas, actas enviadas y el avance por docente (cursos, horas, sin horario, sílabos aprobados, notas cerradas). Sin N+1 (todo en 2 consultas más las relaciones).
  - `/avance` (Administrador y Jefe): 4 tarjetas, barras de progreso, lista de cursos sin docente con botón «Asignar» (abre el formulario con programa, ciclo y curso elegidos) y tabla por docente. Menú «Avance del período».
  - Inicio de la gestión: tres indicadores nuevos del período activo (cursos sin docente, sílabos por revisar, notas sin cerrar).
- **Fin de la Fase 3.** Las «notas sin cerrar» se llenan de verdad en las fases 4 y 5 (cuando el docente cierre y el jefe apruebe).
- **2026-12-02 · Fase 4.1 — «Mis cursos».** Commit `1a130b3`. 61 pruebas (3 nuevas en `tests/Feature/MisCursosTest.php`).
  - `App\Policies\AsignacionPolicy`: **RA-05** `ver` (el docente dueño o la gestión) y `editar` (solo el docente dueño, con la asignación abierta y el período activo). El `Controller` base usa `AuthorizesRequests`.
  - `/mis-cursos` (docente): tarjetas de sus cursos con estudiantes, horario y estado del sílabo; selector de período si tiene varios. El inicio del docente muestra los mismos cursos del período activo.
  - `/mis-cursos/{id}` («Registro del curso»): cabecera con curso, docente, horario y estado, pestañas (se completan en 4.2–4.4) y lista de estudiantes vigentes por apellidos (`Asignacion::estudiantes()`), con la marca de repitencia. La gestión lo abre desde «Asignación de cursos» en solo lectura.
  - Corrección: `Asignacion` tiene `$attributes` (sección A, estado abierta) para que el modelo recién creado no quede con estado nulo.
- **2026-12-02 · Fase 4.2 — Evaluaciones.** Commit `ca6f868`. 64 pruebas (3 nuevas en `tests/Feature/EvaluacionTest.php`).
  - Migración `2026_12_05_000001_create_evaluaciones_table` (nombre, peso entero 1–100 %, orden, fecha opcional; se borran con la asignación). Modelo `Evaluacion`.
  - `App\Services\Academico\EvaluacionService`: **RA-02** los pesos nunca pasan de 100 % (el mensaje dice cuánto queda disponible); hasta 12 evaluaciones; plantilla «Prácticas 30 % · Trabajo o proyecto 30 % · Evaluación final 40 %» si el curso no tiene ninguna. Borrar una evaluación borra sus notas (se avisa antes). Auditoría `crear_evaluacion`, `actualizar_evaluacion` (con el cambio de peso), `eliminar_evaluacion`. Nombres sin repetir, sin distinguir mayúsculas (igual en SQLite y MySQL).
  - Pestaña «Evaluaciones» del registro del curso: edición en la misma tabla, fila para agregar con el peso que falta, aviso verde si suman 100 % y amarillo si no (para cerrar notas hará falta 100 %). Todo con la `AsignacionPolicy` (RA-05): otro docente 403, la gestión solo lee.
- **2026-12-02 · Fase 4.3 — Grilla de calificaciones.** Commit `c154365`. 67 pruebas (3 nuevas en `tests/Feature/NotaTest.php`).
  - Migración `2026_12_05_000002_create_calificaciones_table` (evaluación × matriculado, nota entera 0–20, única). Se borra con la evaluación; el matriculado con notas no se borra (`restrict`) y «Retirar» (matrícula local) avisa «ya tiene notas».
  - `App\Services\Academico\CalificacionService::guardarLote()`: recibe toda la planilla `notas[matriculado][evaluación]`, comprueba que estudiantes (vigentes) y evaluaciones sean de ese curso, y en una transacción guarda solo lo que cambió (vacío = borrar). Una entrada de auditoría `guardar_notas` por guardado con el conteo.
  - `NotasRequest`: enteros de 0 a 20; normaliza «08» → «8» (el validador `integer` rechazaba el cero inicial).
  - Pestaña «Notas»: tabla estudiantes × evaluaciones (con su peso), notas menores de 13 en rojo, Enter baja a la fila siguiente, aviso de cambios sin guardar al salir. La gestión y el curso cerrado la ven en solo lectura (RA-05).
- **2026-12-02 · Fase 4.4 — Sesiones y asistencia.** Commit `9df219f`. 70 pruebas (3 nuevas en `tests/Feature/AsistenciaTest.php`).
  - Migración `2026_12_05_000003_create_sesiones_asistencias_tables`: `sesiones` (una por fecha y asignación, tema opcional) y `asistencias` (presente / tardanza / falta / falta justificada). Enum `EstadoAsistencia` con sigla y color. El matriculado con asistencia tampoco se retira.
  - `App\Services\Academico\AsistenciaService`: guarda o corrige la sesión con toda la lista (fecha dentro del período y no futura, sin repetir fecha); `resumen()` por estudiante: P/T/F/J, faltas computables y % sobre las sesiones en que figura. **RA-03**: más de `inasistencia_maxima` (30 %) → DPI; las justificadas no cuentan; nuevo `tardanzas_por_falta` en `config/academico.php` (0 = las tardanzas no suman faltas). Auditoría `registrar_asistencia`, `corregir_asistencia`, `eliminar_sesion`.
  - Pestaña «Asistencia»: resumen con barra de % (verde, ámbar, rojo) y etiqueta DPI, lista de sesiones con faltas y tardanzas; «Tomar asistencia» con botones P/T/F/J por estudiante y «Todos presentes». RA-05 igual que en notas.
- **2026-12-02 · Fase 4.5 — Cálculo de notas y registro auxiliar.** Commit `4850f0d`. 78 pruebas (5 unitarias en `tests/Unit/CalculoNotasServiceTest.php` y 3 en `tests/Feature/RegistroAuxiliarTest.php`).
  - `App\Services\Academico\CalculoNotasService`: `resultado()` es puro (sin BD) y `calcular()` reúne notas y asistencia del curso. Promedio ponderado en enteros (centésimos) para evitar errores de coma flotante. **RA-01**: nota final entera, la fracción ≥ 0,5 sube (12,5 → 13; 12,49 → 12); aprobado desde 13. **RA-02**: sin pesos al 100 % o con notas faltantes → «Pendiente». **RA-03**: más del 30 % → DPI, nota 00, sin recuperación (aunque falten notas; justo el 30 % no es DPI). **RA-04**: marca «puede recuperar» si la nota final está entre 10 y 12 (configurable). Devuelve `ResultadoNota`; enum `CondicionNota` (pendiente / aprobado / desaprobado / DPI).
  - La grilla de notas muestra promedio, nota final (en rojo si < 13), condición, «faltan N» y «puede recuperar».
  - Registro auxiliar de evaluación y asistencia en PDF (`/mis-cursos/{id}/registro.pdf`, A4 horizontal): datos del curso, notas por evaluación, A/F/J y % de inasistencia, promedio, nota final, condición, leyenda, reglas, resumen y firma del docente. Fuente en subconjunto: 880 KB → 27 KB. Lo ven el docente y la gestión; auditoría `descargar_registro`.
- **Fin de la Fase 4.** Las pestañas del registro del curso quedan completas (Estudiantes, Evaluaciones, Notas, Asistencia + PDF).
- **2026-12-02 · Fase 5.2 — Cierre de notas, acta y envío** (se hizo antes que la 5.1 porque la recuperación parte del acta regular). Commit `5fe0a43`. 86 pruebas (8 nuevas en `tests/Feature/ActaTest.php`).
  - Migración `2026_12_06_000001_create_actas_table`: código único, tipo (`TipoActa`: regular / recuperación / rectificatoria), estado (`EstadoActa`: por aprobar → aprobada → enviada, u observada), **foto fija de las notas** en JSON (DNI, nombres, nota, condición, % inasistencia, «recupera»), revisor, intentos, último error y respuesta de la API.
  - `ActaService`: `problemasDeCierre()` (sin estudiantes, pesos ≠ 100 %, notas faltantes con nombres); `cerrarNotas()` toma la foto con `CalculoNotasService` y deja la asignación «Notas cerradas»; `aprobar()` / `observar()` (solo actas por aprobar; observar reabre el curso y avisa al docente por correo; al volver a cerrar se genera otro código). Código: `ACTA-<período>-<id del curso en Matrícula o L+id local>-<sección>-R<n>` (REC, RECT para los otros tipos), válido para la API.
  - `EnvioActaService` (**RA-06**): `POST /api/v1/actas` solo con DNI y nota; idempotente (si ya está enviada no vuelve a llamar; Matrícula responde «repetida» si el código y las notas coinciden), candado por acta, el error queda en el acta (con el detalle por DNI del 422) y en la auditoría. Las actas de cursos o períodos locales se aprueban pero no se envían. Comando `academico:reenviar-actas`, programado cada 15 minutos.
  - Pantallas: pestaña «Cierre y actas» del registro del curso (qué falta para cerrar, botón de cierre, actas del curso); bandeja **Actas** de la gestión (filtros, PDF, aprobar y enviar, observar con motivo, reintentar envío). Indicador «Actas por aprobar» en el inicio.
  - PDF del acta (A4): número, datos del curso, nota en número y en letras, condición, resumen y firmas del docente y V.° B.° del jefe; marca de agua «BORRADOR» u «OBSERVADA» si no está aprobada.
- **2026-12-02 · Fase 5.1 — Recuperación.** Commit `52893e2`. 89 pruebas (3 nuevas en `tests/Feature/RecuperacionTest.php`).
  - Migración `2026_12_06_000002_create_recuperaciones_table` (una nota por matriculado). Modelo `Recuperacion`.
  - `RecuperacionService`: **RA-04** tienen derecho los desaprobados del **acta regular aprobada o enviada** con nota final en el rango (`recuperacion_desde`–`recuperacion_hasta`, 10–12 por defecto; los DPI no). Guarda solo lo que cambia (vacío = no se presentó) y `cerrar()` genera el acta `…-REC<n>` por aprobar con quienes rindieron. Mientras haya un acta de recuperación por aprobar, aprobada o enviada, las notas ya no se cambian (si el jefe la observa, se reabre). Auditoría `guardar_recuperacion`, `cerrar_recuperacion`.
  - El acta de recuperación sigue el mismo camino (aprobar → enviar con `tipo: recuperacion`); en Matrícula la última nota recibida reemplaza a la del acta regular.
  - `AsignacionPolicy::recuperar` (solo el docente del curso, período activo). Sección «Evaluación de recuperación» en la pestaña «Cierre y actas».
- **2026-12-02 · Fase 5.3 — Acta rectificatoria.** Commit `bac7e1b`. 91 pruebas (2 nuevas en `tests/Feature/RectificatoriaTest.php`).
  - `ActaService::vigentes()`: nota vigente de cada estudiante = la de la última acta aprobada o enviada (regular → recuperación → rectificatorias), para no pisar por error una nota de recuperación.
  - `ActaService::rectificar()`: solo la gestión (rutas `role:admin,jefe_academico`), motivo obligatorio (10–255 caracteres), solo las notas que cambian. El acta `…-RECT<n>` queda **aprobada con la firma de quien la emite** y se envía al momento (o queda para el reintento automático). Auditoría `rectificar_acta` con «DNI: antes → después» y el motivo; correo al docente.
  - Pantalla `/asignaciones/{id}/rectificar` (nota vigente, acta de origen, nota corregida, motivo) y botón «Rectificar» en la bandeja de actas para las actas aprobadas o enviadas. El PDF muestra el motivo.
- **2026-12-02 · Fase 5.4 — Token e integración real.** Commit `3f3f629`. 91 pruebas.
  - README: sección «Integración con el Sistema de Matrículas»: crear el token con `php artisan integracion:token "Sistema Académico"` (se ve una sola vez), `.env` (`MATRICULA_API_URL`, `MATRICULA_API_TOKEN`), `config:cache`, cron `schedule:run`, revocar con `--revocar`, significado de 401, 403 y 409.
  - **Prueba de punta a punta contra la API real de Matrícula** (bases SQLite demo en el scratchpad; Matrícula en `:8000`, Académico en `:8002`):
    - Token creado con el comando: sin token → 401; con token → datos. Sincronización: 5 programas, 3 períodos, 180 cursos, 1 estudiante, 6 matriculados (tras confirmar la matrícula demo).
    - Tres cursos con docente, horario, plantilla de evaluaciones, notas, asistencia, cierre, aprobación y envío: `ACTA-2026-2-151-A-R1`, `-155-A-R1`, `-156-A-R1`, todas «Enviada a Matrícula».
    - Reenvío de la misma acta → `repetida: true`. Mismo código con otra nota → **409** con el mensaje de Matrícula.
    - Recuperación 11 → 14 (`-155-A-REC1`) y rectificatoria 14 → 15 (`-156-A-RECT1`): en Matrícula quedaron las notas 16, 14 y 15 con `origen academico` y el código del acta; 5 registros `recibir_acta` en su auditoría.
    - Capturas revisadas: bandeja de actas del jefe, pantalla de rectificación y pestaña «Cierre y actas» con la recuperación.
  - Falta crear el token en **producción**, que se hace al desplegar (Fase 6), después de subir la actualización 8 de Matrícula.
- **2026-12-02 · Fase 6.1 — Reportes.** Commit `4305021`. 95 pruebas (4 nuevas en `tests/Feature/ReporteTest.php`).
  - Menú «Reportes» (solo gestión), `ReporteController` + `ReporteService`. Cada reporte en pantalla, PDF (dompdf con subconjunto de fuentes) y CSV para Excel (`App\Support\Csv`: UTF-8 con BOM, DNI como `="…"` para no perder ceros, textos que empiezan con `= + - @` se escapan). Auditoría `descargar_reporte` / `exportar_reporte`.
  - **Consolidado de notas** (período, programa, ciclo): estudiantes × cursos; usa la **nota vigente de las actas** aprobadas o enviadas (incluye recuperación y rectificatorias) y, si el curso no tiene acta, la nota calculada marcada «P» (provisional). NM = no matriculado; promedio y n.º de cursos desaprobados.
  - **Carga docente** (período): docentes activos (y los que tienen cursos), cursos con sección, ciclo y horas; total frente al máximo (RA-07) y horas programadas en el horario.
  - **Asistencia por curso** (período y programa): sesiones, estudiantes, asistencia promedio, «en riesgo» (≥ 2/3 del límite sin llegar a DPI) y DPI; el CSV trae el detalle por estudiante; enlace al registro auxiliar de cada curso.
  - Capturas revisadas de las 3 pantallas y del PDF del consolidado.
- **2026-12-02 · Fase 6.2 — Documentación y paquete.** Commit `f5f8a18`. 95 pruebas, Pint sin cambios.
  - `docs/DESPLIEGUE.md`: Webuzo paso a paso. Orden: (0) Matrícula con la act. 8 y token creado con cron de un solo uso → (1–4) requisitos, zip, subdominio `academico`, base `USUARIO_academico` → (5) `.env` de producción → (6) cron único `migrate --force` + `academico:admin` + `optimize` → (7) cron permanente `schedule:run` cada minuto → (8) comprobaciones → (9) actualizaciones → (10) rotar el token.
  - README: secciones «Reportes» y «Despliegue». `.htaccess` en la raíz (igual que Matrícula) por si el proyecto queda dentro de `public_html`.
  - Comprobado: `php artisan optimize` (config, rutas, vistas) sin errores; el seeder se niega a correr en producción.
  - **Paquete** `despliegue/sisacademico-deploy.zip` (28 MB): `git archive` del commit + `composer install --no-dev`, sin `tests/`, sin `.env` ni bases locales. Prueba de humo del mismo árbol en modo producción: 15 migraciones DONE, `academico:admin` da la contraseña temporal, `/login` y `/up` responden 200.
- **2026-12-02 · Fase 6.4 — Registro de auditoría.** Commit `985b5b5` (en `sistema-matriculas`, copia idéntica en la raíz).
  - `REGISTRO_AUDITORIA.md` §13: Fases 3 a 6 con commits, pruebas y la prueba de punta a punta; SHA-256 del paquete `sisacademico-deploy.zip`; controles de seguridad del Académico. §10 con los pendientes nuevos: subir la act. 8 + tag `v1.5`, desplegar el Académico + tag `v1.0`, prueba de punta a punta en línea.
  - `plan-mejoras.md` §20: pasos exactos para el hosting con la cuenta real (act. 8 → token → zip y subdominio → cron de instalación → cron `schedule:run` → pruebas).
  - **6.3 (despliegue) queda abierta**: todo está preparado, pero subir los archivos al hosting lo hace el usuario.
- **2026-12-02 · Análisis previo al despliegue** (pedido del usuario). Commit `3da4a0c`. 95 pruebas en PHP 8.4 (PC) y **en PHP 8.3.37** (contenedor oficial, igual que el hosting).
  - `docs/ANALISIS_DESPLIEGUE.md`:
    - Datos del hosting: SomosHosting/Webuzo, Apache, IP 94.72.119.223, DNS del propio hosting, SMTP Exim 465, SPF/DKIM/DMARC.
    - Opciones: subdominio (recomendado), carpeta, misma aplicación, otro hosting.
    - Arquitectura con base y usuario de BD propios.
    - Riesgos, seguridad, orden con vuelta atrás y 3 decisiones pendientes del usuario.
  - **Corregido**: las dependencias exigían PHP ≥ 8.4.1 (Symfony 8) → error 500 seguro en el hosting. Ahora `config.platform.php = 8.2.0`, con 7 paquetes bajados a Symfony 7.4.
  - **Corregido**: quitado el `.htaccess` de la raíz, que en este hosting causa un bucle AH00124.
  - Cron directos (`reenviar-actas` cada 15 min, `sincronizar` diario) en lugar de `schedule:run` cada minuto.
  - `scripts/verificar-servidor.php`: verificación previa por cron único. Revisa PHP, extensiones, `disable_functions`, disco, conexión HTTPS del servidor a su propia API, DNS del subdominio y SMTP. Copia en `despliegue/`.
  - Paquete `despliegue/sisacademico-deploy.zip` regenerado. Prueba de humo en PHP 8.3: 15 migraciones, administrador creado, `/login` y `/up` responden 200.
  - `plan-mejoras.md` §20 y `REGISTRO_AUDITORIA.md` actualizados (commit `eaee54a` en Matrícula).
- **2026-12-05 · Fase 7.1 y 7.2 — Orden de actas y código por cliente.** Commits `43899fd` (Matrícula) y `585c729` (Académico). El usuario confirmó los 9 cambios.
  - Matrícula (`ActaService`): precedencia regular < recuperación < rectificatoria por estudiante, curso y período (el orden sale de `ActaRequest::TIPOS`). Si un estudiante ya tiene una nota de un acta de mayor precedencia, el acta entera se rechaza con 409 y el detalle por DNI (todo o nada: tampoco queda el registro en `actas_recibidas`). Dos rectificatorias seguidas sí se reemplazan. Las notas manuales de Secretaría no entran en la precedencia.
  - Matrícula (7.2): `previa()` compara también `cliente_api_id`; el código de otro cliente da 409.
  - Académico: `ActaService::exigirSinActasPendientes()` impide rectificar o cerrar la recuperación mientras haya un acta del curso por aprobar o aprobada sin enviar. `EnvioActaService::enviar()` no envía un acta si hay una anterior del mismo curso aprobada sin enviar; el reintento programado las manda en orden de `id`.
  - Pruebas: Matrícula 108 (3 nuevas: rectificatoria antes que la regular, recuperación antes que la regular, código de otro cliente); Académico 96 (1 nueva: rectificar bloqueado y envío en orden). Pint sin cambios.
- **2026-12-05 · Fase 7.3 — Seguridad de la API.**
  - Matrícula: middleware `IpPermitidaApi` (alias `api_ip`, va antes de `auth:sanctum`) con `API_IPS_PERMITIDAS` (IP o CIDR; por defecto `127.0.0.1,::1`; lista vacía = nadie). Usa `REMOTE_ADDR`, nunca `X-Forwarded-For`. Otra IP → 403.
  - Matrícula: `integracion:token` crea tokens que vencen (`API_TOKEN_DIAS`=90, `--dias` de 1 a 365), con `--listar` (vencimiento y último uso) y `--revocar-anteriores` (último paso de la rotación). `docs/API.md`: rotación en 4 pasos, IP permitidas, nuevos casos de 401, 403 y 409, y regla de precedencia.
  - Académico: mensajes claros para un token vencido (401) y una IP no permitida (403).
  - Pruebas: Matrícula 111 (IP con y sin X-Forwarded-For y CIDR; token vencido → 401; comando con vencimiento y rotación); Académico 97. Pint sin cambios.
- **2026-12-05 · Fase 7.4 — Respaldo diario del Académico.**
  - `App\Services\RespaldoService` adaptado de Matrícula: volcado SQL en PHP (sin mysqldump) a `.sql.gz`, zip de `storage/app/private` (sílabos), rotación y copia por correo (`RespaldoBaseDatos`). Si el volcado falla, se borra el archivo a medias.
  - **Nuevo:** la cabecera del volcado lleva `-- Filas: {tabla: n}`, contadas en la misma transacción que el volcado. `respaldo:probar [archivo] [--conservar]` restaura en la conexión `respaldo_prueba` (`RESPALDO_PRUEBA_DB_*`), compara las filas por tabla y las migraciones con los archivos, ejecuta `migrate:status` y vacía la base de prueba al terminar (tiene datos personales). Se niega si la base de prueba es la de producción.
  - `respaldo:crear` programado a las 02:15; si falla, avisa por correo a `RESPALDO_CORREO` y termina con código 1.
  - Pruebas: 103 (6 nuevas en `RespaldoTest`: volcado con conteos, rotación y correo, aviso de fallo, restauración comprobada y base vaciada, archivo dañado rechazado, nunca sobre producción). Pint sin cambios.
  - Pendiente para la 7.8: probarlo en MariaDB. El MariaDB local está en el puerto 3306, no en el 3307.
- **2026-12-05 · Fase 7.5 — Reintentos con límite.**
  - Migración `2026_12_07_000001`: `actas.proximo_intento_en` y `actas.detenida_en`.
  - `EnvioActaService`: tras cada fallo espera 15, 30, 60… minutos (tope 6 h, `reintento_*` en `config/academico.php`). Al llegar a `ACTAS_MAX_INTENTOS` (12 por defecto), o ante un **409** de Matrícula (no se arregla reintentando), el envío automático se detiene. Se avisa una sola vez por correo al jefe académico y a los administradores activos, y queda `acta_detenida` en la auditoría. El botón «Reintentar envío» sigue sirviendo y, si sale bien, limpia el estado.
  - `reenviarPendientes()` usa un candado global (`reenviar-actas`, 15 min), salta las actas en espera y las detenidas, e informa `en_espera`, `detenidas` y `ocupado`. La lista de actas muestra el próximo intento o «Envío automático detenido».
  - Pruebas: 106 (3 nuevas: espera creciente con tope y aviso al detenerse, 409 que detiene y botón que reanuda, dos reenvíos a la vez). Se ajustó la prueba de reintento (ahora espera 15 min). Pint aplicado.
- **2026-12-05 · Fase 7.6 — Paginación y padrón al día.**
  - `MatriculaApiClient::matriculados($periodo, $curso = null)`: con más de `MAX_PAGINAS` (200 × 500 filas) falla con un mensaje en vez de cortar en la página 100. Si al terminar no llegaron tantas filas como dice `meta.total` (la lista cambió mientras se leía), también falla y no importa nada. Acepta `curso_id`.
  - `SincronizacionService::sincronizarCurso()`: actualiza solo la lista de un curso (altas, y retiros como «no vigentes» solo de ese curso), con el mismo candado que la sincronización completa (espera hasta 20 s). Deja `sincronizar_curso` en la auditoría si hubo cambios.
  - `ActaService::cerrarNotas()` la llama antes de cerrar. Si Matrícula no responde, **no cierra** y lo explica (decisión: el acta tampoco podría enviarse, y así no sale con una lista vieja). Un alumno nuevo sin notas aparece en «Faltan notas». No aplica a cursos locales ni sin conexión configurada.
  - `SINCRONIZAR_CADA_HORAS` (24 = diaria a las 05:30; 6 durante la matrícula → `30 */6 * * *`).
  - Pruebas: 111 (5 nuevas: tope de páginas, total que no cuadra, filtro por curso, alta y retiro de última hora al cerrar, Matrícula caída al cerrar). `tests/TestCase.php::simularPadron()` responde a la API con la lista de la base de prueba; las pruebas HTTP de actas ahora solo miran los POST. Pint sin cambios.
- **2026-12-05 · Fase 7.7 — Cron seguros.** Docs: `DESPLIEGUE.md`, `ANALISIS_DESPLIEGUE.md` y `plan-mejoras.md` §19 y §20 (este último fuera de los repos).
  - Plantilla de cron de un solo uso: `[ ! -f T.ok ] && mkdir T.lock 2>/dev/null && ( date && P1 && P2 && touch T.ok && echo TERMINÓ BIEN || echo FALLÓ ) >> T.log 2>&1`. **`mkdir` en lugar de `flock`**: es atómico y no depende de que el hosting tenga `flock`. Tras un fallo no se reintenta sola; para reintentar se borra la carpeta `.lock`. Probada en `sh` con 4 casos: falla, no reintenta, reintenta al borrar el lock y no repite tras el éxito.
  - Actualizaciones en dos tiempos: `migrate --pretend` (revisar el SQL) y luego `migrate --force --isolated`. Primera instalación **sin** `--isolated`: comprobado que falla en una base vacía (la tabla de caché no existe) y que `--pretend` sí funciona en una base vacía.
  - Pasos nuevos: `API_IPS_PERMITIDAS` y `API_TOKEN_DIAS` en el `.env` de Matrícula (act. 8). Desde la PC la API da 403; desde el servidor, 401. Cron de respaldo (`15 2 * * *`), sincronización `30 5 * * *` (cada 6 h durante la matrícula), base `_acadprueba` y prueba `respaldo:crear && respaldo:probar`. Rotación del token en 4 pasos (`DESPLIEGUE.md` §10).
  - No se tocaron los cron de las actualizaciones 1, 2 y 4 en `plan-mejoras.md` §8–12: son registro de lo ya hecho.
- **2026-12-05 · Fase 7.8 (parte 1) — Prueba de la API en un servidor real y `CURLOPT_RESOLVE`.**
  - `scripts/verificar-servidor.php` (copia en `despliegue/`) prueba la API de dos formas: por la URL pública y forzando 127.0.0.1 con `CURLOPT_RESOLVE`. Interpreta 401 (IP aceptada), 403 (falta la IP y dice cuál), 404 (falta la act. 8). Termina con código 1 si hay una FALLA, para que la plantilla de cron no cree el `.ok`.
  - Académico: `MATRICULA_API_IP` (opcional) conecta a esa IP sin cambiar el host, así el certificado sigue siendo válido. Con 127.0.0.1 la conexión no sale del servidor y en Matrícula basta `127.0.0.1,::1`.
  - **Fallo encontrado y corregido en la 7.3** (commit `3b3aafb` en Matrícula). Laravel adelantaba `Authenticate` por prioridad, así que una IP ajena **sin token** recibía 401 y podía probar tokens. Ahora `prependToPriorityList()` pone `IpPermitidaApi` antes. La prueba anterior no lo veía porque `withToken()` y el guard seguían activos entre peticiones; ahora se limpian.
  - Probado con `php -S` real: por la IP de red → 403 con la IP; por 127.0.0.1 → 401; `X-Forwarded-For: 127.0.0.1` desde otra IP → 403. El 403 ahora dice qué IP llegó.
  - Pruebas: Matrícula 111, Académico 112.
  - **Falta (parte 2):** punta a punta en MariaDB. El usuario local `matriculas` solo tiene `bd_matriculas`; hace falta que el usuario cree con root las bases de prueba.
- **2026-12-05 · Fase 7.8 (parte 2) — Punta a punta en MariaDB 11.8 (staging local).**
  - El usuario creó con root `staging_matriculas`, `staging_academico` y `staging_acadprueba`, con el usuario `staging`. Datos: los demo, no copia de producción.
  - **Suites completas en MariaDB:** al principio fallaron 6 pruebas. Todas eran de las pruebas, que daban por hecho SQLite: `sum()` devuelve texto, un `programa_id => 1` fijo, las comillas del volcado y la base de prueba forzada a SQLite. **Ningún fallo del sistema.** Se corrigieron para los dos motores: Matrícula 111 y Académico 112, en SQLite y en MariaDB. `dropAllTables()` en MariaDB solo borra su propia base (`getCurrentSchemaListing`). Comprobado.
  - **Prueba con los dos sistemas encendidos** (`scripts/prueba-punta-a-punta.php`; Matrícula con `php -S 127.0.0.1:8000`, configuración de staging en caché para no tocar los `.env`):
    1. sincronización (6 matriculados);
    2. asignación, evaluaciones 40/60 y notas;
    3. cierre (actualiza el padrón por la API), aprobación y envío de la regular (11);
    4. reenvío → `repetida`;
    5. rectificatoria 11 → 14 enviada;
    6. regular tardía con otro código → **409**.

    En Matrícula: nota 14, aprobado, origen académico, `acta_codigo` RECT1; auditoría `registrar_nota` 11 y `corregir_nota` 11 → 14; la tardía no quedó guardada.
  - **Respaldo:** `respaldo:crear` y `respaldo:probar` en MariaDB → todas las tablas OK, 15 de 15 migraciones, `staging_acadprueba` vacía al terminar.
  - **Matrícula apagada:** no deja cerrar notas y la asignación sigue abierta. Con un acta aprobada sin enviar: intento 1 falla, el próximo queda en 15 min, el cron la deja «esperando su turno»; con Matrícula encendida y vencida la espera, se envía.
  - **IP:** por la IP de red con un token **válido** → 403 con la IP; el mismo token desde 127.0.0.1 → 200.
  - Limpieza: `config:clear` en los dos, servidor apagado, token borrado del scratchpad, `.env` idénticos (MD5). Las bases `staging_*` quedan para repetir la prueba.
- **2026-12-05 · Fase 7.9 — Paquetes y registro.** Fase 7 terminada.
  - `despliegue/sismatricula-actualizacion-8.zip`: cambios desde v1.4 hasta `74dfb44` (34 archivos, sin `tests/`) + `vendor/` sin dependencias de desarrollo. SHA-256 `5d07aa3d…5ce0`.
  - `despliegue/sisacademico-deploy.zip`: `ad8c6aa` sin `tests/`, `.env`, bases locales ni `scripts/prueba-punta-a-punta.php`. SHA-256 `8fb1b0f9…97d5`.
  - Los anteriores quedaron en el scratchpad de la sesión.
  - **Simulación en modo producción con las guías** (MariaDB):
    - v1.4 + zip de la act. 8 + cron «revisar» y «aplicar»;
    - instalación del Académico desde cero + cron de prueba de respaldo.
    - Todo OK (detalle en `REGISTRO_AUDITORIA.md` §14.1).
  - **Fallo encontrado:** `migrate --pretend` se cancela en producción sin `--force` (pide confirmación y el cron no responde). Corregido en `DESPLIEGUE.md` y `plan-mejoras.md` §20 (commit `ad8c6aa`).
  - Docker no estaba disponible para repetir la prueba en PHP 8.3; `platform_check.php` exige ≥ 8.2 en los dos paquetes.
  - `REGISTRO_AUDITORIA.md` §14 y §14.1 (y la copia de la raíz), y pendientes §10 al día.
- **2026-12-05 · Push a GitHub** (pedido del usuario): SisMatricula `eaee54a..b18ad0e` y SisAcademico `a7ca8c5..ba7bcde`. Los dos repos son privados; se revisó que lo subido no tuviera claves. Falta que el usuario pregunte a SomosHosting por SSH y `open_basedir`.
- **2026-12-05 · Despliegue 6.3 en curso.**
  - Parte A (usuario): zip extraído en `sisacademico`, subdominio `academico` con SSL y las bases creadas. Comprobado desde fuera: DNS 94.72.119.223, Let's Encrypt hasta el 2027-03-05, redirección a HTTPS, `/up` 200, `/.env` y logs 403, `/` 500 (falta el `.env`).
  - Paso 0, verificación del servidor: **sin fallas**. PHP 8.3.37; deshabilitadas `system, shell_exec, passthru, exec, show_source` (cron directos); API 404 (falta la act. 8); **por 127.0.0.1 no conecta** (TLS «wrong version number») → `MATRICULA_API_IP` vacío y `API_IPS_PERMITIDAS=127.0.0.1,::1,94.72.119.223`.
  - Siguiente: respaldo y act. 8 en Matrícula.
- **2026-12-05 · Actualización 8 en producción.** El usuario siguió los cron de la guía. «Revisar» mostró solo `000016` y `000017`, sin `drop`; «aplicar» (14:09 hora de Lima) migró y optimizó: TERMINÓ BIEN. Desde fuera: `/up` y `/login` 200, API 403 desde una IP no permitida, `/.env` bloqueado. Pendiente: verificación desde el servidor (API 401), token, `.env` del Académico, instalación y cron. Tag `v1.5` cuando se confirme.
- **2026-12-05 · Verificación desde el servidor tras la act. 8:** la API responde **401** por la URL pública (act. 8 instalada e IP permitida). Preparado `despliegue/env-academico-produccion.txt` (APP_KEY nueva; claves y token los pone el usuario en el servidor). Siguiente: token, `.env`, instalación y cron.
- **2026-12-05 · Académico instalado en producción** (`https://academico.navussync.com`). Token creado y `.env` puesto por el usuario. Primera instalación: 15 migraciones DONE; `academico:admin` falló por correo no válido y se repitió corregido. El usuario ya ingresó. Pendiente: sincronizar, 3 cron permanentes, usuarios, prueba de respaldo, limpieza y tags.
- **2026-12-05 · 6.3 Despliegue terminado.** En línea: `https://academico.navussync.com` y Matrícula con la act. 8.
  - Errores durante la puesta en marcha, ya resueltos: correo del administrador no válido; `MAIL_FROM_ADDRESS` vacío; faltaban privilegios sobre `USUARIO_acadprueba`.
  - Prueba de respaldo en producción: copia recibida por correo y «Restauración comprobada» (19 tablas, 15 migraciones). 3 cron permanentes creados por el usuario.
  - Sincronización: 5 programas y 180 cursos; **0 períodos y 0 matriculados** (Matrícula no devolvió ningún período): confirmar con el usuario.
  - Etiquetas locales: `v1.5` (SisMatricula `74dfb44`) y `v1.0` (SisAcademico `ad8c6aa`). Falta el OK para subirlas.
- **2026-12-05 · Push a GitHub** (pedido del usuario): commits del despliegue y etiquetas `v1.5` (SisMatricula) y `v1.0` (SisAcademico). Queda por confirmar: períodos en Matrícula (la sincronización dio 0), usuarios del Académico, limpieza en el hosting y rotación de claves.
- **2026-12-10 · Repositorios públicos** (pedido del usuario, para su CV). Antes se revisó **todo el historial** de los dos repos: sin `.env`, contraseñas, claves de API, tokens, bases ni respaldos; los datos demo son ficticios y el seeder no corre en producción. Por decisión del usuario se reemplazaron en los archivos actuales (sin reescribir el historial): usuario del hosting → `USUARIO`, nombre del servidor → «servidor compartido», correo del Administrador real → `CORREO_ADMIN` y el número de Yape personal → `900000000` (migración y prueba de Matrícula; en producción el valor está en la base y no cambia). Los valores viejos siguen en commits anteriores.

## Decisiones ya tomadas (no volver a preguntar)
- Proyecto **aparte** con BD propia, integrado por **API con token** (Sanctum en Matrícula).
- **Matrícula es el dueño** de programas, cursos, períodos, estudiantes y matrículas; el Académico los importa y solo tiene formularios propios para trabajar sin conexión.
- Alcance extra: **registro de evaluación ponderado, asistencia, recuperación y actas, sílabo y horarios**.
- Cada fase en commits separados, con pruebas en verde, y se confirma con el usuario antes de la siguiente.
- **Registrar cada tarea al terminarla** en la bitácora de este archivo (pedido del usuario, 2026-12-02).
- Matrícula local solo en períodos locales: en períodos del Sistema de Matrículas se matricula allá y llega al sincronizar (así las actas de la Fase 5 solo llevan estudiantes que Matrícula conoce).

---

## Plan aprobado

### Plan: Sistema Académico (docentes, asignación de cursos y notas) integrado con el Sistema de Matrículas

#### Context

Para otro curso, el usuario debe hacer un sistema con: registro de docentes, estudiantes, cursos y período lectivo; un formulario para asignar cursos a los docentes; que cada docente suba las notas de sus cursos; y matrícula. Pidió revisar si eso basta y que se integre con el Sistema de Matrículas (v1.4, en producción).

**Diagnóstico de lo pedido por el curso:** es una buena base, pero le faltan piezas que exigen la normativa y los reglamentos de los IESTP:
- **Normativa nacional (RVM 049-2022-MINEDU, Lineamientos Académicos Generales):** escala vigesimal, **nota mínima aprobatoria 13**; la evaluación ordinaria puede incluir **recuperación** según el reglamento interno; un módulo se aprueba solo si aprueba todas sus unidades didácticas.
- **Reglamentos de IESTP (práctica común, no norma nacional):** **más del 30 % de inasistencias = desaprobado por inasistencia (DPI, nota 00)**; fracción ≥ 0,5 a favor del estudiante; documentos oficiales: registro de evaluación y asistencia, **acta de evaluación** y **acta de recuperación**; el docente sube su **sílabo**.
- **Falta de integración:** sin ella, estudiantes, cursos y matrículas se registrarían dos veces.

**Hoy en Matrícula** no existe rol docente, ni asignación docente-curso, ni API. Las notas las registra Secretaría una por una con `NotaService::registrar()` (`sistema-matriculas/app/Services/NotaService.php`), que también aplica RB-11 (5 desaprobados pendientes → retirado). Esas notas alimentan la ficha de notas y la repitencia.

**Decisiones del usuario (2026-12-02):**
- **Proyecto aparte** con su propia BD, integrado por **API con token**.
- **Matrícula es el dueño** de estudiantes, cursos, períodos y matrículas. El académico los importa y tiene formularios propios solo para funcionar sin conexión.
- **Alcance extra:** registro de evaluación ponderado, asistencia, recuperación y actas, sílabo y horarios.

#### Arquitectura

```
Sistema de Matrículas (v1.5)                Sistema Académico (nuevo, v1.0)
 dueño de: programas, cursos,        API      dueño de: docentes, asignaciones, horarios,
 períodos, estudiantes, matrículas  <────>    sílabos, evaluación, asistencia, actas
 GET  /api/v1/...  (catálogos y matriculados) ──►  sincronización (comando + botón)
 POST /api/v1/actas (notas finales)  ◄──  envío del acta aprobada
     └─► NotaService::registrar() → ficha de notas, repitencia, RB-11
```

- Nuevo proyecto `ULTIMO PROYECTO/sistema-academico/`, con el mismo stack: Laravel 12, PHP 8.3, MySQL (`bd_academico`), AdminLTE 4 vía Composer, Blade, laravel-dompdf, PHPUnit con SQLite en memoria y Pint.
- Despliegue en un subdominio, p. ej. `academico.navussync.com`, en el mismo hosting Webuzo.
- **Seguridad de la API:**
  - Laravel Sanctum en Matrícula, con un usuario técnico `integracion` y un token con habilidades (`catalogos:leer`, `actas:enviar`).
  - HTTPS obligatorio, `throttle` y registro en `auditoria`.
  - **Minimización de datos (Ley 29733):** solo DNI, nombres, apellidos, programa y ciclo. Ni correo ni teléfono.

#### Fase 0 — API en el Sistema de Matrículas (actualización 8)

1. `php artisan install:api` (Sanctum + `routes/api.php`). Comando `integracion:token` que crea el usuario técnico y muestra el token una sola vez.
2. Endpoints de solo lectura en `app/Http/Controllers/Api/V1/`, con API Resources:
   - `GET /api/v1/programas`
   - `GET /api/v1/cursos?programa_id=&ciclo=`
   - `GET /api/v1/periodos`
   - `GET /api/v1/periodos/{periodo}/matriculados?curso_id=`: estudiantes con matrícula **confirmada** y detalle activo; incluye `tipo` (regular o repitencia).
3. `POST /api/v1/actas` → nuevo `ActaService` en Matrícula:
   - Recibe `{codigo, periodo_id, curso_id, tipo, notas:[{dni, nota}]}`.
   - Valida que el período no esté cerrado y que cada estudiante tenga `matricula_detalle` activo en ese curso y período.
   - En una transacción llama a `NotaService::registrar()` por cada estudiante, así se reutilizan RB-11, la auditoría y la ficha de notas.
   - Es **idempotente** por `codigo`: si se reenvía no duplica.
   - Responde el resultado por estudiante.
4. Migración en `notas`: `origen` (manual|academico) y `acta_codigo` nullable. En la ficha de estudiante de Secretaría se ve «Nota enviada por acta …».
5. `PeriodoService::vistaPreviaCierre()` (`app/Services/PeriodoService.php`) advierte de los cursos con matriculados sin acta recibida. Solo advierte, no bloquea.
6. Pruebas Feature: un token sin habilidad da 403; sin token, 401; matriculados solo confirmados; acta idempotente; un estudiante no matriculado se rechaza; un acta con 5 desaprobados dispara RB-11.

#### Fases 1 a 6 — Sistema Académico

**Modelo de datos (resumen):**
- `users`: roles `admin`, `jefe_academico` (Secretaría o Unidad Académica) y `docente`.
- `docentes`: user_id, dni, nombres, apellidos, especialidad, condición (nombrado/contratado), teléfono, estado.
- **Réplicas** con `ref_id` de Matrícula, `origen` (matricula|local) y `sincronizado_en`: `programas`, `cursos` (unidades didácticas: ciclo, créditos, horas), `periodos`, `estudiantes`, `matriculados` (estudiante, curso, período, tipo).
- `asignaciones`: periodo, curso, docente, sección (A por defecto), estado (abierta → cerrada → aprobada → enviada); único (periodo, curso, sección).
- `horarios`: asignación, día, hora_inicio, hora_fin, aula.
- `silabos`: asignación, archivo PDF privado, estado (pendiente/aprobado/observado), observación.
- Evaluación y asistencia:
  - `evaluaciones` (criterio o indicador de logro, peso %) y `calificaciones` (evaluación, estudiante, nota 0–20).
  - `sesiones` (fecha, tema) y `asistencias` (presente/tardanza/falta/justificada).
- `resultados`: promedio, % de inasistencia, recuperación, nota final, condición (aprobado/desaprobado/DPI).
- `actas`: código, tipo (regular/recuperación/rectificatoria), estado, PDF, `enviada_en`, respuesta de la API.
- `auditoria`.

**Reglas académicas (RA)**, configurables en `config/academico.php` porque varias dependen del reglamento interno:
- RA-01: escala 0–20; aprobado ≥ 13 (RVM 049-2022); la nota final se redondea a entero y ≥ 0,5 sube.
- RA-02: los pesos de las evaluaciones de una asignación suman 100 %.
- RA-03: más del 30 % de inasistencias (las justificadas no cuentan) → DPI, nota 00, sin recuperación.
- RA-04: recuperación solo para desaprobados con promedio dentro del rango configurable (por defecto 10–12); la nota de recuperación se registra en el acta de recuperación.
- RA-05: el docente solo ve y edita sus asignaciones, mientras la asignación esté abierta y el período activo.
- RA-06: flujo del acta.
  1. El docente cierra las notas y se genera el acta en borrador (PDF).
  2. El jefe académico la aprueba u observa.
  3. Si la aprueba, se envía a Matrícula.
  4. Una corrección posterior solo la hace el jefe, con motivo, mediante un acta rectificatoria que se reenvía.
- RA-07: un docente no tiene cruces de horario, un aula tampoco, y la carga horaria semanal tiene un máximo configurable.
- RA-08: solo se asignan cursos del período activo; el docente debe estar activo.

**Fases:**
1. **Base:** crear el proyecto.
   - Copiar los patrones de Matrícula: `AuditoriaService`, `ReglaNegocioException`, `RoleMiddleware`, `EnsureUserIsActive`, `SecurityHeaders`, el trait `EnumValues`, el layout `layouts/panel.blade.php` con `public/css/iestp.css`, `public/js/iestp.js` y el modo oscuro, el menú por gates de `AppServiceProvider` y la política de contraseñas.
   - Login, usuarios y CRUD de docentes (crea el usuario con rol docente y envía el enlace para crear la contraseña).
2. **Integración e importación:**
   - `MatriculaApiClient` (`Http::withToken()->retry()->timeout()`) y el comando `academico:sincronizar` (más un botón y una programación diaria): hace upsert por `ref_id`, es idempotente y muestra un resumen.
   - Pantallas de estudiantes, cursos y períodos: solo lectura si vienen de Matrícula; CRUD si son locales (modo sin conexión).
3. **Asignación de cursos:** formulario período → programa → ciclo → curso → docente + sección.
   - Horarios con validación de cruces y carga horaria.
   - El docente sube su sílabo en PDF y el jefe lo aprueba u observa.
   - Panel «Avance»: cursos sin docente, sílabos pendientes, notas sin cerrar.
4. **Docente:** «Mis cursos».
   - Configurar evaluaciones con sus pesos.
   - Grilla de calificaciones por estudiante, editable y con guardado por lotes.
   - Asistencia por sesión.
   - `CalculoNotasService` calcula promedio, DPI y condición.
   - Registro auxiliar en PDF.
5. **Recuperación y actas:** registrar la recuperación; cerrar notas → `ActaService` genera el PDF (código, firma del docente y visto bueno del jefe) → aprobación → `EnvioActaService` llama a `POST /api/v1/actas`.
   - El envío es idempotente, con reintento si Matrícula no responde.
   - El estado queda visible en el acta.
6. **Reportes y entrega:** consolidado de notas por curso y período, carga docente, asistencia por curso (PDF y CSV); README, `docs/DESPLIEGUE.md`, Pint, pruebas, despliegue y registro en `REGISTRO_AUDITORIA.md`.

#### Verificación

- **Matrícula:** `php artisan test`. Deben seguir pasando las 93 pruebas actuales más las nuevas de la API.
- **Académico:** pruebas Unit del `CalculoNotasService` (pesos, redondeo 12,5 → 13, DPI con 31 %, rango de recuperación) y pruebas Feature:
  - un docente no ve cursos ajenos (403);
  - cruce de horario rechazado;
  - el flujo del acta respeta sus estados;
  - el envío usa `Http::fake()` y es idempotente.
- **Extremo a extremo en local:** con `DemoSeeder`, Matrícula en `:8000` y Académico en `:8001`.
  1. Sincronizar.
  2. Asignar un curso a un docente.
  3. El docente registra evaluaciones, asistencia y notas.
  4. Cerrar y aprobar el acta, y enviarla.
  5. En Matrícula, comprobar la nota en la ficha del estudiante con origen «académico», la ficha de notas en PDF y RB-11. Reenviar el acta no la duplica.
- Capturas con el script de Chrome headless usado en esta sesión, para el informe del otro curso.

#### Entregables y orden

Fase 0 (Matrícula, actualización 8 con tag `v1.5`) → Fases 1 a 6 (Académico, tag `v1.0`). Cada fase se hace en commits separados con pruebas en verde y se confirma con el usuario antes de pasar a la siguiente, como en el proyecto de matrícula.
