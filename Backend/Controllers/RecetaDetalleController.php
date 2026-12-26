<?php

namespace Backend\Controllers;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Models\AccesoDenegadoException;
use Backend\Models\RecetaDetalle;
use Backend\Models\Usuario;
use Backend\Services\RecetaDetalleServices;
use InvalidArgumentException;
use Throwable;

class RecetaDetalleController
{
    public function __construct(private RecetaDetalleServices $services) {}

    public function crear(Peticion $p): void
    {
        try {
            $detalle = $this->desdeCuerpo($p->cuerpo());
            $creado = $this->services->agregar($this->usuarioDesdePeticion($p), $detalle);
            Respuesta::json($this->aArreglo($creado), 201);
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function actualizar(Peticion $p): void
    {
        try {
            $id = $this->idDesdePeticion($p);
            $detalle = $this->desdeCuerpo($p->cuerpo(), $id);
            $actualizado = $this->services->actualizar($this->usuarioDesdePeticion($p), $detalle);
            Respuesta::json($this->aArreglo($actualizado));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function listarPorReceta(Peticion $p): void
    {
        try {
            $idReceta = $this->idDesdePeticion($p, 'idReceta');
            $detalles = $this->services->obtenerPorReceta($this->usuarioDesdePeticion($p), $idReceta);
            Respuesta::json(array_map(fn(RecetaDetalle $d): array => $this->aArreglo($d), $detalles));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function suspender(Peticion $p): void
    {
        try {
            $datos = $p->cuerpo();
            $motivo = $datos['MotivoSuspension'] ?? $datos['motivoSuspension'] ?? null;
            if (!is_string($motivo)) {
                throw new InvalidArgumentException('El motivo de suspensión es obligatorio');
            }

            $detalle = $this->services->suspender(
                $this->usuarioDesdePeticion($p),
                $this->idDesdePeticion($p),
                $motivo
            );
            Respuesta::json($this->aArreglo($detalle));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    private function desdeCuerpo(array $datos, ?int $id = null): RecetaDetalle
    {
        $recetaId = $datos['RecetaId'] ?? $datos['recetaId'] ?? null;
        if ($recetaId === null && $id !== null) {
            $recetaId = null;
        } elseif (!is_scalar($recetaId) || filter_var($recetaId, FILTER_VALIDATE_INT) === false || (int) $recetaId <= 0) {
            throw new InvalidArgumentException('El id de la receta no es válido');
        }

        $medicamento = $datos['Medicamento'] ?? $datos['medicamento'] ?? null;
        if (!is_string($medicamento) || trim($medicamento) === '' || mb_strlen(trim($medicamento)) > 150) {
            throw new InvalidArgumentException('El medicamento es obligatorio y admite hasta 150 caracteres');
        }

        $cantidad = $datos['DosisCantidad'] ?? $datos['dosisCantidad'] ?? null;
        if (!is_numeric($cantidad) || (float) $cantidad <= 0) {
            throw new InvalidArgumentException('La dosis debe ser un número mayor que cero');
        }

        $unidadTexto = $datos['DosisUnidad'] ?? $datos['dosisUnidad'] ?? null;
        $unidad = is_string($unidadTexto)
            ? \Backend\Models\EstadoDosis::tryFrom(strtoupper(trim($unidadTexto)))
            : null;
        if ($unidad === null) {
            throw new InvalidArgumentException('La unidad debe ser ML, MG o TABLETA');
        }

        $frecuencia = $datos['FrecuenciaHoras'] ?? $datos['frecuenciaHoras'] ?? null;
        if (!is_scalar($frecuencia) || filter_var($frecuencia, FILTER_VALIDATE_INT) === false || (int) $frecuencia < 1 || (int) $frecuencia > 72) {
            throw new InvalidArgumentException('La frecuencia debe estar entre 1 y 72 horas');
        }

        $duracion = $datos['DuracionDias'] ?? $datos['duracionDias'] ?? null;
        if (!is_scalar($duracion) || filter_var($duracion, FILTER_VALIDATE_INT) === false || (int) $duracion < 1 || (int) $duracion > 90) {
            throw new InvalidArgumentException('La duración debe estar entre 1 y 90 días');
        }

        return new RecetaDetalle(
            Id: $id,
            RecetaId: $recetaId === null ? null : (int) $recetaId,
            Medicamento: trim($medicamento),
            DosisCantidad: (float) $cantidad,
            DosisUnidad: $unidad,
            FrecuenciaHoras: (int) $frecuencia,
            DuracionDias: (int) $duracion
        );
    }

    private function usuarioDesdePeticion(Peticion $p): Usuario
    {
        if ($p->usuario === null) {
            throw new AccesoDenegadoException('Debes iniciar sesión');
        }

        return $p->usuario;
    }

    private function idDesdePeticion(Peticion $p, string $clave = 'id'): int
    {
        $id = $p->parametros[$clave] ?? $p->parametros[ucfirst($clave)] ?? null;
        if (!is_scalar($id) || filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id <= 0) {
            throw new InvalidArgumentException('El id del detalle o receta no es válido');
        }

        return (int) $id;
    }

    private function aArreglo(RecetaDetalle $detalle): array
    {
        return [
            'Id' => $detalle->Id,
            'RecetaId' => $detalle->RecetaId,
            'Medicamento' => $detalle->Medicamento,
            'DosisCantidad' => $detalle->DosisCantidad,
            'DosisUnidad' => $detalle->DosisUnidad?->value,
            'FrecuenciaHoras' => $detalle->FrecuenciaHoras,
            'DuracionDias' => $detalle->DuracionDias,
            'Estado' => $detalle->Estado->value,
            'MotivoSuspension' => $detalle->MotivoSuspension,
            'FechaSuspension' => $detalle->FechaSuspension?->format('Y-m-d H:i:s'),
        ];
    }
}