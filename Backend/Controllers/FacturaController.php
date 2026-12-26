<?php

namespace Backend\Controllers;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Models\AccesoDenegadoException;
use Backend\Models\DetalleFactura;
use Backend\Models\Factura;
use Backend\Models\MetodoPago;
use Backend\Models\Rol;
use Backend\Models\Usuario;
use Backend\Services\FacturaService;
use InvalidArgumentException;
use Throwable;

class FacturaController
{
    public function __construct(private FacturaService $factura) {}

    public function agregarFact(Peticion $p): void
    {
        try {
            $usuario = $this->usuarioDesdePeticion($p);
            $datos = $this->desdeCuerpo($p->cuerpo());

            $creada = $this->factura->crear(
                $usuario,
                $datos['idCliente'],
                $datos['idCita'],
                $datos['detalles']
            );

            Respuesta::json($this->aArreglo($creada), 201);
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function verId(Peticion $p): void
    {
        try {
            $usuario = $this->usuarioDesdePeticion($p);
            $idFactura = $this->idDesdePeticion($p);

            $factura = $usuario->rol === Rol::ADMIN
                ? $this->factura->obtenerPorId($usuario, $idFactura)
                : $this->factura->obtenerDeCliente($idFactura, $usuario->id);

            if ($factura === null) {
                Respuesta::json(['error' => 'Factura no encontrada'], 404);
            }

            Respuesta::json($this->aArreglo($factura));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function generarPdf(Peticion $p): void
    {
        try {
            $usuario = $this->usuarioDesdePeticion($p);
            $archivo = $this->factura->generarParaCliente(
                $this->idDesdePeticion($p),
                $usuario->id
            );

            Respuesta::pdf($archivo->contenido, $archivo->nombre);
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function listar(Peticion $p): void
    {
        try {
            $usuario = $this->usuarioDesdePeticion($p);
            $facturas = $usuario->rol === Rol::ADMIN
                ? $this->factura->listarTodas($usuario)
                : $this->factura->listarDeCliente($usuario->id);

            Respuesta::json(array_map(
                fn(Factura $factura): array => $this->aArreglo($factura),
                $facturas
            ));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function registrarPago(Peticion $p): void
    {
        try {
            $usuario = $this->usuarioDesdePeticion($p);
            $datos = $p->cuerpo();
            $metodoTexto = $datos['MetodoPago'] ?? $datos['metodoPago'] ?? null;
            $metodo = is_string($metodoTexto)
                ? MetodoPago::tryFrom(strtoupper(trim($metodoTexto)))
                : null;

            if ($metodo === null) {
                throw new InvalidArgumentException(
                    'El método de pago debe ser EFECTIVO, TARJETA o TRANSFERENCIA'
                );
            }

            $factura = $this->factura->registrarPago(
                $usuario,
                $this->idDesdePeticion($p),
                $metodo
            );

            Respuesta::json($this->aArreglo($factura));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function anular(Peticion $p): void
    {
        try {
            $factura = $this->factura->anular(
                $this->usuarioDesdePeticion($p),
                $this->idDesdePeticion($p)
            );

            Respuesta::json($this->aArreglo($factura));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    private function desdeCuerpo(array $datos): array
    {
        $idCliente = $datos['IdCliente'] ?? $datos['idCliente'] ?? null;
        if (
            !is_scalar($idCliente) ||
            filter_var($idCliente, FILTER_VALIDATE_INT) === false ||
            (int) $idCliente <= 0
        ) {
            throw new InvalidArgumentException('El id del cliente no es válido');
        }

        $idCita = $datos['IdCita'] ?? $datos['idCita'] ?? null;
        if ($idCita === '') {
            $idCita = null;
        }
        if (
            $idCita !== null &&
            (!is_scalar($idCita) ||
                filter_var($idCita, FILTER_VALIDATE_INT) === false ||
                (int) $idCita <= 0)
        ) {
            throw new InvalidArgumentException('El id de la cita no es válido');
        }

        $detallesEntrada = $datos['Detalles'] ?? $datos['detalles'] ?? null;
        if (!is_array($detallesEntrada) || $detallesEntrada === []) {
            throw new InvalidArgumentException('La factura debe tener al menos un ítem');
        }
        if (count($detallesEntrada) > 50) {
            throw new InvalidArgumentException('La factura admite hasta 50 ítems');
        }

        $detalles = [];
        foreach ($detallesEntrada as $detalle) {
            if (!is_array($detalle)) {
                throw new InvalidArgumentException('Cada ítem debe ser un objeto');
            }

            $cantidad = $detalle['Cantidad'] ?? $detalle['cantidad'] ?? null;
            if (
                !is_scalar($cantidad) ||
                filter_var($cantidad, FILTER_VALIDATE_INT) === false ||
                (int) $cantidad < 1 ||
                (int) $cantidad > 1000
            ) {
                throw new InvalidArgumentException('La cantidad debe estar entre 1 y 1000');
            }

            $idServicio = $detalle['IdServicio'] ?? $detalle['idServicio'] ?? null;
            if ($idServicio === '') {
                $idServicio = null;
            }

            if ($idServicio !== null) {
                if (
                    !is_scalar($idServicio) ||
                    filter_var($idServicio, FILTER_VALIDATE_INT) === false ||
                    (int) $idServicio <= 0
                ) {
                    throw new InvalidArgumentException('El id del servicio no es válido');
                }

                $detalles[] = new DetalleFactura(
                    IdServicio: (int) $idServicio,
                    Cantidad: (int) $cantidad
                );
                continue;
            }

            $descripcion = $detalle['Descripcion'] ?? $detalle['descripcion'] ?? null;
            $precio = $detalle['PrecioUnitario'] ?? $detalle['precioUnitario'] ?? null;
            if (
                !is_string($descripcion) ||
                trim($descripcion) === '' ||
                mb_strlen(trim($descripcion)) > 150
            ) {
                throw new InvalidArgumentException(
                    'La descripción es obligatoria y admite hasta 150 caracteres'
                );
            }
            if (!is_numeric($precio) || (float) $precio < 0) {
                throw new InvalidArgumentException('El precio debe ser numérico y no puede ser negativo');
            }

            $detalles[] = new DetalleFactura(
                Descripcion: trim($descripcion),
                Cantidad: (int) $cantidad,
                PrecioUnitario: (float) $precio
            );
        }

        return [
            'idCliente' => (int) $idCliente,
            'idCita' => $idCita === null ? null : (int) $idCita,
            'detalles' => $detalles,
        ];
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
            throw new InvalidArgumentException('El id de la factura no es válido');
        }

        return (int) $id;
    }

    private function aArreglo(Factura $factura): array
    {
        return [
            'Id' => $factura->Id,
            'Numero' => $factura->Numero,
            'IdCliente' => $factura->IdCliente,
            'IdCita' => $factura->IdCita,
            'Fecha' => $factura->Fecha?->format('Y-m-d H:i:s'),
            'Subtotal' => $factura->Subtotal,
            'Impuesto' => $factura->Impuesto,
            'Total' => $factura->Total,
            'MetodoPago' => $factura->MetodoPago?->value,
            'Estado' => $factura->Estado?->value,
            'Detalles' => array_map(
                fn(DetalleFactura $detalle): array => [
                    'Id' => $detalle->Id,
                    'IdServicio' => $detalle->IdServicio,
                    'Descripcion' => $detalle->Descripcion,
                    'Cantidad' => $detalle->Cantidad,
                    'PrecioUnitario' => $detalle->PrecioUnitario,
                    'Subtotal' => $detalle->subtotal(),
                ],
                $factura->Detalles
            ),
        ];
    }
}
