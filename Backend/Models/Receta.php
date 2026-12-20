<?php 

namespace Backend\Models;

use DateTime;

class Receta {
    public function __construct(
        public ?int $Id, 
        public ?int $ConsultaId, 
        public ?string $Indicaciones,
        public ?array $Detalles, 
        public ?DateTime $Fecha,
        public ?EstadoReceta $Estado,
        public ?string $MotivoCancelacion,
    )
    {}
}

?>