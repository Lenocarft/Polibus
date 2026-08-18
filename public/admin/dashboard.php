<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

// Original: admin/dashboard.php (y el resto de admin/*.php) no verificaba
// sesión ni rol. Cualquiera podía navegar directamente a
// admin/dashboard.php, admin/usuarios.php, etc. sin haber iniciado sesión.
Auth::requireRole([Auth::ROLE_ADMIN]);

$userService = new UserService($db);
$seatService = new SeatService($db);

$totalUsuarios = count($userService->listar());
$totalConductores = $userService->contarPorTipo(2);

$asientos = $seatService->listarAsientos();
$todosLosAsientos = array_merge($asientos['izquierda'], $asientos['derecha']);
$totalAsientos = count($todosLosAsientos);
$ocupados = count(array_filter($todosLosAsientos, fn ($a) => (int) $a['estado'] === 1));

$activePage = 'dashboard.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="../css/app.css">
    <title>Dashboard · POLIBUS Admin</title>
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/../partials/sidebar_admin.php'; ?>

    <div class="content-area">
        <div class="page-header">
            <div>
                <h1>Dashboard</h1>
                <ul class="breadcrumb"><li>Registros</li><li>/</li><li>PITNAV</li></ul>
            </div>
        </div>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="value"><?= (int) $totalUsuarios ?></div>
                <div class="label">Usuarios registrados</div>
            </div>
            <div class="stat-card">
                <div class="value"><?= (int) $ocupados ?> / <?= (int) $totalAsientos ?></div>
                <div class="label">Asientos ocupados</div>
            </div>
            <div class="stat-card">
                <div class="value"><?= (int) $totalConductores ?></div>
                <div class="label">Conductores activos</div>
            </div>
        </div>

        <div class="card">
            <p style="color:var(--color-text-muted);">
                Usa el menú lateral para gestionar usuarios, conductores, tickets y mensajes.
            </p>
        </div>
    </div>
</div>
</body>
</html>
