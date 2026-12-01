<?php
session_start();
require_once '../includes/config.php';

$error = "";
$errors = [];
$email = $password = $confirmPassword = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['login'])) {
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        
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
            $error = "El e-mail o la contraseña no son válidos.";
        }
    } elseif (isset($_POST['register'])) {
        $nombres = trim($_POST['nombres']);
        $apellidos = trim($_POST['apellidos']);
        $identificacion = trim($_POST['identificacion']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        $confirmPassword = trim($_POST['confirmPassword']);
        
        if (empty($nombres)) $errors['nombres'] = "El nombre es obligatorio.";
        if (empty($apellidos)) $errors['apellidos'] = "Los apellidos son obligatorios.";
        if (empty($identificacion)) $errors['identificacion'] = "La identificación es obligatoria.";
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "El email debe ser válido.";
        if (empty($password) || strlen($password) < 6) $errors['password'] = "La contraseña debe tener al menos 6 caracteres.";
        if ($password !== $confirmPassword) $errors['confirmPassword'] = "Las contraseñas no coinciden.";
        
        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (nombres, apellidos, identificacion, email, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nombres, $apellidos, $identificacion, $email, $hashedPassword]);
            header("Location: auth.php");
            exit();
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
  <link rel="stylesheet" href="../assets/css/styles.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet" />
</head>

<body class="authbody d-flex align-items-center justify-content-center min-vh-100">

<div class="position-absolute top-0 start-0 m-3">
  <a href="../pages/index.html" class="back-glass rounded-circle px-3 py-2">
    <div id="back">▶</div>
  </a>
</div>

  <div class="form-container" id="formContainer">
    <h2 id="formTitle" class="text-center mb-4">Iniciar Sesión</h2>

    <div class="form-wrapper" id="formWrapper">
      <!-- Formulario Login -->
      <div class="form-login active" id="loginForm">
        <form method="POST" action="">
          <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($email ?? '') ?>" required>
          <input type="password" name="password" placeholder="Contraseña" required>

          <div class="error"><?= $error ?? '' ?></div>

          <div class="buttoncontainer">
            <button class="boton" type="submit" name="login">Iniciar Sesión</button>
          </div>
          <a href="#" class="link" id="switchToRegister">No tienes una cuenta? Regístrate aquí</a>
          <a class="link" href="forgot_password.php">¿Olvidaste tu contraseña?</a>
        </form>
      </div>

      <!-- Formulario Registro -->
      <div class="form-register" id="registerForm">
        <form method="POST" action="">
          <input type="text" name="nombres" placeholder="Nombres" value="<?= htmlspecialchars($nombres ?? '') ?>" required>
          <div class="error"><?= $errors['nombres'] ?? '' ?></div>

          <input type="text" name="apellidos" placeholder="Apellidos" value="<?= htmlspecialchars($apellidos ?? '') ?>" required>
          <div class="error"><?= $errors['apellidos'] ?? '' ?></div>

          <input type="text" name="identificacion" placeholder="Identificación" value="<?= htmlspecialchars($identificacion ?? '') ?>" required>
          <div class="error"><?= $errors['identificacion'] ?? '' ?></div>

          <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($email ?? '') ?>" required>
          <div class="error"><?= $errors['email'] ?? '' ?></div>

          <input type="password" name="password" placeholder="Contraseña" required>
          <div class="error"><?= $errors['password'] ?? '' ?></div>

          <input type="password" name="confirmPassword" placeholder="Confirmar Contraseña" required>
          <div class="error"><?= $errors['confirmPassword'] ?? '' ?></div>

          <div class="buttoncontainer">
            <button class="boton" type="submit" name="register">Registrarse</button>
          </div>

          <a href="#" class="link" id="switchToLogin">¿Ya tienes una cuenta? Accede aquí</a>
        </form>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    const formTitle = document.getElementById('formTitle');
    const formWrapper = document.getElementById('formWrapper');

    function switchToRegister(e) {
      e.preventDefault();
      loginForm.classList.remove('active');
      registerForm.classList.add('active');
      formTitle.textContent = 'Registro de Usuario';
      adjustWrapperHeight();
    }

    function switchToLogin(e) {
      e.preventDefault();
      registerForm.classList.remove('active');
      loginForm.classList.add('active');
      formTitle.textContent = 'Iniciar Sesión';
      adjustWrapperHeight();
    }

    function adjustWrapperHeight() {
      const activeForm = document.querySelector('.form-wrapper .active');
      if (activeForm) {
        formWrapper.style.height = `${activeForm.offsetHeight}px`;
      }
    }

    document.getElementById('switchToRegister').addEventListener('click', switchToRegister);
    document.getElementById('switchToLogin').addEventListener('click', switchToLogin);

    // Inicializa altura del wrapper
    window.addEventListener('load', adjustWrapperHeight);
    window.addEventListener('resize', adjustWrapperHeight);

    <?php if (!empty($errors)): ?>
    switchToRegister(new Event('click'));
    <?php endif; ?>
  </script>

</body>

</html>
