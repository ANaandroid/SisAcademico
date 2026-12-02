<?php

namespace App\Services;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * Envío de correos. Con CORREO_EN_COLA=true el correo va a la cola (lo envía el cron de queue:work)
 * y la pantalla no espera al servidor SMTP; por defecto se envía en el momento.
 */
class NotificacionService
{
    public static function enviar(string $correo, Mailable $mensaje): void
    {
        $pendiente = Mail::to($correo);
        config('academico.correo_en_cola') ? $pendiente->queue($mensaje) : $pendiente->send($mensaje);
    }
}
