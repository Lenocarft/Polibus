<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';

// Original: conductor.php mostraba la tabla de asientos a CUALQUIERA (sin
// sesión), con una consulta mysqli aparte con credenciales duplicadas, y el
// botón de "recibido" apuntaba a borrar.php, que ejecutaba
//   UPDATE asientos SET ... WHERE id_asiento = $id
// interpolando $_POST['id'] directo en el SQL: inyección SQL explotable
// (por ejemplo id = "1 OR 1=1" liberaba TODOS los asientos) y sin ningún
// control de acceso.
Auth::requireRole([Auth::ROLE_CONDUCTOR, Auth::ROLE_ADMIN]);

$seatService = new SeatService($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    if (isset($_POST['marcar_abordado'])) {
        $id = Validator::positiveInt($_POST['id_asiento'] ?? null);
        if ($id !== null) {
            $seatService->marcarAbordado($id);
            Flash::set('success', 'Pasajero marcado como abordado.');
        }
    } elseif (isset($_POST['resetear_unidad'])) {
        $total = $seatService->resetearTodos();
        Flash::set('success', "Unidad reiniciada. {$total} asiento(s) liberado(s).");
    }

    header('Location: conductor.php');
    exit;
}

$pasajeros = $seatService->listarAbordaje();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Validator::escape(Csrf::token()) ?>">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="css/app.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <title>Panel del conductor · POLIBUS</title>
</head>
<body>
    <div class="content-area">
        <div class="page-header">
            <div>
                <h1>Lista de abordaje</h1>
                <p style="color:var(--color-text-muted);">Marca cada pasajero al recibir su ticket.</p>
            </div>
            <form method="post" onsubmit="return confirmReset(event)">
                <?= Csrf::field() ?>
                <input type="hidden" name="resetear_unidad" value="1">
                <button type="submit" class="btn btn-danger btn-sm">
                    <i class='bx bx-reset'></i> Reiniciar unidad
                </button>
            </form>
        </div>

        <div class="card">
            <?php if (!$pasajeros): ?>
                <p class="empty-state">0 pasajeros registrados para este turno.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>Asiento</th><th>Pasajero</th><th>Ticket</th><th>Acción</th></tr></thead>
                    <tbody>
                    <?php foreach ($pasajeros as $p): ?>
                        <tr>
                            <td><?= Validator::escape((string) $p['id_asiento']) ?></td>
                            <td><?= Validator::escape($p['username'] ?? 'N/D') ?></td>
                            <td><?= Validator::escape($p['numero_ticket']) ?></td>
                            <td>
                                <form method="post" style="display:inline;">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id_asiento" value="<?= (int) $p['id_asiento'] ?>">
                                    <input type="hidden" name="marcar_abordado" value="1">
                                    <button type="submit" class="btn btn-sm"><i class='bx bx-check'></i> Recibido</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-top:1.5rem;">
            <h2 style="font-size:1rem;">Ubicación</h2>
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3784.7217463043216!2d-69.66352931719378!3d18.450938758767517!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x8eaf7ff3e13da611%3A0x945565db2d08b9a8!2sPolitecnico%20ITLA!5e0!3m2!1ses!2sdo!4v1713412406268!5m2!1ses!2sdo"
                width="100%" height="360" style="border:0; border-radius:14px;" allowfullscreen loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </div>
    <script>
        function confirmReset(e) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: '¿Reiniciar la unidad?',
                text: 'Esto liberará todos los asientos ocupados del viaje actual.',
                showCancelButton: true,
                confirmButtonText: 'Sí, reiniciar',
                confirmButtonColor: '#ef4444',
            }).then((r) => { if (r.isConfirmed) e.target.submit(); });
            return false;
        }
    </script>
    <?php Flash::render(); ?>
</body>
</html>
