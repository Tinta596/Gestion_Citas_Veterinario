<?php

namespace Backend\Interfaces;

use Backend\Models\Receta;

interface IReceta
{
    public function agregarReceta(Receta $receta): Receta;
    public function actualizarReceta(Receta $receta): Receta;
    public function cancelarReceta(int $idReceta, string $motivoCancelacion): Receta;
    public function obtenerPorId(int $idReceta): ?Receta;

    /** @return Receta[] */
    public function obtenerPorMascota(int $idMascota): array;
}