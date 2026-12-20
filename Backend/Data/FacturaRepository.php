<?php 

namespace Backend\Data;

use Backend\Interfaces\IFactura;
use Backend\Models\Estado;
use Backend\Models\Factura;
use Backend\Models\MetodoPago;
use PDO;

class FacturaRepository implements IFactura{
    public function __construct(private PDO $pdo) {}

    public function crearFactura(Factura $factura): Factura
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO factura (numero, id_cliente, id_cita, fecha, subtotal, impuesto, total, metodo_pago, estado)
                VALUES (:numero, :idCliente, :idCita, :fecha, :subtotal, :impuesto, :total, :metodoPago, :estado)"
            );
            $stmt->execute([
                ':numero'     => 'TMP-' . bin2hex(random_bytes(6)), // temporal, es UNIQUE
                ':idCliente'  => $factura->IdCliente,
                ':idCita'     => $factura->IdCita,
                ':fecha'      => $factura->Fecha->format('Y-m-d H:i:s'),
                ':subtotal'   => $factura->Subtotal,
                ':impuesto'   => $factura->Impuesto,
                ':total'      => $factura->Total,
                ':metodoPago' => $factura->MetodoPago?->value,
                ':estado'     => $factura->Estado->value,
            ]);
            $factura->Id = (int) $this->pdo->lastInsertId();

            // El número definitivo sale del id: FV-000123
            $factura->Numero = 'FV-' . str_pad((string) $factura->Id, 6, '0', STR_PAD_LEFT);
            $stmt = $this->pdo->prepare("UPDATE factura SET numero = :numero WHERE id = :id");
            $stmt->execute([':numero' => $factura->Numero, ':id' => $factura->Id]);

            $stmt = $this->pdo->prepare(
                "INSERT INTO detalle_factura (id_factura, id_servicio, descripcion, cantidad, precio_unitario)
                VALUES (:idFactura, :idServicio, :descripcion, :cantidad, :precio)"
            );
            foreach ($factura->Detalles as $detalle) {
                $stmt->execute([
                    ':idFactura'   => $factura->Id,
                    ':idServicio'  => $detalle->IdServicio,
                    ':descripcion' => $detalle->Descripcion,
                    ':cantidad'    => $detalle->Cantidad,
                    ':precio'      => $detalle->PrecioUnitario,
                ]);
                $detalle->Id = (int) $this->pdo->lastInsertId();
                $detalle->IdFactura = $factura->Id;
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $factura;
    }

    public function obtenerPorId(int $idFactura): ?Factura
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM factura WHERE id = :id"
        );
        $stmt->execute([':id' => $idFactura]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->mapear($fila) : null;
    }

    public function obtenerPorCliente(int $idCliente): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM factura WHERE id_cliente = :idCliente ORDER BY fecha DESC");
        $stmt->execute([':idCliente' => $idCliente]);

        return array_map(fn(array $f) => $this->mapear($f), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function obtenerTodas(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM factura ORDER BY fecha DESC");

        return array_map(fn(array $f) => $this->mapear($f), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function existeActivaPorCita(int $idCita): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM factura WHERE id_cita = :idCita AND estado <> 'ANULADA'"
        );
        $stmt->execute([':idCita' => $idCita]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function registrarPago(int $idFactura, MetodoPago $metodoPago): Factura
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "SELECT estado, total FROM factura WHERE id = :id FOR UPDATE"
            );
            $stmt->execute([':id' => $idFactura]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                throw new \RuntimeException('Factura no encontrada');
            }
            if ($fila['estado'] !== 'PENDIENTE') {
                throw new \RuntimeException('Solo se pueden pagar facturas pendientes');
            }
            if ((float) $fila['total'] <= 0) {
                throw new \RuntimeException('No se puede pagar una factura sin valor');
            }

            $stmt = $this->pdo->prepare(
                "UPDATE factura
                SET estado = 'PAGADA',
                    metodo_pago = :metodo
                WHERE id = :id"
            );
            $stmt->execute([
                ':metodo' => $metodoPago->value,
                ':id'     => $idFactura,
            ]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $this->obtenerPorId($idFactura);
    }

    public function anularFactura(int $idFactura): Factura
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("SELECT estado FROM factura WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $idFactura]);
            $estado = $stmt->fetchColumn();

            if ($estado === false) {
                throw new \RuntimeException('Factura no encontrada');
            }
            if ($estado === 'ANULADA') {
                throw new \RuntimeException('La factura ya está anulada');
            }

            $stmt = $this->pdo->prepare("UPDATE factura SET estado = 'ANULADA' WHERE id = :id");
            $stmt->execute([':id' => $idFactura]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $this->obtenerPorId($idFactura);
    }

    private function mapear(array $fila): Factura
    {
        return new Factura(
            Id: (int) $fila['id'],
            Numero: $fila['numero'],
            IdCliente: (int) $fila['id_cliente'],
            IdCita: $fila['id_cita'] !== null ? (int) $fila['id_cita'] : null,
            Fecha: new \DateTime($fila['fecha']),
            Subtotal: (float) $fila['subtotal'],
            Impuesto: (float) $fila['impuesto'],
            Total: (float) $fila['total'],
            MetodoPago: $fila['metodo_pago'] !== null
                ? MetodoPago::from($fila['metodo_pago'])
                : null,
            Estado: Estado::from($fila['estado'])
        );
    }
}

?>