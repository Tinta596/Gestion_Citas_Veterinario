<?php 

namespace Backend\Data;

use Backend\Interfaces\IServicio;
use Backend\Models\Servicio;
use RuntimeException;
use PDO;

class ServicioRepository implements IServicio{
    public function __construct(
        private PDO $pdo
    )
    {}

    public function agregarServicio(Servicio $servicio): Servicio
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO Servicio (Nombre, Descripcion, DuracionServicio, Precio, IsActivo)
            VALUES (:nombre, :descripcion, :duracionServicio, :precio, :isActivo)"
        );

        $stmt->execute([
            ':nombre' => $servicio->Nombre,
            ':descripcion' => $servicio->Descripcion,
            ':duracionServicio' => $servicio->DuracionServicio,
            ':precio' => $servicio->Precio,
            ':isActivo' => $servicio->IsActivo,
        ]);

        $servicio->Id = (int) $this->pdo->lastInsertId();

        return $servicio;
    }

    public function actualizarServicio(Servicio $servicio): Servicio 
    {
        $stmt = $this->pdo->prepare(
            "UPDATE Servicio
            SET Nombre = :nombre, Descripcion = :descripcion, DuracionServicio = :duracionServicio, Precio = :precio, IsActivo = :isActivo
            WHERE Id = :id"
        );

        $stmt->execute([
        ':nombre' => $servicio->Nombre,
        ':descripcion' => $servicio->Descripcion,
        ':duracionServicio' => $servicio->DuracionServicio,
        ':precio' => $servicio->Precio,
        ':isActivo' => $servicio->IsActivo,
        ':id' => $servicio->Id
    ]);
        
        $actualiza = $this->obtenerPorId($servicio->Id);

        if ($actualiza === null) {
            throw new RuntimeException('Servicio no encontrado');
        }

        return $actualiza;
    }

    public function obtenerPorId(int $idServicio): ?Servicio
    {
        $stmt = $this->pdo->prepare("SELECT * FROM Servicio WHERE Id = :id");
        $stmt->execute([':id' => $idServicio]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if(!$row){
            return null;
        }

        return new Servicio(
            Id: (int) $row['Id'],
            Nombre: $row['Nombre'],
            Descripcion: $row['Descripcion'],
            DuracionServicio: $row['DuracionServicio'] === null ? null : (string) $row['DuracionServicio'],
            Precio: $row['Precio'],
            IsActivo: $row['IsActivo']
        );
    }

    public function cambiarEstado(int $idServicio, bool $activo): Servicio
    {
        $stmt = $this->pdo->prepare(
            "UPDATE Servicio
            SET IsActivo = :activo
            WHERE Id = :id"
        );

        $stmt->execute([
            ':activo' => $activo,
            ':id'     => $idServicio,
        ]);

        $servicio = $this->obtenerPorId($idServicio);

        if ($servicio === null) {
            throw new RuntimeException('Servicio no encontrado');
        }

        return $servicio;
    }

    public function actualizarPrecio(int $idServicio, float $precio): Servicio
    {
        $stmt = $this->pdo->prepare(
            "UPDATE Servicio
             SET Precio = :precio
             WHERE Id = :id"
        );

        $stmt->execute([
            ':id' => $idServicio,
            ':precio' => $precio
        ]);

        $actualizado = $this->obtenerPorId($idServicio);

        if($actualizado === null){
            throw new RuntimeException('Servicio no encontrado');
        }

        return $actualizado;
    }

    public function obtenerTodos(bool $soloActivos = true): array
    {
        $sql = "SELECT Id, Nombre, Descripcion, DuracionServicio, Precio, IsActivo
                FROM Servicio";

        if ($soloActivos) {
            $sql .= " WHERE IsActivo = 1";
        }

        $sql .= " ORDER BY Nombre";

        $stmt = $this->pdo->query($sql);

        $servicios = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $servicios[] = new Servicio(
                Id: (int) $fila['Id'],
                Nombre: $fila['Nombre'],
                Descripcion: $fila['Descripcion'],
                DuracionServicio: $fila['DuracionServicio'] === null ? null : (string) $fila['DuracionServicio'],
                Precio: (float) $fila['Precio'],
                IsActivo: (bool) $fila['IsActivo']
            );
        }

        return $servicios;
    }
}

?>
