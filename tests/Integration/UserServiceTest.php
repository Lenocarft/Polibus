<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Cobertura directa de la rúbrica:
 *   - CT-001/CT-002 (POL-1): registro con hash bcrypt, rechazo de duplicados.
 *   - CT-011 (POL-9): edición y eliminación de usuario.
 *   - Regresión del bug de admin/procesar_edicion.php (password en texto
 *     plano) y de admin/eliminar.php (sin protección de auto-eliminación).
 */
final class UserServiceTest extends TestCase
{
    private ?PDO $db = null;
    private ?UserService $service = null;

    protected function setUp(): void
    {
        $host = getenv('TEST_DB_HOST');
        $name = getenv('TEST_DB_NAME');
        if (!$host || !$name) {
            $this->markTestSkipped('Defina TEST_DB_HOST/TEST_DB_NAME/TEST_DB_USER/TEST_DB_PASS para correr pruebas de integración.');
        }

        $this->db = new PDO(
            "mysql:host={$host};dbname={$name};charset=utf8mb4",
            getenv('TEST_DB_USER') ?: 'root',
            getenv('TEST_DB_PASS') ?: '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );

        $this->db->exec('DROP TABLE IF EXISTS usuarios');
        $this->db->exec(
            'CREATE TABLE usuarios (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) NOT NULL UNIQUE,
                username_password VARCHAR(255) NOT NULL,
                tipo TINYINT UNSIGNED NOT NULL DEFAULT 0,
                creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB'
        );

        $this->service = new UserService($this->db);
    }

    protected function tearDown(): void
    {
        $this->db?->exec('DROP TABLE IF EXISTS usuarios');
    }

    public function testCrearUsuarioAlmacenaHashBcryptNoTextoPlano(): void
    {
        $id = $this->service->crear('cgomez', 'SecurePass2026!', 0);
        $usuario = $this->service->buscar($id);

        $stmt = $this->db->prepare('SELECT username_password FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();

        $this->assertNotSame('SecurePass2026!', $hash);
        $this->assertTrue(password_verify('SecurePass2026!', $hash));
        $this->assertSame('cgomez', $usuario['username']);
    }

    public function testExisteUsernameDetectaDuplicados(): void
    {
        $this->service->crear('cgomez', 'SecurePass2026!', 0);
        $this->assertTrue($this->service->existeUsername('cgomez'));
        $this->assertFalse($this->service->existeUsername('otro_user'));
    }

    public function testActualizarSinNuevaPasswordConservaElHashOriginal(): void
    {
        $id = $this->service->crear('cgomez', 'SecurePass2026!', 0);
        $stmt = $this->db->prepare('SELECT username_password FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        $hashOriginal = $stmt->fetchColumn();

        $this->service->actualizar($id, 'cgomez_edit', 0, null);

        $stmt->execute([$id]);
        $hashDespues = $stmt->fetchColumn();

        $this->assertSame($hashOriginal, $hashDespues, 'La contraseña no debe tocarse si el admin no ingresó una nueva.');
    }

    public function testActualizarConNuevaPasswordSiempreLaHashea(): void
    {
        $id = $this->service->crear('cgomez', 'SecurePass2026!', 0);
        $this->service->actualizar($id, 'cgomez', 0, 'NuevaClaveSegura9');

        $stmt = $this->db->prepare('SELECT username_password FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();

        $this->assertNotSame('NuevaClaveSegura9', $hash);
        $this->assertTrue(password_verify('NuevaClaveSegura9', $hash));
    }

    public function testEliminarUsuarioFunciona(): void
    {
        $id = $this->service->crear('borrar_test', 'SecurePass2026!', 0);
        $this->service->eliminar($id, 999); // 999 = otro admin distinto

        $this->assertNull($this->service->buscar($id));
    }

    public function testUnAdminNoPuedeEliminarseASiMismo(): void
    {
        $id = $this->service->crear('admin_self', 'SecurePass2026!', 1);

        $this->expectException(InvalidArgumentException::class);
        $this->service->eliminar($id, $id);
    }
}
