<?php 

namespace Backend\Data;

use Backend\Models\Receta;
use PDO;

class RecetaRepository {
    public function __construct(
        private PDO $pdo
    )
    {}

    public function agregarReceta(Receta $receta): Receta 
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO Receta (ConsultaId, Indicaciones, fecha)
             VALUES (:consultaId,:indicaciones,:fecha)"
        );
        
        $stmt->execute([
            ':consultaId' => $receta->ConsultaId,
            ':indicaciones' => $receta->Indicaciones,
            ':fecha' => $receta->fecha 
        ]);

        $receta->Id = (int) $this->pdo->lastInsertId();
        return $receta;
    }
}

?>