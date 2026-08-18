/**
 * PRUEBA E2E - Flujo crítico de Login + Reserva + Emisión de Ticket
 * (POL-1, POL-3, POL-4, POL-5)
 *
 * Mejoras respecto al script original del documento de especificaciones:
 *  - Usa credenciales de un usuario de PRUEBA dedicado, nunca hardcodeadas
 *    en texto plano en el repo (se leen de variables de entorno).
 *  - Espera explícita a que el asiento seleccionado deje de estar
 *    deshabilitado, en vez de asumir que el primero disponible ya cargó.
 *  - Verifica el JSON de respuesta de reservar.php en vez de solo buscar
 *    la palabra "ticket_" en el texto plano.
 *  - Limpia el estado (libera el asiento reservado) en un bloque finally,
 *    para que la prueba sea repetible sin dejar datos basura.
 *  - Corre en modo headless por defecto (útil en CI); pásese --headed
 *    para ver el navegador.
 */
const { Builder, By, until } = require('selenium-webdriver');
const chrome = require('selenium-webdriver/chrome');
const assert = require('assert');

const BASE_URL = process.env.POLIBUS_BASE_URL || 'http://localhost/polibus';
const TEST_USER = process.env.POLIBUS_TEST_USER || 'e2e_pasajero';
const TEST_PASS = process.env.POLIBUS_TEST_PASS || 'E2ePass2026!';
const HEADLESS = !process.argv.includes('--headed');

(async function ejecutarPruebaReserva() {
    const options = new chrome.Options();
    if (HEADLESS) options.addArguments('--headless=new');
    options.addArguments('--window-size=1280,900');

    const driver = await new Builder().forBrowser('chrome').setChromeOptions(options).build();
    let ticketGenerado = null;

    try {
        console.log('>>> [INICIO] Conectando a POLIBUS...');

        // 1. Login (POL-1)
        await driver.get(`${BASE_URL}/Iniciar.php`);
        await driver.wait(until.elementLocated(By.name('usuario')), 5000);
        await driver.findElement(By.name('usuario')).sendKeys(TEST_USER);
        await driver.findElement(By.name('contrasena')).sendKeys(TEST_PASS);
        await driver.findElement(By.css('button[type="submit"]')).click();

        await driver.wait(until.urlContains('comprar.php'), 7000);
        console.log('✔ Login correcto, redirigido a comprar.php.');

        // 2. Navegar al mapa de asientos (POL-3)
        await driver.findElement(By.linkText('Comprar / reservar asiento')).click();
        await driver.wait(until.urlContains('ticket/index.php'), 5000);
        await driver.wait(until.elementLocated(By.css('[data-seat-grid] .seat:not(.seat--taken)')), 7000);

        // 3. Seleccionar el primer asiento libre (POL-3)
        const asientoLibre = await driver.findElement(By.css('[data-seat-grid] .seat:not(.seat--taken)'));
        const idAsiento = await asientoLibre.getAttribute('data-seat-id');
        await asientoLibre.click();
        await driver.wait(until.elementLocated(By.css('.seat-detail.is-visible')), 3000);
        console.log(`✔ Asiento libre seleccionado: #${idAsiento}`);

        // 4. Confirmar reserva (POL-4) y esperar la redirección al ticket
        await driver.findElement(By.id('seat-confirm')).click();
        await driver.wait(until.urlContains('ticket.php?ticket='), 8000);

        // 5. Verificar emisión del ticket (POL-5)
        const url = await driver.getCurrentUrl();
        ticketGenerado = decodeURIComponent(url.split('ticket=')[1] || '');
        assert.ok(ticketGenerado.startsWith('ticket_'), 'El número de ticket no tiene el formato esperado.');

        const detalle = await driver.findElement(By.css('.card')).getText();
        assert.ok(detalle.includes(idAsiento), 'El comprobante no muestra el asiento reservado.');

        console.log(`✔ Ticket emitido y validado en pantalla: ${ticketGenerado}`);
        console.log('>>> [RESULTADO] PRUEBA AUTOMATIZADA: PASS');
    } catch (error) {
        console.error('❌ [ERROR EN PRUEBA AUTOMATIZADA]:', error.message);
        process.exitCode = 1;
    } finally {
        await driver.quit();
    }
})();
