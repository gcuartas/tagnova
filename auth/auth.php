<?php
session_start();
require_once '../includes/config.php';

$error = "";
$errors = [];
$nombres = $apellidos = $identificacion = $email = $password = $confirmPassword = "";
$activeTab = 'login';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['login'])) {
        $activeTab = 'login';
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['is_admin'] = $user['is_admin'];

            if ($user['is_admin']) {
                header("Location: ../admin/admin.php");
            } else {
                header("Location: user.php");
            }
            exit();
        } else {
            $error = "El correo electrónico o la contraseña no son válidos.";
        }
    } elseif (isset($_POST['register'])) {
        $activeTab = 'register';
        $nombres = trim($_POST['nombres'] ?? '');
        $apellidos = trim($_POST['apellidos'] ?? '');
        $identificacion = trim($_POST['identificacion'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirmPassword = trim($_POST['confirmPassword'] ?? '');

        if (empty($nombres)) $errors['nombres'] = "El nombre es obligatorio.";
        if (empty($apellidos)) $errors['apellidos'] = "Los apellidos son obligatorios.";
        if (empty($identificacion)) $errors['identificacion'] = "La identificación es obligatoria.";
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "El correo debe ser válido.";
        if (empty($password) || strlen($password) < 6) $errors['password'] = "Mínimo 6 caracteres.";
        if ($password !== $confirmPassword) $errors['confirmPassword'] = "Las contraseñas no coinciden.";

        if (empty($errors)) {
            $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR identificacion = ?");
            $checkStmt->execute([$email, $identificacion]);
            if ($checkStmt->fetch()) {
                $errors['email'] = "Ya existe una cuenta con este correo o identificación.";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (nombres, apellidos, identificacion, email, password) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$nombres, $apellidos, $identificacion, $email, $hashedPassword]);
                header("Location: auth.php?registered=1");
                exit();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Acceder - TagNova</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>

<body class="authbody d-flex align-items-center justify-content-center min-vh-100 py-3">

  <a href="../pages/index.html" class="auth-back-link">
    <i class="bi bi-arrow-left"></i> Inicio
  </a>

  <main class="container d-flex justify-content-center">
    <div class="auth-card" id="authCard">
      <!-- Cabecera de marca -->
      <div class="text-center mb-3">
          <img src="../assets/images/logo-blue.svg" onerror="this.src='../assets/images/logo.svg'; this.style.background='#07689F'; this.style.padding='7px 13px'; this.style.borderRadius='10px';" alt="Logo TagNova" class="auth-logo">
        <h1 class="auth-title mb-1" id="formTitle">
          <?= $activeTab === 'register' ? 'Crear Cuenta' : 'Iniciar Sesión' ?>
        </h1>
        <p class="auth-subtitle mb-0" id="formSubtitle">
          <?= $activeTab === 'register' ? 'Registra tus datos para gestionar tu acceso RFID' : 'Ingresa tus credenciales para acceder al panel' ?>
        </p>
      </div>

      <!-- Selector de modo -->
      <div class="auth-switcher mb-3" role="tablist">
        <button type="button" class="auth-tab <?= $activeTab === 'login' ? 'active' : '' ?>" id="tabLogin">
          Iniciar Sesión
        </button>
        <button type="button" class="auth-tab <?= $activeTab === 'register' ? 'active' : '' ?>" id="tabRegister">
          Registrarse
        </button>
      </div>

      <?php if (isset($_GET['registered']) && $activeTab === 'login'): ?>
        <div class="alert alert-success py-2 small text-center mb-3">
          <i class="bi bi-check-circle-fill me-1"></i> Cuenta creada. Ya puedes iniciar sesión.
        </div>
      <?php endif; ?>

      <!-- Contenedor con transición suave de altura -->
      <div class="auth-form-wrapper" id="authFormWrapper">
        <!-- Formulario Login -->
        <div id="loginForm" class="auth-pane <?= $activeTab === 'login' ? 'active' : 'd-none' ?>">
          <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small mb-3">
              <i class="bi bi-exclamation-circle-fill me-1"></i> <?= htmlspecialchars($error) ?>
            </div>
          <?php endif; ?>

          <form method="POST" action="">
            <div class="mb-3">
              <label for="loginEmail" class="form-label">Correo electrónico</label>
              <input type="email" id="loginEmail" name="email" class="form-control" placeholder="usuario@correo.com"
                value="<?= $activeTab === 'login' ? htmlspecialchars($email) : '' ?>" required>
            </div>

            <div class="mb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="loginPassword" class="form-label mb-0">Contraseña</label>
                <a class="auth-forgot-link" href="forgot_password.php">¿Olvidaste tu contraseña?</a>
              </div>
              <input type="password" id="loginPassword" name="password" class="form-control" placeholder="••••••••" required>
            </div>

            <button class="boton w-100 mt-2" type="submit" name="login">
              <i class="bi bi-box-arrow-in-right me-1"></i> Iniciar Sesión
            </button>
          </form>
        </div>

        <!-- Formulario Registro -->
        <div id="registerForm" class="auth-pane <?= $activeTab === 'register' ? 'active' : 'd-none' ?>">
          <form method="POST" action="">
            <div class="row g-2">
              <div class="col-sm-6">
                <label for="regNombres" class="form-label" >Nombres</label>
                <input type="text" id="regNombres" name="nombres" class="form-control" placeholder="Ej. Gabriel"
                  value="<?= htmlspecialchars($nombres) ?>" autocomplete="given-name" required>
                <?php if (!empty($errors['nombres'])): ?>
                  <div class="auth-field-error"><?= htmlspecialchars($errors['nombres']) ?></div>
                <?php endif; ?>
              </div>

              <div class="col-sm-6">
                <label for="regApellidos" class="form-label">Apellidos</label>
                <input type="text" id="regApellidos" name="apellidos" class="form-control" placeholder="Ej. Cuartas"
                  value="<?= htmlspecialchars($apellidos) ?>" autocomplete="family-name" required>
                <?php if (!empty($errors['apellidos'])): ?>
                  <div class="auth-field-error"><?= htmlspecialchars($errors['apellidos']) ?></div>
                <?php endif; ?>
              </div>

              <div class="col-sm-6">
                <label for="regId" class="form-label">Identificación</label>
                <input type="text" id="regId" name="identificacion" class="form-control" placeholder="Documento"
                  value="<?= htmlspecialchars($identificacion) ?>" autocomplete="off" inputmode="numeric" required>
                <?php if (!empty($errors['identificacion'])): ?>
                  <div class="auth-field-error"><?= htmlspecialchars($errors['identificacion']) ?></div>
                <?php endif; ?>
              </div>

              <div class="col-sm-6">
                <label for="regEmail" class="form-label">Correo electrónico</label>
                <input type="email" id="regEmail" name="email" class="form-control" placeholder="correo@ejemplo.com"
                  value="<?= $activeTab === 'register' ? htmlspecialchars($email) : '' ?>" required>
                <?php if (!empty($errors['email'])): ?>
                  <div class="auth-field-error"><?= htmlspecialchars($errors['email']) ?></div>
                <?php endif; ?>
              </div>

              <div class="col-sm-6">
                <label for="regPassword" class="form-label">Contraseña</label>
                <input type="password" id="regPassword" name="password" class="form-control" placeholder="Mínimo 6 caracteres" autocomplete="new-password" required>
                <?php if (!empty($errors['password'])): ?>
                  <div class="auth-field-error"><?= htmlspecialchars($errors['password']) ?></div>
                <?php endif; ?>
              </div>

              <div class="col-sm-6">
                <label for="regConfirm" class="form-label">Confirmar</label>
                <input type="password" id="regConfirm" name="confirmPassword" class="form-control" placeholder="Repite contraseña" autocomplete="new-password" required>
                <?php if (!empty($errors['confirmPassword'])): ?>
                  <div class="auth-field-error"><?= htmlspecialchars($errors['confirmPassword']) ?></div>
                <?php endif; ?>
              </div>
            </div>

            <button class="boton w-100 mt-3" type="submit" name="register">
              <i class="bi bi-person-plus me-1"></i> Crear cuenta
            </button>
          </form>
        </div>
      </div>
    </div>
  </main>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const tabLogin = document.getElementById('tabLogin');
    const tabRegister = document.getElementById('tabRegister');
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    const formTitle = document.getElementById('formTitle');
    const formSubtitle = document.getElementById('formSubtitle');
    const authCard = document.getElementById('authCard');
    const authWrapper = document.getElementById('authFormWrapper');

    function animateSwitch(showEl, hideEl, isRegister) {
      if (!showEl.classList.contains('d-none')) return;

      // Fija altura actual antes de cambiar
      authWrapper.style.height = authWrapper.offsetHeight + 'px';

      hideEl.classList.remove('active');
      hideEl.classList.add('d-none');

      authCard.classList.toggle('is-register', isRegister);
      showEl.classList.remove('d-none');

      // Calcula nueva altura y anima suavemente
      const targetHeight = showEl.offsetHeight;
      requestAnimationFrame(() => {
        authWrapper.style.height = targetHeight + 'px';
        showEl.classList.add('active');
      });

      setTimeout(() => {
        authWrapper.style.height = 'auto';
      }, 360);
    }

    tabLogin.addEventListener('click', () => {
      tabLogin.classList.add('active');
      tabRegister.classList.remove('active');
      formTitle.textContent = 'Iniciar Sesión';
      formSubtitle.textContent = 'Ingresa tus credenciales para acceder al panel';
      animateSwitch(loginForm, registerForm, false);
    });

    tabRegister.addEventListener('click', () => {
      tabRegister.classList.add('active');
      tabLogin.classList.remove('active');
      formTitle.textContent = 'Crear Cuenta';
      formSubtitle.textContent = 'Registra tus datos para gestionar tu acceso RFID';
      animateSwitch(registerForm, loginForm, true);
    });

    <?php if ($activeTab === 'register'): ?>
    authCard.classList.add('is-register');
    <?php endif; ?>
  </script>
</body>

</html>