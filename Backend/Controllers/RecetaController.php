<?php

namespace Backend\Controllers;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Models\EstadoDosis;
use Backend\Models\EstadoReceta;
use Backend\Models\Receta;
use Backend\Models\RecetaDetalle;
use Backend\Services\RecetaServices;
use DateTime;
use InvalidArgumentException;
use Throwable;

class RecetaController
{
    public function __construct(private RecetaServices $services) {}

    public function crear(Peticion $p): void
    {
        try {
            $receta = $this->services->crearReceta($this->desdeCuerpo($p->cuerpo()));
            Respuesta::json($this->aArreglo($receta), 201);
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function verId(Peticion $p): void
    {
        try {
            $receta = $this->services->obtenerId($this->idDesdePeticion($p));
            if ($receta === null) {
                Respuesta::json(['error' => 'Receta no encontrada'], 404);
            }

            Respuesta::json($this->aArreglo($receta));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function actualizar(Peticion $p): void
    {
        try {
            $id = $this->idDesdePeticion($p);
            $existente = $this->services->obtenerId($id);
            if ($existente === null) {
                Respuesta::json(['error' => 'Receta no encontrada'], 404);
            }

            $datos = $p->cuerpo();
            $indicaciones = $datos['Indicaciones'] ?? $datos['indicaciones'] ?? null;
            if ($indicaciones !== null && !is_string($indicaciones)) {
                throw new InvalidArgumentException('Las indicaciones deben ser texto');
            }

            $receta = new Receta(
                Id: $id,
                ConsultaId: $existente->ConsultaId,
                Indicaciones: $indicaciones,
                Detalles: null,
                Fecha: $existente->Fecha,
                Estado: $existente->Estado,
                MotivoCancelacion: $existente->MotivoCancelacion
            );

            Respuesta::json($this->aArreglo($this->services->actualizar($receta)));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function cancelar(Peticion $p): void
    {
        try {
            $datos = $p->cuerpo();
            $motivo = $datos['MotivoCancelacion'] ?? $datos['motivoCancelacion'] ?? null;
            if (!is_string($motivo) || trim($motivo) === '') {
                throw new InvalidArgumentException('El motivo de cancelación es obligatorio');
            }

            $receta = $this->services->cancelar($this->idDesdePeticion($p), $motivo);
            Respuesta::json($this->aArreglo($receta));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function listarPorMascota(Peticion $p): void
    {
        try {
            $idMascota = $this->idDesdePeticion($p, 'idMascota');
            $recetas = $this->services->obtenerMascota($idMascota);
            Respuesta::json(array_map(fn(Receta $r): array => $this->aArreglo($r), $recetas));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    private function desdeCuerpo(array $datos): Receta
    {
        $consultaId = $datos['ConsultaId'] ?? $datos['consultaId'] ?? null;
        if (!is_scalar($consultaId) || filter_var($consultaId, FILTER_VALIDATE_INT) === false || (int) $consultaId <= 0) {
            throw new InvalidArgumentException('El id de la consulta no es válido');
        }

        $indicaciones = $datos['Indicaciones'] ?? $datos['indicaciones'] ?? null;
        if ($indicaciones !== null && !is_string($indicaciones)) {
            throw new InvalidArgumentException('Las indicaciones deben ser texto');
        }

        $detallesEntrada = $datos['Detalles'] ?? $datos['detalles'] ?? null;
        if (!is_array($detallesEntrada)) {
            throw new InvalidArgumentException('Los detalles de la receta deben ser una lista');
        }

        $detalles = [];
        foreach ($detallesEntrada as $detalle) {
            if (!is_array($detalle)) {
                throw new InvalidArgumentException('Cada detalle de receta debe ser un objeto');
            }

            $medicamento = $detalle['Medicamento'] ?? $detalle['medicamento'] ?? null;
            $cantidad = $detalle['DosisCantidad'] ?? $detalle['dosisCantidad'] ?? null;
            $unidadTexto = $detalle['DosisUnidad'] ?? $detalle['dosisUnidad'] ?? null;
            $frecuencia = $detalle['FrecuenciaHoras'] ?? $detalle['frecuenciaHoras'] ?? null;
            $duracion = $detalle['DuracionDias'] ?? $detalle['duracionDias'] ?? null;
            $unidad = is_string($unidadTexto) ? EstadoDosis::tryFrom(strtoupper(trim($unidadTexto))) : null;

            if (!is_string($medicamento) || trim($medicamento) === '') {
                throw new InvalidArgumentException('El medicamento es obligatorio');
            }
            if (!is_numeric($cantidad) || (float) $cantidad <= 0) {
                throw new InvalidArgumentException('La cantidad de dosis debe ser mayor que cero');
            }
            if ($unidad === null) {
                throw new InvalidArgumentException('La unidad de dosis no es válida');
            }
            if (!is_scalar($frecuencia) || filter_var($frecuencia, FILTER_VALIDATE_INT) === false || (int) $frecuencia <= 0) {
                throw new InvalidArgumentException('La frecuencia debe ser un número de horas mayor que cero');
            }
            if (!is_scalar($duracion) || filter_var($duracion, FILTER_VALIDATE_INT) === false || (int) $duracion <= 0) {
                throw new InvalidArgumentException('La duración debe ser un número de días mayor que cero');
            }

            $detalles[] = new RecetaDetalle(
                Medicamento: trim($medicamento),
                DosisCantidad: (float) $cantidad,
                DosisUnidad: $unidad,
                FrecuenciaHoras: (int) $frecuencia,
                DuracionDias: (int) $duracion
            );
        }

        return new Receta(
            Id: null,
            ConsultaId: (int) $consultaId,
            Indicaciones: $indicaciones,
            Detalles: $detalles,
            Fecha: new DateTime(),
            Estado: EstadoReceta::ACTIVA,
            MotivoCancelacion: null
        );
    }

    private function idDesdePeticion(Peticion $p, string $clave = 'id'): int
    {
        $id = $p->parametros[$clave] ?? $p->parametros[ucfirst($clave)] ?? null;
        if (!is_scalar($id) || filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id <= 0) {
            throw new InvalidArgumentException('El id de la receta o mascota no es válido');
        }

        return (int) $id;
    }

    private function aArreglo(Receta $receta): array
    {
        return [
            'Id' => $receta->Id,
            'ConsultaId' => $receta->ConsultaId,
            'Indicaciones' => $receta->Indicaciones,
            'Detalles' => $receta->Detalles,
            'Fecha' => $receta->Fecha?->format('Y-m-d H:i:s'),
            'Estado' => $receta->Estado?->value,
            'MotivoCancelacion' => $receta->MotivoCancelacion,
        ];
    }
}