<?php
declare(strict_types=1);

/**
 * Bootstrap único de la aplicación. Sustituye a los ~7 archivos config.php /
 * db.php casi idénticos que existían (raíz, admin/, ticket/) y que fijaban
 * cookies de sesión inseguras por defecto.
 */

// --- Autoload simple (sin Composer, un proyecto académico no lo necesita) ---
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/../src/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});

Env::load(__DIR__ . '/../.env');

// --- Endurecimiento de la sesión (antes: session_start() a secas) ---
$secure = (Env::get('APP_ENV') === 'production');
session_set_cookie_params([
    'lifetime' => (int) Env::get('SESSION_LIFETIME', '3600'),
    'path'     => '/',
    'secure'   => $secure,   // solo por HTTPS en producción
    'httponly' => true,      // no accesible desde JavaScript (mitiga XSS -> robo de cookie)
    'samesite' => 'Lax',     // mitiga CSRF en navegación cruzada
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline' https:; script-src 'self' https: 'unsafe-inline'; frame-src https://www.google.com;");

date_default_timezone_set('America/Santo_Domingo');

$db = Database::connection();
