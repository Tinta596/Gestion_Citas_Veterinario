<?php 

namespace Backend\Models;

use DateTimeImmutable;

class Mascota{
    public function __construct(
        public ?int $id,
        public ?int $usuario_Id,
        public ?string $nombre_Mascota,
        public ?string $especie,
        public ?string $raza,
        public ?Sexo $sexo,
        public DateTimeImmutable $fechaNacimiento,
        public ?float $peso,
    )
    {}
}

?>