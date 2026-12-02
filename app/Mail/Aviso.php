<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso por correo con la plantilla institucional (cuenta, contraseña, actas). */
class Aviso extends Mailable
{
    use Queueable, SerializesModels;

    /** @param list<string> $lineas */
    public function __construct(
        public string $asunto,
        public string $nombre,
        public array $lineas,
        public ?string $url = null,
        public ?string $boton = null,
        public ?string $nota = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'IESTP-ESPINAR · '.$this->asunto);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.aviso');
    }
}
