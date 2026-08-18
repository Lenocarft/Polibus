<?php
declare(strict_types=1);

/**
 * Autenticación y control de acceso por rol.
 *
 * Problema original: NINGÚN archivo protegido (comprar.php, conductor.php,
 * ticket/*.php, admin/*.php) verificaba $_SESSION antes de mostrar datos o
 * ejecutar acciones. Esto es "Broken Access Control" (OWASP A01:2021):
 * cualquiera que conociera la URL, autenticado o no, podía:
 *   - ver/editar/borrar usuarios (admin/usuarios.php, eliminar.php)
 *   - resetear todos los asientos (ticket/reset_asientos.php)
 *   - marcar tickets como abordados (borrar.php)
 *
 * Esta clase centraliza:
 *   - inicio de sesión con regeneración de ID (previene session fixation)
 *   - cierre de sesión seguro (destruye sesión y cookie)
 *   - helpers requireLogin()/requireRole() que TODA página protegida debe
 *     invocar como primera línea después del bootstrap.
 */
final class Auth
{
    public const ROLE_PASAJERO  = 'usuario';
    public const ROLE_ADMIN     = 'admin';
    public const ROLE_CONDUCTOR = 'conductor';

    public static function attempt(PDO $db, string $username, string $password): bool
    {
        $stmt = $db->prepare(
            'SELECT id, username, username_password, tipo FROM usuarios WHERE username = :username LIMIT 1'
        );
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        // Comparación en tiempo constante vía password_verify; nunca revela
        // si falló por usuario inexistente o contraseña incorrecta.
        if (!$user || !password_verify($password, $user['username_password'])) {
            usleep(random_int(150000, 300000)); // mitiga enumeración por timing
            return false;
        }

        session_regenerate_id(true); // previene session fixation
        $_SESSION['usuario_id'] = (int) $user['id'];
        $_SESSION['nombre']     = $user['username'];
        $_SESSION['rol']        = self::roleFromTipo((int) $user['tipo']);
        $_SESSION['login_time'] = time();

        // Rehash transparente si el costo de bcrypt configurado cambió.
        if (password_needs_rehash($user['username_password'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $db->prepare('UPDATE usuarios SET username_password = :hash WHERE id = :id');
            $upd->execute(['hash' => $newHash, 'id' => $user['id']]);
        }

        return true;
    }

    public static function roleFromTipo(int $tipo): string
    {
        return match ($tipo) {
            1 => self::ROLE_ADMIN,
            2 => self::ROLE_CONDUCTOR,
            default => self::ROLE_PASAJERO,
        };
    }

    public static function redirectForRole(string $role): string
    {
        return match ($role) {
            self::ROLE_ADMIN => '/admin/dashboard.php',
            self::ROLE_CONDUCTOR => '/conductor.php',
            default => '/comprar.php',
        };
    }

    public static function check(): bool
    {
        return isset($_SESSION['usuario_id'], $_SESSION['rol']);
    }

    public static function role(): ?string
    {
        return $_SESSION['rol'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : null;
    }

    /** Debe llamarse al inicio de toda página que requiera sesión activa. */
    public static function requireLogin(string $loginPath = '/Iniciar.php'): void
    {
        if (!self::check()) {
            header('Location: ' . $loginPath);
            exit;
        }
    }

    /** Debe llamarse al inicio de toda página restringida a uno o más roles. */
    public static function requireRole(array $roles, string $forbiddenPath = '/comprar.php'): void
    {
        self::requireLogin();
        if (!in_array(self::role(), $roles, true)) {
            http_response_code(403);
            header('Location: ' . $forbiddenPath);
            exit;
        }
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie('PHPSESSID', '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}
