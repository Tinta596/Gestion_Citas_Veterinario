<?php

namespace Backend\Data;

use Backend\Interfaces\ICita;
use Backend\Models\Cita;
use Backend\Models\EstadoCita;
use Backend\Models\HorarioOcupadoException;
use DateTime;
use DateTimeInterface;
use PDO;
use RuntimeException;
use Throwable;

class CitaRepository implements ICita
{
    private const FORMATO = 'Y-m-d H:i:s';

    public function __construct(private PDO $pdo) {}

    public function crearCita(Cita $cita, int $duracionMin): Cita
    {
        $this->pdo->beginTransaction();

        try {
            // El admin puede asignar el veterinario después: sin veterinario no hay nada que bloquear
            if ($cita->IdVeterinario !== null) {
                $this->bloquearVeterinario($cita->IdVeterinario);

                $fin = (clone $cita->FechaHora)->modify("+{$duracionMin} minutes");

                if ($this->hayCruce($cita->IdVeterinario, $cita->FechaHora, $fin)) {
                    throw new HorarioOcupadoException('Ese horario ya fue tomado');
                }
            }

            $stmt = $this->pdo->prepare(
                "INSERT INTO Cita (IdMascota, IdVeterinario, IdServicio, FechaHora, Motivo, EstadoCita)
                 VALUES (:idMascota, :idVeterinario, :idServicio, :fechaHora, :motivo, :estado)"
            );
            $stmt->execute([
                ':idMascota'     => $cita->IdMascota,
                ':idVeterinario' => $cita->IdVeterinario,
                ':idServicio'    => $cita->IdServicio,
                ':fechaHora'     => $cita->FechaHora->format(self::FORMATO),
                ':motivo'        => $cita->Motivo,
                ':estado'        => $cita->estadoCita->value,
            ]);

            $cita->Id = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $cita;
    }

    public function obtenerPorId(int $idCita): ?Cita
    {
        $stmt = $this->pdo->prepare(
            "SELECT C.Id, M.Id_Cliente AS idCliente, C.IdMascota, C.IdVeterinario,
                    C.IdServicio, C.FechaHora, C.Motivo, C.EstadoCita
             FROM Cita AS C
             INNER JOIN Mascota AS M ON M.Id = C.IdMascota
             WHERE C.Id = :id"
        );
        $stmt->execute([':id' => $idCita]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->mapear($fila) : null;
    }

    public function obtenerPorVeterinario(
        int $idVeterinario,
        ?DateTimeInterface $desde = null,
        ?DateTimeInterface $hasta = null
    ): array {
        $sql = "SELECT C.Id, M.Id_Cliente AS idCliente, C.IdMascota, C.IdVeterinario,
                       C.IdServicio, C.FechaHora, C.Motivo, C.EstadoCita
                FROM Cita AS C
                INNER JOIN Mascota AS M ON M.Id = C.IdMascota
                WHERE C.IdVeterinario = :idVeterinario";
        $params = [':idVeterinario' => $idVeterinario];

        if ($desde !== null) {
            $sql .= " AND FechaHora >= :desde";
            $params[':desde'] = $desde->format(self::FORMATO);
        }
        if ($hasta !== null) {
            $sql .= " AND FechaHora < :hasta";
            $params[':hasta'] = $hasta->format(self::FORMATO);
        }

        $sql .= " ORDER BY FechaHora";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(fn(array $f) => $this->mapear($f), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function obtenerPorCliente(int $idCliente): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT C.Id, M.Id_Cliente AS idCliente, C.IdMascota, C.IdVeterinario,
                    C.IdServicio, C.FechaHora, C.Motivo, C.EstadoCita
             FROM Cita AS C
             INNER JOIN Mascota AS M ON M.Id = C.IdMascota
             WHERE M.Id_Cliente = :idCliente
             ORDER BY C.FechaHora DESC"
        );
        $stmt->execute([':idCliente' => $idCliente]);

        return array_map(fn(array $f) => $this->mapear($f), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function obtenerTodas(): array
    {
        $stmt = $this->pdo->query(
            "SELECT C.Id, M.Id_Cliente AS idCliente, C.IdMascota, C.IdVeterinario,
                    C.IdServicio, C.FechaHora, C.Motivo, C.EstadoCita
             FROM Cita AS C
             INNER JOIN Mascota AS M ON M.Id = C.IdMascota
             ORDER BY C.FechaHora DESC"
        );

        return array_map(fn(array $fila) => $this->mapear($fila), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function asignarVeterinario(int $idCita, int $idVeterinario, int $duracionMin): Cita
    {
        $this->pdo->beginTransaction();

        try {
            // Mismo orden de bloqueo que crearCita: primero el veterinario
            $this->bloquearVeterinario($idVeterinario);

            $stmt = $this->pdo->prepare("SELECT FechaHora FROM Cita WHERE Id = :id FOR UPDATE");
            $stmt->execute([':id' => $idCita]);
            $fechaHora = $stmt->fetchColumn();

            if ($fechaHora === false) {
                throw new RuntimeException('Cita no encontrada');
            }

            $inicio = new DateTime($fechaHora);
            $fin    = (clone $inicio)->modify("+{$duracionMin} minutes");

            // Se excluye la propia cita para que no choque consigo misma
            if ($this->hayCruce($idVeterinario, $inicio, $fin, $idCita)) {
                throw new HorarioOcupadoException('El veterinario ya tiene una cita en ese horario');
            }

            $stmt = $this->pdo->prepare("UPDATE Cita SET IdVeterinario = :idVeterinario WHERE Id = :id");
            $stmt->execute([':idVeterinario' => $idVeterinario, ':id' => $idCita]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $this->obtenerPorId($idCita);
    }

    public function actualizarEstadoCita(int $idCita, EstadoCita $estado): void
    {
        $stmt = $this->pdo->prepare("UPDATE Cita SET EstadoCita = :estado WHERE Id = :id");
        $stmt->execute([':estado' => $estado->value, ':id' => $idCita]);
    }

    public function obtenerOcupados(int $idVeterinario, DateTimeInterface $desde, DateTimeInterface $hasta): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT C.FechaHora, S.DuracionMin
             FROM Cita AS C
             INNER JOIN Servicio AS S ON S.Id = C.IdServicio
             WHERE C.IdVeterinario = :idVeterinario
               AND C.EstadoCita IN ('PENDIENTE', 'CONFIRMADA')
               AND C.FechaHora < :hasta
               AND DATE_ADD(C.FechaHora, INTERVAL S.DuracionMin MINUTE) > :desde
             ORDER BY C.FechaHora"
        );
        $stmt->execute([
            ':idVeterinario' => $idVeterinario,
            ':desde'         => $desde->format(self::FORMATO),
            ':hasta'         => $hasta->format(self::FORMATO),
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function bloquearVeterinario(int $idVeterinario): void
    {
        $stmt = $this->pdo->prepare("SELECT Id FROM Veterinario WHERE Id = :id FOR UPDATE");
        $stmt->execute([':id' => $idVeterinario]);

        if (!$stmt->fetch()) {
            throw new RuntimeException('Veterinario no encontrado');
        }
    }

    private function hayCruce(
        int $idVeterinario,
        DateTimeInterface $inicio,
        DateTimeInterface $fin,
        ?int $excluirCita = null
    ): bool {
        $sql = "SELECT COUNT(*)
                FROM Cita AS C
                INNER JOIN Servicio AS S ON S.Id = C.IdServicio
                WHERE C.IdVeterinario = :idVeterinario
                  AND C.EstadoCita IN ('PENDIENTE', 'CONFIRMADA')
                  AND C.FechaHora < :fin
                  AND DATE_ADD(C.FechaHora, INTERVAL S.DuracionMin MINUTE) > :inicio";
        $params = [
            ':idVeterinario' => $idVeterinario,
            ':inicio'        => $inicio->format(self::FORMATO),
            ':fin'           => $fin->format(self::FORMATO),
        ];

        if ($excluirCita !== null) {
            $sql .= " AND C.Id <> :excluir";
            $params[':excluir'] = $excluirCita;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function mapear(array $fila): Cita
    {
        return new Cita(
            Id: (int) $fila['Id'],
            idCliente: (int) $fila['idCliente'],
            IdMascota: (int) $fila['IdMascota'],
            IdVeterinario: $fila['IdVeterinario'] !== null ? (int) $fila['IdVeterinario'] : null,
            IdServicio: (int) $fila['IdServicio'],
            FechaHora: new DateTime($fila['FechaHora']),
            Motivo: $fila['Motivo'],
            estadoCita: EstadoCita::from($fila['EstadoCita'])
        );
    }
}
