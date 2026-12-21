<?php 

namespace Backend\Http\Middleware;

use Backend\Http\Peticion;

interface IMiddleware{
    public function manejar(Peticion $peticion, callable $siguiente): void;
}

?>