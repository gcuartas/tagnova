<?php
session_start();
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Recuperar Contraseña - TagNova</title>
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

  <a href="auth.php" class="auth-back-link">
    <i class="bi bi-arrow-left"></i> Volver
  </a>

  <main class="container d-flex justify-content-center">
    <div class="auth-card">
      <!-- Cabecera de marca -->
      <div class="text-center mb-4">
        <a href="../pages/index.html" class="d-inline-block mb-2">
          <img src="../assets/images/logo-blue.svg" onerror="this.src='../assets/images/logo.svg'; this.style.background='#07689F'; this.style.padding='7px 13px'; this.style.borderRadius='10px';" alt="Logo TagNova" class="auth-logo">
        </a>
        <h1 class="auth-title mb-1">Recuperar Contraseña</h1>
        <p class="auth-subtitle mb-0">
          Ingresa tu correo registrado y te enviaremos un enlace para restablecer tu acceso.
        </p>
      </div>

      <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-info py-2 small text-center mb-3">
          <?= $_SESSION['flash_message'] ?>
          <?php unset($_SESSION['flash_message']); ?>
        </div>
      <?php endif; ?>

      <form action="send_reset_token.php" method="POST">
        <div class="mb-3">
          <label for="email" class="form-label">Correo electrónico</label>
          <input type="email" name="email" id="email" class="form-control" placeholder="ejemplo@correo.com" required>
        </div>

        <button type="submit" class="boton w-100 mt-2">
          <i class="bi bi-envelope-arrow-up me-1"></i> Enviar enlace de recuperación
        </button>
      </form>
    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>