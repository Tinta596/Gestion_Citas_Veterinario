<?php

namespace Backend\Http\Middleware;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Models\Rol;

class ExigeRol implements IMiddleware
{
    /** @var Rol[] */
    private array $roles;

    public function __construct(Rol ...$roles)
    {
        $this->roles = $roles;
    }

    public function manejar(Peticion $p, callable $siguiente): void
    {
        // Debe ir después de ExigeSesion: aquí ya hay un usuario cargado
        if ($p->usuario === null || !in_array($p->usuario->rol, $this->roles, true)) {
            Respuesta::json(['error' => 'No tienes permiso para esta acción'], 403);
        }

        $siguiente($p);
    }
}
?>