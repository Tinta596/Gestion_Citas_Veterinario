<?php

namespace Backend\Security;

use PDO;
use PDOException;

final class LoginRateLimiter
{
    private const MAX_INTENTOS = 5;

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $secreto
    ) {}

    public function segundosBloqueo(string $email, string $ip): int
    {
        $clave = $this->clave($email, $ip);
        $stmt = $this->pdo->prepare(
            'SELECT GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), BloqueadoHasta))
             FROM IntentosLogin WHERE Clave = :clave AND BloqueadoHasta > NOW()'
        );
        $stmt->execute([':clave' => $clave]);

        return max(0, (int) ($stmt->fetchColumn() ?: 0));
    }

    public function registrarFallo(string $email, string $ip): void
    {
        $clave = $this->clave($email, $ip);
        for ($reintento = 0; $reintento < 3; $reintento++) {
            try {
                $this->pdo->beginTransaction();
                $stmt = $this->pdo->prepare(
                    'SELECT Intentos,
                            VentanaInicio <= DATE_SUB(NOW(), INTERVAL 15 MINUTE) AS VentanaExpirada,
                            BloqueadoHasta IS NOT NULL AND BloqueadoHasta <= NOW() AS BloqueoExpirado
                     FROM IntentosLogin WHERE Clave = :clave FOR UPDATE'
                );
                $stmt->execute([':clave' => $clave]);
                $fila = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$fila) {
                    $insertar = $this->pdo->prepare(
                        'INSERT INTO IntentosLogin (Clave, Intentos, VentanaInicio, BloqueadoHasta, Actualizado)
                         VALUES (:clave, 1, NOW(), NULL, NOW())'
                    );
                    $insertar->execute([':clave' => $clave]);
                    $this->pdo->commit();
                    return;
                }

                $reiniciar = (bool) $fila['VentanaExpirada'] || (bool) $fila['BloqueoExpirado'];
                $intentos = $reiniciar ? 1 : (int) $fila['Intentos'] + 1;
                $actualizar = $this->pdo->prepare(
                    'UPDATE IntentosLogin
                     SET Intentos = :intentos,
                         VentanaInicio = IF(:reiniciar_ventana = 1, NOW(), VentanaInicio),
                         BloqueadoHasta = IF(:crear_bloqueo = 1, DATE_ADD(NOW(), INTERVAL 15 MINUTE), NULL),
                         Actualizado = NOW()
                     WHERE Clave = :clave'
                );
                $actualizar->execute([
                    ':intentos' => $intentos,
                    ':reiniciar_ventana' => $reiniciar ? 1 : 0,
                    ':crear_bloqueo' => $intentos >= self::MAX_INTENTOS ? 1 : 0,
                    ':clave' => $clave,
                ]);
                $this->pdo->commit();
                return;
            } catch (PDOException $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                // Two first requests can race to insert the same key; retry after the winner commits.
                $codigoDriver = (int) ($e->errorInfo[1] ?? 0);
                $puedeReintentar = in_array($e->getCode(), ['23000', '40001'], true)
                    || in_array($codigoDriver, [1213, 1205], true);
                if (!$puedeReintentar || $reintento === 2) {
                    throw $e;
                }
            } catch (\Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $e;
            }
        }
    }

    public function limpiar(string $email, string $ip): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM IntentosLogin WHERE Clave = :clave');
        $stmt->execute([':clave' => $this->clave($email, $ip)]);
    }

    private function clave(string $email, string $ip): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)) . '|' . trim($ip), $this->secreto);
    }
}
