<?php
session_start();
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Recuperar Contraseña - TagNova</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>
<body class="adminbody">
  <div class="container mt-5">
    <?php if (isset($_SESSION['flash_message'])): ?>
      <div class="flash-msg">
        <?= $_SESSION['flash_message'] ?>
        <?php unset($_SESSION['flash_message']); ?>
      </div>
    <?php endif; ?>

    <div class="recovery-container">
          <h2 class="text-center mb-4 boldtext">🔐 Recuperar Contraseña</h2>
      <form action="send_reset_token.php" method="POST">
        <div class="mb-4">
          <label for="email" class="form-label">Ingresa tu correo electrónico</label>
          <input type="email" name="email" id="email" class="form-control" required placeholder="ejemplo@correo.com">
        </div>
        <button type="submit" class="btn btn-primary w-100">Enviar enlace de recuperación</button>
      </form>
    </div>
  </div>
</body>
</html>
