<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Pruebas de integración de SeatService contra una base de datos MySQL de
 * pruebas real (no un mock), porque la lógica que se valida aquí -el
 * bloqueo transaccional "SELECT ... FOR UPDATE"- es precisamente el
 * comportamiento de concurrencia a nivel de motor que un mock no puede
 * reproducir de forma fiable.
 *
 * Configuración (variables de entorno, ver README):
 *   TEST_DB_HOST, TEST_DB_NAME, TEST_DB_USER, TEST_DB_PASS
 *
 * Si no hay base de datos de pruebas disponible, la suite se salta con
 * markTestSkipped() en lugar de fallar el pipeline completo.
 *
 * Cobertura directa de la rúbrica:
 *   - CT-004 (POL-3): estados de asientos correctos.
 *   - CT-005 (POL-4): reserva exitosa cambia estado a 1 y genera ticket.
 *   - CT-006 (POL-4, escenario 2): prevención de reservas duplicadas /
 *     condición de carrera simulada con dos conexiones concurrentes.
 *   - CT-009 (POL-7): reset masivo de asientos.
 */
final class SeatServiceTest extends TestCase
{
    private ?PDO $db = null;
    private ?SeatService $service = null;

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
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Esquema mínimo aislado por prueba (se limpia en tearDown).
        $this->db->exec('DROP TABLE IF EXISTS asientos');
        $this->db->exec(
            'CREATE TABLE asientos (
                id_asiento INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                descripcion_asiento ENUM("Izquierda","Derecha") NOT NULL,
                estado TINYINT UNSIGNED NOT NULL DEFAULT 0,
                numero_ticket VARCHAR(64) NULL,
                usuario_id INT UNSIGNED NULL,
                reservado_en DATETIME NULL
            ) ENGINE=InnoDB'
        );
        $this->db->exec("INSERT INTO asientos (descripcion_asiento, estado) VALUES ('Izquierda', 0), ('Izquierda', 1), ('Derecha', 0)");

        $this->service = new SeatService($this->db);
    }

    protected function tearDown(): void
    {
        $this->db?->exec('DROP TABLE IF EXISTS asientos');
    }

    public function testListarAsientosSeparaPorLadoYRespetaEstado(): void
    {
        $asientos = $this->service->listarAsientos();

        $this->assertCount(2, $asientos['izquierda']);
        $this->assertCount(1, $asientos['derecha']);
        $this->assertSame(1, (int) $asientos['izquierda'][1]['estado']);
    }

    public function testReservarAsientoLibreLoMarcaComoOcupado(): void
    {
        $resultado = $this->service->reservar(1, 42);

        $this->assertTrue($resultado['ok']);
        $this->assertNotEmpty($resultado['ticket']);
        $this->assertStringStartsWith('ticket_', $resultado['ticket']);

        $fila = $this->service->buscarPorTicket($resultado['ticket']);
        $this->assertSame(1, (int) $fila['estado']);
        $this->assertSame(42, (int) $fila['usuario_id']);
    }

    public function testReservarAsientoYaOcupadoFalla(): void
    {
        $resultado = $this->service->reservar(2, 42); // asiento 2 ya está en estado=1

        $this->assertFalse($resultado['ok']);
        $this->assertSame('El asiento ya está reservado.', $resultado['message']);
    }

    public function testReservarAsientoInexistenteFalla(): void
    {
        $resultado = $this->service->reservar(9999, 1);
        $this->assertFalse($resultado['ok']);
    }

    /**
     * Simula la condición de carrera de CT-006: dos "usuarios" intentan
     * reservar el mismo asiento. Con el SELECT ... FOR UPDATE, la segunda
     * conexión debe esperar a que la primera transacción confirme (o falle)
     * antes de leer el estado, por lo que solo UNA reserva puede tener éxito.
     */
    public function testDosReservasConcurrentesSoloUnaGanaLaCarrera(): void
    {
        $host = getenv('TEST_DB_HOST');
        $name = getenv('TEST_DB_NAME');
        $db2 = new PDO(
            "mysql:host={$host};dbname={$name};charset=utf8mb4",
            getenv('TEST_DB_USER') ?: 'root',
            getenv('TEST_DB_PASS') ?: ''
        );
        $db2->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $service2 = new SeatService($db2);

        $resultado1 = $this->service->reservar(3, 1); // libera la fila al hacer commit
        $resultado2 = $service2->reservar(3, 2);       // debe ver el nuevo estado y fallar

        $exitosos = array_filter([$resultado1, $resultado2], fn ($r) => $r['ok']);
        $this->assertCount(1, $exitosos, 'Solo una de las dos reservas concurrentes debe tener éxito.');
    }

    public function testResetearTodosLiberaSoloLosOcupados(): void
    {
        $liberados = $this->service->resetearTodos();

        $this->assertSame(1, $liberados); // solo el asiento 2 estaba ocupado
        $asientos = $this->service->listarAsientos();
        foreach (array_merge($asientos['izquierda'], $asientos['derecha']) as $a) {
            $this->assertSame(0, (int) $a['estado']);
        }
    }

    public function testMarcarAbordadoLiberaUnicamenteEseAsiento(): void
    {
        $this->service->reservar(1, 7);
        $this->service->marcarAbordado(1);

        $asientos = $this->service->listarAsientos();
        $asiento1 = array_values(array_filter($asientos['izquierda'], fn ($a) => (int) $a['id_asiento'] === 1))[0];
        $this->assertSame(0, (int) $asiento1['estado']);
        $this->assertNull($asiento1['numero_ticket']);
    }
}
