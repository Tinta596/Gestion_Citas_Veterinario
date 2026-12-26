<?php

namespace Backend\Data;

use Backend\Interfaces\IAuth;
use Backend\Models\Rol;
use Backend\Models\Usuario;
use Override;
use PDO;

class AuthRepository implements IAuth
{
    private ?Usuario $actual = null;

    public function __construct(private PDO $pdo)
    {
        $this->iniciarSesion();
    }

    public function login(string $email, string $password): bool
    {
        $stmt = $this->pdo->prepare("SELECT * FROM Usuario WHERE Email = :email");
        $stmt->execute([':email' => $email]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila || !$fila['IsActivo'] || !password_verify($password, $fila['Password_Hash'])) {
            return false; 
        }

        if (password_needs_rehash($fila['Password_Hash'], PASSWORD_DEFAULT)) {
            $this->pdo->prepare("UPDATE Usuario SET Password_Hash = :hash WHERE Id = :id")
                ->execute([
                    ':hash' => password_hash($password, PASSWORD_DEFAULT),
                    ':id'   => $fila['Id'],
                ]);
        }

        session_regenerate_id(true);
        $_SESSION['usuario_id'] = (int) $fila['Id'];
        $this->actual = null;

        return true;
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        session_destroy();
        $this->actual = null;
    }

    public function register(Usuario $usuario, string $password): Usuario
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM Usuario WHERE Email = :email");
        $stmt->execute([':email' => $usuario->email]);

        if ($stmt->fetchColumn() > 0) {
            throw new \RuntimeException('Ese correo ya está registrado');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->pdo->prepare(
            "INSERT INTO Usuario (Nombre_Completo, Email, Password_Hash, Telefono, Rol, IsActivo)
             VALUES (:nombre, :email, :password, :telefono, 'CLIENTE', 1)"
        );
        $stmt->execute([
            ':nombre'   => $usuario->nombre_Completo,
            ':email'    => $usuario->email,
            ':password' => $hash,
            ':telefono' => $usuario->telefono,
        ]);

        $usuario->id = (int) $this->pdo->lastInsertId();
        $usuario->password_Hash = $hash;
        $usuario->rol = Rol::CLIENTE;
        $usuario->isActivo = true;

        return $usuario;
    }

    public function usuarioActual(): Usuario
    {
        if ($this->actual !== null) {
            return $this->actual;
        }

        $id = $_SESSION['usuario_id'] ?? null;

        if ($id === null) {
            throw new \RuntimeException('No hay una sesión iniciada');
        }

        $stmt = $this->pdo->prepare("SELECT * FROM Usuario WHERE Id = :id AND IsActivo = 1");
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            $this->logout();
            throw new \RuntimeException('Sesión no válida');
        }

        return $this->actual = new Usuario(
            id: (int) $fila['Id'],
            nombre_Completo: $fila['Nombre_Completo'],
            email: $fila['Email'],
            password_Hash: null,
            telefono: $fila['Telefono'],
            rol: Rol::from($fila['Rol']),
            isActivo: (bool) $fila['IsActivo']
        );
    }

    public function tieneRol(Rol $rol): bool
    {
        if (!isset($_SESSION['usuario_id'])) {
            return false;
        }

        try {
            return $this->usuarioActual()->rol === $rol;
        } catch (\RuntimeException) {
            return false;
        }
    }

    private function iniciarSesion(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => !empty($_SERVER['HTTPS']),
            ]);
            session_start();
        }
    }

    public function existePorEmail(string $email) :bool
    {
        $stmt = $this->pdo->prepare('SELECT * FROM Usuario WHERE Email = :email AND IsActivo = :isActivo ORDER BY Id DESC');
        $stmt->execute([
            ':email' => mb_strtolower(trim($email)),
            'isActivo' => 1
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function obtenerPorId(int $id): ?Usuario
    {
        $stmt = $this->pdo->prepare("SELECT * FROM Usuario WHERE Id = :id ORDER BY Id DESC");
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->mapear($fila): null;
    }

    private function mapear(array $fila): Usuario
    {
        return new Usuario(
            id: (int) $fila['Id'],
            nombre_Completo: $fila['Nombre_Completo'],
            email: $fila['Email'],
            password_Hash: $fila['Password_Hash'],
            telefono: $fila['Telefono'],
            rol: Rol::from($fila['Rol']),
            isActivo: (bool) $fila['IsActivo'],
        );
    }
}
