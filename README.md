# POLIBUS — Refactorización profesional

Refactor completo del proyecto original (`Polibus 3/`) sobre PHP 8 + PDO,
con foco en seguridad, arquitectura en capas y pruebas automatizadas, según
las especificaciones y rúbrica del PDF de Programación III.

## 1. Requisitos

- PHP >= 8.1 con extensión `pdo_mysql`
- MySQL 8 / MariaDB 10.4+
- Composer (para PHPUnit)
- Node.js 18+ (solo para las pruebas E2E con Selenium)

## 2. Instalación

```bash
composer install
cp .env.example .env        # y edite DB_USER / DB_PASS con un usuario NO root
mysql -u root -p < sql/schema.sql
php scripts/crear_admin.php admin "SuContraseñaSegura123"
```

Levante el servidor apuntando a `public/` como document root:

```bash
php -S localhost:8000 -t public
```

> **Importante**: en el proyecto original, `root` con contraseña vacía
> tenía acceso total a la base de datos desde la aplicación web. Cree un
> usuario MySQL dedicado con privilegios limitados a la base `polibus`:
> `GRANT SELECT, INSERT, UPDATE, DELETE ON polibus.* TO 'polibus_app'@'localhost';`

## 3. Estructura del proyecto

```
config/bootstrap.php     Punto de entrada único: sesión, cabeceras, conexión
src/                      Capa de dominio (Auth, Csrf, Validator, *Service)
public/                   Document root: vistas + endpoints HTTP
  admin/                  Panel administrativo (rol admin)
  ticket/                 Selección/reserva/emisión de tickets (rol pasajero)
  conductor.php           Panel del conductor (rol conductor/admin)
sql/schema.sql            Esquema con tipos, índices y llaves foráneas
scripts/crear_admin.php   CLI para crear el primer administrador
tests/Unit/               Pruebas sin dependencia de base de datos
tests/Integration/        Pruebas contra una BD MySQL de prueba real
tests/e2e/                Prueba Selenium de extremo a extremo
```

## 4. Ejecutar las pruebas

### Unitarias (no requieren base de datos)

```bash
vendor/bin/phpunit --testsuite Unit
```

### Integración (requieren una base de datos de pruebas)

```bash
export TEST_DB_HOST=127.0.0.1
export TEST_DB_NAME=polibus_test
export TEST_DB_USER=polibus_app
export TEST_DB_PASS=CAMBIA_ESTA_CLAVE
mysql -u root -p -e "CREATE DATABASE polibus_test"
vendor/bin/phpunit --testsuite Integration
```

Si no se definen las variables `TEST_DB_*`, las pruebas de integración se
marcan como **skipped** (no fallan el pipeline) en vez de romper CI en
entornos sin MySQL disponible.

### End-to-end (Selenium)

```bash
npm install
export POLIBUS_BASE_URL=http://localhost:8000
export POLIBUS_TEST_USER=e2e_pasajero
export POLIBUS_TEST_PASS='E2ePass2026!'
npm run test:e2e
```

Cree antes el usuario de prueba desde `regis.php` o con un script similar a
`scripts/crear_admin.php`.

## 5. Cambios de seguridad respecto al proyecto original

| Problema original | Corrección |
|---|---|
| Inyección SQL (`Procesar_Usuarios.php`, `procesar_edicion.php`, `borrar.php`) | 100% de las consultas usan `PDO::prepare()` con parámetros ligados |
| Contraseña sobrescrita en texto plano al editar un usuario | `UserService::actualizar()` solo re-hashea si se ingresó una nueva contraseña |
| Sin control de acceso en páginas protegidas | `Auth::requireRole()` al inicio de cada endpoint sensible |
| Sin protección CSRF | Token por sesión (`Csrf`) verificado en todo POST |
| Race condition en la reserva de asientos | `SELECT ... FOR UPDATE` dentro de una transacción (`SeatService::reservar`) |
| Credenciales de BD hardcodeadas y duplicadas 7+ veces | `.env` + `Database::connection()` (Singleton) |
| Cookies de sesión sin `httponly`/`samesite` | Configuradas explícitamente en `config/bootstrap.php` |
| `perfil.php` era una plantilla estática sin datos reales | Ahora lee/actualiza el usuario autenticado desde la BD |
| Enlace roto a `cerrar.php` (no existía) | `public/logout.php` implementado |

## 6. Alcance de esta entrega

Por tiempo se priorizaron los flujos críticos del Release 1 (autenticación,
reserva de asientos, panel de conductor, dashboard y CRUD de usuarios del
admin). Las pantallas restantes de `admin/` (mensajes, empleados/tickets de
personal, ajustes) siguen el mismo patrón mostrado aquí — bootstrap +
`Auth::requireRole()` + consultas preparadas vía un `*Service` — y pueden
migrarse con el mismo enfoque si se solicita.
