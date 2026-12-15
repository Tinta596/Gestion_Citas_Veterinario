<?php 

namespace Backend\Models;

use DateTimeImmutable;

class HorarioVeterinario{
    public function __construct(
        public ?int $Id,
        public ?int $IdVeterinario,
        public ?int $DiaSemana,
        public ?DateTimeImmutable $HorarioInicio,
        public ?DateTimeImmutable $HorarioFin
    )
    {}
}

?>