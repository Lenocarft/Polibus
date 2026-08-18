<?php
declare(strict_types=1);

/**
 * Punto único de conexión a la base de datos.
 *
 * Antes: cada archivo (carga.php, carga2.php, conductor.php, ticket/db.php,
 * admin/config.php...) definía su propio $servername/$username/$password
 * hardcodeados con el usuario "root" y contraseña vacía. Esto violaba DRY,
 * dificultaba rotar credenciales, y exponía el usuario root de MySQL a
 * cualquier script.
 *
 * Ahora: una sola clase, una sola conexión PDO reutilizada (Singleton),
 * credenciales leídas de variables de entorno (.env, fuera del repo),
 * modo de errores por excepción y placeholders con parámetros nombrados/
 * posicionales en TODAS las consultas (ver src/*.php) para eliminar
 * inyección SQL.
 */
final class Database
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        Env::load(dirname(__DIR__) . '/.env');

        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '3306');
        $db   = Env::get('DB_NAME', 'polibus');
        $user = Env::get('DB_USER', 'polibus_app');
        $pass = Env::get('DB_PASS', '');

        $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";

        try {
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // usa prepared statements reales del servidor
            ]);
        } catch (PDOException $e) {
            // Nunca se expone el mensaje real de PDO al usuario final (puede filtrar
            // rutas, versión de MySQL o credenciales parciales).
            error_log('[DB CONNECTION ERROR] ' . $e->getMessage());
            http_response_code(500);
            die('No fue posible conectar con el servicio en este momento. Intente más tarde.');
        }

        return self::$instance;
    }
}
