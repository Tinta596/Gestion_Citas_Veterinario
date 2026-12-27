<?php 

namespace Backend\Interfaces;

use Backend\Models\Usuario;

interface IAuth{
    public function login(string $email,string $password): bool;
    public function register(Usuario $usuario, string $password): Usuario;
    public function existePorEmail(string $email): bool;
    public function obtenerPorEmail(string $email): ?Usuario;
    public function obtenerPorId(int $id): ?Usuario;
}

?>
