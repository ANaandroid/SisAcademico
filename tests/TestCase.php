<?php

namespace Tests;

use App\Enums\Rol;
use App\Models\Docente;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function usuario(Rol $rol): User
    {
        return User::factory()->rol($rol)->create();
    }

    protected function docente(array $datos = []): Docente
    {
        static $n = 0;
        $n++;
        $usuario = User::factory()->rol(Rol::DOCENTE)->create();

        return $usuario->docente()->create($datos + [
            'dni' => str_pad((string) (40000000 + $n), 8, '0', STR_PAD_LEFT),
            'nombres' => 'Docente '.$n,
            'apellidos' => 'Prueba',
            'condicion' => 'contratado',
        ]);
    }
}
