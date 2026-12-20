<?php

namespace Backend\Interfaces;

use Backend\Models\Factura;
use Backend\Models\MetodoPago;

interface IFactura
{
    public function crearFactura(Factura $factura): Factura;
    public function obtenerPorId(int $idFactura): ?Factura;

    /** @return Factura[] */
    public function obtenerPorCliente(int $idCliente): array;

    /** @return Factura[] */
    public function obtenerTodas(): array;

    public function registrarPago(int $idFactura, MetodoPago $metodoPago): Factura;
    public function anularFactura(int $idFactura): Factura;
    public function existeActivaPorCita(int $idCita): bool;
}