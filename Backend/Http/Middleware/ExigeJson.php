<?php

namespace Backend\Http\Middleware;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;

class ExigeJson implements IMiddleware
{
    public function manejar(Peticion $p, callable $siguiente): void
    {
        $conCuerpo = in_array($p->metodo, ['POST', 'PUT', 'PATCH', 'DELETE'], true);

        if ($conCuerpo && !str_starts_with(strtolower($p->contentType), 'application/json')) {
            Respuesta::json(['error' => 'El Content-Type debe ser application/json'], 415);
        }

        $siguiente($p);
    }
}

?>