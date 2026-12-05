<?php

namespace App\Mail;

use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Fase 7.4: copia del respaldo diario de la base de datos fuera del servidor. */
class RespaldoBaseDatos extends Mailable
{
    public function __construct(public string $ruta) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'IESTP-ESPINAR · Respaldo del Sistema Académico '.now()->format('d/m/Y'));
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>Respaldo automático de la base de datos del Sistema Académico IESTP-ESPINAR.</p>'
            .'<p>Para restaurarlo: phpMyAdmin → base de datos → <b>Importar</b> → elegir el archivo <code>.sql.gz</code> adjunto. '
            .'Para comprobarlo sin tocar producción: <code>php artisan respaldo:probar archivo.sql.gz</code> contra una base de prueba.</p>'
            .'<p>Guárdelo en un lugar seguro: contiene notas y datos personales de los estudiantes.</p>');
    }

    public function attachments(): array
    {
        return [Attachment::fromPath($this->ruta)->withMime('application/gzip')];
    }
}
