<?php 

namespace Backend\Data;

use Backend\Models\Rol;
use Backend\Models\Usuario;
use Backend\Interfaces\ICliente;
use PDO;

class ClienteRepository implements ICliente{
    public function __construct(
        private PDO $pdo
    )
    {
        
    }

    public function agregarCliente(Usuario $cliente, string $password): Usuario
    {
        $sql = "INSERT INTO Usuario (Nombre_Completo, Email, Password_Hash, Telefono, Rol, IsActivo)
                VALUES (:nombre, :email, :password, :telefono, :rol, :activo)";

        $stmt = $this->pdo->prepare($sql);
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt->execute([
            ':nombre'   => $cliente->nombre_Completo,
            ':email'    => $cliente->email,
            ':password' => $passwordHash,
            ':telefono' => $cliente->telefono,
            ':rol'      => 'CLIENTE',
            ':activo'   => true,
        ]);

        $cliente->id = (int) $this->pdo->lastInsertId();
        $cliente->password_Hash = $passwordHash;

        return $cliente;
    }

    public function obtenerPorId(int $idCliente): ?Usuario
    {
        $sql = $this->pdo->prepare("SELECT * FROM Usuario WHERE Id = :id AND Rol = 'CLIENTE'");
        $sql->execute([':id' => $idCliente]);
        $row = $sql->fetch(PDO::FETCH_ASSOC);

        if(!$row){
            return null;
        }

        return new Usuario(
            id: (int) $row['Id'],
            nombre_Completo: $row['Nombre_Completo'],
            email: $row['Email'],
            password_Hash: $row['Password_Hash'],
            telefono: $row['Telefono'],
            rol: Rol::from($row['Rol']),
            isActivo: (bool) $row['IsActive']
        );
    }

    public function listarClientes(): array
    {
        $stmt = $this->pdo->query(
            "SELECT Id, Nombre_Completo, Email, Telefono, Rol, IsActivo
            FROM Usuario
            WHERE Rol = 'CLIENTE'
            ORDER BY Id DESC"
        );

        $usuarios = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $usuarios[] = new Usuario(
                id: (int) $fila['Id'],
                nombre_Completo: $fila['Nombre_Completo'],
                email: $fila['Email'],
                password_Hash: null,
                telefono: $fila['Telefono'],
                rol: Rol::from($fila['Rol']),
                isActivo: (bool) $fila['IsActive']
            );
        }

        return $usuarios;
    }

    public function actualizarCliente(Usuario $cliente): Usuario
    {
        $stmt = $this->pdo->prepare(
            "UPDATE Usuario
            SET Nombre_Completo = :nombre, Email = :email, Telefono = :telefono
            WHERE Id = :id AND Rol = 'CLIENTE'"
        );

        $stmt->execute([
            ':nombre'   => $cliente->nombre_Completo,
            ':email'    => $cliente->email,
            ':telefono' => $cliente->telefono,
            ':id'       => $cliente->id,
        ]);

        $actualizado = $this->obtenerPorId($cliente->id);

        if ($actualizado === null) {
            throw new \RuntimeException('Cliente no encontrado');
        }

        return $actualizado;
    }

    public function cambiarEstado(int $idCliente, bool $activo): Usuario
    {
        $stmt = $this->pdo->prepare(
            "UPDATE Usuario
            SET IsActivo = :activo
            WHERE Id = :id AND Rol = 'CLIENTE'"
        );

        $stmt->execute([
            ':activo' => (int) $activo,
            ':id'     => $idCliente,
        ]);

        $cliente = $this->obtenerPorId($idCliente);

        if ($cliente === null) {
            throw new \RuntimeException('Cliente no encontrado');
        }

        return $cliente;
    }
}

?>