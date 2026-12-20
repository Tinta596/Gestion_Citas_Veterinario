<?php 

namespace Backend\Models;

use Backend\Models\EstadoCita;
use DateTime;

class Cita{
    public function __construct(
        public ?int $Id,
        public ?int $idCliente,
        public ?int $IdMascota,
        public ?int $IdVeterinario,
        public ?int $IdServicio,
        public ?DateTime $FechaHora,
        public ?string $Motivo,
        public ?EstadoCita $estadoCita = EstadoCita::PENDIENTE
    )
    {}
}

?>