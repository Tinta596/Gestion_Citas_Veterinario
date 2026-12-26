<?php 

namespace Backend\Http;

use Backend\Http\Middleware\IMiddleware;
use Backend\Http\Middleware\ExigeSesion;

class Router
{
    private array $rutas = [];

    public function agregar(string $metodo,string $patron ,callable $accion, array $middleware): void
    {
        $this->rutas[] = compact('metodo','patron','accion','middleware');
    }

    /** Registra una ruta que debe cargar la sesión antes de ejecutar otros controles. */
    public function agregarProtegida(
        string $metodo,
        string $patron,
        callable $accion,
        ExigeSesion $exigeSesion,
        array $middleware = []
    ): void {
        $this->agregar($metodo, $patron, $accion, [$exigeSesion, ...$middleware]);
    }

    public function despachar(Peticion $p) :void
    {
        foreach($this->rutas as $r){
            if($r['metodo'] !== $p->metodo){
                continue;
            }

            $regex = '#^' . preg_replace('#\{(\w+)}#','(?<$1>[^/]+)',$r['patron']) . '$#';
            if (preg_match($regex, $p->ruta, $m)){
                $p->parametros = array_filter($m, 'is_string',ARRAY_FILTER_USE_KEY);
                $this->ejecutar($r, $p);
                return;
            }
        }
        Respuesta::json(['error' => 'Ruta no encontrada'], 404);
    }

    private function ejecutar(array $ruta, Peticion $p): void
    {
        $cadena = array_reduce(
            array_reverse($ruta['middleware']),
            fn(callable $siguiente, IMiddleware $mw) => fn(Peticion $p) => $mw->manejar($p, $siguiente),
            $ruta['accion']
        );

        $cadena($p);
    }
}

?>
