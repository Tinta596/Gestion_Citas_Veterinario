<?php 

namespace Backend\Models;

use DateTime;

class Receta {
    public function __construct(
        public ?int $Id, 
        public ?int $ConsultaId, 
        public ?string $Indicaciones, 
        public ?DateTime $fecha
    )
    {}
}

?>