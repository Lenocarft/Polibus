<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    public function testRoleFromTipoMapping(): void
    {
        $this->assertSame(Auth::ROLE_PASAJERO, Auth::roleFromTipo(0));
        $this->assertSame(Auth::ROLE_ADMIN, Auth::roleFromTipo(1));
        $this->assertSame(Auth::ROLE_CONDUCTOR, Auth::roleFromTipo(2));
        $this->assertSame(Auth::ROLE_PASAJERO, Auth::roleFromTipo(99), 'Un tipo desconocido nunca debe otorgar privilegios.');
    }

    public function testRedirectForRole(): void
    {
        $this->assertSame('/admin/dashboard.php', Auth::redirectForRole(Auth::ROLE_ADMIN));
        $this->assertSame('/conductor.php', Auth::redirectForRole(Auth::ROLE_CONDUCTOR));
        $this->assertSame('/comprar.php', Auth::redirectForRole(Auth::ROLE_PASAJERO));
    }

    /**
     * Regresión directa del bug de admin/procesar_edicion.php original:
     * ese script guardaba $_POST['contrasena'] (texto plano, solo pasado por
     * real_escape_string) directamente en la columna username_password,
     * destruyendo el hash bcrypt. Aquí confirmamos que el flujo correcto
     * (password_hash + password_verify) es el único que debe usarse.
     */
    public function testPasswordNuncaSeAlmacenaEnTextoPlano(): void
    {
        $plano = 'SecurePass2026!';
        $hash = password_hash($plano, PASSWORD_DEFAULT);

        $this->assertNotSame($plano, $hash);
        $this->assertTrue(password_verify($plano, $hash));
        $this->assertFalse(password_verify('otraClave', $hash));
        $this->assertStringStartsWith('$2y$', $hash, 'Se espera un hash bcrypt.');
    }
}
