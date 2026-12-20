<?php

declare(strict_types=1);

require_once __DIR__ . '/../Data/Conexion.php';

use Backend\Data\Conexion;

try {
    $pdo = Conexion::conectar();
    echo "Conexión exitosa a la base de datos.";
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage();
}
