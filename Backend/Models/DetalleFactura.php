<?php

namespace Backend\Models;

class DetalleFactura
{
    public function __construct(
        public ?int $Id = null,
        public ?int $IdFactura = null,
        public ?int $IdServicio = null,
        public ?string $Descripcion = null,
        public int $Cantidad = 1,
        public float $PrecioUnitario = 0
    ) {}

    public function subtotal(): float
    {
        return round($this->Cantidad * $this->PrecioUnitario, 2);
    }
}