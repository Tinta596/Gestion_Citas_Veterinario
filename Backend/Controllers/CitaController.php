<?php

namespace Backend\Controllers;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Models\AccesoDenegadoException;
use Backend\Models\Cita;
use Backend\Models\EstadoCita;
use Backend\Models\Usuario;
use Backend\Services\CitaServices;
use DateTime;
use InvalidArgumentException;
use Throwable;

class CitaController
{
    public function __construct(private CitaServices $services) {}

    public function crear(Peticion $p): void
    {
        try {
            $cita = $this->desdeCuerpo($p->cuerpo());
            $creada = $this->services->crear($this->usuarioDesdePeticion($p), $cita);
            Respuesta::json($this->aArreglo($creada), 201);
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function listar(Peticion $p): void
    {
        try {
            $citas = $this->services->listar($this->usuarioDesdePeticion($p));
            Respuesta::json(array_map(
                fn(Cita $cita): array => $this->aArreglo($cita),
                $citas
            ));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function verId(Peticion $p): void
    {
        try {
            $cita = $this->services->obtenerPorId(
                $this->usuarioDesdePeticion($p),
                $this->idDesdePeticion($p)
            );

            if ($cita === null) {
                Respuesta::json(['error' => 'Cita no encontrada'], 404);
            }

            Respuesta::json($this->aArreglo($cita));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function asignarVeterinario(Peticion $p): void
    {
        try {
            $datos = $p->cuerpo();
            $idVeterinario = $datos['IdVeterinario'] ?? $datos['idVeterinario'] ?? null;
            if (
                !is_scalar($idVeterinario) ||
                filter_var($idVeterinario, FILTER_VALIDATE_INT) === false ||
                (int) $idVeterinario <= 0
            ) {
                throw new InvalidArgumentException('El id del veterinario no es válido');
            }

            $cita = $this->services->asignarVeterinario(
                $this->usuarioDesdePeticion($p),
                $this->idDesdePeticion($p),
                (int) $idVeterinario
            );

            Respuesta::json($this->aArreglo($cita));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function cambiarEstado(Peticion $p): void
    {
        try {
            $datos = $p->cuerpo();
            $estadoTexto = $datos['EstadoCita'] ?? $datos['estadoCita'] ?? null;
            $estado = is_string($estadoTexto)
                ? EstadoCita::tryFrom(strtoupper(trim($estadoTexto)))
                : null;

            if ($estado === null) {
                throw new InvalidArgumentException('El estado de la cita no es válido');
            }

            $cita = $this->services->cambiarEstado(
                $this->usuarioDesdePeticion($p),
                $this->idDesdePeticion($p),
                $estado
            );

            Respuesta::json($this->aArreglo($cita));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    private function desdeCuerpo(array $datos): Cita
    {
        $idMascota = $datos['IdMascota'] ?? $datos['idMascota'] ?? null;
        if (
            !is_scalar($idMascota) ||
            filter_var($idMascota, FILTER_VALIDATE_INT) === false ||
            (int) $idMascota <= 0
        ) {
            throw new InvalidArgumentException('El id de la mascota no es válido');
        }

        $idServicio = $datos['IdServicio'] ?? $datos['idServicio'] ?? null;
        if (
            !is_scalar($idServicio) ||
            filter_var($idServicio, FILTER_VALIDATE_INT) === false ||
            (int) $idServicio <= 0
        ) {
            throw new InvalidArgumentException('El id del servicio no es válido');
        }

        $idVeterinario = $datos['IdVeterinario'] ?? $datos['idVeterinario'] ?? null;
        if ($idVeterinario === '') {
            $idVeterinario = null;
        }
        if (
            $idVeterinario !== null &&
            (!is_scalar($idVeterinario) ||
                filter_var($idVeterinario, FILTER_VALIDATE_INT) === false ||
                (int) $idVeterinario <= 0)
        ) {
            throw new InvalidArgumentException('El id del veterinario no es válido');
        }

        $fechaTexto = $datos['FechaHora'] ?? $datos['fechaHora'] ?? null;
        if (!is_string($fechaTexto) || trim($fechaTexto) === '') {
            throw new InvalidArgumentException('La fecha y hora son obligatorias');
        }
        try {
            $fechaHora = new DateTime($fechaTexto);
        } catch (\Exception) {
            throw new InvalidArgumentException('La fecha y hora no tienen un formato válido');
        }

        $motivo = $datos['Motivo'] ?? $datos['motivo'] ?? null;
        if (!is_string($motivo) || trim($motivo) === '') {
            throw new InvalidArgumentException('El motivo de la cita es obligatorio');
        }

        return new Cita(
            Id: null,
            idCliente: null,
            IdMascota: (int) $idMascota,
            IdVeterinario: $idVeterinario === null ? null : (int) $idVeterinario,
            IdServicio: (int) $idServicio,
            FechaHora: $fechaHora,
            Motivo: trim($motivo),
            estadoCita: EstadoCita::PENDIENTE
        );
    }

    private function usuarioDesdePeticion(Peticion $p): Usuario
    {
        if ($p->usuario === null || $p->usuario->id === null) {
            throw new AccesoDenegadoException('Debes iniciar sesión');
        }

        return $p->usuario;
    }

    private function idDesdePeticion(Peticion $p): int
    {
        $id = $p->parametros['id'] ?? $p->parametros['Id'] ?? null;
        if (!is_scalar($id) || filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id <= 0) {
            throw new InvalidArgumentException('El id de la cita no es válido');
        }

        return (int) $id;
    }

    private function aArreglo(Cita $cita): array
    {
        return [
            'Id' => $cita->Id,
            'IdCliente' => $cita->idCliente,
            'IdMascota' => $cita->IdMascota,
            'IdVeterinario' => $cita->IdVeterinario,
            'IdServicio' => $cita->IdServicio,
            'FechaHora' => $cita->FechaHora?->format('Y-m-d H:i:s'),
            'Motivo' => $cita->Motivo,
            'EstadoCita' => $cita->estadoCita?->value,
        ];
    }
}
