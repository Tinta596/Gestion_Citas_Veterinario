<?php

namespace Backend\Interfaces;

use Backend\Models\Cita;
use Backend\Models\EstadoCita;
use DateTimeInterface;

interface ICita
{
    public function crearCita(Cita $cita, int $duracionMin): Cita;

    public function obtenerPorId(int $idCita): ?Cita;

    /** @return Cita[] */
    public function obtenerPorVeterinario(
        int $idVeterinario,
        ?DateTimeInterface $desde = null,
        ?DateTimeInterface $hasta = null
    ): array;

    /** @return Cita[] */
    public function obtenerPorCliente(int $idCliente): array;

    /** @return Cita[] */
    public function obtenerTodas(): array;

    public function asignarVeterinario(int $idCita, int $idVeterinario, int $duracionMin): Cita;

    public function actualizarEstadoCita(int $idCita, EstadoCita $estado): void;

    /** @return array<int, array{FechaHora: string, DuracionMin: int|string}> */
    public function obtenerOcupados(int $idVeterinario, DateTimeInterface $desde, DateTimeInterface $hasta): array;
}
