<?php 

namespace Backend\Models;

use DateTimeImmutable;

class Mascota{
    public function __construct(
        public ?int $id,
        public ?int $idCliente,
        public ?string $nombre_Mascota,
        public ?string $especie,
        public ?string $raza,
        public ?Sexo $sexo = null,
        public ?DateTimeImmutable $fechaNacimiento,
        public ?float $peso,
    )
    {}
}

?>
