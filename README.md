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

## Pruebas
```bash
php artisan test
vendor/bin/pint --test
```

## Avance
Ver `docs/TAREAS_SISTEMA_ACADEMICO.md` (fases 0 a 6, con bitácora de cada tarea).
