<?php

namespace Backend\Models;

class Veterinario
{
    public function __construct(
        public ?int $Id = null,
        public ?int $IdUsuario = null,
        public ?string $NombreCompleto = null,
        public ?string $Email = null,
        public ?string $Telefono = null,
        public ?string $Especialidad = null,
        public ?string $TarjetaProfesional = null,
        public ?Rol $Rol = null,
        public bool $IsActivo = true
    ) {}
}