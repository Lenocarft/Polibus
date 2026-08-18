<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';

// El perfil.php original era una plantilla estática de demostración
// ("Michel Tranton", 24.9K seguidores) sin ninguna conexión a la base de
// datos ni relación con el usuario autenticado (US-02 nunca fue
// implementada realmente). Esta versión sí cumple RF-01/US-02.
Auth::requireLogin();

$userService = new UserService($db);
$usuario = $userService->buscar((int) Auth::id());
if (!$usuario) {
    Auth::logout();
    header('Location: Iniciar.php');
    exit;
}

$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    $nuevoUsername = trim((string)($_POST['usuario'] ?? ''));
    $nuevaPassword = (string)($_POST['contrasena'] ?? '');

    if (mb_strlen($nuevoUsername) < 3) {
        $errors[] = 'El usuario debe tener al menos 3 caracteres.';
    } elseif ($userService->existeUsername($nuevoUsername, $usuario['id'])) {
        $errors[] = 'Ese nombre de usuario ya está en uso.';
    }

    if ($nuevaPassword !== '' && mb_strlen($nuevaPassword) < 8) {
        $errors[] = 'La nueva contraseña debe tener al menos 8 caracteres.';
    }

    if (!$errors) {
        $userService->actualizar($usuario['id'], $nuevoUsername, (int) $usuario['tipo'], $nuevaPassword ?: null);
        $usuario['username'] = $nuevoUsername;
        $_SESSION['nombre'] = $nuevoUsername;
        $success = 'Perfil actualizado correctamente.';
    }
}

$rolLegible = ['usuario' => 'Pasajero', 'admin' => 'Administrador', 'conductor' => 'Conductor'][Auth::role()] ?? Auth::role();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Validator::escape(Csrf::token()) ?>">
    <title>Mi perfil · POLIBUS</title>
    <link rel="stylesheet" href="css/app.css">
</head>
<body class="auth-shell">
    <main class="auth-card" style="width:min(440px,100%); text-align:left;">
        <h1 style="text-align:center;">Mi perfil</h1>
        <p style="text-align:center; color:var(--color-text-muted); margin-top:-.5rem;">
            Rol: <span class="badge badge--<?= Validator::escape(Auth::role()) ?>"><?= Validator::escape($rolLegible) ?></span>
        </p>

        <?php if ($success): ?>
            <div class="card" style="background:#eafaf0; color:#15803d; margin-bottom:1rem;"><?= Validator::escape($success) ?></div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="field-error" style="margin-bottom:1rem;">
                <?php foreach ($errors as $e): ?><div><?= Validator::escape($e) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="perfil.php" method="post">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="usuario">Nombre de usuario</label>
                <input class="input" type="text" name="usuario" id="usuario" value="<?= Validator::escape($usuario['username']) ?>" required>
            </div>
            <div class="field">
                <label for="contrasena">Nueva contraseña (opcional)</label>
                <input class="input" type="password" name="contrasena" id="contrasena" placeholder="Dejar en blanco para no cambiarla">
            </div>
            <button type="submit" class="btn">Guardar cambios</button>
        </form>

        <a class="muted-link" href="comprar.php">&larr; Volver</a>
    </main>
</body>
</html>
