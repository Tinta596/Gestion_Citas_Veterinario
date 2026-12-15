<?php

namespace Backend\Data;

use PDO;
use RuntimeException;

class Conexion
{
    public static function conectar(): PDO
    {
        $env = parse_ini_file(dirname(__DIR__, 2) . '/.env');

        if ($env === false) {
            throw new RuntimeException('No se pudo leer el archivo .env');
        }

        $dsn = "mysql:host={$env['DB_HOST']};port={$env['DB_PORT']};dbname={$env['DB_NAME']};charset=utf8mb4";

        return new PDO($dsn, $env['DB_USER'], $env['DB_PASS'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
}