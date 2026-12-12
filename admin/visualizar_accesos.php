<?php
require_once '../includes/config.php';
require_once '../includes/log_activity.php';
require_once '../includes/auth_middleware.php';

date_default_timezone_set('America/Bogota');
require_admin();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Obtener parámetros GET para búsqueda, ordenamiento y filtro por fecha
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$allowedOrders = ['hora_acceso', 'nombres', 'apellidos', 'identificacion', 'rol'];
$order = isset($_GET['order']) && in_array($_GET['order'], $allowedOrders) ? $_GET['order'] : 'hora_acceso';
$dir = isset($_GET['dir']) && strtoupper($_GET['dir']) === 'ASC' ? 'ASC' : 'DESC';
$start_date = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';

// Construir consulta base (ajustando filtro de fecha local Colombia UTC-5 a UTC de BD)
$sql = "SELECT id, user_id, nombres, apellidos, identificacion, rol, hora_acceso FROM accesos WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (nombres LIKE :search OR apellidos LIKE :search OR identificacion LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($start_date)) {
    $startUtc = (new DateTime($start_date . ' 00:00:00', new DateTimeZone('America/Bogota')))
        ->setTimezone(new DateTimeZone('UTC'))
        ->format('Y-m-d H:i:s');
    $sql .= " AND hora_acceso >= :start_date";
    $params[':start_date'] = $startUtc;
}

if (!empty($end_date)) {
    $endUtc = (new DateTime($end_date . ' 23:59:59', new DateTimeZone('America/Bogota')))
        ->setTimezone(new DateTimeZone('UTC'))
        ->format('Y-m-d H:i:s');
    $sql .= " AND hora_acceso <= :end_date";
    $params[':end_date'] = $endUtc;
}

$sql .= " ORDER BY $order $dir";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$accesos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($accesos);

function formatLocalAccessTime(string $dbDateTime): array {
    $dt = new DateTime($dbDateTime, new DateTimeZone('UTC'));
    $dt->setTimezone(new DateTimeZone('America/Bogota'));
    return [
        'fecha' => $dt->format('d/m/Y'),
        'hora'  => $dt->format('h:i:s A')
    ];
}

function sortUrl(string $col, string $currentOrder, string $currentDir, string $search, string $start, string $end): string {
    $nextDir = ($currentOrder === $col && $currentDir === 'ASC') ? 'DESC' : 'ASC';
    return 'visualizar_accesos.php?' . http_build_query([
        'search'     => $search,
        'start_date' => $start,
        'end_date'   => $end,
        'order'      => $col,
        'dir'        => $nextDir,
    ]);
}

function sortIcon(string $col, string $currentOrder, string $currentDir): string {
    if ($currentOrder !== $col) {
        return '<i class="bi bi-arrow-down-up ms-1 opacity-50"></i>';
    }
    return $currentDir === 'ASC'
        ? '<i class="bi bi-sort-up ms-1"></i>'
        : '<i class="bi bi-sort-down ms-1"></i>';
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel de Accesos - TagNova</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <!-- Flatpickr CSS -->
  <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet" />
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

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPanel"
          aria-controls="navbarPanel" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarPanel">
          <ul class="navbar-nav ms-auto align-items-xl-center gap-xl-1">
            <li class="nav-item"><a href="admin.php" class="nav-link">Usuarios</a></li>
            <li class="nav-item"><a href="registro.php" class="nav-link">Registro RFID</a></li>
            <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
            <li class="nav-item"><a href="visualizar_accesos.php" class="nav-link active">Accesos</a></li>
            <li class="nav-item"><a href="actividad.php" class="nav-link">Actividad</a></li>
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
    <div class="admin-panel">
      <!-- Encabezado y exportación -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-3 mb-4 admin-panel-header">
        <div>
          <h1 class="admin-page-title mb-1">Historial de Accesos RFID</h1>
          <p class="text-muted small mb-0">
            Mostrando <strong><?= $total ?></strong> <?= $total === 1 ? 'registro encontrado' : 'registros encontrados' ?> · Hora local Colombia (COT)
            <?php if (!empty($search) || !empty($start_date) || !empty($end_date)): ?>
              <span class="badge bg-primary-subtle text-primary ms-1">Filtros activos</span>
            <?php endif; ?>
          </p>
        </div>

        <a href="exportar_accesos.php<?= !empty($_SERVER['QUERY_STRING']) ? '?' . htmlspecialchars($_SERVER['QUERY_STRING'], ENT_QUOTES, 'UTF-8') : '' ?>" class="boton py-2 px-3">
          <i class="bi bi-file-earmark-excel me-1"></i> Exportar a Excel
        </a>
      </div>

      <!-- Formulario de filtros -->
      <form method="GET" action="visualizar_accesos.php" class="admin-form filter-bar mb-4">
        <input type="hidden" name="order" value="<?= htmlspecialchars($order) ?>">
        <input type="hidden" name="dir" value="<?= htmlspecialchars($dir) ?>">

        <div class="row g-3 align-items-end">
          <div class="col-12 col-md-4">
            <label for="search" class="form-label">Buscar usuario o documento</label>
            <div class="admin-search-box w-100">
              <i class="bi bi-search"></i>
              <input type="text" id="search" name="search" class="form-control" value="<?= htmlspecialchars($search) ?>" placeholder="Nombres, apellidos o ID...">
            </div>
          </div>

          <div class="col-6 col-md-3">
            <label for="start_date" class="form-label">Desde</label>
            <div class="date-input-wrap">
              <input type="text" id="start_date" name="start_date" class="form-control flatpickr-es" value="<?= htmlspecialchars($start_date) ?>" placeholder="dd/mm/aaaa">
              <i class="bi bi-calendar3"></i>
            </div>
          </div>

          <div class="col-6 col-md-3">
            <label for="end_date" class="form-label">Hasta</label>
            <div class="date-input-wrap">
              <input type="text" id="end_date" name="end_date" class="form-control flatpickr-es" value="<?= htmlspecialchars($end_date) ?>" placeholder="dd/mm/aaaa">
              <i class="bi bi-calendar3"></i>
            </div>
          </div>

          <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="boton py-2 px-3 flex-grow-1">
              Filtrar
            </button>
            <?php if (!empty($search) || !empty($start_date) || !empty($end_date)): ?>
              <a href="visualizar_accesos.php" class="btn-outline-tagnova px-3" title="Limpiar filtros">
                <i class="bi bi-x-lg"></i>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </form>

      <!-- Tabla de accesos -->
      <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>
                <a href="<?= sortUrl('nombres', $order, $dir, $search, $start_date, $end_date) ?>" class="table-sort-link">
                  Usuario <?= sortIcon('nombres', $order, $dir) ?>
                </a>
              </th>
              <th>
                <a href="<?= sortUrl('identificacion', $order, $dir, $search, $start_date, $end_date) ?>" class="table-sort-link">
                  Identificación <?= sortIcon('identificacion', $order, $dir) ?>
                </a>
              </th>
              <th>
                <a href="<?= sortUrl('rol', $order, $dir, $search, $start_date, $end_date) ?>" class="table-sort-link">
                  Rol <?= sortIcon('rol', $order, $dir) ?>
                </a>
              </th>
              <th class="text-end">
                <a href="<?= sortUrl('hora_acceso', $order, $dir, $search, $start_date, $end_date) ?>" class="table-sort-link justify-content-end">
                  Fecha y Hora <?= sortIcon('hora_acceso', $order, $dir) ?>
                </a>
              </th>
            </tr>
          </thead>
          <tbody>
            <?php if ($total > 0): ?>
              <?php foreach ($accesos as $index => $acceso): ?>
                <?php $localTime = formatLocalAccessTime($acceso['hora_acceso']); ?>
                <tr>
                  <td class="text-muted small fw-semibold"><?= $index + 1 ?></td>
                  <td>
                    <div class="fw-bold text-dark">
                      <?= htmlspecialchars($acceso['nombres'] . ' ' . $acceso['apellidos']) ?>
                    </div>
                    <small class="text-muted">Usuario ID: <?= htmlspecialchars($acceso['user_id']) ?></small>
                  </td>
                  <td class="fw-semibold text-secondary">
                    <?= htmlspecialchars($acceso['identificacion']) ?>
                  </td>
                  <td>
                    <?php if (!empty($acceso['rol'])): ?>
                      <span class="role-pill role-user"><?= htmlspecialchars($acceso['rol']) ?></span>
                    <?php else: ?>
                      <span class="text-muted small">Sin rol</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <span class="fw-semibold text-dark me-2"><?= $localTime['fecha'] ?></span>
                    <span class="dash-time-badge"><?= $localTime['hora'] ?></span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="5" class="text-center py-5 text-muted">
                  <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                  No se encontraron registros de acceso con los criterios actuales.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <footer class="text-center py-3">
    <small class="text-muted">&copy; 2024 TagNova · Panel Administrativo</small>
  </footer>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
  <script>
    flatpickr(".flatpickr-es", {
          locale: "es",
          dateFormat: "Y-m-d",
          altInput: true,
          altFormat: "d/m/Y",
          allowInput: false,
          disableMobile: true,
          position: "below"
        });
  </script>
</body>

</html>