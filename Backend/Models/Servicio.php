<?php 

namespace Backend\Models;

class Servicio{
    public function __construct(
        public ?int $Id = null,
        public ?string $Nombre = '',
        public ?string $Descripcion = '',
        public ?string $DuracionServicio = '',
        public ?float $Precio = null,
        public ?bool $IsActivo = false
    ){}
}

?>