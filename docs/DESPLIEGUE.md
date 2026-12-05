# Despliegue en hosting (Webuzo) — subdominio

Guía para publicar el Sistema Académico en un subdominio, por ejemplo `https://academico.navussync.com`, en el mismo hosting Webuzo del Sistema de Matrículas. No hace falta Composer ni npm en el servidor: el paquete ya trae `vendor/`.

> `USUARIO` es la cuenta del hosting (aparece en la ruta `/home/USUARIO/public_html`). PHP en Webuzo: `/usr/local/apps/php83/bin/php`.

> Análisis de las opciones (subdominio, carpeta, otro hosting) y riesgos: `docs/ANALISIS_DESPLIEGUE.md`.

### Cómo son los cron de un solo uso (sin SSH)

Todos siguen esta plantilla (Fase 7.7). `TAREA` cambia en cada paso:
```
cd CARPETA && [ ! -f storage/logs/TAREA.ok ] && mkdir storage/logs/TAREA.lock 2>/dev/null && ( date && PASO_1 && PASO_2 && touch storage/logs/TAREA.ok && echo "== TERMINÓ BIEN" || echo "== FALLÓ: revise el error de arriba (no se creó el .ok)" ) >> storage/logs/TAREA.log 2>&1
```
- `[ ! -f TAREA.ok ]`: si ya terminó bien, no vuelve a correr aunque el cron siga activo.
- `mkdir TAREA.lock`: crear una carpeta es atómico. Si una ejecución anterior sigue corriendo (por ejemplo, una migración lenta que dura más de 1 minuto) o **falló**, la siguiente no arranca. Así nunca corren dos a la vez ni se reintenta sola una migración rota. Se usa en lugar de `flock` porque no depende de que el hosting tenga ese programa.
- `&&` entre pasos (no `;`): si un paso falla, los siguientes no corren y **no** se crea el `.ok`. Con `;` el `.ok` se creaba aunque la migración hubiera fallado.
- **Si el log dice FALLÓ:** corrija la causa, borre la carpeta `storage/logs/TAREA.lock` (Administrador de archivos) y el cron vuelve a intentarlo al minuto siguiente.
- Al terminar: **borre el cron**, y después el `.ok`, la carpeta `.lock` y el `.log` (pueden tener contraseñas o tokens).

## 0. Antes de empezar: verificación del servidor y el Sistema de Matrículas

**Verificación previa (no cambia nada).** Sube `scripts/verificar-servidor.php` a `/home/USUARIO/` y ejecútalo con un cron de un solo uso:
```
cd /home/USUARIO && [ ! -f verificacion.ok ] && mkdir verificacion.lock 2>/dev/null && ( date && /usr/local/apps/php83/bin/php verificar-servidor.php && touch verificacion.ok && echo "== TERMINÓ BIEN" || echo "== FALLÓ" ) >> verificacion.log 2>&1
```
Revisa `verificacion.log` y borra el cron. Comprueba:
- la versión de PHP y las extensiones;
- que el servidor llegue a su propia API de Matrícula por HTTPS;
- el DNS del subdominio;
- el SMTP.

Si dice **FALLA**, no sigas. Al terminar, borra el script, el log, el `.ok` y la carpeta `verificacion.lock`.

El Académico usa la API v1 de Matrícula, así que primero:

1. Matrícula debe tener la **actualización 8 o posterior** (API v1). Comprobación: `https://matriculas.navussync.com/api/v1/programas` responde **401** en JSON, no 404. Si responde **403** («no permitido desde esta dirección»), la IP de quien prueba no está en la lista: es lo esperado desde una PC cualquiera.
2. En el `.env` de **Matrícula**, la API solo acepta las IP de esta lista (el propio servidor). Sin esta línea, el Académico recibe 403:
   ```dotenv
   API_IPS_PERMITIDAS=127.0.0.1,::1,94.72.119.223
   API_TOKEN_DIAS=90
   ```
   Luego `php artisan optimize` en Matrícula, con un cron de un solo uso (plantilla de arriba, `TAREA` = `optimize-api`).
   Vuelve a correr la verificación: «URL pública» debe dar **401**. Si da 403, el mensaje dice qué IP llegó: agrégala a la lista. Si «por 127.0.0.1» da 401, puedes usar `MATRICULA_API_IP=127.0.0.1` en el Académico y dejar la lista solo con `127.0.0.1,::1`.
3. Crea el token **en el servidor de Matrícula**. Vence a los 90 días: anota la fecha para rotarlo antes (paso 10).
   ```
   cd /home/USUARIO/sismatricula && [ ! -f storage/logs/token-academico.ok ] && mkdir storage/logs/token-academico.lock 2>/dev/null && ( date && /usr/local/apps/php83/bin/php artisan integracion:token "Sistema Académico" && touch storage/logs/token-academico.ok && echo "== TERMINÓ BIEN" || echo "== FALLÓ" ) >> storage/logs/token-academico.log 2>&1
   ```
   Espera 1 o 2 minutos y **borra la tarea cron**. Abre `storage/logs/token-academico.log`, copia el token (`N|sismat_…`) y la fecha de vencimiento, y **borra ese log**, el `.ok` y la carpeta `.lock`: el token da acceso a los datos de los estudiantes.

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
# Si verificar-servidor.php dijo «por 127.0.0.1 … se puede usar MATRICULA_API_IP=127.0.0.1»: la conexión no
# sale del servidor y en Matrícula basta API_IPS_PERMITIDAS=127.0.0.1,::1. Si no, dejar vacío.
MATRICULA_API_IP=

# Respaldo diario (paso 7)
RESPALDO_CORREO=
RESPALDO_PRUEBA_DB_DATABASE=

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
cd /home/USUARIO/sisacademico && [ ! -f storage/logs/instalacion.ok ] && mkdir storage/logs/instalacion.lock 2>/dev/null && ( date && /usr/local/apps/php83/bin/php artisan migrate --force && /usr/local/apps/php83/bin/php artisan academico:admin CORREO_DEL_ADMIN "Administrador" && /usr/local/apps/php83/bin/php artisan optimize && touch storage/logs/instalacion.ok && echo "== TERMINÓ BIEN" || echo "== FALLÓ" ) >> storage/logs/instalacion.log 2>&1
```

> En la **primera** instalación **no** se usa `migrate --isolated`: esa opción guarda su candado en la tabla de caché, que todavía no existe, y falla (comprobado). En las actualizaciones sí se usa (paso 9).

1. Espera 1 o 2 minutos y **borra la tarea cron**.
2. En `storage/logs/instalacion.log` comprueba que las migraciones digan DONE, que termine en «TERMINÓ BIEN» y copia la **contraseña temporal**. Luego **borra el log**, el `.ok` y la carpeta `.lock`.
3. En producción **no** se cargan datos demo: el seeder se niega a correr.

## 7. Tareas programadas permanentes

Tres cron directos, el mismo estilo que Matrícula. Corren el comando solo cuando toca, en vez de arrancar Laravel cada minuto:

```
*/15 * * * * cd /home/USUARIO/sisacademico && /usr/local/apps/php83/bin/php artisan academico:reenviar-actas >> storage/logs/reenvio.log 2>&1
30 5 * * *   cd /home/USUARIO/sisacademico && /usr/local/apps/php83/bin/php artisan academico:sincronizar >> storage/logs/sincronizacion.log 2>&1
15 2 * * *   cd /home/USUARIO/sisacademico && /usr/local/apps/php83/bin/php artisan respaldo:crear >> storage/logs/respaldo.log 2>&1
```

- **Reenvío** (cada 15 minutos): reintenta las actas aprobadas que Matrícula no recibió, con espera creciente (15, 30, 60… min) y un máximo de intentos (`ACTAS_MAX_INTENTOS`, 12). Después se detiene y avisa por correo al jefe académico y al administrador. Tiene su propio candado: si una ejecución tarda, la siguiente no la pisa.
- **Sincronización** (una vez al día): importa programas, períodos, cursos y matriculados. Da igual si el servidor usa hora UTC o de Lima: las 05:30 de uno u otro caen de madrugada en Perú, y sincronizar dos veces no duplica nada. **Durante la matrícula** cambie la hora por `30 */6 * * *` (cada 6 horas). Además, al cerrar las notas de un curso se actualiza la lista de ese curso.
- **Respaldo** (diario): base de datos en `.sql.gz` y sílabos en `.zip` en `storage/app/respaldos` (quedan 14 de cada uno), con copia por correo a `RESPALDO_CORREO` y aviso si falla. Agregue al `.env`:
  ```dotenv
  RESPALDO_CORREO=correo-de-respaldos@...
  ```
  **Prueba de restauración** (al instalar y luego una vez al mes): cree en Webuzo una segunda base **vacía** (p. ej. `USUARIO_acadprueba`, con el mismo usuario), póngala en el `.env` y ejecute `respaldo:probar` con un cron de un solo uso. Debe terminar en «Restauración comprobada». La base de prueba queda vacía al terminar.
  ```dotenv
  RESPALDO_PRUEBA_DB_DATABASE=USUARIO_acadprueba
  ```

Alternativa: un solo cron cada minuto con `php artisan schedule:run`. Solo funciona si el hosting no deshabilita `proc_open`; la verificación del paso 0 lo indica.

## 8. Puesta en marcha y comprobación

1. Entra a `https://academico.navussync.com` con el administrador y cambia la contraseña.
2. **Sincronizar con Matrícula** → «Sincronizar ahora». Deben aparecer programas, períodos y cursos.
   - 401: token mal copiado, vencido o revocado.
   - 403 «IP de este servidor»: falta la IP en `API_IPS_PERMITIDAS` de Matrícula (paso 0).
   - 403: token sin la habilidad necesaria.
   - «No se pudo conectar»: revisa `MATRICULA_API_URL`.
3. **Usuarios y roles**: crea al jefe de Unidad Académica. **Docentes**: registra a cada docente (se le envía el enlace para crear su contraseña).
4. `https://academico.navussync.com/.env` y `/storage/logs/laravel.log` deben dar 403 o 404.
5. Registra `https://academico.navussync.com/up` en un monitor gratuito (UptimeRobot).

## 9. Actualizar a una versión nueva

1. **Respaldo**: además del automático, exporta la base desde Webuzo (phpMyAdmin → Exportar) y copia la carpeta del proyecto.
2. Sube el zip de la actualización y extráelo encima, sin tocar `.env` ni `storage/`.
3. **Primero, ver qué haría la migración** (no cambia nada). Cron de un solo uso (cambia N):
   ```
   cd /home/USUARIO/sisacademico && [ ! -f storage/logs/revisar-N.ok ] && mkdir storage/logs/revisar-N.lock 2>/dev/null && ( date && /usr/local/apps/php83/bin/php artisan optimize:clear && /usr/local/apps/php83/bin/php artisan migrate --pretend --force && touch storage/logs/revisar-N.ok && echo "== TERMINÓ BIEN" || echo "== FALLÓ" ) >> storage/logs/revisar-N.log 2>&1
   ```
   Borra el cron y lee `revisar-N.log`: lista el SQL de cada migración pendiente. El `--force` hace falta porque en producción Laravel pide confirmación y el cron no puede responder (se cancelaría). Con `--pretend` igual no cambia nada. Si ves un `drop` o un cambio que no esperabas, **no sigas** y consulta.
4. **Aplicar**, con `--isolated` (si por error corren dos a la vez, solo una migra):
   ```
   cd /home/USUARIO/sisacademico && [ ! -f storage/logs/actualizacion-N.ok ] && mkdir storage/logs/actualizacion-N.lock 2>/dev/null && ( date && /usr/local/apps/php83/bin/php artisan migrate --force --isolated && /usr/local/apps/php83/bin/php artisan optimize && touch storage/logs/actualizacion-N.ok && echo "== TERMINÓ BIEN" || echo "== FALLÓ" ) >> storage/logs/actualizacion-N.log 2>&1
   ```
5. Revisa el log (debe terminar en «TERMINÓ BIEN»), **borra el cron**, borra los `.ok`, `.lock` y `.log`, y prueba en línea.

## 10. Rotar el token (antes de que venza, o si se expuso)

El token vence a los 90 días. Rotación sin cortar el servicio (cada paso, con un cron de un solo uso de la plantilla):

1. En Matrícula: `php artisan integracion:token "Sistema Académico"`. Crea uno nuevo; **el anterior sigue valiendo**.
2. En el Académico: el token nuevo en `MATRICULA_API_TOKEN` del `.env` y `php artisan optimize`.
3. Probar: «Sincronizar ahora» en el Académico debe funcionar.
4. En Matrícula: `php artisan integracion:token "Sistema Académico" --revocar-anteriores`. Queda solo el nuevo.

Para ver qué tokens hay y cuándo vencen: `integracion:token "Sistema Académico" --listar`.

**Si el token se filtró** (emergencia): `integracion:token "Sistema Académico" --revocar` corta el acceso al instante (desactiva el cliente y borra todos sus tokens). Después siga los pasos 1 y 2. Mientras tanto, las actas aprobadas quedan pendientes y se reenvían solas cuando el token vuelve a funcionar, salvo que lleguen al máximo de intentos (entonces se usa «Reintentar envío»).
