<?php

namespace Backend\Services;

use Backend\Interfaces\IDetalleFactura;
use Backend\Interfaces\IFactura;
use Backend\Interfaces\IServicio;
use Backend\Models\AccesoDenegadoException;
use Backend\Models\DetalleFactura;
use Backend\Models\Rol;
use Backend\Models\Usuario;
use InvalidArgumentException;
use RuntimeException;

class DetalleFacturaServices
{
    private const MAX_ITEMS = 50;
    private const MAX_CANTIDAD = 1000;
    private const DESCRIPCION_MAX = 150;
    private const PRECIO_MAX = 9999999999.99;

    public function __construct(
        private IDetalleFactura $detalles,
        private IFactura $facturas,
        private IServicio $servicios
    ) {}

    public function agregar(Usuario $usuario, DetalleFactura $detalle): DetalleFactura
    {
        $this->exigirAdmin($usuario, 'agregar ítems a una factura');

        if ($detalle->IdFactura === null || $detalle->IdFactura <= 0) {
            throw new InvalidArgumentException('Falta la factura del ítem');
        }

        if (count($this->detalles->obtenerPorFactura($detalle->IdFactura)) >= self::MAX_ITEMS) {
            throw new InvalidArgumentException('La factura admite hasta ' . self::MAX_ITEMS . ' ítems');
        }

        $this->preparar($detalle);

        return $this->detalles->agregarDetalle($detalle);
    }

    public function actualizar(Usuario $usuario, DetalleFactura $detalle): DetalleFactura
    {
        $this->exigirAdmin($usuario, 'modificar ítems de una factura');

        if ($detalle->Id === null || $detalle->Id <= 0) {
            throw new InvalidArgumentException('Falta el id del ítem');
        }

        $this->preparar($detalle);

        return $this->detalles->actualizarDetalle($detalle);
    }

    public function eliminar(Usuario $usuario, int $idDetalle): bool
    {
        $this->exigirAdmin($usuario, 'eliminar ítems de una factura');

        if ($idDetalle <= 0) {
            throw new InvalidArgumentException('Falta el id del ítem');
        }

        return $this->detalles->eliminarDetalle($idDetalle);
    }

    /** @return DetalleFactura[] */
    public function obtenerPorFactura(Usuario $usuario, int $idFactura): array
    {
        if ($usuario->id === null || !$usuario->isActivo) {
            throw new AccesoDenegadoException('Debes iniciar sesión');
        }

        $factura = $this->facturas->obtenerPorId($idFactura);

        $esAdmin  = $usuario->rol === Rol::ADMIN;
        $esDuenio = $factura !== null && $factura->IdCliente === $usuario->id;

        if ($factura === null || (!$esAdmin && !$esDuenio)) {
            throw new RuntimeException('Factura no encontrada');
        }

        return $this->detalles->obtenerPorFactura($idFactura);
    }

    public function preparar(DetalleFactura $d, int $numero = 1): void
    {
        if ($d->Cantidad < 1 || $d->Cantidad > self::MAX_CANTIDAD) {
            throw new InvalidArgumentException(
                "Ítem $numero: la cantidad debe estar entre 1 y " . self::MAX_CANTIDAD
            );
        }

        if ($d->IdServicio !== null) {
            $servicio = $this->servicios->obtenerPorId($d->IdServicio);

            if ($servicio === null || !$servicio->IsActivo) {
                throw new RuntimeException("Ítem $numero: el servicio no existe o está inactivo");
            }

            $d->Descripcion    = $servicio->Nombre;
            $d->PrecioUnitario = $servicio->Precio;
            return;
        }

        $descripcion = trim($d->Descripcion ?? '');

        if ($descripcion === '' || mb_strlen($descripcion) > self::DESCRIPCION_MAX) {
            throw new InvalidArgumentException(
                "Ítem $numero: la descripción es obligatoria y admite hasta " . self::DESCRIPCION_MAX . ' caracteres'
            );
        }
        if ($d->PrecioUnitario < 0 || $d->PrecioUnitario > self::PRECIO_MAX) {
            throw new InvalidArgumentException("Ítem $numero: el precio no es válido");
        }

        $d->Descripcion = $descripcion;
    }

    private function exigirAdmin(Usuario $usuario, string $accion): void
    {
        if ($usuario->id === null || !$usuario->isActivo || $usuario->rol !== Rol::ADMIN) {
            throw new AccesoDenegadoException("Solo el administrador puede $accion");
        }
    }
}