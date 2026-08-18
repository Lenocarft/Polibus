<?php
declare(strict_types=1);

/**
 * Uso: php scripts/crear_admin.php <usuario> <contraseña>
 * Crea (o actualiza) un usuario con rol administrador (tipo = 1),
 * usando password_hash() real en lugar de un hash de ejemplo hardcodeado.
 */

require __DIR__ . '/../config/bootstrap.php';

if ($argc !== 3) {
    fwrite(STDERR, "Uso: php scripts/crear_admin.php <usuario> <contraseña>\n");
    exit(1);
}

[, $username, $password] = $argv;

$errors = Validator::registro([
    'usuario' => $username,
    'contrasena' => $password,
    'confirmar' => $password,
]);
if ($errors) {
    fwrite(STDERR, implode("\n", $errors) . "\n");
    exit(1);
}

$userService = new UserService($db);
if ($userService->existeUsername($username)) {
    fwrite(STDERR, "Ya existe un usuario con ese nombre.\n");
    exit(1);
}

$id = $userService->crear($username, $password, 1); // 1 = admin
echo "Administrador creado con id {$id}.\n";
