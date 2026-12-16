# TagNova — Sistema de Control de Acceso RFID (v2.0.0)

**TagNova** es una plataforma web full-stack para la gestión, autenticación y monitoreo en tiempo real de accesos físicos mediante tecnología **RFID (ESP32 + RC522)**. Desarrollada en **PHP 8+, MySQL (PDO) y Bootstrap 5**, con localización horaria para Colombia (`America/Bogota`).

---

## Características Principales

- **Autenticación y Roles:** Inicio de sesión y registro con hash seguro (`password_hash`), protección CSRF en operaciones sensibles y .
- **Integración Hardware ESP32:** Comunicación vía API autenticada con `X-API-KEY` para alternar dinámicamente entre **Modo Validación** (lectura de acceso con retroalimentación LCD/buzzer) y **Modo Registro** (vinculación de UID RFID a un usuario).
- **Dashboard Operativo:** Indicadores clave (KPIs) en tiempo real, gráficas interactivas con Chart.js y feed de últimos accesos filtrables por rango de fechas.
- **Historial y Exportación:** Búsqueda, ordenamiento y filtrado por calendario en español (Flatpickr) con exportación directa a Excel (`.xls`) en hora local (`COT`).
- **Auditoría y Recuperación:** Bitácora de eventos administrativos y flujo de restablecimiento de contraseña vía correo SMTP (PHPMailer) con tokens temporale.

---

## Estructura del Proyecto

```text
tagnova/
├── admin/                      # Panel administrativo (usuarios, registro RFID, dashboard, accesos, actividad)
│
├── assets/
│   ├── css/                    # Hoja de estilos unificada (styles.css)
│   ├── images/                 # Identidad visual y recursos gráficos
│   ├── js/                     # Endpoint de estado ESP32 (obtener_modo.php) y scripts de interfaz
│   └── rfid/
│       └── rfid.ino            # Firmware para microcontrolador ESP32 + MFRC522 + LCD I2C
│
├── auth/                       # Login, registro, portal de usuario y recuperación de contraseña
├── database/
│   └── schema.sql              # Esquema oficial de la base de datos MySQL
│
├── includes/
│   ├── auth_middleware.php     # Validación de sesión, roles y tokens CSRF
│   ├── config.php              # Conexión PDO y constantes globales
│   ├── error_handler.php       # Manejo centralizado de errores
│   ├── log_activity.php        # Registro de auditoría en base de datos
│   ├── mail_sender.php         # Envío de correos vía PHPMailer (SMTP)
│   ├── modo.json               # Estado activo del lector (generado en ejecución, ignorado en Git)
│   ├── secrets.example.php     # Plantilla de configuración local
│   └── security_headers.php    # Cabeceras HTTP de seguridad (CSP, X-Frame-Options, nosniff)
│
├── libs/PHPMailer/             # Librería de envío SMTP
│
├── pages/                      # Sitio público (inicio, nosotros, servicios, contacto)
│
├── .env.example                # Referencia de variables de entorno
│
├── .gitignore                  # Exclusiones de archivos locales y sensibles
│
├── LICENSE                     # Licencia MIT
│
└── README.md
```

---

## Requisitos

- **PHP** 8.0 o superior (extensiones `pdo_mysql`, `mbstring`, `openssl`).
- **MySQL** 8.0+ o **MariaDB** 10.4+.
- Servidor web local (**XAMPP**, **Laragon**, **WAMP** o Apache/Nginx).
- Hardware opcional para pruebas físicas: **ESP32**, lector **RFID RC522**, pantalla **LCD 16x2 I2C** y buzzer activo.

---

## Instalación Rápida

1. **Clonar el repositorio** en el directorio raíz de tu servidor web:

```bash
git clone [https://github.com/gcuartas/tagnova.git](https://github.com/gcuartas/tagnova.git)
```

2. **Importar la base de datos:**
   Crea una base de datos llamada `tagnova` e importa el esquema incluido en `database/schema.sql`.

3. **Configurar credenciales y llaves:**
   Define las variables de entorno en tu servidor o copia `includes/secrets.example.php` como `includes/secrets.php` (excluido en `.gitignore`). Ten en cuenta que **`.env.example` es únicamente un archivo de referencia; PHP no lo carga automáticamente**:
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`: conexión a MySQL.
   - `TAGNOVA_DEVICE_KEY`: llave compartida con el firmware del ESP32 (`X-API-KEY`).
   - `TAGNOVA_SMTP_USERNAME`, `TAGNOVA_SMTP_PASSWORD`: credenciales SMTP para recuperación de contraseña.
   - `APP_URL`: URL base de la aplicación (ej. `http://localhost/tagnova`).

   > **Nota:** Si alguna credencial SMTP estuvo expuesta anteriormente, revócala y genera una nueva contraseña de aplicación antes de configurarla.

4. **Crear el primer usuario administrador:**
   El esquema `database/schema.sql` se entrega limpio sin usuarios precargados. Registra tu primera cuenta desde `auth/auth.php` y promuévela a administrador ejecutando en MySQL:

```sql
UPDATE users SET is_admin = 1 WHERE email = 'tu_correo@ejemplo.com';
```

5. **Configurar el firmware ESP32 (opcional):**
   Crea `assets/rfid/secrets.h` (ignorado en `.gitignore`) junto a `assets/rfid/rfid.ino` con tu SSID/clave WiFi, las URLs completas hacia `assets/js/obtener_modo.php` y `admin/control_acceso.php`, y el mismo valor de `TAGNOVA_DEVICE_KEY`].

6. **Abrir en el navegador:**

```text
http://localhost/tagnova/pages/index.html
```

---

## Créditos y Licencia

Desarrollado por **Gabriel Cuartas** y el equipo **TagNova**. Distribuido bajo la [Licencia MIT](LICENSE).