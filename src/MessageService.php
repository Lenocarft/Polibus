<?php
declare(strict_types=1);

/** Persistencia del formulario de contacto (RF-08). */
final class MessageService
{
    public function __construct(private PDO $db)
    {
    }

    public function guardar(string $nombre, string $mensaje, ?int $usuarioId = null): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO mensajes (nombre, mensaje, usuario_id, creado_en) VALUES (:n, :m, :u, NOW())'
        );
        $stmt->execute(['n' => $nombre, 'm' => $mensaje, 'u' => $usuarioId]);
    }

    public function listar(): array
    {
        return $this->db->query('SELECT * FROM mensajes ORDER BY creado_en DESC')->fetchAll();
    }
}
