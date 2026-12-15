<?php

namespace Backend\Models;

use DateTime;

class RecetaDetalle
{
    public function __construct(
        public ?int $Id = null,
        public ?int $RecetaId = null,
        public ?string $Medicamento = null,
        public ?float $DosisCantidad = null,
        public ?EstadoDosis $DosisUnidad = null,
        public ?int $FrecuenciaHoras = null,
        public ?int $DuracionDias = null,
        public EstadoDetalle $Estado = EstadoDetalle::ACTIVO,
        public ?string $MotivoSuspension = null,
        public ?DateTime $FechaSuspension = null
    ) {}
}