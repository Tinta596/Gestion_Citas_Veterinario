<?php

namespace Backend\Services;

use Backend\Interfaces\IServicio;
use Backend\Models\Servicio;
use InvalidArgumentException;

class ServicioServices
{
    public function __construct(private IServicio $servicio) {}

    public function crearServicio(Servicio $servicio): Servicio
    {
        $this->validar($servicio);

        return $this->servicio->agregarServicio($servicio);
    }

    public function obtenerId(int $idServicio): ?Servicio
    {
        $servicio = $this->servicio->obtenerPorId($idServicio);

        if ($servicio === null || $servicio->Id !== $idServicio){
            return null;
        }

        return $servicio;
    }

    public function actualizar(Servicio $servicio): Servicio
    {
        if ($servicio->Id === null){
            throw new InvalidArgumentException('Falta el id del servicio');
        }

        $existe = $this->obtenerId($servicio->Id);
        if($existe === null){
            throw new InvalidArgumentException('Servicio no encontrada');
        }

        $this->validar($servicio);
        $servicio->Id = $existe->Id;

        return $this->servicio->actualizarServicio($servicio);
    }

    public function cambioEstado(int $idServicio, bool $activo): Servicio
    {
        return $this->servicio->cambiarEstado($idServicio, $activo);
    }

    public function cambiarPrecios(int $idServicio, float $precio){
        $existe = $this->obtenerId($idServicio);
        if($existe === null){
            throw new InvalidArgumentException('Servicio no encontrada');
        }

        return $this->servicio->actualizarPrecio($idServicio, $precio);
    }

    public function obtenerTodo(bool $activo = true): array
    {
        return $this->servicio->obtenerTodos($activo);
    }

    private function validar(Servicio $servicio): void
    {
        $nombre = trim($servicio->Nombre ?? '');
        $descripcion = trim($servicio->Descripcion ?? '');
        $duracion = trim($servicio->DuracionServicio ?? '');
        if ($nombre === '' || mb_strlen($nombre) > 100) {
            throw new InvalidArgumentException('El nombre es obligatorio y admite hasta 100 caracteres');
        }

        if ($descripcion === '' || mb_strlen($descripcion) > 350) {
            throw new InvalidArgumentException('La descripción es obligatoria y admite hasta 350 caracteres');
        }

        if (!preg_match('/^(\d{1,3}):([0-5]\d)(?::([0-5]\d))?$/', $duracion, $partes)) {
            throw new InvalidArgumentException('La duración debe tener formato HH:MM o HH:MM:SS');
        }

        $horas = (int) $partes[1];
        $minutos = (int) $partes[2];
        $segundos = isset($partes[3]) ? (int) $partes[3] : 0;

        if ($horas > 838) {
            throw new InvalidArgumentException('La duración no puede superar 838:59:59');
        }
        if ($horas === 0 && $minutos === 0 && $segundos === 0) {
            throw new InvalidArgumentException('La duración debe ser mayor que cero');
        }

        if ($servicio->Precio === null || $servicio->Precio <= 0) {
            throw new InvalidArgumentException('El precio debe ser mayor que cero');
        }

        $servicio->Nombre = $nombre;
        $servicio->Descripcion = $descripcion;
        $servicio->DuracionServicio = sprintf('%02d:%02d:%02d', $horas, $minutos, $segundos);
    }
}