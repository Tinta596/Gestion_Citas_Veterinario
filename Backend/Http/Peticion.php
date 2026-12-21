<?php 

namespace Backend\Http;

use Backend\Models\Usuario;

class Peticion
{
    public ?Usuario $usuario = null;
    public array $parametros = [];

    public function __construct(
        public readonly string $metodo,
        public readonly string $ruta,
        private array $cuerpo,
        public  readonly string $contentType        
    )
    {}

    public static function desdeGlobales() : self
    {
        $ruta = rtrim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
        $json = json_decode(file_get_contents('php://input'), true);

        return new self(
            $_SERVER['REQUEST_METHOD'],
            $ruta === '' ? '/' : $ruta,
            is_array($json) ? $json : [],
            $_SERVER['CONTENT_TYPE'] ?? ''
        );
    }

    public function cuerpo(): array
    {
        return $this->cuerpo;
    }
}

?>