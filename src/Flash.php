<?php
declare(strict_types=1);

/**
 * Mensajes "flash" (sobreviven una única redirección) para mostrar
 * confirmaciones/errores con SweetAlert2 después de un POST -> redirect.
 * Antes, el feedback se hacía con "echo" seguido de un header() -> el echo
 * nunca se veía porque el navegador seguía la redirección inmediatamente.
 */
final class Flash
{
    public static function set(string $type, string $message): void
    {
        $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
    }

    public static function pull(): ?array
    {
        if (empty($_SESSION['_flash'])) {
            return null;
        }
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }

    /** Imprime el <script> de SweetAlert2 si hay un mensaje pendiente. */
    public static function render(): void
    {
        $flash = self::pull();
        if (!$flash) {
            return;
        }
        $icon = htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8');
        $msg  = json_encode($flash['message'], JSON_UNESCAPED_UNICODE);
        echo "<script>document.addEventListener('DOMContentLoaded',function(){Swal.fire({icon:'{$icon}',title:{$msg},confirmButtonColor:'#132fba'});});</script>";
    }
}
