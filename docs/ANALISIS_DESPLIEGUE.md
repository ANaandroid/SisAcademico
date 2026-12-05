# Análisis: la mejor forma de desplegar el Sistema Académico

> **Actualización 2026-12-03:** un profesional revisó este plan. Aprobó la arquitectura, pero pidió corregir antes 9 puntos: orden de actas, cliente en `previa()`, allowlist de IP y caducidad del token, respaldo del Académico, reintentos con límite, paginación, cron con `&&` y `flock`, y una prueba en MariaDB. Detalle y estado: «Fase 7» en `TAREAS_SISTEMA_ACADEMICO.md`. **2026-12-05:** la Fase 7 está casi terminada. Los cron de un solo uso siguen ahora una plantilla segura: `&&` entre pasos, un candado con `mkdir` y `--pretend` antes de migrar en las actualizaciones. Usar siempre los comandos de `DESPLIEGUE.md` y de `plan-mejoras.md` §20, no los de versiones anteriores de este documento.

Fecha: 2026-12-02. Se basa en lo que ya funciona con Matrícula y en una revisión del hosting desde fuera (DNS, cabeceras y certificado). Los pasos concretos están en `docs/DESPLIEGUE.md`.

## 1. El hosting, tal como está hoy

| Dato | Valor | Cómo se supo |
|---|---|---|
| Proveedor y panel | SomosHosting, panel **Webuzo**, servidor `serverw100.somoshosting.com` | DNS `ns1/ns2.somoshosting.com`, saludo SMTP |
| IP | `94.72.119.223`. La comparten `navussync.com`, `matriculas.`, `nery.` y `mail.` | DNS |
| Servidor web | Apache. Lee también los `.htaccess` de las carpetas superiores a `public/` | Cabecera `Server` y el error AH00124 de Matrícula |
| PHP | 8.3 en `/usr/local/apps/php83/bin/php` (cron y web) | Despliegue de Matrícula |
| Acceso | **Sin SSH/terminal**: los comandos van por cron de un solo uso | Despliegue de Matrícula |
| DNS | Lo administra el hosting: al crear un subdominio en Webuzo se crea solo su registro. No hay comodín (`*.navussync.com` no existe) | `academico.` y un nombre al azar no resuelven |
| Correo | Exim en el mismo servidor, SMTP 465 con TLS. SPF con la IP, DKIM publicado, DMARC `p=none` | DNS y conexión SMTP |
| Matrícula | `/home/USUARIO/sismatricula`, fuera de `public_html`, raíz `.../public`. HSTS sin `includeSubDomains`. Cookie de sesión solo para su subdominio | Cabeceras HTTP |
| API de Matrícula | Todavía **no** está en línea: `/api/v1/programas` da 404. Falta la actualización 8 | Prueba desde fuera |

## 2. Opciones evaluadas

| Opción | Veredicto | Por qué |
|---|---|---|
| **A. Subdominio `academico.navussync.com` en el mismo hosting** | ✅ **Recomendada** | Es igual a Matrícula, que ya funciona. Laravel necesita que la raíz web sea `public/`, y el subdominio lo permite sin trucos. Tiene su propio certificado, su propia cookie (no se mezclan sesiones) y sus propios registros de acceso. El DNS se crea solo. No cuesta nada más. |
| B. Carpeta `navussync.com/academico` | ❌ | La raíz web sería `public_html` y habría que reescribir rutas con `.htaccess`, justo lo que causó el bucle de redirecciones en Matrícula. La cookie compartiría dominio con la página principal, y es más fácil dejar expuestos `.env` o `storage/`. |
| C. Dentro de la misma aplicación de Matrícula | ❌ | Se descartó al inicio: el Académico es un sistema aparte, integrado por API (decisión del 2026-12-02). |
| D. Otro hosting o un VPS | ❌ por ahora | Cuesta más y obliga a administrar otro servidor. No ganas aislamiento real: la API viajaría igual por internet. En el mismo servidor la llamada a la API apenas sale de la máquina (baja latencia). Lo único que se pierde es que, si el hosting cae, caen los dos, pero sin Matrícula el Académico tampoco sirve. |
| E. Otro dominio (p. ej. un dominio del instituto) | ⏸️ Más adelante | Si el IESTP te da un subdominio oficial, solo se agrega en Webuzo y se cambia `APP_URL`. No se toca el código. |

**Nombre del subdominio:** `academico` va a juego con `matriculas` y deja claro para qué sirve. Otros nombres como `docentes` o `notas` solo describen una parte del sistema.

## 3. Arquitectura en el servidor

```
navegador ──HTTPS──► matriculas.navussync.com ──► /home/USUARIO/sismatricula/public ──► BD USUARIO_matriculas (usuario propio)
navegador ──HTTPS──► academico.navussync.com  ──► /home/USUARIO/sisacademico/public  ──► BD USUARIO_academico  (usuario propio)
                                                   │
                                                   └──HTTPS + token (Bearer)──► matriculas.navussync.com/api/v1
cron: reenviar actas cada 15 min · sincronizar a diario (cada 6 h durante la matrícula) · respaldo diario · (Matrícula: sus propios cron)
```

- **Dos bases de datos y dos usuarios de BD.** Cada sistema solo puede tocar su propia base. Una contraseña filtrada no expone la otra base, y cada una se respalda y restaura por separado.
- **APP_KEY distinto** en cada sistema y **sin `SESSION_DOMAIN`**: las sesiones no se cruzan.
- **La API se llama por su nombre público con HTTPS**, aunque esté en el mismo servidor. Así se valida el certificado y no hay que tocar la configuración de red. El script de verificación comprueba que el servidor pueda «llamarse a sí mismo». Si no pudiera, hay un plan B: forzar la IP con `CURLOPT_RESOLVE`; se agrega solo si hace falta.

## 4. Problemas que encontré y ya corregí

| # | Problema | Qué habría pasado | Corrección |
|---|---|---|---|
| 1 | Las dependencias del Académico exigían **PHP ≥ 8.4.1** (Symfony 8). En la PC hay PHP 8.4 y el hosting tiene 8.3 | **Error 500 en todas las páginas** («Composer detected issues in your platform») | `config.platform.php = 8.2.0`, igual que Matrícula. Bajaron 7 paquetes a Symfony 7.4. Las **95 pruebas pasan en PHP 8.3.37** (contenedor oficial) |
| 2 | Puse un `.htaccess` en la raíz del proyecto, copiado de Matrícula | El mismo **bucle de redirecciones (500, AH00124)** que tuvo Matrícula | Eliminado. La guía dice no ponerlo |
| 3 | Un cron cada minuto con `schedule:run` | Arranca Laravel 1 440 veces al día. Además, si el hosting bloquea `proc_open`, no funciona | Tres cron directos (reenvío cada 15 min, sincronización y respaldo diarios), como en Matrícula |

Revisé también el zip de la **actualización 8 de Matrícula**: no trae `.htaccess` ni `.env`, y sus dependencias aceptan PHP 8.2. Está bien.

## 5. Lo que solo se puede comprobar dentro del servidor

`scripts/verificar-servidor.php` lo comprueba con un cron de un solo uso. No cambia nada ni lee contraseñas:

- versión de PHP y extensiones (`pdo_mysql`, `mbstring`, `dom`, `gd`, …);
- `memory_limit` y funciones deshabilitadas;
- espacio libre;
- que el servidor llegue por HTTPS a su propia API de Matrícula;
- el DNS del subdominio;
- el SMTP.

**En el panel de Webuzo revisa también los límites del plan:** cuántos subdominios y bases de datos permite, cuántos archivos (inodos) y cuánto espacio. El Académico suma una base, un subdominio, unos 100 MB y unos 9 000 archivos. La subida de 28 MB ya funcionó con el zip de Matrícula.

## 6. Seguridad y datos personales

- El **token de la API** da lectura de datos de estudiantes y permite enviar notas. Va solo en el `.env`. Después de copiarlo, borra el log donde aparece. Si se filtra, se revoca (DESPLIEGUE §10).
- Hoy la API de Matrícula acepta llamadas desde cualquier IP con token válido (límite de 120 por minuto). **Refuerzo opcional:** aceptar solo la IP del propio servidor (`94.72.119.223`). Así, aunque el token se filtre, no serviría desde fuera. Se agrega a la actualización 8 si lo apruebas.
- **Ley 29733:** el Académico guarda DNI, nombres, notas y asistencia. Debe figurar en el aviso de privacidad (ya hay uno) y en la inscripción del banco de datos que tiene pendiente la institución.
- **Respaldos:** Matrícula tiene `respaldo:crear` diario. El Académico todavía no. Mientras tanto, exporta su base desde phpMyAdmin antes de cada cambio. **Recomendación:** agregar el mismo comando de respaldo diario al Académico antes de usarlo con notas reales.

## 7. Orden recomendado y vuelta atrás

| Paso | Qué | Afecta a Matrícula | Si algo sale mal |
|---|---|---|---|
| 1 | Verificación previa (script) | No | No se despliega hasta corregir |
| 2 | **Respaldo de Matrícula** (base + carpeta) | No | — |
| 3 | Actualización 8 de Matrícula, en un horario sin uso | Sí, ~1 min | Restaurar carpeta y base del paso 2. Las migraciones solo **agregan** tablas y una columna |
| 4 | Verificación otra vez: la API debe responder 401 | No | — |
| 5 | Token (cron único; vence a los 90 días) | No | Revocar con `--revocar` |
| 6 | Subdominio, SSL, base, `.env` y zip del Académico | No | Borrar el subdominio y la carpeta; Matrícula no se entera |
| 7 | Instalación (cron único) y los tres cron permanentes | No | — |
| 8 | Prueba en línea | Solo lectura | — |

**Cuidado con la prueba en línea:** Matrícula ya está en **producción real**. En el Académico en línea se puede sincronizar, asignar cursos, registrar notas y cerrar, pero **no apruebes un acta de prueba**: al aprobarla se envía y **escribe notas reales** en Matrícula. Las pruebas de envío ya se hicieron en local, contra la API real con datos demo. En línea, el primer acta que se apruebe debe ser una de verdad.

## 8. Decisiones que necesito de ti

1. ¿El subdominio es `academico.navussync.com`? (recomendado)
2. ¿Agrego el refuerzo de **solo la IP del servidor** en la API de Matrícula? Iría en la actualización 8, antes de subirla.
3. ¿Agrego el **respaldo diario** del Académico antes de desplegar?
