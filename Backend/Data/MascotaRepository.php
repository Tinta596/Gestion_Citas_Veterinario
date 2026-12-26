<?php  

namespace Backend\Data;

use Backend\Interfaces\IMascota;
use Backend\Models\Mascota;
use Backend\Models\Sexo;
use PDO;

class MascotaRepository implements IMascota{
    public function __construct(
        private PDO $pdo
    )
    {}

    public function registrarMascota(Mascota $mascota): Mascota
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO Mascota (Id_Cliente, Nombre_Mascota, Especie, Raza, Sexo, FechaNacimiento, Peso)
             VALUES (:usuario_Id, :nombre_Mascota, :especie, :raza, :sexo, :fechaNacimiento, :peso)"
        );

        $stmt->execute([
            ':id_Cliente' => $mascota->idCliente,
            ':nombre_Mascota' => $mascota->nombre_Mascota,
            ':especie' => $mascota->especie,
            ':raza' => $mascota->raza,
            ':sexo' => $mascota->sexo,
            ':fechaNacimiento' => $mascota->fechaNacimiento,
            ':peso' => $mascota->peso
        ]);

        $mascota->id = (int) $this->pdo->lastInsertId();

        return $mascota;
    }

    public function obtenerPorId(int $idMascota): ?Mascota 
    {
        $stmt = $this->pdo->prepare("SELECT * FROM Mascota WHERE Id = :id");
        $stmt->execute([':id' => $idMascota]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if(!$row){
            return null;
        }

        return new Mascota(
            id: (int) $row['Id'],
            idCliente: (int) $row['Id_Cliente'],
            nombre_Mascota: $row['Nombre_Mascota'],
            especie: $row['Especie'],
            raza: $row['Raza'],
            sexo: Sexo::from($row['Sexo']),
            fechaNacimiento: $row['FechaNacimiento'] !== null
                ? new \DateTimeImmutable($row['FechaNacimiento'])
                : null,
            peso: $row['Peso'] !== null ? (float) $row['Peso'] : null
        );
    }

    public function actualizarMascota(Mascota $mascota): Mascota
    {
        $stmt = $this->pdo->query(
            "UPDATE Mascota
            SET Id_Cliente = :id_Cliente ,Nombre_Mascosta = :nombre_Mascota, Especie = :especie, Raza = :raza, FechaNacimiento = :fechaNacimiento, peso = :peso
            WHERE Id = :id"            
        );

        $stmt->execute([
            ':id_Cliente' => $mascota->idCliente,
            ':nombre_Mascota' => $mascota->nombre_Mascota,
            ':especie' => $mascota->especie,
            ':raza' => $mascota->raza,
            ':sexo' => $mascota->sexo,
            ':fechaNacimiento' => $mascota->fechaNacimiento,
            ':peso' => $mascota->peso,
        ]);

        $actualizado = $this->obtenerPorId($mascota->id);
        
        if ($actualizado === null) {
            throw new \RuntimeException('Mascota no encontrado');
        }

        return $actualizado;
    }

    public function obtenerPorCliente(int $idCliente): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                Id,
                Id_Cliente,
                Nombre_Mascota,
                Especie,
                Raza,
                Sexo,
                FechaNacimiento,
                Peso
            FROM Mascota
            WHERE Id_Cliente = :idCliente
            ORDER BY Nombre_Mascota"
        );

        $stmt->execute([':idCliente' => $idCliente]);

        $mascotas = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $mascotas[] = new Mascota(
                id: (int) $fila['Id'],
                idCliente: (int) $fila['Id_Cliente'],
                nombre_Mascota: $fila['Nombre_Mascota'],
                especie: $fila['Especie'],
                raza: $fila['Raza'],
                sexo: $fila['Sexo'],
                fechaNacimiento: $fila['FechaNacimiento'] !== null
                    ? new \DateTimeImmutable($fila['FechaNacimiento'])
                    : null,
                peso: $fila['Peso'] !== null ? (float) $fila['Peso'] : null
            );
        }

        return $mascotas;
    }
}

?>
