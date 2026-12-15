<?php

namespace Backend\Models;

use DateTime;

class ConsultaHistorial
{
    public function __construct(
        public ?int $Id,
        public int $IdConsulta,
        public int $IdUsuario,
        public array $DatosAnteriores,
        public string $Motivo,
        public ?DateTime $Fecha = null
    ) {}
}