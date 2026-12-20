<?php 

namespace Backend\Interfaces;

use Backend\Models\Rol;
use Backend\Models\Usuario;

interface IAuth{
    public function login(string $email,string $password): bool;
    public function logout(): void;
    public function register(Usuario $usuario, string $password): Usuario;
    public function usuarioActual(): Usuario;
    public function tieneRol(Rol $rol): bool;
    public function existePorEmail(string $email): bool;
    public function obtenerPorId(int $id): ?Usuario;
}

?>