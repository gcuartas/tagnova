
# 🔐 TagNova - REGRFID Web System

TagNova es un sistema web moderno para el registro, control y visualización de accesos mediante tecnología RFID. Desarrollado con PHP, MySQL, HTML5, CSS3 y JavaScript.



## 📁 Estructura del Proyecto

REGRFID/
├── assets/
│   ├── css/               # Estilos globales (styles.css)
│   ├── images/            # Imágenes como logo, equipo, etc.
│   ├── js/                # Scripts personalizados para el funcionamiento del RFID
│   └── rfid/              # Código del Arduino (rfid.ino)
│
├── includes/
│   ├── config.php         # Conexión a base de datos (PDO)
│   ├── mail_sender.php    # Envío de correos (PHPMailer)
│   └── log_activity.php   # Función de registro de actividad
│
├── libs/PHPMailer/        # Librería PHPMailer
│
├── auth/                  # Módulos de autenticación
│   ├── auth.php
│   ├── logout.php
│   ├── forgot_password.php
│   ├── send_reset_token.php
│   ├── reset_password.php
│   ├── user.php
│   └── update_password.php
│
├── admin/                 # Paneles privados
│   ├── admin.php
│   ├── dashboard.php
│   ├── actividad.php
│   ├── visualizar_accesos.php
│   ├── exportar_accesos.php
|   ├── delete_user.php
│   └── registro.php
│
├── pages/                 # Páginas públicas
│   ├── index.html
│   ├── about.html
│   ├── services.html
│   ├── contact.html
│   └── testimonials.php
│
│
│
└── README.md              # Este archivo

🚀 Funcionalidades

- 📲 Registro de usuarios con RFID
- 👮‍♂️ Panel de administración
- 👤 Panel de usuario con edición y avatar
- 📊 Dashboard con gráficas (Chart.js)
- 🔎 Búsqueda, ordenamiento y filtrado de accesos
- ✉️ Recuperación de contraseña por email
- 🧾 Registro de actividad del usuario
- 📁 Exportación de accesos a Excel
- 📉 Visualización avanzada de accesos (por rol, día, usuario)


## ⚙️ Requisitos

- PHP 8.0+
- MySQL o MariaDB
- Servidor local (XAMPP, WAMP, Laragon, etc.)
- Composer (para PHPMailer si se instala desde cero)


## 🧪 Instalación rápida

1. Clona o descomprime el proyecto en tu servidor local:
   ```
   C:\xampp\htdocs\REGRFID\
   ```

2. Crea una base de datos y ejecuta el archivo SQL correspondiente.

3. Configura `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASS` en el entorno que ejecuta PHP/Apache, o copia `/includes/secrets.example.php` como `/includes/secrets.php` y edítalo para tu entorno. `secrets.php` está excluido por `.gitignore`; no lo fuerces al repositorio. En XAMPP para Windows, reinicia Apache después de cambiar las variables de entorno. Para producción, usa un usuario de base de datos dedicado y evita `root`. `.env.example` solo es una referencia; PHP no carga ese archivo automáticamente.

4. Configura el correo SMTP mediante las variables de entorno `TAGNOVA_SMTP_USERNAME` y `TAGNOVA_SMTP_PASSWORD` en el entorno que ejecuta PHP/Apache. En XAMPP para Windows, establece las variables en el entorno de Windows y reinicia Apache. No guardes las credenciales en archivos del proyecto.

   Si la contraseña SMTP anterior estuvo en el código, revócala y genera una nueva antes de configurar la variable de entorno.

5. Accede vía navegador:
   ```
   http://localhost/REGRFID/pages/index.html
   ```

---

## 🌍 Créditos

- 👨‍💻 Proyecto desarrollado por el equipo TagNova
- 🛠️ Diseño visual personalizado y responsivo
- 📡 Tecnología RFID con integración Arduino
- 📬 Sistema de notificaciones vía email con PHPMailer

---

## 📜 Licencia

Este proyecto es de uso académico / privado. Para usos comerciales, contactar con el equipo de desarrollo.

---
