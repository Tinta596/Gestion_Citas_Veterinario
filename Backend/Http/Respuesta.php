<?php 

namespace Backend\Http;

use Backend\Models\AccesoDenegadoException;
use Backend\Models\SesionNoValidaException;
use Backend\Models\LoginBloqueadoException;
use InvalidArgumentException;
use PDOException;
use RuntimeException;
use Throwable;

class Respuesta{
    public static function json(mixed $datos, int $codigo = 200): never
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    public static function vacio(): never
    {
        http_response_code(204);
        header('Cache-Control: no-store');
        exit;
    }

    public static function pdf(string $contenido, string $nombre): never
    {
        // Fuera comillas, saltos de línea y separadores de ruta
        $limpio = preg_replace('/[\x00-\x1F\x7F"\\\\\/:*?<>|]+/u', '', $nombre) ?? '';
        $limpio = trim(preg_replace('/\s+/u', ' ', $limpio) ?? '');

        if ($limpio === '') {
            $limpio = 'documento.pdf';
        }

        // Versión sin tildes para navegadores antiguos
        $ascii = strtr($limpio, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
        ]);
        $ascii = preg_replace('/[^A-Za-z0-9._ -]/', '', $ascii) ?: 'documento.pdf';

        http_response_code(200);
        header('Content-Type: application/pdf');
        header(
            'Content-Disposition: attachment; filename="' . $ascii . '"; '
            . "filename*=UTF-8''" . rawurlencode($limpio)
        );
        header('Content-Length: ' . strlen($contenido));
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        echo $contenido;
        exit;
    }

    public static function error(Throwable $e): never
    {
        // El orden importa: casi todas heredan de RuntimeException
        if ($e instanceof LoginBloqueadoException) {
            header('Retry-After: ' . $e->segundosRestantes);
            self::json([
                'error' => $e->getMessage(),
                'retry_after' => $e->segundosRestantes,
            ], 429);
        }
        if ($e instanceof SesionNoValidaException) {
            self::json(['error' => $e->getMessage()], 401);
        }
        if ($e instanceof AccesoDenegadoException) {
            self::json(['error' => $e->getMessage()], 403);
        }
        if ($e instanceof InvalidArgumentException) {
            self::json(['error' => $e->getMessage()], 422);
        }
        if ($e instanceof PDOException) {
            // Un fallo de la base de datos no se muestra: traería nombres de tablas
            error_log((string) $e);
            self::json(['error' => 'Error interno'], 500);
        }
        if ($e instanceof RuntimeException) {
            self::json(['error' => $e->getMessage()], 409);
        }

        error_log((string) $e);
        self::json(['error' => 'Error interno'], 500);
    }
}

?>
