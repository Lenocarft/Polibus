<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN]);

$userService = new UserService($db);
$usuarios = $userService->listar();
$activePage = 'usuarios.php';

$roleLabels = [0 => 'Pasajero', 1 => 'Administrador', 2 => 'Conductor'];
$roleBadge = [0 => 'usuario', 1 => 'admin', 2 => 'conductor'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Validator::escape(Csrf::token()) ?>">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="../css/app.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <title>Usuarios · POLIBUS Admin</title>
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/../partials/sidebar_admin.php'; ?>

    <div class="content-area">
        <div class="page-header">
            <div>
                <h1>Usuarios</h1>
                <ul class="breadcrumb"><li>Usuarios</li><li>/</li><li>PITNAV</li></ul>
            </div>
            <button class="btn btn-sm" onclick="document.getElementById('modal-crear').classList.add('is-visible')">
                <i class='bx bx-user-plus'></i> Nuevo usuario
            </button>
        </div>

        <div class="card">
            <table class="data-table">
                <thead><tr><th>ID</th><th>Usuario</th><th>Rol</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= (int) $u['id'] ?></td>
                        <td><?= Validator::escape($u['username']) ?></td>
                        <td><span class="badge badge--<?= $roleBadge[(int) $u['tipo']] ?? 'usuario' ?>">
                            <?= Validator::escape($roleLabels[(int) $u['tipo']] ?? 'Desconocido') ?>
                        </span></td>
                        <td>
                            <button class="btn btn-sm btn-outline" type="button"
                                onclick='abrirEdicion(<?= (int) $u["id"] ?>, <?= json_encode($u["username"]) ?>, <?= (int) $u["tipo"] ?>)'>
                                <i class="bx bx-edit"></i> Editar
                            </button>
                            <form action="usuarios_action.php" method="post" style="display:inline;" onsubmit="return confirmarEliminar(event, this)">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger"><i class="bx bx-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$usuarios): ?>
                    <tr><td colspan="4" class="empty-state">No hay usuarios registrados.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal crear -->
<div id="modal-crear" class="seat-detail">
    <form action="usuarios_action.php" method="post">
        <?= Csrf::field() ?>
        <input type="hidden" name="accion" value="crear">
        <h2>Nuevo usuario</h2>
        <div class="field"><label>Usuario</label><input class="input" name="usuario" required minlength="3"></div>
        <div class="field"><label>Contraseña</label><input class="input" type="password" name="contrasena" required minlength="8"></div>
        <div class="field">
            <label>Rol</label>
            <select class="input" name="rol">
                <option value="0">Pasajero</option>
                <option value="2">Conductor</option>
                <option value="1">Administrador</option>
            </select>
        </div>
        <div class="actions">
            <button type="submit" class="btn">Guardar</button>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-crear').classList.remove('is-visible')">Cancelar</button>
        </div>
    </form>
</div>

<!-- Modal editar -->
<div id="modal-editar" class="seat-detail">
    <form action="usuarios_action.php" method="post">
        <?= Csrf::field() ?>
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="id" id="edit-id">
        <h2>Editar usuario</h2>
        <div class="field"><label>Usuario</label><input class="input" name="usuario" id="edit-usuario" required minlength="3"></div>
        <div class="field"><label>Nueva contraseña (opcional)</label><input class="input" type="password" name="contrasena" placeholder="Dejar en blanco para no cambiar"></div>
        <div class="field">
            <label>Rol</label>
            <select class="input" name="rol" id="edit-rol">
                <option value="0">Pasajero</option>
                <option value="2">Conductor</option>
                <option value="1">Administrador</option>
            </select>
        </div>
        <div class="actions">
            <button type="submit" class="btn">Guardar cambios</button>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-editar').classList.remove('is-visible')">Cancelar</button>
        </div>
    </form>
</div>

<script>
    function abrirEdicion(id, usuario, rol) {
        document.getElementById('edit-id').value = id;
        document.getElementById('edit-usuario').value = usuario;
        document.getElementById('edit-rol').value = rol;
        document.getElementById('modal-editar').classList.add('is-visible');
    }
    function confirmarEliminar(e, form) {
        e.preventDefault();
        Swal.fire({
            icon: 'warning', title: '¿Eliminar usuario?',
            text: 'Esta acción no se puede deshacer.',
            showCancelButton: true, confirmButtonText: 'Eliminar', confirmButtonColor: '#ef4444',
        }).then((r) => { if (r.isConfirmed) form.submit(); });
        return false;
    }
</script>
<?php Flash::render(); ?>
</body>
</html>
