<?php
session_start();
require_once '../includes/config.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../auth/auth.php");
    exit();
}

// Fetch stats from the database
$totaluser_count = $pdo->query("SELECT COUNT(*) AS total_user_count FROM users")->fetch(PDO::FETCH_ASSOC)['total_user_count'];
$total_users = $pdo->query("SELECT COUNT(*) AS total_users FROM users WHERE is_admin = 0")->fetch(PDO::FETCH_ASSOC)['total_users'];
$total_admins = $pdo->query("SELECT COUNT(*) AS total_admins FROM users WHERE is_admin = 1")->fetch(PDO::FETCH_ASSOC)['total_admins'];
$total_testimonials = $pdo->query("SELECT COUNT(*) AS total_testimonials FROM testimonials")->fetch(PDO::FETCH_ASSOC)['total_testimonials'];

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Dashboard - TagNova</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>

<body class="dashboardbody">

  <!-- Navbar -->
  <header class="mb-4">
    <nav class="navbar navbar-expand-lg navbar-dark px-3 bg-gradient" style="background: linear-gradient(to right, #1c699c, rgb(73, 181, 253));">
      <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center gap-2">
          <img src="../assets/images/logo.svg" alt="Logo" class="headerlogo" />
          Dashboard
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarDash">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="navbarDash">
          <ul class="navbar-nav mb-2 mb-lg-0">
            <li class="nav-item"><a href="registro.php" class="nav-link">Panel de Registro</a></li>
            <li class="nav-item"><a href="admin.php" class="nav-link">Panel de Administrador</a></li>
            <li class="nav-item"><a href="visualizar_accesos.php" class="nav-link">Panel de Accesos</a></li>
            <li class="nav-item"><a href="actividad.php" class="nav-link">Panel de Actividad</a></li>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <!-- Estadísticas -->
  <section class="container mb-5 backgroundyes">
  <h2 class="mb-4 fw-bold">📈 Estadísticas Generales</h2>
  <div class="row g-4 align-items-stretch">
    <!-- Stat Cards Column -->
    <div class="col-12 col-lg-6">
      <div class="row g-3">
        <!-- Card Template -->
        <div class="col-12 col-sm-6">
          <div class="stat-card p-3 text-center border rounded shadow-sm bg-light h-100 transition hover-shadow">
            <div class="stat-icon fs-2 text-info">👥</div>
            <h6 class="mt-2 fw-semibold text-secondary">Usuarios Totales</h6>
            <p id="total_user_count" class="fw-bold fs-4 text-dark counter"><?php echo $totaluser_count; ?></p>
          </div>
        </div>
        <div class="col-12 col-sm-6">
          <div class="stat-card p-3 text-center border rounded shadow-sm bg-light h-100 transition hover-shadow">
            <div class="stat-icon fs-2 text-warning">👤</div>
            <h6 class="mt-2 fw-semibold text-secondary">Usuarios</h6>
            <p id="total-users" class="fw-bold fs-4 text-dark counter"><?php echo $total_users; ?></p>
          </div>
        </div>
        <div class="col-12 col-sm-6">
          <div class="stat-card p-3 text-center border rounded shadow-sm bg-light h-100 transition hover-shadow">
            <div class="stat-icon fs-2 text-success">🔑</div>
            <h6 class="mt-2 fw-semibold text-secondary">Administradores</h6>
            <p id="total-admins" class="fw-bold fs-4 text-dark counter"><?php echo $total_admins; ?></p>
          </div>
        </div>
        <div class="col-12 col-sm-6">
          <div class="stat-card p-3 text-center border rounded shadow-sm bg-light h-100 transition hover-shadow">
            <div class="stat-icon fs-2 text-danger">💬</div>
            <h6 class="mt-2 fw-semibold text-secondary">Testimonios</h6>
            <p id="total-testimonials" class="fw-bold fs-4 text-dark counter"><?php echo $total_testimonials; ?></p>
          </div>
        </div>
      </div>
    </div>

    <!-- Chart Column -->
    <div class="col-12 col-lg-6">
      <div class="stats-chart-container p-4 border rounded-4 shadow-lg bg-white h-100 d-flex flex-column justify-content-between position-relative">
        <h4 class="mb-4 text-center fw-semibold text-primary">📊 Distribución de Usuarios</h4>
        
        <!-- Chart with optional background grid -->
        <div class="chart-container position-relative mb-4 rounded" style="min-height: 300px;">
          <canvas id="usersChart"></canvas>
        </div>


        <div class="d-flex justify-content-center align-items-center gap-2 flex-wrap mt-auto">
          <label for="chartType" class="form-label mb-0 fw-medium text-secondary">Tipo de gráfica:</label>
          <select id="chartType" class="form-select w-auto shadow-sm border-primary-subtle" onchange="updateChartType()">
            <option value="bar">Barras</option>
            <option value="doughnut">Doughnut</option>
            <option value="pie">Pie</option>
          </select>
        </div>
      </div>
    </div>
  </div>
</section>


  <!-- Chart JS -->
  <script>
    const ctx = document.getElementById('usersChart').getContext('2d');
    const usersChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: ['Admins', 'Users'],
        datasets: [{
          data: [<?= $total_admins ?>, <?= $total_users ?>],
          backgroundColor: ['#2980b9', '#ffd700'],
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            display: true,
            position: 'top',
            labels: {
              generateLabels: (chart) => chart.data.labels.map((label, i) => ({
                text: label,
                fillStyle: chart.data.datasets[0].backgroundColor[i],
                fontColor: '#333',
                hidden: false
              }))
            }
          },
          tooltip: {
            callbacks: {
              title: (context) => context[0].label,
              label: (context) => `${context.parsed.y || context.raw} usuarios`
            }
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            display: true,
            title: { display: true, text: 'Cantidad de Usuarios' },
            grid: { display: false }
          },
          x: {
            display: true,
            title: { display: true, text: 'Tipo de Usuario' },
            grid: { display: false }
          }
        },
        animation: {
          duration: 600,
          easing: 'easeOutQuart'
        },
        elements: {
          bar: {
            borderRadius: 4,
            borderSkipped: 'bottom'
          },
          arc: {
            borderWidth: 2,
            borderColor: '#fff'
          }
        }
      }
    });

    function updateChartType() {
      const newType = document.getElementById('chartType').value;
      usersChart.config.type = newType;
      usersChart.options.scales.y.display = newType === 'bar';
      usersChart.options.scales.x.display = newType === 'bar';
      if (['pie', 'doughnut'].includes(newType)) {
        usersChart.options.elements.arc.borderWidth = 3;
      }
      usersChart.update();
    }
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
