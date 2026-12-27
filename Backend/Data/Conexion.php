<?php

declare(strict_types=1);

namespace Backend\Data;

use PDO;
use PDOException;
use RuntimeException;

final class Conexion
{
    private const VARIABLES_REQUERIDAS = [
        'DB_HOST',
        'DB_PORT',
        'DB_NAME',
        'DB_USER',
        'DB_PASS',
        'JWT_SECRET',
    ];

    private static ?PDO $instancia = null;

    private function __construct() {}

    public static function configuracion(): array
    {
        $configuracion = self::cargarEnv();
        self::validarVariables($configuracion);
        return $configuracion;
    }

    public static function conectar(): PDO
    {
        if (self::$instancia instanceof PDO) {
            return self::$instancia;
        }

        $env = self::cargarEnv();

        self::validarVariables($env);

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $env['DB_HOST'],
            $env['DB_PORT'],
            $env['DB_NAME']
        );

        try {
            self::$instancia = new PDO(
                $dsn,
                (string) $env['DB_USER'],
                (string) $env['DB_PASS'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_STRINGIFY_FETCHES  => false,
                    PDO::ATTR_PERSISTENT         => false,
                ]
            );

            return self::$instancia;

        } catch (PDOException $e) {
            throw new RuntimeException(
                'Error al conectar con la base de datos: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    private static function cargarEnv(): array
    {
        $rutaEnv = dirname(__DIR__, 1) . DIRECTORY_SEPARATOR . '.env';

        if (!is_file($rutaEnv) || !is_readable($rutaEnv)) {
            throw new RuntimeException(
                "No se encontró o no se puede leer el archivo .env en: {$rutaEnv}"
            );
        }

        $lineas = file($rutaEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lineas === false) {
            throw new RuntimeException(
                'No se pudo leer el archivo .env. Revisa los permisos del archivo.'
            );
        }

        $env = [];

        foreach ($lineas as $linea) {
            $linea = trim($linea);

            // Ignora líneas vacías o comentarios
            if ($linea === '' || str_starts_with($linea, '#')) {
                continue;
            }

            // Divide solo en el primer '=' para no romper contraseñas que contengan '='
            [$clave, $valor] = array_pad(explode('=', $linea, 2), 2, '');
            $clave = trim($clave);
            $valor = trim($valor);

            // Quita comillas exteriores simples o dobles si fueron usadas
            if (
                strlen($valor) >= 2 &&
                (
                    (str_starts_with($valor, '"') && str_ends_with($valor, '"')) ||
                    (str_starts_with($valor, "'") && str_ends_with($valor, "'"))
                )
            ) {
                $valor = substr($valor, 1, -1);
            }

            $env[$clave] = $valor;
        }

        return $env;
    }

    private static function validarVariables(array $env): void
    {
        foreach (self::VARIABLES_REQUERIDAS as $variable) {
            if (!array_key_exists($variable, $env)) {
                throw new RuntimeException(
                    "Falta configurar la variable {$variable} en .env"
                );
            }

            // DB_PASS puede estar vacío (XAMPP por defecto), el resto no.
            if ($variable !== 'DB_PASS' && trim((string) $env[$variable]) === '') {
                throw new RuntimeException(
                    "La variable {$variable} está vacía en .env"
                );
            }
        }
    }
}
