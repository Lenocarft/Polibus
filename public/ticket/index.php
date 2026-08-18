<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

// El ticket/index.php e include mostrar_asientos.php originales no
// verificaban sesión: un visitante anónimo podía ver y (vía reservar.php)
// incluso reservar asientos sin haber iniciado sesión.
Auth::requireRole([Auth::ROLE_PASAJERO]);

$seatService = new SeatService($db);
$asientos = $seatService->listarAsientos();

function renderAsientos(array $asientos): void
{
    echo '<div class="seats-grid" data-seat-grid>';
    foreach ($asientos as $asiento) {
        $ocupado = (int) $asiento['estado'] === 1;
        $classes = 'seat' . ($ocupado ? ' seat--taken' : '');
        printf(
            '<button type="button" class="%s" data-seat-id="%d" %s>%d</button>',
            $classes,
            (int) $asiento['id_asiento'],
            $ocupado ? 'disabled aria-disabled="true"' : '',
            (int) $asiento['id_asiento']
        );
    }
    echo '</div>';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Validator::escape(Csrf::token()) ?>">
    <title>Reserva de asientos · POLIBUS</title>
    <link rel="stylesheet" href="../css/app.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="content-area">
        <div class="page-header">
            <div>
                <h1>Selecciona tu asiento</h1>
                <p style="color:var(--color-text-muted);">Toca un asiento disponible para reservarlo.</p>
            </div>
            <a class="btn btn-outline btn-sm" href="../comprar.php">&larr; Volver</a>
        </div>

        <div class="seat-legend">
            <span><i class="dot dot--free"></i> Disponible</span>
            <span><i class="dot dot--taken"></i> Ocupado</span>
            <span><i class="dot dot--selected"></i> Seleccionado</span>
        </div>

        <div class="bus-layout">
            <div class="bus-side">
                <h2 style="font-size:.9rem; color:var(--color-text-muted);">Izquierda</h2>
                <?php renderAsientos($asientos['izquierda']); ?>
            </div>
            <div class="bus-side">
                <h2 style="font-size:.9rem; color:var(--color-text-muted);">Derecha</h2>
                <?php renderAsientos($asientos['derecha']); ?>
            </div>
        </div>
    </div>

    <div id="seat-detail" class="seat-detail">
        <p id="seat-info"></p>
        <div class="actions">
            <button id="seat-confirm" class="btn">Confirmar reserva</button>
            <button id="seat-cancel" class="btn btn-outline">Cancelar</button>
        </div>
    </div>

    <script src="../js/app.js"></script>
</body>
</html>
