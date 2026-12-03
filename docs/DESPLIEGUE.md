# Despliegue en hosting (Webuzo) — subdominio

Guía para publicar el Sistema Académico en un subdominio, por ejemplo `https://academico.navussync.com`, en el mismo hosting Webuzo del Sistema de Matrículas. No hace falta Composer ni npm en el servidor: el paquete ya trae `vendor/`.

> `USUARIO` es la cuenta del hosting (aparece en la ruta `/home/USUARIO/public_html`). PHP en Webuzo: `/usr/local/apps/php83/bin/php`.

> Análisis de las opciones (subdominio, carpeta, otro hosting) y riesgos: `docs/ANALISIS_DESPLIEGUE.md`.

## 0. Antes de empezar: verificación del servidor y el Sistema de Matrículas

**Verificación previa (no cambia nada).** Sube `scripts/verificar-servidor.php` a `/home/USUARIO/` y ejecútalo con un cron de un solo uso:
```
[ ! -f /home/USUARIO/verificacion.ok ] && ( /usr/local/apps/php83/bin/php /home/USUARIO/verificar-servidor.php ; touch /home/USUARIO/verificacion.ok ) >> /home/USUARIO/verificacion.log 2>&1
```
Revisa `verificacion.log` y borra el cron. Comprueba:
- la versión de PHP y las extensiones;
- que el servidor llegue a su propia API de Matrícula por HTTPS;
- el DNS del subdominio;
- el SMTP.

Si dice **FALLA**, no sigas. Al terminar, borra el script, el log y el `.ok`.

El Académico usa la API v1 de Matrícula, así que primero:

1. Matrícula debe tener la **actualización 8 o posterior** (API v1). Comprobación: `https://matriculas.navussync.com/api/v1/programas` responde **401** en JSON, no 404.
2. Crea el token **en el servidor de Matrícula**. Sin SSH, usa una tarea cron de un solo uso:
   ```
   cd /home/USUARIO/sismatricula && [ ! -f storage/logs/token-academico.ok ] && ( /usr/local/apps/php83/bin/php artisan integracion:token "Sistema Académico" ; touch storage/logs/token-academico.ok ) >> storage/logs/token-academico.log 2>&1
   ```
   Espera 1 o 2 minutos y **borra la tarea cron**. Abre `storage/logs/token-academico.log`, copia el token (`1|sismat_…`) y **borra ese log**: el token da acceso a los datos de los estudiantes.

## 1. Requisitos

| Elemento | Valor |
|---|---|
| PHP | 8.3 (8.2 a 8.4 funcionan) |
| Extensiones | `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `dom`, `gd` (PDF) |
| Base de datos | MySQL 8 o MariaDB 10.4+, **otra base**, distinta de la de Matrícula |
| SSL | Let's Encrypt con **Forzar HTTPS** |

## 2. Generar el paquete (en la PC de desarrollo)

Las dependencias están fijadas a PHP 8.2 (`config.platform.php` en `composer.json`), así que funcionan en el PHP 8.3 del hosting aunque la PC tenga una versión más nueva. **No** quites esa línea.

```bash
composer install --no-dev --optimize-autoloader
zip -r ../despliegue/sisacademico-deploy.zip . -x ".env" ".git/*" "tests/*" "node_modules/*" "storage/logs/*.log" "storage/app/private/*" "database/*.sqlite" ".phpunit.result.cache"
composer install   # vuelve a las dependencias de desarrollo
```

## 3. Subir y crear el subdominio

1. **Administrador de archivos**: crea `/home/USUARIO/sisacademico`, **fuera** de `public_html`, igual que `sismatricula`. Así nada del proyecto, salvo `public/`, queda expuesto en la web.
   - **No** pongas un `.htaccess` en la raíz del proyecto. En este hosting provocó un bucle de redirecciones (error 500, AH00124) en Matrícula, porque Apache también lee el `.htaccess` de la carpeta superior a `public/`.
2. Sube `sisacademico-deploy.zip` y **extráelo** ahí. Da permisos 775 a `storage/` y `bootstrap/cache/`, con sus subcarpetas.
3. **Dominio → Subdominios → Agregar**: `academico` de `navussync.com`, con la raíz del documento en `/home/USUARIO/sisacademico/public`.
4. **MultiPHP Manager**: PHP 8.3 para el subdominio. **SSL**: emite el certificado y activa **Forzar HTTPS**.

## 4. Base de datos

**Base de datos → Administrar**:

1. Crea `USUARIO_academico` con cotejamiento `utf8mb4_unicode_ci`.
2. Crea un usuario **nuevo** (p. ej. `USUARIO_acad`) con contraseña segura y **todos los privilegios solo sobre esa base**. No reutilices el usuario de Matrícula: si se filtra la clave de un sistema, la base del otro queda a salvo.

## 5. `.env` en el servidor

Crea `/home/USUARIO/sisacademico/.env`:

```dotenv
APP_NAME="Sistema Académico"
APP_ENV=production
APP_KEY=                # php artisan key:generate --show (en la PC de desarrollo)
APP_DEBUG=false
APP_URL=https://academico.navussync.com
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
APP_TIMEZONE=America/Lima

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=USUARIO_academico
DB_USERNAME=USUARIO_academico
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
CORREO_EN_COLA=false

# Correo saliente: copie MAIL_HOST, MAIL_PORT, MAIL_SCHEME, MAIL_USERNAME, MAIL_PASSWORD y
# MAIL_FROM_ADDRESS tal como están en el .env de Matrícula (misma cuenta de correo).
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=
MAIL_SCHEME=
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="${APP_NAME}"

# Integración con el Sistema de Matrículas (paso 0)
MATRICULA_API_URL=https://matriculas.navussync.com/api/v1
MATRICULA_API_TOKEN=

# Reglamento interno (opcional; estos son los valores por defecto)
RECUPERACION_DESDE=10
RECUPERACION_HASTA=12
CARGA_HORARIA_MAXIMA=24
```

> El `.env` **nunca** se sube al repositorio.
>
> **No** pongas `SESSION_DOMAIN`. Así la cookie de sesión vale solo para `academico.navussync.com` y no se mezcla con la de Matrícula. El `APP_KEY` debe ser **distinto** del de Matrícula.

## 6. Crear las tablas y el primer administrador

Sin SSH, con un cron de un solo uso. Cambia el correo por el del administrador real:

```
cd /home/USUARIO/sisacademico && [ ! -f storage/logs/instalacion.ok ] && ( /usr/local/apps/php83/bin/php artisan migrate --force && /usr/local/apps/php83/bin/php artisan academico:admin CORREO_DEL_ADMIN "Administrador" && /usr/local/apps/php83/bin/php artisan optimize ; touch storage/logs/instalacion.ok ) >> storage/logs/instalacion.log 2>&1
```

1. Espera 1 o 2 minutos y **borra la tarea cron**.
2. En `storage/logs/instalacion.log` comprueba que las migraciones digan DONE y copia la **contraseña temporal**. Luego **borra el log**.
3. En producción **no** se cargan datos demo: el seeder se niega a correr.

## 7. Tareas programadas permanentes

Dos cron directos, el mismo estilo que Matrícula. Corren el comando solo cuando toca, en vez de arrancar Laravel cada minuto:

```
*/15 * * * * cd /home/USUARIO/sisacademico && /usr/local/apps/php83/bin/php artisan academico:reenviar-actas >> storage/logs/reenvio.log 2>&1
0 6 * * *    cd /home/USUARIO/sisacademico && /usr/local/apps/php83/bin/php artisan academico:sincronizar >> storage/logs/sincronizacion.log 2>&1
```

- **Reenvío** (cada 15 minutos): reintenta las actas aprobadas que Matrícula no recibió. Si no hay pendientes, no hace nada.
- **Sincronización** (una vez al día): importa programas, períodos, cursos y matriculados. Da igual si el servidor usa hora UTC o de Lima: las 06:00 de uno u otro caen de madrugada en Perú, y sincronizar dos veces no duplica nada.

Alternativa: un solo cron cada minuto con `php artisan schedule:run`. Solo funciona si el hosting no deshabilita `proc_open`; la verificación del paso 0 lo indica.

## 8. Puesta en marcha y comprobación

1. Entra a `https://academico.navussync.com` con el administrador y cambia la contraseña.
2. **Sincronizar con Matrícula** → «Sincronizar ahora». Deben aparecer programas, períodos y cursos.
   - 401: token mal copiado o revocado.
   - 403: token sin la habilidad necesaria.
   - «No se pudo conectar»: revisa `MATRICULA_API_URL`.
3. **Usuarios y roles**: crea al jefe de Unidad Académica. **Docentes**: registra a cada docente (se le envía el enlace para crear su contraseña).
4. `https://academico.navussync.com/.env` y `/storage/logs/laravel.log` deben dar 403 o 404.
5. Registra `https://academico.navussync.com/up` en un monitor gratuito (UptimeRobot).

## 9. Actualizar a una versión nueva

1. **Respaldo**: exporta la base desde Webuzo (phpMyAdmin → Exportar) y copia la carpeta del proyecto.
2. Sube el zip de la actualización y extráelo encima, sin tocar `.env` ni `storage/`.
3. Cron de un solo uso (cambia N):
   ```
   cd /home/USUARIO/sisacademico && [ ! -f storage/logs/actualizacion-N.ok ] && ( /usr/local/apps/php83/bin/php artisan optimize:clear && /usr/local/apps/php83/bin/php artisan migrate --force && /usr/local/apps/php83/bin/php artisan optimize ; touch storage/logs/actualizacion-N.ok ) >> storage/logs/actualizacion-N.log 2>&1
   ```
4. Revisa el log, **borra el cron** y prueba en línea.

## 10. Cambiar el token (si se expuso)

1. En Matrícula, con un cron de un solo uso: `php artisan integracion:token "Sistema Académico" --revocar`. Desactiva el cliente y borra sus tokens.
2. Crea uno nuevo como en el paso 0.
3. Pon el token nuevo en el `.env` del Académico y ejecuta `php artisan optimize` (cron de un solo uso).

Mientras tanto, las actas aprobadas quedan pendientes y se reenvían solas cuando el token vuelve a funcionar.
