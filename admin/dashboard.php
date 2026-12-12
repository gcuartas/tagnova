<?php
require_once '../includes/config.php';
require_once '../includes/auth_middleware.php';

require_admin();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 1. Métricas de usuarios y RFID
$total_user_count = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_users = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = 0")->fetchColumn();
$total_admins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = 1")->fetchColumn();
$total_rfid = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE rfid IS NOT NULL AND rfid != ''")->fetchColumn();
$rfid_coverage = $total_user_count > 0 ? round(($total_rfid / $total_user_count) * 100) : 0;

// 2. Métricas de accesos RFID
$total_accesos = (int) $pdo->query("SELECT COUNT(*) FROM accesos")->fetchColumn();
$accesos_hoy = (int) $pdo->query("SELECT COUNT(*) FROM accesos WHERE DATE(hora_acceso) = CURDATE()")->fetchColumn();

// 3. Consulta única de todos los accesos agrupados por fecha
$stmtDaily = $pdo->query("
    SELECT DATE(hora_acceso) AS dia, COUNT(*) AS total
    FROM accesos
    WHERE hora_acceso IS NOT NULL
    GROUP BY DATE(hora_acceso)
    ORDER BY dia ASC
");
$rawDaily = $stmtDaily->fetchAll(PDO::FETCH_KEY_PAIR);

function buildRangeSeries(array $rawDaily, int $days): array {
    $labels = [];
    $counts = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $dateKey = date('Y-m-d', strtotime("-$i days"));
        $labels[] = $days > 30 ? date('d/m/y', strtotime($dateKey)) : date('d/m', strtotime($dateKey));
        $counts[] = isset($rawDaily[$dateKey]) ? (int) $rawDaily[$dateKey] : 0;
    }
    return [
        'labels' => $labels,
        'counts' => $counts,
        'total'  => array_sum($counts)
    ];
}

// Serie histórica completa (desde el primer registro hasta hoy)
$allLabels = [];
$allCounts = [];
if (!empty($rawDaily)) {
    $firstDate = array_key_first($rawDaily);
    $startTs = strtotime($firstDate);
    $endTs = strtotime(date('Y-m-d'));
    for ($ts = $startTs; $ts <= $endTs; $ts += 86400) {
        $dateKey = date('Y-m-d', $ts);
        $allLabels[] = date('d/m/y', $ts);
        $allCounts[] = isset($rawDaily[$dateKey]) ? (int) $rawDaily[$dateKey] : 0;
    }
} else {
    $allLabels[] = date('d/m/y');
    $allCounts[] = 0;
}

$trafficSeries = [
    '7'   => buildRangeSeries($rawDaily, 7),
    '15'  => buildRangeSeries($rawDaily, 15),
    '30'  => buildRangeSeries($rawDaily, 30),
    '90'  => buildRangeSeries($rawDaily, 90),
    '180' => buildRangeSeries($rawDaily, 180),
    'all' => [
        'labels' => $allLabels,
        'counts' => $allCounts,
        'total'  => array_sum($allCounts)
    ]
];

// 4. Distribución de usuarios por rol
$stmtRoles = $pdo->query("
    SELECT COALESCE(NULLIF(TRIM(rol), ''), 'Sin rol') AS rol_nombre, COUNT(*) AS total
    FROM users
    GROUP BY rol_nombre
    ORDER BY total DESC
");
$rolesData = $stmtRoles->fetchAll(PDO::FETCH_ASSOC);
$roleLabels = array_column($rolesData, 'rol_nombre');
$roleCounts = array_map('intval', array_column($rolesData, 'total'));

if (empty($roleLabels)) {
    $roleLabels = ['Sin registros'];
    $roleCounts = [0];
}

// 5. Últimos 5 accesos registrados
$recentAccesos = $pdo->query("
    SELECT id, nombres, apellidos, identificacion, rol, hora_acceso
    FROM accesos
    ORDER BY hora_acceso DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// 6. Últimas 5 acciones administrativas
$recentActividad = [];
try {
    $recentActividad = $pdo->query("
        SELECT a.accion, a.fecha, u.nombres, u.apellidos
        FROM actividad_usuario a
        LEFT JOIN users u ON a.user_id = u.id
        ORDER BY a.fecha DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentActividad = [];
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <title>Dashboard - TagNova</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarDash"
          aria-controls="navbarDash" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarDash">
          <ul class="navbar-nav ms-auto align-items-xl-center gap-xl-1">
            <li class="nav-item"><a href="admin.php" class="nav-link">Usuarios</a></li>
            <li class="nav-item"><a href="registro.php" class="nav-link">Registro RFID</a></li>
            <li class="nav-item"><a href="dashboard.php" class="nav-link active">Dashboard</a></li>
            <li class="nav-item"><a href="visualizar_accesos.php" class="nav-link">Accesos</a></li>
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
    <!-- Encabezado principal -->
    <div class="admin-panel mb-4">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-3 mb-4 admin-panel-header">
        <div>
          <h1 class="admin-page-title mb-1">Dashboard Operativo</h1>
          <p class="text-muted small mb-0">Métricas de control de acceso RFID, cobertura de tags y actividad reciente del sistema.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <a href="registro.php" class="btn-outline-tagnova">
            <i class="bi bi-broadcast"></i> Asignar RFID
          </a>
          <a href="visualizar_accesos.php" class="boton py-2 px-3">
            <i class="bi bi-clock-history"></i> Ver accesos
          </a>
        </div>
      </div>

      <!-- Fila 1: 4 KPIs -->
      <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="kpi-card h-100">
            <div class="kpi-icon-box">
              <i class="bi bi-people-fill"></i>
            </div>
            <div>
              <span class="kpi-label">Usuarios Totales</span>
              <p class="kpi-value mb-0"><?= $total_user_count ?></p>
              <small class="text-muted"><?= $total_users ?> estándar · <?= $total_admins ?> admin</small>
            </div>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
          <div class="kpi-card kpi-gold h-100">
            <div class="kpi-icon-box">
              <i class="bi bi-credit-card-2-front-fill"></i>
            </div>
            <div>
              <span class="kpi-label">Cobertura RFID</span>
              <p class="kpi-value mb-0"><?= $rfid_coverage ?>%</p>
              <small class="text-muted"><?= $total_rfid ?> de <?= $total_user_count ?> con tag activo</small>
            </div>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
          <div class="kpi-card h-100">
            <div class="kpi-icon-box">
              <i class="bi bi-door-open-fill"></i>
            </div>
            <div>
              <span class="kpi-label">Accesos Hoy</span>
              <p class="kpi-value mb-0"><?= $accesos_hoy ?></p>
              <small class="text-muted"><?= date('d/m/Y') ?></small>
            </div>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
          <div class="kpi-card h-100">
            <div class="kpi-icon-box">
              <i class="bi bi-bar-chart-line-fill"></i>
            </div>
            <div>
              <span class="kpi-label">Total Accesos</span>
              <p class="kpi-value mb-0"><?= $total_accesos ?></p>
              <small class="text-muted">Histórico acumulado</small>
            </div>
          </div>
        </div>
      </div>

      <!-- Fila 2: Dos Gráficas -->
      <div class="row g-4">
        <!-- Gráfica 1: Accesos configurables (7, 15, 30, 90, 180, Todos) -->
        <div class="col-12 col-lg-7">
          <div class="chart-card h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
              <div>
                <h2 class="h5 fw-bold text-primary mb-0" id="accessChartTitle">Accesos RFID (Últimos 7 días)</h2>
                <small class="text-muted" id="accessChartSubtitle">
                  <?= $trafficSeries['7']['total'] ?> lecturas registradas en este periodo
                </small>
              </div>
              <div class="d-flex align-items-center gap-2">
                <select id="accessRangeSelect" class="form-select form-select-sm w-auto" onchange="updateAccessChart()">
                  <option value="7" selected>7 días</option>
                  <option value="15">15 días</option>
                  <option value="30">30 días</option>
                  <option value="90">90 días</option>
                  <option value="180">180 días</option>
                  <option value="all">Todos los días</option>
                </select>
                <select id="accessChartType" class="form-select form-select-sm w-auto" onchange="updateAccessChart()">
                  <option value="bar">Barras</option>
                  <option value="line">Línea</option>
                </select>
              </div>
            </div>

            <div class="chart-container position-relative my-auto" style="min-height: 260px;">
              <canvas id="accessChart"></canvas>
            </div>
          </div>
        </div>

        <!-- Gráfica 2: Distribución por Rol -->
        <div class="col-12 col-lg-5">
          <div class="chart-card h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
              <div>
                <h2 class="h5 fw-bold text-primary mb-0">Usuarios por Rol</h2>
                <small class="text-muted">Composición de perfiles</small>
              </div>
              <select id="roleChartType" class="form-select form-select-sm w-auto" onchange="updateRoleChartType()">
                <option value="doughnut">Dona</option>
                <option value="pie">Circular</option>
                <option value="bar">Barras</option>
              </select>
            </div>

            <div class="chart-container position-relative my-auto" style="min-height: 260px;">
              <canvas id="rolesChart"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Fila 3: Feed en tiempo real (Últimos Accesos + Actividad Admin) -->
    <div class="row g-4">
      <!-- Últimos 5 Accesos -->
      <div class="col-12 col-lg-6">
        <div class="admin-panel h-100">
          <div class="d-flex justify-content-between align-items-center pb-3 mb-3 admin-panel-header">
            <h2 class="h5 fw-bold text-primary mb-0">
              <i class="bi bi-person-check-fill me-1"></i> Últimos Accesos RFID
            </h2>
            <a href="visualizar_accesos.php" class="small fw-bold text-primary text-decoration-none">
              Ver todos <i class="bi bi-arrow-right"></i>
            </a>
          </div>

          <?php if (!empty($recentAccesos)): ?>
            <div class="dash-feed-list">
              <?php foreach ($recentAccesos as $acc): ?>
                <div class="dash-feed-item">
                  <div>
                    <div class="fw-bold text-dark">
                      <?= htmlspecialchars($acc['nombres'] . ' ' . $acc['apellidos']) ?>
                    </div>
                    <small class="text-muted">
                      ID: <?= htmlspecialchars($acc['identificacion']) ?> · <?= htmlspecialchars($acc['rol'] ?: 'Sin rol') ?>
                    </small>
                  </div>
                  <div class="text-end">
                    <span class="dash-time-badge">
                      <?= date('d/m H:i', strtotime($acc['hora_acceso'])) ?>
                    </span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="text-muted small text-center py-4 mb-0">Aún no se han registrado lecturas RFID en el sistema.</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Últimas 5 Acciones Administrativas -->
      <div class="col-12 col-lg-6">
        <div class="admin-panel h-100">
          <div class="d-flex justify-content-between align-items-center pb-3 mb-3 admin-panel-header">
            <h2 class="h5 fw-bold text-primary mb-0">
              <i class="bi bi-activity me-1"></i> Bitácora Reciente
            </h2>
            <a href="actividad.php" class="small fw-bold text-primary text-decoration-none">
              Historial completo <i class="bi bi-arrow-right"></i>
            </a>
          </div>

          <?php if (!empty($recentActividad)): ?>
            <div class="dash-feed-list">
              <?php foreach ($recentActividad as $act): ?>
                <div class="dash-feed-item">
                  <div class="pe-2">
                    <div class="fw-semibold text-dark small">
                      <?= htmlspecialchars($act['accion']) ?>
                    </div>
                    <small class="text-muted">
                      Por: <?= !empty($act['nombres']) ? htmlspecialchars($act['nombres'] . ' ' . $act['apellidos']) : 'Administrador' ?>
                    </small>
                  </div>
                  <div class="text-end flex-shrink-0">
                    <span class="dash-time-badge">
                      <?= date('d/m H:i', strtotime($act['fecha'])) ?>
                    </span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="text-muted small text-center py-4 mb-0">No hay acciones administrativas registradas aún.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>

  <footer class="text-center py-3">
    <small class="text-muted">&copy; 2024 TagNova · Panel Administrativo</small>
  </footer>

  <!-- Chart JS -->
  <script>
    const fontFamily = "'Exo 2', sans-serif";
    const trafficSeries = <?= json_encode($trafficSeries) ?>;
    const rangeTitles = {
      '7':   'Accesos RFID (Últimos 7 días)',
      '15':  'Accesos RFID (Últimos 15 días)',
      '30':  'Accesos RFID (Últimos 30 días)',
      '90':  'Accesos RFID (Últimos 90 días)',
      '180': 'Accesos RFID (Últimos 180 días)',
      'all': 'Accesos RFID (Histórico completo)'
    };

    // 1. Gráfica de Accesos
    const accessCtx = document.getElementById('accessChart').getContext('2d');
    const accessChart = new Chart(accessCtx, {
      type: 'bar',
      data: {
        labels: trafficSeries['7'].labels,
        datasets: [{
          label: 'Accesos registrados',
          data: trafficSeries['7'].counts,
          backgroundColor: 'rgba(7, 104, 159, 0.85)',
          borderColor: '#07689F',
          borderWidth: 2,
          borderRadius: 5,
          tension: 0.35,
          fill: true
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: (ctx) => ` ${ctx.parsed.y} accesos`
            }
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { precision: 0, font: { family: fontFamily } },
            grid: { color: 'rgba(7, 104, 159, 0.08)' }
          },
          x: {
            ticks: {
              maxTicksLimit: 12,
              font: { family: fontFamily, weight: '600' }
            },
            grid: { display: false }
          }
        }
      }
    });

    function updateAccessChart() {
      const range = document.getElementById('accessRangeSelect').value;
      const type = document.getElementById('accessChartType').value;
      const selected = trafficSeries[range];

      document.getElementById('accessChartTitle').textContent = rangeTitles[range];
      document.getElementById('accessChartSubtitle').textContent = `${selected.total} lecturas registradas en este periodo`;

      accessChart.config.type = type;
      accessChart.data.labels = selected.labels;
      accessChart.data.datasets[0].data = selected.counts;
      accessChart.data.datasets[0].backgroundColor = type === 'line'
        ? 'rgba(7, 104, 159, 0.14)'
        : 'rgba(7, 104, 159, 0.85)';
      accessChart.data.datasets[0].pointRadius = selected.labels.length > 45 ? 1.5 : 3;
      accessChart.update();
    }

    // 2. Gráfica de Usuarios por Rol
    const rolesCtx = document.getElementById('rolesChart').getContext('2d');
    const palette = ['#07689F', '#ffd700', '#2b8cbe', '#38bdf8', '#0284c7', '#f59e0b'];

    const rolesChart = new Chart(rolesCtx, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode($roleLabels) ?>,
        datasets: [{
          data: <?= json_encode($roleCounts) ?>,
          backgroundColor: palette,
          borderColor: '#ffffff',
          borderWidth: 3
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              font: { family: fontFamily, weight: '600' },
              padding: 14
            }
          }
        },
        scales: {
          y: { display: false, beginAtZero: true, ticks: { precision: 0 } },
          x: { display: false }
        }
      }
    });

    function updateRoleChartType() {
      const type = document.getElementById('roleChartType').value;
      rolesChart.config.type = type;
      const isBar = type === 'bar';
      rolesChart.options.scales.y.display = isBar;
      rolesChart.options.scales.x.display = isBar;
      rolesChart.options.plugins.legend.display = !isBar;
      rolesChart.update();
    }
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>