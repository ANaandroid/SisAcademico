<?php

namespace App\Exceptions;

/** El Sistema de Matrículas no respondió o rechazó la petición. El mensaje se puede mostrar al usuario. */
class MatriculaApiException extends ReglaNegocioException
{
    public function __construct(string $mensaje, public readonly ?int $estado = null, public readonly array $respuesta = [])
    {
        parent::__construct($mensaje);
    }
}
