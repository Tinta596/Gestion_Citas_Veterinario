<?php

namespace Backend\Controllers;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Models\AccesoDenegadoException;
use Backend\Models\DetalleFactura;
use Backend\Models\Usuario;
use Backend\Services\DetalleFacturaServices;
use InvalidArgumentException;
use Throwable;

class DetalleFacturaController
{
    public function __construct(private DetalleFacturaServices $services) {}

    public function agregar(Peticion $p): void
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

    public function eliminar(Peticion $p): void
    {
        try {
            $eliminado = $this->services->eliminar(
                $this->usuarioDesdePeticion($p),
                $this->idDesdePeticion($p)
            );

            if (!$eliminado) {
                Respuesta::json(['error' => 'Detalle de factura no encontrado'], 404);
            }

            Respuesta::vacio();
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function listarPorFactura(Peticion $p): void
    {
        try {
            $idFactura = $this->idDesdePeticion($p, 'idFactura');
            $detalles = $this->services->obtenerPorFactura(
                $this->usuarioDesdePeticion($p),
                $idFactura
            );

            Respuesta::json(array_map(
                fn(DetalleFactura $detalle): array => $this->aArreglo($detalle),
                $detalles
            ));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    private function desdeCuerpo(array $datos, ?int $id = null): DetalleFactura
    {
        $idFactura = $datos['IdFactura'] ?? $datos['idFactura'] ?? null;
        if ($idFactura === null && $id !== null) {
            $idFactura = null;
        } elseif (
            !is_scalar($idFactura) ||
            filter_var($idFactura, FILTER_VALIDATE_INT) === false ||
            (int) $idFactura <= 0
        ) {
            throw new InvalidArgumentException('El id de la factura no es válido');
        }

        $cantidad = $datos['Cantidad'] ?? $datos['cantidad'] ?? null;
        if (
            !is_scalar($cantidad) ||
            filter_var($cantidad, FILTER_VALIDATE_INT) === false ||
            (int) $cantidad < 1 ||
            (int) $cantidad > 1000
        ) {
            throw new InvalidArgumentException('La cantidad debe estar entre 1 y 1000');
        }

        $idServicio = $datos['IdServicio'] ?? $datos['idServicio'] ?? null;
        if ($idServicio === '') {
            $idServicio = null;
        }
        if (
            $idServicio !== null &&
            (!is_scalar($idServicio) ||
                filter_var($idServicio, FILTER_VALIDATE_INT) === false ||
                (int) $idServicio <= 0)
        ) {
            throw new InvalidArgumentException('El id del servicio no es válido');
        }

        $descripcion = $datos['Descripcion'] ?? $datos['descripcion'] ?? null;
        $precio = $datos['PrecioUnitario'] ?? $datos['precioUnitario'] ?? null;
        if ($idServicio === null) {
            if (!is_string($descripcion) || trim($descripcion) === '') {
                throw new InvalidArgumentException('La descripción es obligatoria');
            }
            if (!is_numeric($precio) || (float) $precio < 0) {
                throw new InvalidArgumentException('El precio debe ser numérico y no puede ser negativo');
            }
        }

        return new DetalleFactura(
            Id: $id,
            IdFactura: $idFactura === null ? null : (int) $idFactura,
            IdServicio: $idServicio === null ? null : (int) $idServicio,
            Descripcion: is_string($descripcion) ? trim($descripcion) : null,
            Cantidad: (int) $cantidad,
            PrecioUnitario: is_numeric($precio) ? (float) $precio : 0.0
        );
    }

    private function usuarioDesdePeticion(Peticion $p): Usuario
    {
        if ($p->usuario === null || $p->usuario->id === null) {
            throw new AccesoDenegadoException('Debes iniciar sesión');
        }

        return $p->usuario;
    }

    private function idDesdePeticion(Peticion $p, string $clave = 'id'): int
    {
        $id = $p->parametros[$clave] ?? $p->parametros[ucfirst($clave)] ?? null;
        if (!is_scalar($id) || filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id <= 0) {
            throw new InvalidArgumentException('El id del detalle o factura no es válido');
        }

        return (int) $id;
    }

    private function aArreglo(DetalleFactura $detalle): array
    {
        return [
            'Id' => $detalle->Id,
            'IdFactura' => $detalle->IdFactura,
            'IdServicio' => $detalle->IdServicio,
            'Descripcion' => $detalle->Descripcion,
            'Cantidad' => $detalle->Cantidad,
            'PrecioUnitario' => $detalle->PrecioUnitario,
            'Subtotal' => $detalle->subtotal(),
        ];
    }
}
