<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';

// El comprar.php original no verificaba sesión: cualquiera podía acceder
// directamente por URL sin haberse autenticado.
Auth::requireRole([Auth::ROLE_PASAJERO]);

$messageService = new MessageService($db);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mensaje'])) {
    Csrf::requireValid();
    $errors = Validator::mensaje($_POST);
    if (!$errors) {
        $messageService->guardar(
            trim($_POST['nombre']),
            trim($_POST['mensaje']),
            Auth::id()
        );
        Flash::set('success', 'Gracias, tu mensaje fue enviado.');
        header('Location: comprar.php');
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
    <title>POLIBUS · Inicio</title>
    <link rel="stylesheet" href="css/app.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="auth-shell">
    <main class="auth-card" style="width:min(480px,100%);">
        <img class="logo" src="img/logo_sin_fondo.png" alt="POLIBUS">
        <h1>¡Hola, <?= Validator::escape($_SESSION['nombre']) ?>!</h1>
        <p style="color:var(--color-text-muted); margin-top:-.5rem;">Todo listo para tu próximo viaje.</p>

        <a class="btn" href="ticket/index.php" style="margin-top:1rem;">Comprar / reservar asiento</a>
        <a class="btn btn-outline" href="perfil.php" style="margin-top:.6rem;">Mi perfil</a>

        <?php if ($errors): ?>
            <div class="field-error" style="margin:1rem 0;">
                <?php foreach ($errors as $e): ?><div><?= Validator::escape($e) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="comprar.php" method="post" style="margin-top:1.5rem; text-align:left;">
            <?= Csrf::field() ?>
            <h1 style="font-size:1.1rem;">Dejar un mensaje</h1>
            <div class="field">
                <label for="nombre">Nombre</label>
                <input class="input" type="text" name="nombre" id="nombre"
                       value="<?= Validator::escape($_SESSION['nombre']) ?>" required>
            </div>
            <div class="field">
                <label for="mensaje">Mensaje</label>
                <input class="input" type="text" name="mensaje" id="mensaje" required>
            </div>
            <button type="submit" class="btn">Enviar mensaje</button>
        </form>

        <a class="muted-link" href="logout.php">Cerrar sesión</a>
    </main>
    <script src="js/app.js"></script>
    <?php Flash::render(); ?>
</body>
</html>
