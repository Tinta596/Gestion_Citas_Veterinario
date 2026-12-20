<?php

namespace Backend\Data;

use Backend\Interfaces\IReceta;
use Backend\Models\EstadoReceta;
use Backend\Models\Receta;
use DateTime;
use PDO;
use RuntimeException;
use Throwable;

class RecetaRepository implements IReceta
{
    private const FORMATO = 'Y-m-d H:i:s';

    public function __construct(private PDO $pdo) {}

    public function agregarReceta(Receta $receta): Receta
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO Receta (ConsultaId, Indicaciones, Fecha, Estado)
                 VALUES (:consultaId, :indicaciones, :fecha, :estado)"
            );
            $stmt->execute([
                ':consultaId'   => $receta->ConsultaId,
                ':indicaciones' => $receta->Indicaciones,
                ':fecha'        => $receta->Fecha->format(self::FORMATO),
                ':estado'       => $receta->Estado->value,
            ]);
            $receta->Id = (int) $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare(
                "INSERT INTO RecetaDetalle
                    (RecetaId, Medicamento, DosisCantidad, DosisUnidad, FrecuenciaHoras, DuracionDias, Estado)
                 VALUES
                    (:recetaId, :medicamento, :dosisCantidad, :dosisUnidad, :frecuencia, :duracion, :estado)"
            );
            foreach ($receta->Detalles ?? [] as $d) {
                $stmt->execute([
                    ':recetaId'      => $receta->Id,
                    ':medicamento'   => $d->Medicamento,
                    ':dosisCantidad' => $d->DosisCantidad,
                    ':dosisUnidad'   => $d->DosisUnidad->value,
                    ':frecuencia'    => $d->FrecuenciaHoras,
                    ':duracion'      => $d->DuracionDias,
                    ':estado'        => $d->Estado->value,
                ]);
                $d->Id       = (int) $this->pdo->lastInsertId();
                $d->RecetaId = $receta->Id;
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $receta;
    }

    public function actualizarReceta(Receta $receta): Receta
    {
        // Solo cambian las indicaciones; los medicamentos se modifican por separado
        $stmt = $this->pdo->prepare(
            "UPDATE Receta SET Indicaciones = :indicaciones WHERE Id = :id AND Estado = 'ACTIVA'"
        );
        $stmt->execute([
            ':indicaciones' => $receta->Indicaciones,
            ':id'           => $receta->Id,
        ]);

        return $this->obtenerPorId($receta->Id) ?? throw new RuntimeException('Receta no encontrada');
    }

    public function cancelarReceta(int $idReceta, string $motivoCancelacion): Receta
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("SELECT Estado FROM Receta WHERE Id = :id FOR UPDATE");
            $stmt->execute([':id' => $idReceta]);
            $estado = $stmt->fetchColumn();

            if ($estado === false) {
                throw new RuntimeException('Receta no encontrada');
            }
            if ($estado === 'CANCELADA') {
                throw new RuntimeException('La receta ya está cancelada');
            }

            $stmt = $this->pdo->prepare(
                "UPDATE Receta
                 SET Estado = 'CANCELADA', MotivoCancelacion = :motivo
                 WHERE Id = :id"
            );
            $stmt->execute([':motivo' => $motivoCancelacion, ':id' => $idReceta]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $this->obtenerPorId($idReceta);
    }

    public function obtenerPorId(int $idReceta): ?Receta
    {
        $stmt = $this->pdo->prepare(
            "SELECT Id, ConsultaId, Indicaciones, Fecha, Estado, MotivoCancelacion
             FROM Receta
             WHERE Id = :id"
        );
        $stmt->execute([':id' => $idReceta]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->mapear($fila) : null;
    }

    public function obtenerPorMascota(int $idMascota): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT R.Id, R.ConsultaId, R.Indicaciones, R.Fecha, R.Estado, R.MotivoCancelacion
             FROM Receta AS R
             INNER JOIN Consulta AS C  ON C.Id  = R.ConsultaId
             INNER JOIN Cita AS CI     ON CI.Id = C.CitaId
             WHERE CI.IdMascota = :idMascota
             ORDER BY R.Fecha DESC"
        );
        $stmt->execute([':idMascota' => $idMascota]);

        return array_map(fn(array $f) => $this->mapear($f), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    private function mapear(array $fila): Receta
    {
        return new Receta(
            Id: (int) $fila['Id'],
            ConsultaId: (int) $fila['ConsultaId'],
            Indicaciones: $fila['Indicaciones'],
            Detalles: null,
            Fecha: new DateTime($fila['Fecha']),
            Estado: EstadoReceta::from($fila['Estado']),
            MotivoCancelacion: $fila['MotivoCancelacion']
        );
    }
}