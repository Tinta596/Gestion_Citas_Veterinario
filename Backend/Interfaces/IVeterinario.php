<?php

namespace Backend\Interfaces;

use Backend\Models\Cita;
use Backend\Models\EstadoCita;
use Backend\Models\HorarioVeterinario;
use Backend\Models\Veterinario;
use DateTime;

interface IVeterinario{
    public function obtenerPorId(int $id): ?Veterinario;
    public function listar(): array;
    public function registrar(Veterinario $veterinario, string $password): Veterinario;
    public function actualizar(Veterinario $veterinario): bool;
    public function eliminar(int $id): bool;

    public function obtenerHorarios(int $idVeterinario): array;
    public function asignarHorario(HorarioVeterinario $horario): HorarioVeterinario;

    public function obtenerCitas(int $idVeterinario): array;
    public function crearCita(Cita $cita, int $idCliente, int $duracionMin): Cita;
    public function actualizarEstadoCita(int $idCita, EstadoCita $estado): bool;
    public function cancelarCita(int $idCita): bool;
    public function verDisponibilidad(int $idVeterinario, DateTime $fecha, int $duracionMinutos): array;
}

?>