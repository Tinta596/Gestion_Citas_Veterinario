<?php 

namespace Backend\Models;

use DateTime;

class Consulta{
    public function __construct(
        public ?int $Id,
        public ?int $IdCita,
        public ?string $Diagnostico,
        public ?string $Tratamiento,
        public ?float $Peso,
        public ?float $Temperatura,
        public ?string $Observaciones,
        public ?DateTime $Fecha,
    )
    {}
}

?>