<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN]);

$activePage = 'comprobantes.php';

// Endpoint AJAX de búsqueda (US-10, CT-012): filtra por ticket o usuario
// usando LIKE con parámetro ligado, nunca concatenado.
if (isset($_GET['q'])) {
    header('Content-Type: application/json; charset=utf-8');
    $q = '%' . trim((string) $_GET['q']) . '%';
    $stmt = $db->prepare(
        "SELECT a.id_asiento, a.numero_ticket, a.reservado_en, u.username
         FROM asientos a LEFT JOIN usuarios u ON u.id = a.usuario_id
         WHERE a.numero_ticket IS NOT NULL
           AND (a.numero_ticket LIKE :q OR u.username LIKE :q)
         ORDER BY a.reservado_en DESC LIMIT 100"
    );
    $stmt->execute(['q' => $q]);
    echo json_encode($stmt->fetchAll());
    exit;
}

$tickets = $db->query(
    "SELECT a.id_asiento, a.numero_ticket, a.reservado_en, u.username
     FROM asientos a LEFT JOIN usuarios u ON u.id = a.usuario_id
     WHERE a.numero_ticket IS NOT NULL
     ORDER BY a.reservado_en DESC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="../css/app.css">
    <title>Auditoría de tickets · POLIBUS Admin</title>
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/../partials/sidebar_admin.php'; ?>
    <div class="content-area">
        <div class="page-header">
            <div><h1>Tickets emitidos</h1></div>
            <input class="input" id="buscador" placeholder="Buscar por ticket o usuario…" style="max-width:280px;">
        </div>
        <div class="card">
            <table class="data-table" id="tabla-tickets">
                <thead><tr><th>Asiento</th><th>Ticket</th><th>Pasajero</th><th>Fecha</th></tr></thead>
                <tbody>
                <?php foreach ($tickets as $t): ?>
                    <tr>
                        <td><?= (int) $t['id_asiento'] ?></td>
                        <td><?= Validator::escape($t['numero_ticket']) ?></td>
                        <td><?= Validator::escape($t['username'] ?? 'N/D') ?></td>
                        <td><?= Validator::escape($t['reservado_en'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php if (!$tickets): ?><p class="empty-state">Aún no hay tickets emitidos.</p><?php endif; ?>
        </div>
    </div>
</div>
<script>
    // Defensa en profundidad: aunque Validator ya restringe los caracteres
    // permitidos en "username" en el servidor, no confiamos ciegamente en
    // eso para el HTML insertado dinámicamente aquí.
    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }
    const buscador = document.getElementById('buscador');
    const tbody = document.querySelector('#tabla-tickets tbody');
    let debounce;
    buscador.addEventListener('input', () => {
        clearTimeout(debounce);
        debounce = setTimeout(async () => {
            const res = await fetch('comprobantes.php?q=' + encodeURIComponent(buscador.value));
            const rows = await res.json();
            tbody.innerHTML = rows.length ? rows.map(r => `
                <tr>
                    <td>${esc(r.id_asiento)}</td>
                    <td>${esc(r.numero_ticket)}</td>
                    <td>${esc(r.username ?? 'N/D')}</td>
                    <td>${esc(r.reservado_en)}</td>
                </tr>`).join('') : '<tr><td colspan="4" class="empty-state">Sin resultados.</td></tr>';
        }, 250);
    });
</script>
</body>
</html>
