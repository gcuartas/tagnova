<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/log_activity.php';

// Solo usuarios autenticados
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/auth.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Obtener actividades
$stmt = $pdo->prepare("SELECT accion, fecha FROM actividad_usuario WHERE user_id = ? ORDER BY fecha DESC");
$stmt->execute([$user_id]);
$actividades = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Actividad del Usuario - TagNova</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@300;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>
<body class="adminbody">

  <header class="mb-4">
    <nav class="navbar navbar-expand-lg navbar-dark bg-gradient px-3" style="background: linear-gradient(to right, #1c699c, rgb(73, 181, 253));">
      <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center gap-2">
          <img src="../assets/images/logo.svg" alt="Logo" class="headerlogo" />
        </a>
          <?php
            if (isset($_SESSION['flash_message'])) {
              echo "<div class='flash-msg'>{$_SESSION['flash_message']}</div>";
              unset($_SESSION['flash_message']);
          }
          ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar"
          aria-controls="adminNavbar" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="adminNavbar">
          <ul class="navbar-nav">
            <li class="nav-item"><a href="registro.php" class="nav-link">Panel de Registro</a></li>
            <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
            <li class="nav-item"><a href="visualizar_accesos.php" class="nav-link">Panel de Accesos</a></li>
            <li class="nav-item"><a href="admin.php" class="nav-link">Panel de Administrador</a></li>
          </ul>
        </div>
      </div>
    </nav>
  </header>

<div class="container my-5">
  <h2 class="text-center mb-4 boldtext">🧾 Historial de Actividad</h2>

  <?php if (count($actividades) === 0): ?>
    <div class="alert alert-info text-center">No hay actividades registradas aún.</div>
  <?php endif; ?>

  <?php foreach ($actividades as $act): ?>
    <div class="actividad-card">
      <div>
        <span class="actividad-icono">📌</span>
        <?= htmlspecialchars($act['accion']) ?>
      </div>
      <div class="actividad-fecha">
        <?= date('d/m/Y H:i:s', strtotime($act['fecha'])) ?>
      </div>
    </div>
  <?php endforeach; ?>

</div>

</body>
</html>