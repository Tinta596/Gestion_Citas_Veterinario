<?php

namespace Backend\Interfaces;

interface IHistoriaClinica
{
    public function corregirConsulta(int $idConsulta, string $diagnostico, string $tratamiento, int $idUsuario, string $motivo): void;

    /** @return \Backend\Models\ConsultaHistorial[] */
    public function obtenerCambios(int $idConsulta): array;
}