<?php

namespace Backend\Data;

use Backend\Interfaces\IAuth;
use Backend\Models\Rol;
use Backend\Models\Usuario;
use PDO;

class AuthRepository implements IAuth
{
    public function __construct(private PDO $pdo) {}

    public function login(string $email, string $password): bool
    {
        $stmt = $this->pdo->prepare('SELECT Id, Password_Hash, IsActivo FROM Usuario WHERE Email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila || !(bool) $fila['IsActivo'] || !password_verify($password, $fila['Password_Hash'])) {
            return false;
        }

        if (password_needs_rehash($fila['Password_Hash'], PASSWORD_DEFAULT)) {
            $this->pdo->prepare('UPDATE Usuario SET Password_Hash = :hash WHERE Id = :id')
                ->execute([
                    ':hash' => password_hash($password, PASSWORD_DEFAULT),
                    ':id' => $fila['Id'],
                ]);
        }

        return true;
    }

    public function register(Usuario $usuario, string $password): Usuario
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM Usuario WHERE Email = :email');
        $stmt->execute([':email' => $usuario->email]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new \RuntimeException('Ese correo ya está registrado.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare(
            "INSERT INTO Usuario (Nombre_Completo, Email, Password_Hash, Telefono, Rol, IsActivo)
             VALUES (:nombre, :email, :password, :telefono, 'CLIENTE', 1)"
        );
        $stmt->execute([
            ':nombre' => $usuario->nombre_Completo,
            ':email' => $usuario->email,
            ':password' => $hash,
            ':telefono' => $usuario->telefono,
        ]);

        $usuario->id = (int) $this->pdo->lastInsertId();
        $usuario->password_Hash = $hash;
        $usuario->rol = Rol::CLIENTE;
        $usuario->isActivo = true;
        return $usuario;
    }

    public function existePorEmail(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM Usuario WHERE Email = :email AND IsActivo = 1 LIMIT 1');
        $stmt->execute([':email' => mb_strtolower(trim($email))]);
        return $stmt->fetchColumn() !== false;
    }

    public function obtenerPorEmail(string $email): ?Usuario
    {
        $stmt = $this->pdo->prepare('SELECT * FROM Usuario WHERE Email = :email AND IsActivo = 1 LIMIT 1');
        $stmt->execute([':email' => mb_strtolower(trim($email))]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ? $this->mapear($fila) : null;
    }

    public function obtenerPorId(int $id): ?Usuario
    {
        $stmt = $this->pdo->prepare('SELECT * FROM Usuario WHERE Id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ? $this->mapear($fila) : null;
    }

    private function mapear(array $fila): Usuario
    {
        return new Usuario(
            id: (int) $fila['Id'],
            nombre_Completo: $fila['Nombre_Completo'],
            email: $fila['Email'],
            password_Hash: null,
            telefono: $fila['Telefono'],
            rol: Rol::from($fila['Rol']),
            isActivo: (bool) $fila['IsActivo'],
        );
    }
}
