# Sistema Académico — IESTP «Espinar»

Gestión académica del período: **docentes**, asignación de cursos y horarios, sílabos, registro de evaluación y asistencia, recuperación y **actas** que se envían al **Sistema de Matrículas** por su API (`sistema-matriculas/docs/API.md`).

Laravel 12 · PHP 8.3 · MySQL · AdminLTE 4 · dompdf · PHPUnit.

## Roles
| Rol | Puede |
|---|---|
| Administrador | Todo, usuarios y auditoría |
| Jefe de Unidad Académica | Docentes, asignaciones, aprobación de sílabos y actas |
| Docente | Sus cursos: sílabo, asistencia, notas y cierre del acta |

## Instalación local
```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed          # datos demo; contraseña de todos: Academico2026
php artisan serve --port=8001
```
Usuarios demo: `admin@academico.test`, `jefe@academico.test`, `docente1@academico.test` … `docente4@academico.test`.

En producción el primer administrador se crea con `php artisan academico:admin correo@dominio` (muestra una contraseña temporal una sola vez).

## Integración con el Sistema de Matrículas
Matrícula es el dueño de programas, períodos, cursos, estudiantes y matrículas; el Académico los **importa** (`academico:sincronizar`, a diario a las 05:30 y con el botón «Sincronizar con Matrícula») y **devuelve las notas** en actas (`POST /api/v1/actas`).

**Al desplegar (una sola vez):**
1. Matrícula debe tener la API (actualización 8 o posterior). En su servidor: `php artisan migrate --force` y luego
   ```bash
   php artisan integracion:token "Sistema Académico"
   ```
   El token (`<id>|sismat_…`) se muestra **una sola vez**; en la base de Matrícula solo queda su hash.
2. En el `.env` del Académico (nunca en git):
   ```
   MATRICULA_API_URL=https://<dominio-de-matricula>/api/v1
   MATRICULA_API_TOKEN=<token>
   ```
   y `php artisan config:cache`.
3. Probar: `php artisan academico:sincronizar` debe listar programas, períodos y cursos. Un 401 es token mal copiado o revocado; un 403, token sin la habilidad necesaria.
4. Cron del hosting: `academico:reenviar-actas` cada 15 minutos y `academico:sincronizar` una vez al día (ver `docs/DESPLIEGUE.md` §7).

**Cambiar o revocar el token:** `php artisan integracion:token "Sistema Académico" --revocar` en Matrícula (desactiva el cliente y borra sus tokens), crear uno nuevo y actualizar el `.env`. Hágalo si el token se expuso.

**Qué pasa con las actas:** cada acta lleva un código único (`ACTA-<período>-<curso>-<sección>-R1`, `REC1` recuperación, `RECT1` rectificatoria). Reenviar la misma acta no duplica nada (Matrícula responde «repetida»); el mismo código con otras notas se rechaza (409); en Matrícula la última nota recibida reemplaza a la anterior. Si Matrícula no responde, el acta queda «Aprobada» con el error a la vista y se reintenta sola.

**Prueba local de punta a punta:** Matrícula en `:8000` (`php artisan serve`) con datos demo y una matrícula confirmada, el token en el `.env` del Académico con `MATRICULA_API_URL=http://127.0.0.1:8000/api/v1`, y el Académico en `:8001`.

## Reportes
Menú «Reportes» (Unidad Académica), cada uno en pantalla, PDF y CSV para Excel:
- **Consolidado de notas** por período, programa y ciclo. Usa la nota del acta aprobada; si el curso aún no tiene acta, la nota calculada sale marcada como provisional.
- **Carga docente**: cursos y horas semanales de cada docente, comparadas con el máximo.
- **Asistencia por curso**: sesiones, asistencia promedio, estudiantes en riesgo y DPI. El CSV trae el detalle por estudiante.

## Despliegue
Paso a paso en `docs/DESPLIEGUE.md`: Webuzo, subdominio, base de datos, `.env`, cron de un solo uso, token de Matrícula y actualizaciones. Antes de desplegar, lea `docs/ANALISIS_DESPLIEGUE.md` y corra `scripts/verificar-servidor.php` en el servidor. Las dependencias están fijadas a PHP 8.2 (`config.platform`) y el paquete se probó en PHP 8.3.

## Pruebas
```bash
php artisan test        # 95 pruebas
vendor/bin/pint --test
```

## Avance
Ver `docs/TAREAS_SISTEMA_ACADEMICO.md` (fases 0 a 6, con bitácora de cada tarea).
