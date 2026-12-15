<?php

namespace Backend\Interfaces;

use Backend\Models\Usuario;

interface ICliente
{
    public function agregarCliente(Usuario $cliente, string $password): Usuario;
    public function obtenerPorId(int $idCliente): ?Usuario;
    /** @return Usuario[] */
    public function listarClientes(): array;
    public function actualizarCliente(Usuario $cliente): Usuario;
    public function cambiarEstado(int $idCliente, bool $activo): Usuario;
}