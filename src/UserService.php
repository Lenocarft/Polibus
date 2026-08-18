<?php
declare(strict_types=1);

/**
 * CRUD de usuarios/conductores para el panel administrativo.
 *
 * Corrige, respecto al original:
 *  - admin/Procesar_Usuarios.php: concatenaba el username y el rol
 *    directamente en el SQL ("INSERT INTO usuarios (...) VALUES
 *    ('$nombreUsuario', ...)") -> inyección SQL clásica.
 *  - admin/procesar_edicion.php: sobrescribía username_password con el
 *    valor de texto plano del formulario (real_escape_string no cifra
 *    nada), destruyendo el hash bcrypt existente y dejando la contraseña
 *    en texto claro en la base de datos. Aquí SOLO se actualiza la
 *    contraseña si el admin proporcionó una nueva, y siempre se re-hashea.
 *  - admin/eliminar.php: no verificaba rol ni CSRF; permitía borrar
 *    cualquier usuario (incluido el propio admin) desde una URL GET.
 */
final class UserService
{
    public function __construct(private PDO $db)
    {
    }

    public function listar(): array
    {
        return $this->db->query(
            'SELECT id, username, tipo, creado_en FROM usuarios ORDER BY id DESC'
        )->fetchAll();
    }

    public function buscar(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, username, tipo FROM usuarios WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function existeUsername(string $username, ?int $excluirId = null): bool
    {
        $sql = 'SELECT id FROM usuarios WHERE username = :username';
        $params = ['username' => $username];
        if ($excluirId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excluirId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetch();
    }

    public function crear(string $username, string $password, int $tipo): int
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare(
            'INSERT INTO usuarios (username, username_password, tipo, creado_en) VALUES (:u, :p, :t, NOW())'
        );
        $stmt->execute(['u' => $username, 'p' => $hash, 't' => $tipo]);
        return (int) $this->db->lastInsertId();
    }

    /** $nuevaPassword puede ser null/"" para conservar la contraseña actual. */
    public function actualizar(int $id, string $username, int $tipo, ?string $nuevaPassword = null): bool
    {
        if ($nuevaPassword !== null && $nuevaPassword !== '') {
            $hash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare(
                'UPDATE usuarios SET username = :u, tipo = :t, username_password = :p WHERE id = :id'
            );
            return $stmt->execute(['u' => $username, 't' => $tipo, 'p' => $hash, 'id' => $id]);
        }

        $stmt = $this->db->prepare('UPDATE usuarios SET username = :u, tipo = :t WHERE id = :id');
        return $stmt->execute(['u' => $username, 't' => $tipo, 'id' => $id]);
    }

    public function eliminar(int $id, int $solicitanteId): bool
    {
        if ($id === $solicitanteId) {
            // Un admin no debe poder auto-eliminarse por accidente y quedarse
            // sin acceso ni auditoría de quién lo hizo.
            throw new InvalidArgumentException('No puede eliminar su propia cuenta.');
        }
        $stmt = $this->db->prepare('DELETE FROM usuarios WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function contarPorTipo(int $tipo): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) AS total FROM usuarios WHERE tipo = :t');
        $stmt->execute(['t' => $tipo]);
        return (int) $stmt->fetch()['total'];
    }
}
