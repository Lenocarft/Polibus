<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';

// Si ya hay sesión activa, no tiene sentido mostrar el login de nuevo.
if (Auth::check()) {
    header('Location: ' . Auth::redirectForRole(Auth::role()));
    exit;
}

$errors = [];
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    $usuario = trim((string)($_POST['usuario'] ?? ''));
    $errors = Validator::login($_POST);

    if (!$errors) {
        if (Auth::attempt($db, $usuario, (string) $_POST['contrasena'])) {
            header('Location: ' . Auth::redirectForRole(Auth::role()));
            exit;
        }
        // Mensaje genérico: no revela si el usuario existe o no (evita
        // enumeración de cuentas, a diferencia del original).
        $errors[] = 'Usuario o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Validator::escape(Csrf::token()) ?>">
    <title>Iniciar sesión · POLIBUS</title>
    <link rel="stylesheet" href="css/app.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="auth-shell">
    <main class="auth-card">
        <img class="logo" src="img/logo_sin_fondo.png" alt="POLIBUS">
        <h1>¡Bienvenido otra vez!</h1>

        <?php if ($errors): ?>
            <div class="field-error" style="margin-bottom:1rem;">
                <?= Validator::escape(implode(' ', $errors)) ?>
            </div>
        <?php endif; ?>

        <form id="form-login" action="Iniciar.php" method="post" novalidate>
            <?= Csrf::field() ?>
            <div class="field">
                <label for="usuario">Usuario</label>
                <input class="input" type="text" name="usuario" id="usuario"
                       value="<?= Validator::escape($usuario) ?>" autocomplete="username" required>
            </div>
            <div class="field">
                <label for="contrasena">Contraseña</label>
                <input class="input" type="password" name="contrasena" id="contrasena"
                       autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn">Ingresar</button>
        </form>

        <a class="muted-link" href="regis.php">¿No tienes cuenta? Regístrate</a>
    </main>
    <script src="js/app.js"></script>
</body>
</html>
