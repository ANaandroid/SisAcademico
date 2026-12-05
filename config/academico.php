<?php

/*
 * Configuración del Sistema Académico. Las reglas académicas (RA) que dependen del reglamento
 * interno del instituto se ajustan aquí o en el .env, sin tocar el código.
 */
return [
    'institucion' => env('ACADEMICO_INSTITUCION', 'IESTP «ESPINAR»'),

    'correo_en_cola' => (bool) env('CORREO_EN_COLA', false),

    // Integración con el Sistema de Matrículas (Fase 2). El token se crea allá con «php artisan integracion:token».
    'matricula' => [
        'url' => env('MATRICULA_API_URL', 'http://127.0.0.1:8000/api/v1'),
        'token' => env('MATRICULA_API_TOKEN'),
        'timeout' => (int) env('MATRICULA_API_TIMEOUT', 15),
        // Fase 7.8: IP a la que se conecta en vez de la del DNS (CURLOPT_RESOLVE), p. ej. 127.0.0.1 si ambos
        // sistemas están en el mismo servidor. Se mantiene el nombre del host, así el certificado sigue siendo válido.
        'ip' => env('MATRICULA_API_IP'),
        // Fase 7.5: el cron reintenta un acta como mucho este número de veces, esperando 15, 30, 60… minutos
        // (tope: reintento_max_minutos). Luego se detiene y avisa por correo al jefe académico y al administrador.
        'max_intentos' => (int) env('ACTAS_MAX_INTENTOS', 12),
        // Fase 7.6: cada cuántas horas se sincroniza (24 = una vez al día a las 05:30; durante la matrícula, 6).
        'sincronizar_cada_horas' => (int) env('SINCRONIZAR_CADA_HORAS', 24),
        'reintento_minutos' => 15,
        'reintento_max_minutos' => 360,
    ],

    // Fase 7.4: respaldo diario («php artisan respaldo:crear») y prueba de restauración («respaldo:probar»).
    'respaldos' => [
        'conservar' => (int) env('RESPALDO_CONSERVAR', 14),   // copias de cada tipo que quedan en el servidor
        'correo' => env('RESPALDO_CORREO'),                    // copia fuera del servidor (vacío = no se envía)
        'correo_max_mb' => (int) env('RESPALDO_CORREO_MAX_MB', 15),
        'directorio' => env('RESPALDO_DIRECTORIO'),            // relativo al proyecto; vacío = storage/app/respaldos
    ],

    'reglas' => [
        'nota_minima' => 0,
        'nota_maxima' => 20,
        'nota_aprobatoria' => 13,          // RA-01: RVM 049-2022-MINEDU
        'inasistencia_maxima' => 30,       // RA-03: más de este % de faltas → DPI (nota 00)
        // RA-03: cuántas tardanzas equivalen a una falta (0 = las tardanzas no cuentan como falta).
        'tardanzas_por_falta' => (int) env('TARDANZAS_POR_FALTA', 0),
        'recuperacion_desde' => (int) env('RECUPERACION_DESDE', 10), // RA-04
        'recuperacion_hasta' => (int) env('RECUPERACION_HASTA', 12),
        'carga_horaria_maxima' => (int) env('CARGA_HORARIA_MAXIMA', 24), // RA-07: horas semanales por docente
    ],
];
