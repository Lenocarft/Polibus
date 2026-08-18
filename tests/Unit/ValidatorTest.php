<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Cubre POL-1 (US-01): reglas de registro/login que el sistema original
 * NO aplicaba en el servidor (solo validación JS, saltable).
 */
final class ValidatorTest extends TestCase
{
    public function testRegistroRechazaUsuarioMuyCorto(): void
    {
        $errors = Validator::registro([
            'usuario' => 'ab',
            'contrasena' => 'Password1',
            'confirmar' => 'Password1',
        ]);
        $this->assertNotEmpty($errors);
    }

    public function testRegistroRechazaPasswordDebil(): void
    {
        $errors = Validator::registro([
            'usuario' => 'carlos',
            'contrasena' => 'password', // sin mayúscula ni número
            'confirmar' => 'password',
        ]);
        $this->assertNotEmpty($errors);
    }

    public function testRegistroRechazaPasswordsQueNoCoinciden(): void
    {
        $errors = Validator::registro([
            'usuario' => 'carlos',
            'contrasena' => 'Password1',
            'confirmar' => 'Password2',
        ]);
        $this->assertNotEmpty($errors);
    }

    public function testRegistroAceptaDatosValidos(): void
    {
        $errors = Validator::registro([
            'usuario' => 'cgomez',
            'contrasena' => 'SecurePass2026',
            'confirmar' => 'SecurePass2026',
        ]);
        $this->assertSame([], $errors);
    }

    public function testLoginRequiereAmbosCampos(): void
    {
        $this->assertNotEmpty(Validator::login(['usuario' => '', 'contrasena' => '']));
        $this->assertNotEmpty(Validator::login(['usuario' => 'cgomez', 'contrasena' => '']));
        $this->assertSame([], Validator::login(['usuario' => 'cgomez', 'contrasena' => 'x']));
    }

    public function testPositiveIntRechazaValoresNoNumericosOInyeccionSQL(): void
    {
        // Regresión directa del bug de borrar.php: "1 OR 1=1" debía tratarse
        // como ID inválido, nunca llegar a una consulta SQL.
        $this->assertNull(Validator::positiveInt('1 OR 1=1'));
        $this->assertNull(Validator::positiveInt('-5'));
        $this->assertNull(Validator::positiveInt('abc'));
        $this->assertSame(5, Validator::positiveInt('5'));
        $this->assertSame(5, Validator::positiveInt(5));
    }

    public function testEscapeNeutralizaHtml(): void
    {
        $this->assertSame(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            Validator::escape('<script>alert(1)</script>')
        );
    }
}
