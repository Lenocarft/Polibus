<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

Auth::requireLogin();

$numeroTicket = trim((string)($_GET['ticket'] ?? ''));
if ($numeroTicket === '') {
    http_response_code(400);
    die('Solicitud inválida.');
}

$seatService = new SeatService($db);
$asiento = $seatService->buscarPorTicket($numeroTicket);

if (!$asiento) {
    http_response_code(404);
    die('Ticket no encontrado.');
}

// Original: cualquiera con el número de ticket (fácil de adivinar/probar en
// secuencia con uniqid()) podía ver el ticket de otro usuario -> IDOR.
// Aquí solo el dueño de la reserva, un conductor o un administrador pueden verlo.
$esDueno = (int) $asiento['usuario_id'] === (int) Auth::id();
$esStaff = in_array(Auth::role(), [Auth::ROLE_ADMIN, Auth::ROLE_CONDUCTOR], true);
if (!$esDueno && !$esStaff) {
    http_response_code(403);
    die('No tiene permiso para ver este comprobante.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle del ticket · POLIBUS</title>
    <link rel="stylesheet" href="../css/app.css">
</head>
<body class="auth-shell">
    <main class="auth-card" style="text-align:left;">
        <h1 style="text-align:center;">Comprobante de viaje</h1>
        <div class="card" style="margin-top:1rem;">
            <p><strong>Asiento:</strong> <?= Validator::escape((string) $asiento['id_asiento']) ?></p>
            <p><strong>Estado:</strong> Reservado</p>
            <p><strong>Número de ticket:</strong> <?= Validator::escape($asiento['numero_ticket']) ?></p>
            <p><strong>Fecha de reserva:</strong> <?= Validator::escape($asiento['reservado_en'] ?? date('d/m/Y')) ?></p>
        </div>
        <button class="btn" style="margin-top:1rem;" onclick="window.print()">Imprimir / Guardar PDF</button>
        <a class="btn btn-outline" style="margin-top:.6rem;" href="../comprar.php">Volver</a>
        <p style="font-size:.8rem; color:var(--color-text-muted); margin-top:1rem;">
            Guarde una captura de este comprobante antes de abordar.
        </p>
    </main>
</body>
</html>
