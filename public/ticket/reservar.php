<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

// Original: sin verificación de sesión (cualquiera podía reservar asientos
// vía POST directo) y sin token CSRF.
if (!Auth::check() || Auth::role() !== Auth::ROLE_PASAJERO) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Debe iniciar sesión como pasajero.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
    exit;
}

if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Sesión expirada, recargue la página.']);
    exit;
}

$idAsiento = Validator::positiveInt($_POST['id_asiento'] ?? null);
if ($idAsiento === null) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Asiento inválido.']);
    exit;
}

$seatService = new SeatService($db);
$resultado = $seatService->reservar($idAsiento, (int) Auth::id());

echo json_encode($resultado);
