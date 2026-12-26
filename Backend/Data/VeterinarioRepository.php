<?php 

namespace Backend\Data;

use Backend\Interfaces\IVeterinario;
use DateTime;
use Backend\Models\Veterinario;
use Backend\Models\HorarioVeterinario;
use Backend\Models\HorarioOcupadoException;
use Backend\Models\Cita;
use Backend\Models\EstadoCita;
use Backend\Models\Rol;
use PDO;

class VeterinarioRepository implements IVeterinario {
    public function __construct(
        private PDO $pdo
    ){}

    public function obtenerPorId(int $id): ?Veterinario
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                V.Id,
                V.Id_Usuario,
                U.Nombre_Completo,
                U.Email,
                U.Telefono,
                V.Especialidad,
                V.TarjetaProfesional,
                U.Rol,
                U.IsActive
            FROM Veterinario AS V
            INNER JOIN Usuario AS U
                ON U.Id = V.Id_Usuario
            WHERE V.Id = :id AND U.Rol = 'VETERINARIO'"
        );
        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return new Veterinario(
            Id: (int) $row['Id'],
            IdUsuario: (int) $row['Id_Usuario'],
            NombreCompleto: $row['Nombre_Completo'],
            Email: $row['Email'],
            Telefono: $row['Telefono'],
            Especialidad: $row['Especialidad'],
            TarjetaProfesional: $row['TarjetaProfesional'],
            Rol: Rol::from($row['Rol']),
            IsActivo: (bool) $row['IsActive']
        );
    }

    public function listar(): array
    {
        $stmt = $this->pdo->query(
            "SELECT
                V.Id,
                V.Id_Usuario,
                U.Nombre_Completo,
                U.Email,
                U.Telefono,
                V.Especialidad,
                V.TarjetaProfesional,
                U.Rol,
                U.IsActive
            FROM Veterinario AS V
            INNER JOIN Usuario AS U
                ON U.Id = V.Id_Usuario
            WHERE U.Rol = 'VETERINARIO'
            ORDER BY U.Nombre_Completo"
        );

        $veterinarios = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $veterinarios[] = new Veterinario(
                Id: (int) $fila['Id'],
                IdUsuario: (int) $fila['Id_Usuario'],
                NombreCompleto: $fila['Nombre_Completo'],
                Email: $fila['Email'],
                Telefono: $fila['Telefono'],
                Especialidad: $fila['Especialidad'],
                TarjetaProfesional: $fila['TarjetaProfesional'],
                Rol: Rol::from($fila['Rol']),
                IsActivo: (bool) $fila['IsActive']
            );
        }

        return $veterinarios;
    }

    public function registrar(Veterinario $veterinario, string $password): Veterinario
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO Usuario (Nombre_Completo, Email, Password_Hash, Telefono, Rol, IsActive)
                VALUES (:nombre, :email, :password, :telefono, 'VETERINARIO', 1)"
            );
            $stmt->execute([
                ':nombre'   => $veterinario->NombreCompleto,
                ':email'    => $veterinario->Email,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
                ':telefono' => $veterinario->Telefono,
            ]);
            $idUsuario = (int) $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare(
                "INSERT INTO Veterinario (Id_Usuario, Especialidad, TarjetaProfesional)
                VALUES (:idUsuario, :especialidad, :tarjeta)"
            );
            $stmt->execute([
                ':idUsuario'    => $idUsuario,
                ':especialidad' => $veterinario->Especialidad,
                ':tarjeta'      => $veterinario->TarjetaProfesional,
            ]);
            $idVeterinario = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $veterinario->Id = $idVeterinario;
        $veterinario->IdUsuario = $idUsuario;
        $veterinario->Rol = Rol::VETERINARIO;
        $veterinario->IsActivo = true;

        return $veterinario;
    }

    public function actualizar(Veterinario $veterinario): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE Veterinario AS V
            INNER JOIN Usuario AS U
                ON U.Id = V.Id_Usuario
            SET U.Nombre_Completo = :nombre,
                U.Email = :email,
                U.Telefono = :telefono,
                V.Especialidad = :especialidad,
                V.TarjetaProfesional = :tarjeta
            WHERE V.Id = :id AND U.Rol = 'VETERINARIO'"
        );

        return $stmt->execute([
            ':nombre'       => $veterinario->NombreCompleto,
            ':email'        => $veterinario->Email,
            ':telefono'     => $veterinario->Telefono,
            ':especialidad' => $veterinario->Especialidad,
            ':tarjeta'      => $veterinario->TarjetaProfesional,
            ':id'           => $veterinario->Id,
        ]);
    }

    public function eliminar(int $id): bool 
    {
        $stmt = $this->pdo->prepare(
            "UPDATE Usuario AS U
            INNER JOIN Veterinario AS V
                ON V.Id_Usuario = U.Id
            SET U.IsActivo = 0
            WHERE V.Id = :id AND U.Rol = 'VETERINARIO'"
        );

        $stmt->execute([':id' => $id]);
        return $stmt->rowCount();
    }

    public function obtenerHorarios(int $idVeterinario): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT Id, Id_Veterinario, DiaSemana, HorarioInicio, HorarioFin
                FROM HorarioVeterinario
                WHERE Id_Veterinario = :idVeterinario
                ORDER BY DiaSemana, HorarioInicio"
        );
        $stmt->execute([':idVeterinario' => $idVeterinario]);

        $horarios = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $horarios[] = new HorarioVeterinario(
                Id: (int) $fila['Id'],
                IdVeterinario: (int) $fila['Id_Veterinario'],
                DiaSemana: (int) $fila['DiaSemana'],
                HorarioInicio: new \DateTimeImmutable($fila['HorarioInicio']),
                HorarioFin: new \DateTimeImmutable($fila['HorarioFin'])
            );
        }

        return $horarios;
    }

    public function asignarHorario(HorarioVeterinario $horario): HorarioVeterinario
    {
        if($horario->HorarioInicio === null || $horario->HorarioFin === null){
            throw new \InvalidArgumentException('Las horas son obligatorias');
        }

        $inicio = $horario->HorarioInicio->format('H:i:s');
        $fin = $horario->HorarioFin->format('H:i:s');

        if ($inicio >= $fin){
            throw new \InvalidArgumentException('La hora de inicio debe ser menor que la de fin');
        }

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM HorarioVeterinario
            WHERE Id_Veterinario = :idVeterinario
                AND DiaSemana = :diaSemana
                AND HorarioInicio < :fin
                AND HorarioFin > :inicio"
        );

        $stmt->execute([
            ':idVeterinario' => $horario->IdVeterinario,
            ':diaSemana' => $horario->DiaSemana,
            ':fin' => $fin,
            ':inicio' => $inicio,
        ]);

        if($stmt->fetchColumn() > 0) {
            throw new \RuntimeException('El horario se cruza con otro ya asignado');
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO HorarioVeterinario (Id, Id_Veterinario, DiaSemana, HorarioInicio, HorarioFin)
             VALUES (:id,:idVeterinario,:diaSemana,:horarioInicio,:horarioFin)
        ");

        $stmt->execute([
            ':id' => $horario ->Id,
            ':diaSemana' => $horario ->DiaSemana,
            ':horarioInicio' => $horario ->HorarioInicio,
            ':horarioFin' => $horario ->HorarioFin
        ]);

        $horario->Id = (int) $this->pdo->lastInsertId();

        return $horario;
    }

    public function obtenerCitas(int $idVeterinario): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                C.Id,
                C.IdMascota,
                C.IdVeterinario,
                C.IdServicio,
                C.FechaHora,
                H.DiaSemana,
                H.HorarioInicio,
                H.HorarioFin
            FROM Cita AS C
            INNER JOIN Veterinario AS V
                ON V.Id = C.IdVeterinario
            LEFT JOIN HorarioVeterinario AS H
                ON H.IdVeterinario = V.Id
            AND H.DiaSemana = WEEKDAY(C.FechaHora) + 1
            AND TIME(C.FechaHora) >= H.HorarioInicio
            AND TIME(C.FechaHora) <  H.HorarioFin
            WHERE C.IdVeterinario = :idVeterinario
            ORDER BY C.FechaHora"
        );

        $stmt->execute([':idVeterinario' => $idVeterinario]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crearCita(Cita $cita, int $idCliente, int $duracionMin): Cita
    {
        $inicio = $cita->FechaHora;
        $fin = (clone $inicio)->modify("+{$duracionMin} minutes");

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("SELECT Id FROM Veterinario WHERE Id = :id FOR UPDATE");
            $stmt->execute([':id' => $cita->IdVeterinario]);

            if (!$stmt->fetch()) {
                throw new \RuntimeException('Veterinario no encontrado');
            }

            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*)
                FROM Cita AS C
                INNER JOIN Servicio AS S ON S.Id = C.IdServicio
                WHERE C.IdVeterinario = :idVeterinario
                AND C.EstadoCita IN ('PENDIENTE', 'CONFIRMADA')
                AND C.FechaHora < :fin
                AND DATE_ADD(C.FechaHora, INTERVAL S.DuracionMin MINUTE) > :inicio"
            );
            $stmt->execute([
                ':idVeterinario' => $cita->IdVeterinario,
                ':inicio'        => $inicio->format('Y-m-d H:i:s'),
                ':fin'           => $fin->format('Y-m-d H:i:s'),
            ]);

            if ($stmt->fetchColumn() > 0) {
                throw new HorarioOcupadoException('Ese horario ya fue tomado');
            }

            $stmt = $this->pdo->prepare(
                "                INSERT INTO Cita (IdMascota, IdVeterinario, IdServicio, FechaHora, Motivo, EstadoCita)
                VALUES (:idMascota, :idVeterinario, :idServicio, :fechaHora, :motivo, 'PENDIENTE')"
            );
            $stmt->execute([
                ':idMascota'     => $cita->IdMascota,
                ':idVeterinario' => $cita->IdVeterinario,
                ':idServicio'    => $cita->IdServicio,
                ':fechaHora'     => $inicio->format('Y-m-d H:i:s'),
                ':motivo'        => $cita->Motivo,
            ]);

            $cita->Id = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $cita;
    }

    public function actualizarEstadoCita(int $idCita, EstadoCita $estado): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT Id, IdMascota, IdVeterinario, IdServicio, FechaHora, Motivo, EstadoCita
            FROM Cita
            WHERE Id = :id"
        );
        $stmt->execute([':id' => $idCita]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            throw new \RuntimeException('Cita no encontrada');
        }

        $cita = new Cita(
            Id: (int) $fila['Id'],
            idCliente:null,
            IdMascota: (int) $fila['IdMascota'],
            IdVeterinario: (int) $fila['IdVeterinario'],
            IdServicio: (int) $fila['IdServicio'],
            FechaHora: new DateTime($fila['FechaHora']),
            Motivo: $fila['Motivo'],
            estadoCita: EstadoCita::from($fila['EstadoCita'])
        );

        $permitidos = [
            EstadoCita::PENDIENTE->value  => [EstadoCita::CONFIRMADA, EstadoCita::CANCELADA],
            EstadoCita::CONFIRMADA->value => [EstadoCita::ATENDIDA, EstadoCita::CANCELADA],
        ];

        if ($cita->estadoCita === null) {
            throw new \RuntimeException('La cita no tiene un estado válido');
        }

        if (!\in_array($estado, $permitidos[$cita->estadoCita->value] ?? [], true)) {
            throw new \InvalidArgumentException(
                "No se puede pasar de {$cita->estadoCita->value} a {$estado->value}"
            );
        }

        $stmt = $this->pdo->prepare(
            "UPDATE Cita
            SET EstadoCita = :estado
            WHERE Id = :id"
        );

        $stmt->execute([
            ':estado' => $estado->value,
            ':id'     => $idCita,
        ]);

        return true;
    }

    public function cancelarCita(int $idCita): bool
    {
        return $this->actualizarEstadoCita($idCita, EstadoCita::CANCELADA);
    }

    public function verDisponibilidad(int $idVeterinario, DateTime $fecha, int $duracionMinutos): array {
        if ($duracionMinutos <= 0) {
            throw new \InvalidArgumentException('La duración debe ser mayor que cero');
        }

        $stmt = $this->pdo->prepare(
            "SELECT HorarioInicio, HorarioFin
            FROM HorarioVeterinario
            WHERE Id_Veterinario = :idVeterinario
                AND DiaSemana = :diaSemana
            ORDER BY HorarioInicio"
        );
        $stmt->execute([
            ':idVeterinario' => $idVeterinario,
            ':diaSemana' => (int) $fecha->format('N'),
        ]);
        $horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($horarios === []) {
            return [];
        }

        $inicioDia = (clone $fecha)->setTime(0, 0, 0);
        $finDia = (clone $inicioDia)->modify('+1 day');

        $stmt = $this->pdo->prepare(
            "SELECT C.FechaHora, S.DuracionMin
            FROM Cita AS C
            INNER JOIN Servicio AS S ON S.Id = C.IdServicio
            WHERE C.IdVeterinario = :idVeterinario
                AND C.EstadoCita IN ('PENDIENTE', 'CONFIRMADA')
                AND C.FechaHora < :finDia
                AND DATE_ADD(C.FechaHora, INTERVAL S.DuracionMin MINUTE) > :inicioDia
            ORDER BY C.FechaHora"
        );
        $stmt->execute([
            ':idVeterinario' => $idVeterinario,
            ':inicioDia' => $inicioDia->format('Y-m-d H:i:s'),
            ':finDia' => $finDia->format('Y-m-d H:i:s'),
        ]);

        $periodosOcupados = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $inicioCita = new \DateTimeImmutable(
                $fila['FechaHora'],
                $fecha->getTimezone()
            );
            $periodosOcupados[] = [
                $inicioCita,
                $inicioCita->modify('+' . (int) $fila['DuracionMin'] . ' minutes'),
            ];
        }

        $disponibilidad = [];
        $ahora = new \DateTimeImmutable('now', $fecha->getTimezone());

        foreach ($horarios as $horario) {
            $inicioHorario = new \DateTimeImmutable(
                $fecha->format('Y-m-d') . ' ' . $horario['HorarioInicio'],
                $fecha->getTimezone()
            );
            $finHorario = new \DateTimeImmutable(
                $fecha->format('Y-m-d') . ' ' . $horario['HorarioFin'],
                $fecha->getTimezone()
            );

            for (
                $inicioSlot = $inicioHorario;
                $inicioSlot->modify('+' . $duracionMinutos . ' minutes') <= $finHorario;
                $inicioSlot = $inicioSlot->modify('+15 minutes')
            ) {
                if (
                    $fecha->format('Y-m-d') === $ahora->format('Y-m-d')
                    && $inicioSlot < $ahora
                ) {
                    continue;
                }

                $finSlot = $inicioSlot->modify('+' . $duracionMinutos . ' minutes');
                $ocupado = false;

                foreach ($periodosOcupados as [$inicioCita, $finCita]) {
                    if ($inicioSlot < $finCita && $finSlot > $inicioCita) {
                        $ocupado = true;
                        break;
                    }
                }

                if (!$ocupado) {
                    $disponibilidad[] = $inicioSlot->format('Y-m-d H:i:s');
                }
            }
        }

        return $disponibilidad;
    }
}

?>
