<?php
declare(strict_types=1);

/**
 * Validación de entradas. El proyecto original no validaba nada en el
 * servidor (solo JS opcional en el cliente, fácilmente saltable), lo que
 * permitía usuarios vacíos, contraseñas de 1 carácter, roles arbitrarios
 * inyectados vía input oculto modificado desde DevTools, etc.
 */
final class Validator
{
    /** @return string[] lista de errores; vacío si es válido */
    public static function registro(array $data): array
    {
        $errors = [];

        $usuario = trim((string)($data['usuario'] ?? ''));
        if ($usuario === '' || mb_strlen($usuario) < 3 || mb_strlen($usuario) > 50) {
            $errors[] = 'El usuario debe tener entre 3 y 50 caracteres.';
        } elseif (!preg_match('/^[\p{L}0-9._@-]+$/u', $usuario)) {
            $errors[] = 'El usuario contiene caracteres no permitidos.';
        }

        $password = (string)($data['contrasena'] ?? '');
        if (mb_strlen($password) < 8) {
            $errors[] = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors[] = 'La contraseña debe incluir al menos una mayúscula y un número.';
        }

        $confirmar = (string)($data['confirmar'] ?? '');
        if ($password !== $confirmar) {
            $errors[] = 'Las contraseñas no coinciden.';
        }

        return $errors;
    }

    public static function login(array $data): array
    {
        $errors = [];
        if (trim((string)($data['usuario'] ?? '')) === '') {
            $errors[] = 'Ingrese su usuario.';
        }
        if ((string)($data['contrasena'] ?? '') === '') {
            $errors[] = 'Ingrese su contraseña.';
        }
        return $errors;
    }

    public static function mensaje(array $data): array
    {
        $errors = [];
        $nombre = trim((string)($data['nombre'] ?? ''));
        $mensaje = trim((string)($data['mensaje'] ?? ''));
        if ($nombre === '' || mb_strlen($nombre) > 100) {
            $errors[] = 'El nombre es obligatorio (máx. 100 caracteres).';
        }
        if ($mensaje === '' || mb_strlen($mensaje) > 1000) {
            $errors[] = 'El mensaje es obligatorio (máx. 1000 caracteres).';
        }
        return $errors;
    }

    /** Sanitiza texto para salida segura en HTML (defensa en profundidad contra XSS). */
    public static function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public static function positiveInt(mixed $value): ?int
    {
        if (is_numeric($value) && (int)$value > 0 && (string)(int)$value === (string)$value) {
            return (int) $value;
        }
        return null;
    }
}
