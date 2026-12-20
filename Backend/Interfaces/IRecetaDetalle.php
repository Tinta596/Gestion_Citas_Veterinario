<?php 

namespace Backend\Interfaces;

use Backend\Models\RecetaDetalle;

interface IRecetaDetalle{
    public function agregarDetalle(RecetaDetalle $detalle): RecetaDetalle;
    public function actualizarDetalle(RecetaDetalle $detalle): RecetaDetalle;
    public function suspenderDetalle(int $idDetalle, string $motivo): RecetaDetalle;
    public function obtenerPorId(int $idDetalle): ?RecetaDetalle;
    public function obtenerPorReceta(int $idReceta): array;
    public function recetaPerteneceACliente(int $idReceta, int $idCliente): bool;
}

?>