<?php

namespace App\Exceptions;

use DomainException;

/** Se lanza cuando una operación viola una regla de negocio (RB-xx). */
class ReglaNegocioException extends DomainException {}
