<?php

namespace Backend\Services;

use Backend\Interfaces\ICliente;
use Backend\Models\Usuario;
use InvalidArgumentException;

class ClienteService
{
    private const PASSWORD_MIN = 8;
    private const PASSWORD_MAX = 72;

    public function __construct(private ICliente $repositorio) {}

    public function agregar(Usuario $cliente, string $password): Usuario
    {
        $this->validarDatos($cliente);

        if (
            strlen($password) < self::PASSWORD_MIN ||
            strlen($password) > self::PASSWORD_MAX ||
            preg_match('/[A-Z]/', $password) !== 1 ||
            preg_match('/[a-z]/', $password) !== 1 ||
            preg_match('/[0-9]/', $password) !== 1
        ) {
            throw new InvalidArgumentException(
                'La contraseña debe tener al menos ' . self::PASSWORD_MIN . ' caracteres'
            );
        }

        return $this->repositorio->agregarCliente($cliente, $password);
    }

    public function obtenerPorId(int $idCliente): ?Usuario
    {
        return $this->repositorio->obtenerPorId($idCliente);
    }

    /** @return Usuario[] */
    public function listar(): array
    {
        return $this->repositorio->listarClientes();
    }

    public function actualizar(Usuario $cliente): Usuario
    {
        if ($cliente->id === null) {
            throw new InvalidArgumentException('Falta el id del cliente');
        }

        $this->validarDatos($cliente);

        return $this->repositorio->actualizarCliente($cliente);
    }

    public function cambiarEstado(int $idCliente, bool $activo): Usuario
    {
        return $this->repositorio->cambiarEstado($idCliente, $activo);
    }

    private function validarDatos(Usuario $cliente): void
    {
        $nombre = trim($cliente->nombre_Completo ?? '');
        $email = strtolower(trim($cliente->email ?? ''));
        $telefono = trim($cliente->telefono ?? '');

        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre es obligatorio');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('El correo no tiene un formato válido');
        }

        $digitos = preg_replace('/\D/', '', $telefono);
        if (strlen($digitos) < 7 || strlen($digitos) > 15) {
            throw new InvalidArgumentException('El número de teléfono no es válido');
        }

        $cliente->nombre_Completo = $nombre;
        $cliente->email           = $email;
        $cliente->telefono        = $telefono;
    }
}