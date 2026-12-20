<?php 

namespace Backend\Data;

use Backend\Models\DetalleFactura;
use Backend\Interfaces\IDetalleFactura;
use PDO;

class DetalleFacturaRepository implements IDetalleFactura {
    public function __construct(private PDO $pdo) {}

    private const TASA_IMPUESTO = 0.19;

    public function agregarDetalle(DetalleFactura $detalle): DetalleFactura
    {
        if ($detalle->Cantidad <= 0) {
            throw new \InvalidArgumentException('La cantidad debe ser mayor que cero');
        }
        if ($detalle->PrecioUnitario < 0) {
            throw new \InvalidArgumentException('El precio no puede ser negativo');
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("SELECT estado FROM factura WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $detalle->IdFactura]);
            $estado = $stmt->fetchColumn();

            if ($estado === false) {
                throw new \RuntimeException('Factura no encontrada');
            }
            if ($estado !== 'PENDIENTE') {
                throw new \RuntimeException('Solo se pueden modificar facturas pendientes');
            }

            $stmt = $this->pdo->prepare(
                "INSERT INTO detalle_factura (id_factura, id_servicio, descripcion, cantidad, precio_unitario)
                VALUES (:idFactura, :idServicio, :descripcion, :cantidad, :precio)"
            );
            $stmt->execute([
                ':idFactura'   => $detalle->IdFactura,
                ':idServicio'  => $detalle->IdServicio,
                ':descripcion' => $detalle->Descripcion,
                ':cantidad'    => $detalle->Cantidad,
                ':precio'      => $detalle->PrecioUnitario,
            ]);
            $detalle->Id = (int) $this->pdo->lastInsertId();

            $this->recalcularTotales($detalle->IdFactura);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $detalle;
    }

    public function actualizarDetalle(DetalleFactura $detalle): DetalleFactura
    {
        if ($detalle->Cantidad <= 0) {
            throw new \InvalidArgumentException('La cantidad debe ser mayor que cero');
        }
        if ($detalle->PrecioUnitario < 0) {
            throw new \InvalidArgumentException('El precio no puede ser negativo');
        }

        $this->pdo->beginTransaction();

        try {
            // La factura se toma de la base de datos, no del objeto que llega
            $stmt = $this->pdo->prepare("SELECT id_factura FROM detalle_factura WHERE id = :id");
            $stmt->execute([':id' => $detalle->Id]);
            $idFactura = $stmt->fetchColumn();

            if ($idFactura === false) {
                throw new \RuntimeException('Detalle no encontrado');
            }

            $this->bloquearFacturaPendiente((int) $idFactura);

            $stmt = $this->pdo->prepare(
                "UPDATE detalle_factura
                SET id_servicio = :idServicio,
                    descripcion = :descripcion,
                    cantidad = :cantidad,
                    precio_unitario = :precio
                WHERE id = :id"
            );
            $stmt->execute([
                ':idServicio'  => $detalle->IdServicio,
                ':descripcion' => $detalle->Descripcion,
                ':cantidad'    => $detalle->Cantidad,
                ':precio'      => $detalle->PrecioUnitario,
                ':id'          => $detalle->Id,
            ]);

            $this->recalcularTotales((int) $idFactura);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $detalle->IdFactura = (int) $idFactura;

        return $detalle;
    }

    private function recalcularTotales(int $idFactura): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE factura
            SET subtotal = (SELECT COALESCE(SUM(subtotal), 0)
                            FROM detalle_factura
                            WHERE id_factura = :idSub),
                impuesto = ROUND(subtotal * :tasa, 2),
                total    = subtotal + impuesto
            WHERE id = :id"
        );
        $stmt->execute([
            ':idSub' => $idFactura,
            ':tasa'  => self::TASA_IMPUESTO,
            ':id'    => $idFactura,
        ]);
    }

    public function eliminarDetalle(int $idDetalle): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("SELECT id_factura FROM detalle_factura WHERE id = :id");
            $stmt->execute([':id' => $idDetalle]);
            $idFactura = $stmt->fetchColumn();

            if ($idFactura === false) {
                $this->pdo->rollBack();
                return false;
            }

            $this->bloquearFacturaPendiente((int) $idFactura);

            $stmt = $this->pdo->prepare("DELETE FROM detalle_factura WHERE id = :id");
            $stmt->execute([':id' => $idDetalle]);

            $this->recalcularTotales((int) $idFactura);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return true;
    }

    public function obtenerPorFactura(int $idFactura): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, id_factura, id_servicio, descripcion, cantidad, precio_unitario
                FROM detalle_factura
                WHERE id_factura = :idFactura
                ORDER BY id"
        );
        $stmt->execute([':idFactura' => $idFactura]);

        return array_map(
            fn(array $fila) => $this->mapear($fila),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    private function bloquearFacturaPendiente(int $idFactura): void
    {
        $stmt = $this->pdo->prepare("SELECT estado FROM factura WHERE id = :id FOR UPDATE");
        $stmt->execute([':id' => $idFactura]);
        $estado = $stmt->fetchColumn();

        if($estado === false){
            throw new \RuntimeException('Factura no encontrada');
        }
        if($estado !== 'PEDIENTE'){
            throw new \RuntimeException('Solo se pueden modificar facturas pedientes');
        }
    }

    private function mapear(array $fila): DetalleFactura
    {
        return new DetalleFactura(
            Id: (int) $fila['id'],
            IdFactura: (int) $fila['id_factura'],
            IdServicio: $fila['id_servicio'] !== null ? (int) $fila['id_servicio'] : null,
            Descripcion: $fila['descripcion'],
            Cantidad: (int) $fila['cantidad'],
            PrecioUnitario: (float) $fila['precio_unitario']
        );
    }
}

?>