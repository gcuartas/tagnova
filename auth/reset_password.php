<?php
session_start();
require_once '../includes/config.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$token = $_GET['token'] ?? null;
$valid = false;

// Verifica token
if ($token) {
    $stmt = $pdo->prepare("SELECT id, reset_token_expiration FROM users WHERE reset_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user && strtotime($user['reset_token_expiration']) > time()) {
        $_SESSION['reset_user_id'] = $user['id'];
        $_SESSION['reset_token_value'] = $token;
        $valid = true;
    } else {
        $_SESSION['flash_message'] = "El enlace de recuperación es inválido o ha expirado.";
    }
} else {
    $_SESSION['flash_message'] = "Token de recuperación no proporcionado.";
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Restablecer Contraseña - TagNova</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>

<body class="authbody d-flex align-items-center justify-content-center min-vh-100 py-3">

  <a href="auth.php" class="auth-back-link">
    <i class="bi bi-arrow-left"></i> Iniciar sesión
  </a>

  <main class="container d-flex justify-content-center">
    <div class="auth-card">
      <div class="text-center mb-4">
        <a href="../pages/index.html" class="d-inline-block mb-2">
          <img src="../assets/images/logo-blue.svg" onerror="this.src='../assets/images/logo.svg'; this.style.background='#07689F'; this.style.padding='7px 13px'; this.style.borderRadius='10px';" alt="Logo TagNova" class="auth-logo">
        </a>
        <h1 class="auth-title mb-1">Restablecer Contraseña</h1>
        <p class="auth-subtitle mb-0">
          <?= $valid ? 'Define una nueva contraseña segura para tu cuenta.' : 'No pudimos validar tu solicitud de restablecimiento.' ?>
        </p>
      </div>

      <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-danger py-2 small text-center mb-3">
          <i class="bi bi-exclamation-circle-fill me-1"></i>
          <?= htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?>
        </div>
      <?php endif; ?>

      <?php if ($valid): ?>
        <form action="update_password.php" method="POST">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

          <div class="mb-3">
            <label for="password" class="form-label">Nueva contraseña</label>
            <input type="password" name="password" id="password" class="form-control" placeholder="Mínimo 6 caracteres" autocomplete="new-password" required minlength="6">
          </div>

          <div class="mb-3">
            <label for="confirm" class="form-label">Confirmar contraseña</label>
            <input type="password" name="confirm" id="confirm" class="form-control" placeholder="Repite tu nueva contraseña" autocomplete="new-password" required minlength="6">
          </div>

          <button type="submit" class="boton w-100 mt-2">
            <i class="bi bi-shield-check me-1"></i> Guardar contraseña
          </button>
        </form>
      <?php else: ?>
        <a href="forgot_password.php" class="boton w-100 mt-2">
          <i class="bi bi-arrow-repeat me-1"></i> Solicitar nuevo enlace
        </a>
      <?php endif; ?>
    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>