<?php

spl_autoload_register(function (string $clase): void {
    // Backend\Data\Conexion -> Backend/Data/Conexion.php
    $ruta = dirname(__DIR__, 2) . '/' . str_replace('\\', '/', $clase) . '.php';
    if (file_exists($ruta)) {
        require_once $ruta;
    }
});