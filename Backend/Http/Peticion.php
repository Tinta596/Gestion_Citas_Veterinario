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
        public readonly string $contentType,
        public readonly ?string $authorization = null
    )
    {}

    public static function desdeGlobales() : self
    {
        $ruta = rtrim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
        $json = json_decode(file_get_contents('php://input'), true);

        $encabezados = function_exists('getallheaders') ? getallheaders() : [];
        if (!is_array($encabezados)) {
            $encabezados = [];
        }
        $authorization = null;
        foreach ($encabezados as $nombre => $valor) {
            if (strtolower((string) $nombre) === 'authorization' && is_string($valor)) {
                $authorization = $valor;
                break;
            }
        }
        $authorization ??= $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? null;

        return new self(
            $_SERVER['REQUEST_METHOD'],
            $ruta === '' ? '/' : $ruta,
            is_array($json) ? $json : [],
            $_SERVER['CONTENT_TYPE'] ?? '',
            is_string($authorization) ? $authorization : null
        );
    }

    public function cuerpo(): array
    {
        return $this->cuerpo;
    }
}

?>
