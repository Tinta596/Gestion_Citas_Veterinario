<?php

namespace Backend\Services;

use Backend\Interfaces\ICita;
use Backend\Interfaces\IMascota;
use Backend\Interfaces\IServicio;
use Backend\Interfaces\IVeterinario;
use Backend\Models\AccesoDenegadoException;
use Backend\Models\Cita;
use Backend\Models\EstadoCita;
use Backend\Models\Rol;
use Backend\Models\Usuario;
use Backend\Models\Veterinario;
use InvalidArgumentException;
use RuntimeException;

class CitaServices
{
    public function __construct(
        private ICita $citas,
        private IMascota $mascotas,
        private IServicio $servicios,
        private IVeterinario $veterinarios
    ) {}

    public function crear(Usuario $usuario, Cita $cita): Cita
    {
        $this->exigirUsuarioActivo($usuario);
        if ($usuario->rol !== Rol::CLIENTE) {
            throw new AccesoDenegadoException('Solo un cliente puede solicitar una cita');
        }
        if ($cita->IdMascota === null || $cita->IdMascota <= 0) {
            throw new InvalidArgumentException('El id de la mascota no es válido');
        }

        $mascota = $this->mascotas->obtenerPorId($cita->IdMascota);
        if ($mascota === null || $mascota->idCliente !== $usuario->id) {
            throw new RuntimeException('Mascota no encontrada');
        }

        if ($cita->IdServicio === null || $cita->IdServicio <= 0) {
            throw new InvalidArgumentException('El id del servicio no es válido');
        }
        $servicio = $this->servicios->obtenerPorId($cita->IdServicio);
        if ($servicio === null || !$servicio->IsActivo) {
            throw new RuntimeException('Servicio no encontrado o inactivo');
        }

        if ($cita->FechaHora === null || $cita->FechaHora <= new \DateTime()) {
            throw new InvalidArgumentException('La fecha de la cita debe ser futura');
        }

        $motivo = trim($cita->Motivo ?? '');
        if ($motivo === '' || mb_strlen($motivo) > 500) {
            throw new InvalidArgumentException('El motivo es obligatorio y admite hasta 500 caracteres');
        }

        if ($cita->IdVeterinario !== null) {
            $this->exigirVeterinarioActivo($cita->IdVeterinario);
        }

        $cita->idCliente = $usuario->id;
        $cita->Motivo = $motivo;
        $cita->estadoCita = EstadoCita::PENDIENTE;

        return $this->citas->crearCita($cita, $this->duracionEnMinutos($servicio->DuracionServicio));
    }

    /** @return Cita[] */
    public function listar(Usuario $usuario): array
    {
        $this->exigirUsuarioActivo($usuario);

        if ($usuario->rol === Rol::CLIENTE) {
            return $this->citas->obtenerPorCliente($usuario->id);
        }
        if ($usuario->rol === Rol::ADMIN) {
            return $this->citas->obtenerTodas();
        }

        $veterinario = $this->veterinarioDeUsuario($usuario);
        return $this->citas->obtenerPorVeterinario($veterinario->Id);
    }

    public function obtenerPorId(Usuario $usuario, int $idCita): ?Cita
    {
        $this->exigirUsuarioActivo($usuario);
        if ($idCita <= 0) {
            throw new InvalidArgumentException('El id de la cita no es válido');
        }

        $cita = $this->citas->obtenerPorId($idCita);
        if ($cita === null) {
            return null;
        }

        if ($usuario->rol === Rol::ADMIN || $cita->idCliente === $usuario->id) {
            return $cita;
        }

        if ($usuario->rol === Rol::VETERINARIO) {
            $veterinario = $this->veterinarioDeUsuario($usuario);
            if ($cita->IdVeterinario === $veterinario->Id) {
                return $cita;
            }
        }

        return null;
    }

    public function asignarVeterinario(Usuario $usuario, int $idCita, int $idVeterinario): Cita
    {
        $this->exigirRol($usuario, Rol::ADMIN, 'asignar veterinarios a citas');
        if ($idCita <= 0) {
            throw new InvalidArgumentException('El id de la cita no es válido');
        }

        $cita = $this->citas->obtenerPorId($idCita);
        if ($cita === null) {
            throw new RuntimeException('Cita no encontrada');
        }
        if ($cita->estadoCita !== EstadoCita::PENDIENTE) {
            throw new InvalidArgumentException('Solo se puede asignar un veterinario a una cita pendiente');
        }

        $servicio = $this->servicioActivo($cita->IdServicio);
        $this->exigirVeterinarioActivo($idVeterinario);

        return $this->citas->asignarVeterinario(
            $idCita,
            $idVeterinario,
            $this->duracionEnMinutos($servicio->DuracionServicio)
        );
    }

    public function cambiarEstado(Usuario $usuario, int $idCita, EstadoCita $nuevoEstado): Cita
    {
        $this->exigirUsuarioActivo($usuario);
        if ($idCita <= 0) {
            throw new InvalidArgumentException('El id de la cita no es válido');
        }

        $cita = $this->citas->obtenerPorId($idCita);
        if ($cita === null) {
            throw new RuntimeException('Cita no encontrada');
        }

        if ($usuario->rol === Rol::CLIENTE) {
            if ($cita->idCliente !== $usuario->id || $nuevoEstado !== EstadoCita::CANCELADA) {
                throw new AccesoDenegadoException('Solo puedes cancelar tus propias citas');
            }
        } elseif ($usuario->rol === Rol::VETERINARIO) {
            $veterinario = $this->veterinarioDeUsuario($usuario);
            if ($cita->IdVeterinario !== $veterinario->Id) {
                throw new AccesoDenegadoException('La cita no está asignada a este veterinario');
            }
        } elseif ($usuario->rol !== Rol::ADMIN) {
            throw new AccesoDenegadoException('No tienes permiso para cambiar el estado de la cita');
        }

        $estadosPermitidos = match ($cita->estadoCita) {
            EstadoCita::PENDIENTE => [EstadoCita::CONFIRMADA, EstadoCita::CANCELADA],
            EstadoCita::CONFIRMADA => [EstadoCita::ATENDIDA, EstadoCita::CANCELADA],
            default => [],
        };

        if (!in_array($nuevoEstado, $estadosPermitidos, true)) {
            throw new InvalidArgumentException('El cambio de estado solicitado no está permitido');
        }

        $this->citas->actualizarEstadoCita($idCita, $nuevoEstado);

        return $this->citas->obtenerPorId($idCita)
            ?? throw new RuntimeException('Cita no encontrada después de actualizar');
    }

    private function servicioActivo(?int $idServicio): \Backend\Models\Servicio
    {
        if ($idServicio === null || $idServicio <= 0) {
            throw new InvalidArgumentException('El id del servicio no es válido');
        }

        $servicio = $this->servicios->obtenerPorId($idServicio);
        if ($servicio === null || !$servicio->IsActivo) {
            throw new RuntimeException('Servicio no encontrado o inactivo');
        }

        return $servicio;
    }

    private function exigirVeterinarioActivo(int $idVeterinario): Veterinario
    {
        if ($idVeterinario <= 0) {
            throw new InvalidArgumentException('El id del veterinario no es válido');
        }

        $veterinario = $this->veterinarios->obtenerPorId($idVeterinario);
        if ($veterinario === null || !$veterinario->IsActivo) {
            throw new RuntimeException('Veterinario no encontrado o inactivo');
        }

        return $veterinario;
    }

    private function veterinarioDeUsuario(Usuario $usuario): Veterinario
    {
        foreach ($this->veterinarios->listar() as $veterinario) {
            if ($veterinario->IdUsuario === $usuario->id && $veterinario->IsActivo) {
                return $veterinario;
            }
        }

        throw new AccesoDenegadoException('No se encontró un perfil activo de veterinario');
    }

    private function duracionEnMinutos(?string $duracion): int
    {
        if (!is_string($duracion) || !preg_match('/^(\d{1,3}):([0-5]\d)(?::([0-5]\d))?$/', $duracion, $partes)) {
            throw new InvalidArgumentException('La duración del servicio no tiene un formato válido');
        }

        $minutos = ((int) $partes[1] * 60) + (int) $partes[2];
        if (isset($partes[3]) && (int) $partes[3] > 0) {
            $minutos++;
        }
        if ($minutos <= 0) {
            throw new InvalidArgumentException('La duración del servicio debe ser mayor que cero');
        }

        return $minutos;
    }

    private function exigirUsuarioActivo(Usuario $usuario): void
    {
        if ($usuario->id === null || !$usuario->isActivo) {
            throw new AccesoDenegadoException('Debes iniciar sesión');
        }
    }

    private function exigirRol(Usuario $usuario, Rol $rol, string $accion): void
    {
        $this->exigirUsuarioActivo($usuario);
        if ($usuario->rol !== $rol) {
            throw new AccesoDenegadoException("Solo el rol {$rol->value} puede $accion");
        }
    }
}
