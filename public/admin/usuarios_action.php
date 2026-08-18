<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

Auth::requireRole([Auth::ROLE_ADMIN]);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: usuarios.php');
    exit;
}

Csrf::requireValid();

$userService = new UserService($db);
$accion = $_POST['accion'] ?? '';

try {
    switch ($accion) {
        case 'crear':
            $usuario = trim((string) ($_POST['usuario'] ?? ''));
            $password = (string) ($_POST['contrasena'] ?? '');
            $rol = Validator::positiveInt($_POST['rol'] ?? null) ?? 0;
            // 'rol' viaja como número 0/1/2 desde un <select> controlado por
            // el servidor (no un input de texto libre como en el original,
            // donde admin/Procesar_Usuarios.php concatenaba directamente
            // "$rol" en el SQL sin validarlo ni tipificarlo).
            $rol = in_array($rol, [0, 1, 2], true) ? $rol : 0;

            $errors = Validator::registro([
                'usuario' => $usuario, 'contrasena' => $password, 'confirmar' => $password,
            ]);
            if ($errors) {
                Flash::set('error', implode(' ', $errors));
                break;
            }
            if ($userService->existeUsername($usuario)) {
                Flash::set('error', 'Ese nombre de usuario ya existe.');
                break;
            }
            $userService->crear($usuario, $password, $rol);
            Flash::set('success', 'Usuario creado correctamente.');
            break;

        case 'editar':
            $id = Validator::positiveInt($_POST['id'] ?? null);
            $usuario = trim((string) ($_POST['usuario'] ?? ''));
            $password = trim((string) ($_POST['contrasena'] ?? ''));
            $rol = Validator::positiveInt($_POST['rol'] ?? null) ?? 0;
            $rol = in_array($rol, [0, 1, 2], true) ? $rol : 0;

            if ($id === null || mb_strlen($usuario) < 3) {
                Flash::set('error', 'Datos inválidos.');
                break;
            }
            if ($userService->existeUsername($usuario, $id)) {
                Flash::set('error', 'Ese nombre de usuario ya existe.');
                break;
            }
            // A diferencia del admin/procesar_edicion.php original, la
            // contraseña solo se toca si el admin escribió una nueva, y
            // SIEMPRE se re-hashea con password_hash (nunca se guarda en
            // texto plano).
            $userService->actualizar($id, $usuario, $rol, $password !== '' ? $password : null);
            Flash::set('success', 'Usuario actualizado correctamente.');
            break;

        case 'eliminar':
            $id = Validator::positiveInt($_POST['id'] ?? null);
            if ($id === null) {
                Flash::set('error', 'ID inválido.');
                break;
            }
            $userService->eliminar($id, (int) Auth::id());
            Flash::set('success', 'Usuario eliminado.');
            break;

        default:
            Flash::set('error', 'Acción no reconocida.');
    }
} catch (InvalidArgumentException $e) {
    Flash::set('error', $e->getMessage());
} catch (Throwable $e) {
    error_log('[usuarios_action] ' . $e->getMessage());
    Flash::set('error', 'Ocurrió un error inesperado.');
}

header('Location: usuarios.php');
exit;
