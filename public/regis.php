<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';

if (Auth::check()) {
    header('Location: ' . Auth::redirectForRole(Auth::role()));
    exit;
}

$errors = [];
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    $usuario = trim((string)($_POST['usuario'] ?? ''));
    $errors = Validator::registro($_POST);

    $userService = new UserService($db);
    if (!$errors && $userService->existeUsername($usuario)) {
        $errors[] = 'Ese nombre de usuario ya está en uso.';
    }

    if (!$errors) {
        // El rol SIEMPRE se fija en el servidor a "pasajero" (tipo 0).
        // El formulario original enviaba un input oculto "rol" que un
        // usuario podía editar desde DevTools y auto-asignarse admin (tipo 1)
        // o conductor (tipo 2) — Broken Access Control (OWASP A01).
        $userService->crear($usuario, (string) $_POST['contrasena'], 0);

        Flash::set('success', 'Cuenta creada correctamente. Ya puedes iniciar sesión.');
        header('Location: Iniciar.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Validator::escape(Csrf::token()) ?>">
    <title>Registrarse · POLIBUS</title>
    <link rel="stylesheet" href="css/app.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="auth-shell">
    <main class="auth-card">
        <img class="logo" src="img/logo_sin_fondo.png" alt="POLIBUS">
        <h1>Crear cuenta</h1>

        <?php if ($errors): ?>
            <div class="field-error" style="margin-bottom:1rem;">
                <?php foreach ($errors as $e): ?>
                    <div><?= Validator::escape($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form id="form-registro" action="regis.php" method="post" novalidate>
            <?= Csrf::field() ?>
            <div class="field">
                <label for="usuario">Usuario</label>
                <input class="input" type="text" name="usuario" id="usuario"
                       value="<?= Validator::escape($usuario) ?>" autocomplete="username" required>
            </div>
            <div class="field">
                <label for="contrasena">Contraseña</label>
                <input class="input" type="password" name="contrasena" id="contrasena"
                       autocomplete="new-password" required>
            </div>
            <div class="field">
                <label for="confirmar">Confirmar contraseña</label>
                <input class="input" type="password" name="confirmar" id="confirmar"
                       autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn">Registrarse</button>
        </form>

        <a class="muted-link" href="Iniciar.php">¿Ya tienes cuenta? Inicia sesión</a>
    </main>
    <script src="js/app.js"></script>
</body>
</html>
