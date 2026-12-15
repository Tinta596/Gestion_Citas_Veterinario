<?php 


Namespace Backend\Models;

Class Usuario{
    public function __construct(
        public ?int $id = null,
        public ?string $nombre_Completo = '',
        public ?string $email = '',
        public ?string $password_Hash = '',
        public ?string $telefono = '',
        public ?Rol $rol = Rol::CLIENTE,
        public ?bool $isActivo = false
    ){}
}

?>