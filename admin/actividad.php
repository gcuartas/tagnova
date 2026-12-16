<?php
require_once '../includes/config.php';
require_once '../includes/log_activity.php';
require_once '../includes/auth_middleware.php';

date_default_timezone_set('America/Bogota');
require_admin();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];

// Obtener actividades del administrador actual
$stmt = $pdo->query("
    SELECT a.accion, a.fecha, u.nombres, u.apellidos
    FROM actividad_usuario a
    LEFT JOIN users u ON a.user_id = u.id
    ORDER BY a.fecha DESC
");
$actividades = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalActividades = count($actividades);

function formatLocalActivityTime(string $dbDateTime): array {
    $dt = new DateTime($dbDateTime, new DateTimeZone('UTC'));
    $dt->setTimezone(new DateTimeZone('America/Bogota'));
    return [
        'fecha' => $dt->format('d/m/Y'),
        'hora'  => $dt->format('h:i:s A')
    ];
}

function getActivityIcon(string $accion): array {
    $lower = mb_strtolower($accion, 'UTF-8');
    if (str_contains($lower, 'elimin') || str_contains($lower, 'borr')) {
        return ['icon' => 'bi-trash3-fill', 'type' => 'is-danger'];
    }
    if (str_contains($lower, 'registr') || str_contains($lower, 'cre')) {
        return ['icon' => 'bi-person-plus-fill', 'type' => 'is-success'];
    }
    if (str_contains($lower, 'privileg') || str_contains($lower, 'admin')) {
        return ['icon' => 'bi-shield-lock-fill', 'type' => 'is-warning'];
    }
    return ['icon' => 'bi-pencil-square', 'type' => 'is-info'];
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Historial de Actividad - TagNova</title>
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

<body class="adminbody d-flex flex-column min-vh-100">

  <!-- Navbar Admin -->
  <header>
    <nav class="navbar navbar-expand-xl admin-navbar">
      <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="admin.php">
          <img src="../assets/images/logo.svg" alt="Logo TagNova" class="headerlogo me-2" />
          <span class="admin-badge-nav">Admin</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar"
          aria-controls="adminNavbar" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="adminNavbar">
          <ul class="navbar-nav ms-auto align-items-xl-center gap-xl-1">
            <li class="nav-item"><a href="admin.php" class="nav-link">Usuarios</a></li>
            <li class="nav-item"><a href="registro.php" class="nav-link">Registro RFID</a></li>
            <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
            <li class="nav-item"><a href="visualizar_accesos.php" class="nav-link">Accesos</a></li>
            <li class="nav-item"><a href="actividad.php" class="nav-link active">Actividad</a></li>
            <li class="nav-item ms-xl-3 mt-2 mt-xl-0">
              <form method="post" action="../auth/logout.php" class="m-0">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn-logout">
                  <i class="bi bi-box-arrow-right me-1"></i> Salir
                </button>
              </form>
            </li>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main class="container py-4 py-md-5 flex-grow-1">

    <?php if (isset($_SESSION['flash_message'])): ?>
      <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?= htmlspecialchars($_SESSION['flash_message']) ?>
        <?php unset($_SESSION['flash_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <div class="admin-panel">
      <!-- Encabezado y buscador -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-4 mb-4 admin-panel-header">
        <div>
          <h1 class="admin-page-title mb-1">Bitácora de Actividad</h1>
          <p class="text-muted small mb-0">
            Registro de acciones administrativas realizadas en tu sesión ·
            <strong><?= $totalActividades ?></strong> <?= $totalActividades === 1 ? 'evento' : 'eventos' ?> · Hora local Colombia (COT)
          </p>
        </div>

        <div class="admin-search-box">
          <i class="bi bi-search"></i>
          <input type="text" id="activitySearchInput" class="form-control" placeholder="Filtrar acciones o fecha...">
        </div>
      </div>

      <!-- Lista de actividades -->
      <?php if ($totalActividades === 0): ?>
        <div class="text-center py-5 text-muted">
          <i class="bi bi-journal-check fs-1 d-block mb-2 opacity-50"></i>
          No hay actividades registradas aún en tu historial.
        </div>
      <?php else: ?>
        <div class="activity-timeline" id="activityList">
          <?php foreach ($actividades as $act): ?>
            <?php
              $localTime = formatLocalActivityTime($act['fecha']);
              $badge = getActivityIcon($act['accion']);
            ?>
            <div class="actividad-row">
              <div class="d-flex align-items-center gap-3">
                <div class="actividad-icon-wrap <?= $badge['type'] ?>">
                  <i class="bi <?= $badge['icon'] ?>"></i>
                </div>
                  <div>
                    <div class="fw-semibold text-dark">
                      <?= htmlspecialchars($act['accion']) ?>
                    </div>
                    <small class="text-muted">
                      Por: <?= !empty($act['nombres']) ? htmlspecialchars($act['nombres'] . ' ' . $act['apellidos']) : 'Administrador' ?>
                    </small>
                  </div>
              </div>

              <div class="text-md-end flex-shrink-0 ms-5 ms-md-0">
                <span class="fw-semibold text-dark small me-2"><?= $localTime['fecha'] ?></span>
                <span class="dash-time-badge"><?= $localTime['hora'] ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="text-center py-3">
    <small class="text">&copy; 2024 TagNova · Panel de Actividad</small>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const activitySearch = document.getElementById('activitySearchInput');
    const activityItems = document.querySelectorAll('#activityList .actividad-row');

    if (activitySearch) {
      activitySearch.addEventListener('input', function () {
        const term = this.value.toLowerCase().trim();
        activityItems.forEach(item => {
          const text = item.textContent.toLowerCase();
          item.style.display = text.includes(term) ? '' : 'none';
        });
      });
    }
  </script>
</body>

</html>