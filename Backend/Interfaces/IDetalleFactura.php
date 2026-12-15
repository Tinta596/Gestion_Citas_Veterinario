<?php

namespace Backend\Interfaces;

use Backend\Models\DetalleFactura;

interface IDetalleFactura
{
    public function agregarDetalle(DetalleFactura $detalle): DetalleFactura;
    public function actualizarDetalle(DetalleFactura $detalle): DetalleFactura;
    public function eliminarDetalle(int $idDetalle): bool;

    /** @return DetalleFactura[] */
    public function obtenerPorFactura(int $idFactura): array;
}