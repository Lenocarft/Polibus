<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';

// El original enlazaba a "cerrar.php" en 7 archivos del admin, pero ese
// archivo nunca fue incluido en el zip -> el botón "Cerrar Sesión" daba 404.
Auth::logout();
header('Location: Iniciar.php');
exit;
