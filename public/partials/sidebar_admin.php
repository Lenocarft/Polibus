<?php
/**
 * Partial de barra lateral para el panel admin. Antes este bloque de ~30
 * líneas de HTML estaba copiado y pegado en dashboard.php, usuarios.php,
 * tickets.php, comprobantes.php, conductores.php, mensajes.php y
 * settings.php (7 copias -> cualquier cambio de menú requería editar 7
 * archivos). $activePage se define en cada página antes de incluir esto.
 */
$activePage = $activePage ?? '';
$items = [
    'dashboard.php'     => ['icon' => 'bxs-dashboard', 'label' => 'Dashboard'],
    'comprobantes.php'  => ['icon' => 'bx-message-square-dots', 'label' => 'Tickets'],
    'mensajes.php'      => ['icon' => 'bx-message-dots', 'label' => 'Mensajes'],
    'conductores.php'   => ['icon' => 'bx-car', 'label' => 'Conductores'],
    'usuarios.php'      => ['icon' => 'bx-group', 'label' => 'Usuarios'],
];
?>
<div class="sidebar">
    <a href="dashboard.php" class="brand">
        <img src="../img/logo_sin_fondo.png" alt="POLIBUS">
        <span>POLIBUS</span>
    </a>
    <ul class="nav-menu">
        <?php foreach ($items as $href => $item): ?>
            <li class="<?= $activePage === $href ? 'active' : '' ?>">
                <a href="<?= Validator::escape($href) ?>">
                    <i class='bx <?= Validator::escape($item['icon']) ?>'></i>
                    <?= Validator::escape($item['label']) ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
    <div class="sidebar-footer">
        <ul class="nav-menu">
            <li><a href="../logout.php"><i class='bx bx-log-out-circle'></i>Cerrar sesión</a></li>
        </ul>
    </div>
</div>
