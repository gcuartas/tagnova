# Contexto Maestro del Proyecto: TagNova

## Descripción General
Sistema web y de hardware para registro, control y visualización de accesos mediante tarjetas o tags RFID.

## Stack Tecnológico
- **Backend:** PHP 8.0+ (arquitectura procedural/modular, sesiones nativas, consultas preparadas con **PDO**).
- **Base de Datos:** MySQL / MariaDB.
- **Frontend:** HTML5, CSS3, JavaScript vanilla, Chart.js (gráficas del dashboard) y exportación a Excel.
- **Hardware:** Arduino (`assets/rfid/rfid.ino`) comunicándose con la web.
- **Dependencias:** PHPMailer ubicado localmente en `libs/PHPMailer/` (no usar Composer a menos que se solicite).

## Mapa de Directorios (No escanear carpetas innecesariamente)
- `auth/` -> Inicio/cierre de sesión, recuperación de contraseña y actualización de credenciales.
- `admin/` -> Panel administrativo, registro de usuarios, dashboard con Chart.js y consulta/filtros de accesos.
- `includes/` -> Conexión a BD (PDO), configuración de PHPMailer y registro de actividad.
- `assets/rfid/` -> Código fuente de hardware (`rfid.ino`).
- `assets/js/` -> Lógica JavaScript del frontend y lectura/envío RFID.
- `pages/` -> Vistas públicas (inicio, servicios, contacto, etc.).
- `libs/PHPMailer/` -> Librería de terceros (NO leer ni modificar).

## Reglas Estrictas de Código y Seguridad
1. **Seguridad SQL y XSS:** Toda consulta a base de datos DEBE usar `PDO` con sentencias preparadas (`prepare` / `execute`). Escapar siempre salidas HTML con `htmlspecialchars()`.
2. **Privacidad y Credenciales:** Nunca hardcodear contraseñas de BD, claves SMTP ni credenciales Wi-Fi. Usar archivos de configuración ignorados por Git y mantener archivos `.example` con valores ficticios.
3. **Ahorro de Contexto:** No explorar `libs/PHPMailer/` ni carpetas de build. Pedir o leer únicamente los archivos específicos necesarios para la tarea actual.
4. **Idioma:** Responder y comentar código nuevo en español (manteniendo nombres técnicos de variables/funciones consistentes con el código existente).