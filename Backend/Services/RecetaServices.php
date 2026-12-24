<?php

namespace Backend\Services;

use Backend\Interfaces\IReceta;
use Backend\Models\Receta;
use Backend\Models\RecetaDetalle;
use Backend\Models\RecetaNoEncontradaException;
use InvalidArgumentException;

class RecetaServices
{
    private const INDICACIONES_MAX = 1000;

    public function __construct(
        private IReceta $repositorio,
    ) {}

    public function crearReceta(Receta $receta): Receta
    {
        $this->validar($receta);

        return $this->repositorio->agregarReceta($receta);
    }

    public function obtenerId(int $idReceta): ?Receta
    {
        $receta = $this->repositorio->obtenerPorId($idReceta);

        if ($receta === null || $receta->Id !== $idReceta) {
            return null;
        }

        return $receta;
    }

    public function actualizar(Receta $receta): Receta
    {
        if ($receta->Id === null) {
            throw new InvalidArgumentException('Falta el id de la receta');
        }

        $existente = $this->obtenerId($receta->Id);
        if ($existente === null) {
            throw new RecetaNoEncontradaException('Receta no encontrada');
        }

        $this->validar($receta, false);
        $receta->Id = $existente->Id;

        return $this->repositorio->actualizarReceta($receta);
    }

    public function cancelar(int $idReceta, string $motivoCancelacion): Receta
    {
        $receta = $this->repositorio->obtenerPorId($idReceta);

        if ($receta === null) {
            throw new RecetaNoEncontradaException('Receta no encontrada');
        }

        $motivoCancelacion = trim($motivoCancelacion);

        if ($motivoCancelacion === '') {
            throw new InvalidArgumentException('El motivo de cancelación es obligatorio');
        }

        return $this->repositorio->cancelarReceta($idReceta, $motivoCancelacion);
    }

    /** @return Receta[] */
    public function obtenerMascota(int $idMascota): array
    {
        return $this->repositorio->obtenerPorMascota($idMascota);
    }

    private function validar(Receta $receta, bool $requiereDetalles = true): void
    {
        if ($receta->ConsultaId === null || $receta->ConsultaId <= 0) {
            throw new InvalidArgumentException('La receta debe estar asociada a una consulta');
        }

        $indicaciones = trim($receta->Indicaciones ?? '');
        if (mb_strlen($indicaciones) > self::INDICACIONES_MAX) {
            throw new InvalidArgumentException(
                'Las indicaciones admiten hasta ' . self::INDICACIONES_MAX . ' caracteres'
            );
        }

        if ($requiereDetalles) {
            if ($receta->Detalles === null || $receta->Detalles === []) {
                throw new InvalidArgumentException('Los detalles de la receta son obligatorios');
            }

            foreach ($receta->Detalles as $detalle) {
                if (!$detalle instanceof RecetaDetalle) {
                    throw new InvalidArgumentException('Cada detalle debe ser un medicamento de la receta');
                }
            }
        }

        $receta->Indicaciones = $indicaciones === '' ? null : $indicaciones;
    }
}