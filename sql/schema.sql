-- POLIBUS - Esquema de base de datos (MySQL 8 / MariaDB 10.4+)
-- Sustituye al esquema implícito original (columnas sin tipos estrictos,
-- sin llaves foráneas, sin índices en columnas de búsqueda frecuente).

CREATE DATABASE IF NOT EXISTS polibus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE polibus;

CREATE TABLE IF NOT EXISTS usuarios (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username           VARCHAR(50)  NOT NULL,
    username_password  VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt (password_hash), nunca texto plano',
    tipo               TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=usuario, 1=admin, 2=conductor',
    creado_en          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuarios_username (username),
    KEY idx_usuarios_tipo (tipo)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS asientos (
    id_asiento           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    descripcion_asiento  ENUM('Izquierda','Derecha') NOT NULL,
    estado               TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=libre, 1=ocupado',
    numero_ticket        VARCHAR(64) NULL,
    usuario_id           INT UNSIGNED NULL,
    reservado_en         DATETIME NULL,
    UNIQUE KEY uq_asientos_ticket (numero_ticket),
    KEY idx_asientos_estado (estado),
    CONSTRAINT fk_asientos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mensajes (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100) NOT NULL,
    mensaje     VARCHAR(1000) NOT NULL,
    usuario_id  INT UNSIGNED NULL,
    creado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mensajes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Datos semilla: 20 asientos (10 izquierda / 10 derecha) y un admin de prueba.
INSERT INTO asientos (descripcion_asiento, estado)
SELECT 'Izquierda', 0 FROM (SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5
    UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10) t;
INSERT INTO asientos (descripcion_asiento, estado)
SELECT 'Derecha', 0 FROM (SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5
    UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10) t;

-- IMPORTANTE: no incluir hashes de contraseña de ejemplo en el repositorio.
-- Genere el usuario admin inicial ejecutando:
--   php scripts/crear_admin.php admin "SuContraseñaSegura123"
-- Ese script inserta el hash bcrypt real con password_hash(); nunca copie un
-- hash de un tutorial o de este archivo, ya que sería el mismo para todas
-- las instalaciones del proyecto.
