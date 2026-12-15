<?php

namespace Backend\Interfaces;

use Backend\Models\Servicio;

interface IServicio
{
    public function agregarServicio(Servicio $servicio): Servicio;
    public function actualizarServicio(Servicio $servicio): Servicio;
    public function obtenerPorId(int $idServicio): ?Servicio;
    public function cambiarEstado(int $idServicio, bool $activo): Servicio;
    public function actualizarPrecio(int $idServicio, float $precio): Servicio;

    /** @return Servicio[] */
    public function obtenerTodos(bool $soloActivos = true): array;
}