<?php 

namespace Backend\Models;

use DateTime;

class Factura{
    public function __construct(
        public ?int $id,
        public ?int $numero,
        public ?int $id_cliente,
        public ?int $id_cita,
        public ?DateTime $fecha,
        public ?float $subtotal = 0.0,
        public ?float $impuesto = 0.0,
        public ?float $total = 0.0,
        public ?MetodoPago $metodo_pago = null,
        public ?Estado $estado = Estado::PENDIENTE
    )
    {}
}

?>