<?php

/**
 * Verificación previa del hosting ANTES de desplegar el Sistema Académico.
 * No cambia nada ni lee el .env: solo comprueba y escribe un informe.
 *
 * En Webuzo, con un cron de un solo uso (ver docs/DESPLIEGUE.md §0):
 *   /usr/local/apps/php83/bin/php /home/USUARIO/verificar-servidor.php >> /home/USUARIO/verificacion.log 2>&1
 */
$matricula = getenv('MATRICULA_URL') ?: 'https://matriculas.navussync.com';
$academico = getenv('ACADEMICO_HOST') ?: 'academico.navussync.com';
$correo = getenv('SMTP_HOST') ?: 'mail.navussync.com';
$fallas = 0;

function linea(string $estado, string $texto): void
{
    global $fallas;
    if ($estado === 'FALLA') {
        $fallas++;
    }
    echo str_pad("[{$estado}]", 9).$texto.PHP_EOL;
}

function bytes(string $valor): int
{
    $n = (int) $valor;

    return match (strtolower(substr(trim($valor), -1))) {
        'g' => $n * 1024 ** 3, 'm' => $n * 1024 ** 2, 'k' => $n * 1024, default => $n,
    };
}

echo '== Verificación del servidor · '.date('Y-m-d H:i:s T').' =='.PHP_EOL;

// 1. PHP de la línea de comandos (el mismo que usan los cron).
linea(PHP_VERSION_ID >= 80200 ? 'OK' : 'FALLA', 'PHP '.PHP_VERSION.' (se necesita 8.2 o más; el paquete se probó con 8.3)');
$extensiones = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'tokenizer', 'xml', 'dom', 'ctype', 'curl', 'filter', 'session', 'iconv'];
$faltan = array_filter($extensiones, fn ($e) => ! extension_loaded($e));
linea($faltan === [] ? 'OK' : 'FALLA', 'Extensiones obligatorias'.($faltan ? ': faltan '.implode(', ', $faltan) : ''));
foreach (['gd' => 'imágenes en los PDF', 'zip' => 'respaldos', 'intl' => 'formato de fechas'] as $e => $para) {
    linea(extension_loaded($e) ? 'OK' : 'AVISO', "Extensión {$e} ({$para})".(extension_loaded($e) ? '' : ': no está; recomendable activarla'));
}
$memoria = ini_get('memory_limit');
linea($memoria === '-1' || bytes($memoria) >= 128 * 1024 ** 2 ? 'OK' : 'AVISO', "memory_limit = {$memoria} (recomendado 128M o más para los PDF)");
$bloqueadas = array_filter(array_map('trim', explode(',', (string) ini_get('disable_functions'))));
$criticas = array_intersect($bloqueadas, ['proc_open', 'exec', 'shell_exec', 'escapeshellarg']);
linea($criticas === [] ? 'OK' : 'AVISO', 'Funciones deshabilitadas: '.($bloqueadas ? implode(', ', $bloqueadas) : 'ninguna')
    .($criticas ? ' → usar los cron directos (no «schedule:run»)' : ''));

// 2. Espacio en disco.
$libre = @disk_free_space(getenv('HOME') ?: __DIR__);
linea($libre === false || $libre > 500 * 1024 ** 2 ? 'OK' : 'AVISO', 'Espacio libre: '.($libre === false ? 'no se pudo medir' : round($libre / 1024 ** 3, 1).' GB').' (el Académico ocupa ~100 MB y ~9 000 archivos)');

// 3. El servidor llega a la API de Matrícula por HTTPS (conexión «a sí mismo»).
$ch = curl_init(rtrim($matricula, '/').'/api/v1/programas');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['Accept: application/json']]);
$cuerpo = curl_exec($ch);
$codigo = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
$ip = curl_getinfo($ch, CURLINFO_PRIMARY_IP);
$tiempo = round(curl_getinfo($ch, CURLINFO_TOTAL_TIME), 2);
$error = curl_error($ch);
curl_close($ch);
if ($cuerpo === false) {
    linea('FALLA', "No se pudo conectar a {$matricula} desde el servidor: {$error}");
} elseif ($codigo === 401) {
    linea('OK', "API de Matrícula responde 401 sin token (actualización 8 instalada) · IP {$ip} · {$tiempo} s");
} elseif ($codigo === 404) {
    linea('AVISO', "El servidor llega a Matrícula ({$ip}, {$tiempo} s, certificado válido) pero /api/v1 da 404: falta subir la actualización 8");
} else {
    linea('FALLA', "La API de Matrícula respondió {$codigo} ({$ip})");
}

// 4. Subdominio del Académico (existe después de crearlo en Webuzo).
$ipAcademico = gethostbyname($academico);
linea($ipAcademico !== $academico ? 'OK' : 'AVISO', $ipAcademico !== $academico
    ? "{$academico} apunta a {$ipAcademico}" : "{$academico} todavía no existe en el DNS (normal si aún no se creó el subdominio)");

// 5. Correo saliente (SMTP 465 con TLS).
$smtp = @stream_socket_client("ssl://{$correo}:465", $n, $msg, 10);
if ($smtp) {
    $saludo = trim((string) fgets($smtp));
    fclose($smtp);
    linea(str_starts_with($saludo, '220') ? 'OK' : 'AVISO', "SMTP {$correo}:465 responde: ".substr($saludo, 0, 60));
} else {
    linea('AVISO', "No se pudo abrir SMTP {$correo}:465 ({$msg}); revisar MAIL_HOST/MAIL_PORT del .env de Matrícula");
}

echo PHP_EOL.($fallas ? "RESULTADO: {$fallas} FALLA(S). No desplegar hasta corregirlas." : 'RESULTADO: sin fallas. Se puede desplegar.').PHP_EOL;
