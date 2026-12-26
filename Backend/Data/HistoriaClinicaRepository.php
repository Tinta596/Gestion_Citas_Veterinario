<?php

namespace Backend\Data;

use Backend\Interfaces\IHistoriaClinicaRepository;
use Backend\Interfaces\IHistoriaClinica;
use Backend\Models\ConsultaHistorial;
use DateTime;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

class HistoriaClinicaRepository implements IHistoriaClinicaRepository, IHistoriaClinica
{
    public function __construct(private PDO $pdo) {}

    public function corregirConsulta(
        int $idConsulta,
        string $diagnostico,
        string $tratamiento,
        int $idUsuario,
        string $motivo
    ): void {
        if (trim($motivo) === '') {
            throw new InvalidArgumentException('El motivo es obligatorio');
        }
        if (trim($diagnostico) === '' || trim($tratamiento) === '') {
            throw new InvalidArgumentException('El diagnóstico y el tratamiento son obligatorios');
        }

        $this->pdo->beginTransaction();

        try {
            // Bloquea la consulta para que dos correcciones simultáneas no se pisen
            $stmt = $this->pdo->prepare(
                "SELECT Diagnostico, Tratamiento
                 FROM Consulta
                 WHERE Id = :id
                 FOR UPDATE"
            );
            $stmt->execute([':id' => $idConsulta]);
            $anterior = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$anterior) {
                throw new RuntimeException('Consulta no encontrada');
            }

            // Si no cambió nada, no ensucia el historial
            if ($anterior['Diagnostico'] === $diagnostico && $anterior['Tratamiento'] === $tratamiento) {
                $this->pdo->rollBack();
                return;
            }

            $stmt = $this->pdo->prepare(
                "INSERT INTO consulta_historial (id_consulta, id_usuario, datos_anteriores, motivo)
                 VALUES (:idConsulta, :idUsuario, :datos, :motivo)"
            );
            $stmt->execute([
                ':idConsulta' => $idConsulta,
                ':idUsuario'  => $idUsuario,
                ':datos'      => json_encode($anterior, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                ':motivo'     => $motivo,
            ]);

            $stmt = $this->pdo->prepare(
                "UPDATE Consulta
                 SET Diagnostico = :diagnostico,
                     Tratamiento = :tratamiento
                 WHERE Id = :id"
            );
            $stmt->execute([
                ':diagnostico' => $diagnostico,
                ':tratamiento' => $tratamiento,
                ':id'          => $idConsulta,
            ]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function obtenerCambios(int $idConsulta): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, id_consulta, id_usuario, datos_anteriores, motivo, fecha
             FROM consulta_historial
             WHERE id_consulta = :idConsulta
             ORDER BY fecha DESC, id DESC"
        );
        $stmt->execute([':idConsulta' => $idConsulta]);

        return array_map(
            fn(array $fila) => new ConsultaHistorial(
                Id: (int) $fila['id'],
                IdConsulta: (int) $fila['id_consulta'],
                IdUsuario: (int) $fila['id_usuario'],
                DatosAnteriores: json_decode($fila['datos_anteriores'], true),
                Motivo: $fila['motivo'],
                Fecha: new DateTime($fila['fecha'])
            ),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function obtenerHistoriaPorMascota(int $idMascota, int $idCliente): array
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

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
