<?php
declare(strict_types=1);

/**
 * Lógica de negocio de asientos/reservas, separada de la vista (antes vivía
 * mezclada dentro de ticket/reservar.php, ticket/mostrar_asientos.php,
 * ticket/reset_asientos.php y borrar.php con 4 conexiones mysqli distintas).
 *
 * Corrige además un bug de concurrencia real (RNF-07 del PDF / US-04
 * escenario 2): el reservar.php original hacía SELECT y luego UPDATE en dos
 * pasos separados sin bloqueo de fila, por lo que dos usuarios podían leer
 * "disponible" al mismo tiempo y ambos reservar el mismo asiento (race
 * condition clásica TOCTOU). Aquí se usa una transacción con
 * "SELECT ... FOR UPDATE" para bloquear la fila hasta el commit.
 */
final class SeatService
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array{izquierda: array, derecha: array} */
    public function listarAsientos(): array
    {
        $stmt = $this->db->query(
            'SELECT id_asiento, estado, descripcion_asiento, numero_ticket
             FROM asientos ORDER BY descripcion_asiento, id_asiento'
        );

        $izquierda = [];
        $derecha = [];
        foreach ($stmt as $row) {
            if ($row['descripcion_asiento'] === 'Izquierda') {
                $izquierda[] = $row;
            } else {
                $derecha[] = $row;
            }
        }

        return ['izquierda' => $izquierda, 'derecha' => $derecha];
    }

    /**
     * Reserva un asiento de forma atómica.
     * @return array{ok: bool, message: string, ticket?: string}
     */
    public function reservar(int $idAsiento, int $usuarioId): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT estado FROM asientos WHERE id_asiento = :id FOR UPDATE'
            );
            $stmt->execute(['id' => $idAsiento]);
            $asiento = $stmt->fetch();

            if (!$asiento) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Asiento no encontrado.'];
            }

            if ((int) $asiento['estado'] !== 0) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'El asiento ya está reservado.'];
            }

            $numeroTicket = 'ticket_' . bin2hex(random_bytes(8));

            $update = $this->db->prepare(
                'UPDATE asientos
                 SET estado = 1, numero_ticket = :ticket, usuario_id = :usuario, reservado_en = NOW()
                 WHERE id_asiento = :id'
            );
            $update->execute([
                'ticket' => $numeroTicket,
                'usuario' => $usuarioId,
                'id' => $idAsiento,
            ]);

            $this->db->commit();
            return ['ok' => true, 'message' => 'Reserva confirmada.', 'ticket' => $numeroTicket];
        } catch (Throwable $e) {
            $this->db->rollBack();
            error_log('[SeatService::reservar] ' . $e->getMessage());
            return ['ok' => false, 'message' => 'No fue posible procesar la reserva. Intente de nuevo.'];
        }
    }

    public function buscarPorTicket(string $numeroTicket): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_asiento, estado, numero_ticket, usuario_id, reservado_en
             FROM asientos WHERE numero_ticket = :ticket LIMIT 1'
        );
        $stmt->execute(['ticket' => $numeroTicket]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Libera un único asiento (abordaje confirmado por el conductor). */
    public function marcarAbordado(int $idAsiento): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE asientos SET estado = 0, numero_ticket = NULL, usuario_id = NULL WHERE id_asiento = :id'
        );
        return $stmt->execute(['id' => $idAsiento]);
    }

    /** Resetea TODOS los asientos ocupados (fin de recorrido). Solo debe invocarse tras requireRole(). */
    public function resetearTodos(): int
    {
        $stmt = $this->db->prepare(
            'UPDATE asientos SET estado = 0, numero_ticket = NULL, usuario_id = NULL WHERE estado = 1'
        );
        $stmt->execute();
        return $stmt->rowCount();
    }

    /** Lista de pasajeros del viaje actual, para el panel del conductor. */
    public function listarAbordaje(): array
    {
        $stmt = $this->db->query(
            "SELECT a.id_asiento, a.numero_ticket, u.username
             FROM asientos a
             LEFT JOIN usuarios u ON u.id = a.usuario_id
             WHERE a.estado = 1
             ORDER BY a.id_asiento"
        );
        return $stmt->fetchAll();
    }
}
