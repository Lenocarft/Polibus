<?php
declare(strict_types=1);

/**
 * Protección CSRF. Ninguno de los formularios originales (registro, login,
 * reserva, eliminar usuario, reset de asientos...) tenía token CSRF, por lo
 * que un sitio malicioso podía inducir al navegador de una víctima
 * autenticada a, por ejemplo, borrar su propia cuenta o resetear los
 * asientos con solo cargar una imagen/formulario oculto.
 */
final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }

    public static function verify(?string $submitted): bool
    {
        if (!$submitted || empty($_SESSION[self::SESSION_KEY])) {
            return false;
        }
        return hash_equals($_SESSION[self::SESSION_KEY], $submitted);
    }

    /** Lanza 419-like response y detiene ejecución si el token no es válido. */
    public static function requireValid(): void
    {
        $submitted = $_POST['csrf_token'] ?? null;
        if (!self::verify($submitted)) {
            http_response_code(403);
            die('Solicitud inválida o expirada (CSRF). Recargue la página e intente de nuevo.');
        }
    }
}
