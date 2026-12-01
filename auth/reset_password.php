<?php
session_start();
require '../includes/config.php';

$token = $_GET['token'] ?? null;
$valid = false;

// Verifica token
if ($token) {
    $stmt = $pdo->prepare("SELECT id, reset_token_expiration FROM users WHERE reset_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user && strtotime($user['reset_token_expiration']) > time()) {
        $_SESSION['reset_user_id'] = $user['id'];
        $valid = true;
    } else {
        $_SESSION['flash_message'] = "⚠️ Token inválido o expirado.";
    }
} else {
    $_SESSION['flash_message'] = "⚠️ Token no proporcionado.";
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Restablecer Contraseña - TagNova</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>
<body class="adminbody">

  <div class="container mt-5">
    <?php if (isset($_SESSION['flash_message'])): ?>
      <div class="flash-msg"><?= $_SESSION['flash_message']; unset($_SESSION['flash_message']); ?></div>
    <?php endif; ?>

    <?php if ($valid): ?>
      <div class="reset-container">
            <h2 class="text-center mb-4 boldtext">🔒 Restablecer Contraseña</h2>
        <form action="update_password.php" method="POST">
          <div class="mb-3">
            <label for="password" class="form-label">Nueva Contraseña</label>
            <input type="password" name="password" id="password" class="form-control" required minlength="6">
          </div>
          <div class="mb-3">
            <label for="confirm" class="form-label">Confirmar Contraseña</label>
            <input type="password" name="confirm" id="confirm" class="form-control" required minlength="6">
          </div>
          <button type="submit" class="btn btn-success w-100">Guardar Contraseña</button>
        </form>
      </div>
    <?php endif; ?>
  </div>

</body>
</html>