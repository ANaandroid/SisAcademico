<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;

    /** Lo importado del Sistema de Matrículas se corrige allá y se vuelve a sincronizar (Matrícula es el dueño). */
    protected function soloLocal(Model $modelo): void
    {
        abort_if(
            method_exists($modelo, 'esDeMatricula') && $modelo->esDeMatricula(),
            403,
            'Este registro viene del Sistema de Matrículas: corríjalo allá y vuelva a sincronizar.'
        );
    }
}
