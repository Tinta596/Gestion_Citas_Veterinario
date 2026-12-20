<?php 

namespace Backend\Data;

use Backend\Interfaces\IHistoriaClinicaPdf;
use PDO;

class HistoriaClinicaPdfRepository implements IHistoriaClinicaPdf {
    public function __construct(private PDO $pdo) {}

    public function generarParaCliente(int $idMascota, int $idCliente): string
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                M.Id AS IdMascota,
                M.Nombre_Mascota,
                M.Especie,
                M.Raza,
                M.FechaNacimiento,
                C.Id AS IdConsulta,
                C.Fecha,
                C.Diagnostico,
                C.Tratamiento,
                C.Observaciones
            FROM Mascota AS M
            LEFT JOIN Cita AS CI
                ON CI.IdMascota = M.Id
            LEFT JOIN Consulta AS C
                ON C.CitaId = CI.Id
            WHERE M.Id = :idMascota
            AND M.Id_Cliente = :idCliente
            ORDER BY C.Fecha DESC"
        );

        $stmt->execute([
            ':idMascota' => $idMascota,
            ':idCliente' => $idCliente,
        ]);

        $historia = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $json = json_encode($historia, JSON_UNESCAPED_UNICODE);

        if($json === false){
            throw new \RuntimeException('Error al codificar la historia clínica a JSON: ' . json_last_error_msg());
        }

        return $json;
    }
}

?>