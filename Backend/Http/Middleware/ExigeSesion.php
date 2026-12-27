<?php

namespace Backend\Http\Middleware;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Models\SesionNoValidaException;
use Backend\Services\AuthServices;

class ExigeSesion implements IMiddleware
{
    public function __construct(private AuthServices $auth) {}

    public function manejar(Peticion $p, callable $siguiente): void
    {
        try {
            $p->usuario = $this->auth->usuarioActual($p->authorization ?? '');
        } catch (SesionNoValidaException) {
            Respuesta::json(['error' => 'Debes iniciar sesión'], 401);
        }

        $siguiente($p);
    }
}

?>
