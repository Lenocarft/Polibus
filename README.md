# POLIBUS - Sistema de Gestión y Reserva de Transporte Institucional

[![PHP Version](https://img.shields.io/badge/PHP-8.x-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3.3-7952B3?style=flat&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![Selenium](https://img.shields.io/badge/Tested%20with-Selenium%20WebDriver-43B02A?style=flat&logo=selenium&logoColor=white)](https://www.selenium.dev/)
[![Metodología](https://img.shields.io/badge/Methodology-Agile%20Scrum-blue)](https://www.atlassian.com/agile/scrum)

**POLIBUS** es una solución web integral diseñada para digitalizar, agilizar y optimizar el proceso de reserva de asientos y control de pasaje en el servicio de transporte institucional. El proyecto cubre desde la autenticación con roles diferenciados hasta la emisión y auditoría de boletos digitales.

---

## Tabla de Contenidos

1. [Descripción del Proyecto](#-descripción-del-proyecto)
2. [Arquitectura y Stack Tecnológico](#-arquitectura-y-stack-tecnológico)
3. [Estructura del Proyecto](#-estructura-del-proyecto)
4. [Roles del Sistema y Funcionalidades](#-roles-del-sistema-y-funcionalidades)
5. [Instalación y Despliegue Local](#-instalación-y-despliegue-local)
6. [Gestión Ágil y Jira (Release 1)](#-gestión-ágil-y-jira-release-1)
7. [Plan y Automatización de Pruebas](#-plan-y-automatización-de-pruebas)
8. [Enlaces y Accesos de Evaluación](#-enlaces-y-accesos-de-evaluación)
9. [Créditos e Información Institucional](#-créditos-e-información-institucional)

---

## Descripción del Proyecto

El sistema resuelve la sobrecarga operativa y la falta de visibilidad en el transporte de pasajeros mediante un flujo centralizado:
* **Autenticación Segura:** Registro e inicio de sesión con contraseñas encriptadas mediante `password_hash`.
* **Mapa de Asientos en Tiempo Real:** Interfaz visual interactiva que diferencia estados (disponible, seleccionado y ocupado).
* **Bloqueo Transaccional:** Control estricto de concurrencia para evitar doble reserva de un mismo cupo.
* **Emisión de Comprobantes:** Generación instantánea de tickets con código identificador único y vista optimizada para impresión/PDF.
* **Módulo Operativo de Conducción:** Listado de abordaje de pasajeros por turno y restablecimiento del bus al culminar la ruta.
* **Dashboard Administrativo:** Reportería, control CRUD de usuarios/conductores y auditoría histórica de boletos.

---

##  Arquitectura y Stack Tecnológico

| Capa / Componente | Tecnología | Propósito |
| :--- | :--- | :--- |
| **Backend** | PHP 8.x | Lógica de negocio, gestión de sesiones (`$_SESSION`), endpoints y CRUD. |
| **Base de Datos** | MySQL / MariaDB | Modelo relacional para persistencia de usuarios, asientos, boletos y mensajes. |
| **Frontend** | HTML5, CSS3, JavaScript (ES6+) | Estructura semántica, responsividad e interactividad de la UI. |
| **Frameworks CSS** | Bootstrap 5.3.3 / UIkit 3.19.2 | Componentes visuales, modales, alertas y maquetación de paneles. |
| **Librerías UI** | SweetAlert2 11, Boxicons, Font Awesome | Notificaciones emergentes dinámicas e iconografía. |
| **Testing** | Selenium WebDriver & PHPUnit | Pruebas funcionales automatizadas (E2E) y pruebas unitarias. |
| **Gestión Ágil** | Atlassian Jira Cloud | Backlog, épicas, historias de usuario, sprints y defectos. |

---

## Estructura del Proyecto

```plaintext
polibus/
├── admin/                     # Módulo del Administrador
│   ├── dashboard.php          # Métricas y resumen operativo
│   ├── usuarios.php           # CRUD y listado de usuarios
│   ├── conductores.php        # Gestión de choferes
│   ├── tickets.php            # Auditoría histórica de boletos
│   ├── editar.php             # Formulario de edición
│   └── eliminar.php           # Procesamiento de bajas
├── assets/                    # Recursos estáticos
│   ├── css/                   # Estilos personalizados y de asientos
│   ├── js/                    # Scripts de frontend y SweetAlert2
│   └── img/                   # Logotipos y recursos visuales
├── config/                    # Configuración de base de datos
│   └── conexion.php           # Conexión PDO / MySQLi
├── tests/                     # Suite de Pruebas Automatizadas
│   ├── smoke_test_reserva.js  # Script de Selenium WebDriver (Node.js)
│   └── UnitTests.php          # Pruebas unitarias en PHPUnit
├── Iniciar.php                # Inicio de sesión general
├── regis.php                  # Registro de nuevos usuarios
├── perfil.php                 # Consulta y edición de perfil
├── mostrar_asientos.php       # Plano interactivo de selección de asientos
├── reservar.php               # Procesamiento y bloqueo transaccional
├── ticket.php                 # Vista e impresión del comprobante digital
├── conductor.php              # Panel de abordaje para conductores
├── reset_asientos.php         # Script de reinicio de disponibilidad
└── README.md                  # Documentación del repositorio
