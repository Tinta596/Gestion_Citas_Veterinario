<?php 

namespace Backend\Models;

use DateTime;

class Factura{

    public function __construct(
        public ?int $Id,
        public ?string $Numero,
        public ?int $IdCliente,
        public ?int $IdCita,
        public ?DateTime $Fecha,
        public ?float $Subtotal = 0.0,
        public ?float $Impuesto = 0.0,
        public ?float $Total = 0.0,
        public ?MetodoPago $MetodoPago = null,
        public ?Estado $Estado = Estado::PENDIENTE,
        /** @var DetalleFactura[] */
        public array $Detalles = []
    )
    {}
}

?>