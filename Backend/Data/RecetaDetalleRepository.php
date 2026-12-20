<?php

namespace Backend\Data;

use Backend\Interfaces\IRecetaDetalle;
use Backend\Models\EstadoDetalle;
use Backend\Models\EstadoDosis;
use Backend\Models\RecetaDetalle;
use DateTime;
use PDO;
use RuntimeException;
use Throwable;

class RecetaDetalleRepository implements IRecetaDetalle
{
    public function __construct(private PDO $pdo) {}

    public function agregarDetalle(RecetaDetalle $detalle): RecetaDetalle
    {
        $this->pdo->beginTransaction();

        try {
            $this->bloquearRecetaActiva($detalle->RecetaId);

            $stmt = $this->pdo->prepare(
                "INSERT INTO RecetaDetalle
                    (RecetaId, Medicamento, DosisCantidad, DosisUnidad, FrecuenciaHoras, DuracionDias, Estado)
                 VALUES
                    (:recetaId, :medicamento, :dosisCantidad, :dosisUnidad, :frecuencia, :duracion, :estado)"
            );
            $stmt->execute([
                ':recetaId'      => $detalle->RecetaId,
                ':medicamento'   => $detalle->Medicamento,
                ':dosisCantidad' => $detalle->DosisCantidad,
                ':dosisUnidad'   => $detalle->DosisUnidad->value,
                ':frecuencia'    => $detalle->FrecuenciaHoras,
                ':duracion'      => $detalle->DuracionDias,
                ':estado'        => $detalle->Estado->value,
            ]);
            $detalle->Id = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $detalle;
    }

    public function actualizarDetalle(RecetaDetalle $detalle): RecetaDetalle
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("SELECT RecetaId FROM RecetaDetalle WHERE Id = :id");
            $stmt->execute([':id' => $detalle->Id]);
            $idReceta = $stmt->fetchColumn();

            if ($idReceta === false) {
                throw new RuntimeException('Medicamento no encontrado');
            }

            // Mismo orden de bloqueo siempre: primero la receta, luego el medicamento
            $this->bloquearRecetaActiva((int) $idReceta);

            $stmt = $this->pdo->prepare("SELECT Estado FROM RecetaDetalle WHERE Id = :id FOR UPDATE");
            $stmt->execute([':id' => $detalle->Id]);

            if ($stmt->fetchColumn() === 'SUSPENDIDO') {
                throw new RuntimeException('No se puede modificar un medicamento suspendido');
            }

            $stmt = $this->pdo->prepare(
                "UPDATE RecetaDetalle
                 SET Medicamento = :medicamento,
                     DosisCantidad = :dosisCantidad,
                     DosisUnidad = :dosisUnidad,
                     FrecuenciaHoras = :frecuencia,
                     DuracionDias = :duracion
                 WHERE Id = :id"
            );
            $stmt->execute([
                ':medicamento'   => $detalle->Medicamento,
                ':dosisCantidad' => $detalle->DosisCantidad,
                ':dosisUnidad'   => $detalle->DosisUnidad->value,
                ':frecuencia'    => $detalle->FrecuenciaHoras,
                ':duracion'      => $detalle->DuracionDias,
                ':id'            => $detalle->Id,
            ]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $this->obtenerPorId($detalle->Id);
    }

    public function suspenderDetalle(int $idDetalle, string $motivo): RecetaDetalle
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("SELECT Estado FROM RecetaDetalle WHERE Id = :id FOR UPDATE");
            $stmt->execute([':id' => $idDetalle]);
            $estado = $stmt->fetchColumn();

            if ($estado === false) {
                throw new RuntimeException('Medicamento no encontrado');
            }
            if ($estado === 'SUSPENDIDO') {
                throw new RuntimeException('El medicamento ya está suspendido');
            }

            $stmt = $this->pdo->prepare(
                "UPDATE RecetaDetalle
                 SET Estado = 'SUSPENDIDO',
                     MotivoSuspension = :motivo,
                     FechaSuspension = NOW()
                 WHERE Id = :id"
            );
            $stmt->execute([':motivo' => $motivo, ':id' => $idDetalle]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $this->obtenerPorId($idDetalle);
    }

    public function obtenerPorId(int $idDetalle): ?RecetaDetalle
    {
        $stmt = $this->pdo->prepare("SELECT * FROM RecetaDetalle WHERE Id = :id");
        $stmt->execute([':id' => $idDetalle]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->mapear($fila) : null;
    }

    public function obtenerPorReceta(int $idReceta): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM RecetaDetalle WHERE RecetaId = :idReceta ORDER BY Id");
        $stmt->execute([':idReceta' => $idReceta]);

        return array_map(fn(array $f) => $this->mapear($f), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function recetaPerteneceACliente(int $idReceta, int $idCliente): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM Receta AS R
             INNER JOIN Consulta AS C ON C.Id  = R.ConsultaId
             INNER JOIN Cita AS CI    ON CI.Id = C.CitaId
             INNER JOIN Mascota AS M  ON M.Id  = CI.IdMascota
             WHERE R.Id = :idReceta AND M.Id_Cliente = :idCliente"
        );
        $stmt->execute([':idReceta' => $idReceta, ':idCliente' => $idCliente]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function bloquearRecetaActiva(int $idReceta): void
    {
        $stmt = $this->pdo->prepare("SELECT Estado FROM Receta WHERE Id = :id FOR UPDATE");
        $stmt->execute([':id' => $idReceta]);
        $estado = $stmt->fetchColumn();

        if ($estado === false) {
            throw new RuntimeException('Receta no encontrada');
        }
        if ($estado !== 'ACTIVA') {
            throw new RuntimeException('La receta está cancelada');
        }
    }

    private function mapear(array $fila): RecetaDetalle
    {
        return new RecetaDetalle(
            Id: (int) $fila['Id'],
            RecetaId: (int) $fila['RecetaId'],
            Medicamento: $fila['Medicamento'],
            DosisCantidad: (float) $fila['DosisCantidad'],
            DosisUnidad: EstadoDosis::from($fila['DosisUnidad']),
            FrecuenciaHoras: (int) $fila['FrecuenciaHoras'],
            DuracionDias: (int) $fila['DuracionDias'],
            Estado: EstadoDetalle::from($fila['Estado']),
            MotivoSuspension: $fila['MotivoSuspension'],
            FechaSuspension: $fila['FechaSuspension'] !== null ? new DateTime($fila['FechaSuspension']) : null
        );
    }
}