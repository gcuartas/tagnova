<?php
session_start();
// visualizar_accesos.php

// Conexión a la base de datos
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../auth/auth.php");
    exit();
}

// Obtener parámetros GET para búsqueda, ordenamiento y filtro por fecha
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$order = isset($_GET['order']) ? $conn->real_escape_string($_GET['order']) : 'hora_acceso';
$dir = isset($_GET['dir']) ? strtoupper($conn->real_escape_string($_GET['dir'])) : 'DESC';

$start_date = isset($_GET['start_date']) ? $conn->real_escape_string($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? $conn->real_escape_string($_GET['end_date']) : '';

// Sólo se permiten ciertos campos para el ordenamiento
$allowedColumns = array('user_id', 'nombres', 'apellidos', 'identificacion', 'rol', 'hora_acceso');
if (!in_array($order, $allowedColumns)) {
  $order = 'hora_acceso';
}
if ($dir != 'ASC' && $dir != 'DESC') {
  $dir = 'DESC';
}

// Construir la consulta SQL utilizando un arreglo de condiciones
$conditions = array();

if ($search != '') {
  $conditions[] = "(nombres LIKE '%$search%' OR apellidos LIKE '%$search%' OR identificacion LIKE '%$search%' OR rol LIKE '%$search%')";
}

if (!empty($start_date)) {
  // Se asume que se busca desde el inicio del día
  $conditions[] = "hora_acceso >= '$start_date 00:00:00'";
}

if (!empty($end_date)) {
  // Se asume que se busca hasta el final del día
  $conditions[] = "hora_acceso <= '$end_date 23:59:59'";
}

$sql = "SELECT * FROM accesos";
if (count($conditions) > 0) {
  $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY $order $dir";

$result = $conn->query($sql);


$rolData = [];
$fechaData = [];
$usuarioData = [];
$identificacionData = [];

if ($result && $result->num_rows > 0) {
  // Reiniciar el puntero por si ya fue usado antes
  $result->data_seek(0);

  while ($row = $result->fetch_assoc()) {
    // Conteo por rol
    $rol = $row['rol'];
    if (!isset($rolData[$rol])) {
      $rolData[$rol] = 0;
    }
    $rolData[$rol]++;

    // Conteo por fecha (yyyy-mm-dd extraído de hora_acceso)
    $fecha = substr($row['hora_acceso'], 0, 10);
    if (!isset($fechaData[$fecha])) {
      $fechaData[$fecha] = 0;
    }
    $fechaData[$fecha]++;

    $usuario = $row['nombres'];
    if (!isset($usuarioData[$usuario])) {
      $usuarioData[$usuario] = 0;
    }
    $usuarioData[$usuario]++;
    
  }

  // Volver a colocar el puntero al inicio para el renderizado de la tabla
  $result->data_seek(0);
}
?>



<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Visualización de Accesos</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@300;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>

<body class="accessbody">

  <!-- Navbar -->
<header class="mb-4">
  <nav class="navbar navbar-expand-lg navbar-dark bg-gradient px-3 mb-4" style="background: linear-gradient(to right, #1c699c, rgb(73, 181, 253));">
    <div class="container-fluid">
      <a class="navbar-brand d-flex align-items-center gap-2 headerlogo"> <img src="../assets/images/logo.svg" alt="Logo"/> Panel de Accesos</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navAccesos">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse justify-content-end" id="navAccesos">
        <ul class="navbar-nav">
          <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
          <li class="nav-item"><a href="admin.php" class="nav-link">Panel de Administrador</a></li>
          <li class="nav-item"><a href="registro.php" class="nav-link">Panel de Registro</a></li>
          <li class="nav-item"><a href="actividad.php" class="nav-link">Panel de Actividad</a></li>
        </ul>
      </div>
    </div>
  </nav>
  </header>


  <div class="containertable mb-5">

  <div class="tabs-container">
  <ul class="nav nav-tabs custom-tabs" id="tabAccesos" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link active" id="tabla-tab" data-bs-toggle="tab" data-bs-target="#tabla" type="button" role="tab" aria-controls="tabla" aria-selected="true">
        📋 Tabla de Accesos
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="graficas-tab" data-bs-toggle="tab" data-bs-target="#graficas" type="button" role="tab" aria-controls="graficas" aria-selected="false">
        📊 Gráficas
      </button>
    </li>
  </ul>
</div>

<!-- Tab Content -->
<div class="tab-content" id="tabAccesosContent">
  <!-- Tabla Tab -->
  <div class="tab-pane fade show active" id="tabla" role="tabpanel" aria-labelledby="tabla-tab">
    <div class="table-responsive">
       <!-- Filtros -->
       <form method="get" action="visualizar_accesos.php" class="search-filter-form d-flex justify-content-center row g-3 mb-4">
        <div class="col-md-4">
          <label for="search" class="form-label">Buscar:</label>
          <input type="text" id="search" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <div class="col-md-3">
          <label for="start_date" class="form-label">Fecha inicio:</label>
          <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>">
        </div>
        <div class="col-md-3">
          <label for="end_date" class="form-label">Fecha fin:</label>
          <input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>">
        </div>
        <div class="col-md-2 d-flex justify-content-center gap-2">
          <button type="submit" class="boton btn-primary h-100 w-100">Buscar</button>
          <a href="visualizar_accesos.php" class="boton btn-primary h-100 w-100">Limpiar</a>
        </div>
      </form>
      

      <!-- Tabla de Accesos -->
      <table class="custom-table-access text-center align-middle">
          <thead>
            <tr>
              <?php
              function sortLink($column, $label, $search, $start_date, $end_date, $order, $dir) {
                $newDir = ($order === $column && $dir === 'ASC') ? 'DESC' : 'ASC';
                $params = http_build_query([
                  'search' => $search,
                  'start_date' => $start_date,
                  'end_date' => $end_date,
                  'order' => $column,
                  'dir' => $newDir
                ]);
                return "<a href=\"?{$params}\" class=\"text-white text-decoration-none\">{$label}</a>";
              }
              ?>
              <th><?php echo sortLink('user_id', 'User ID', $search, $start_date, $end_date, $order, $dir); ?></th>
              <th><?php echo sortLink('nombres', 'Nombres', $search, $start_date, $end_date, $order, $dir); ?></th>
              <th><?php echo sortLink('apellidos', 'Apellidos', $search, $start_date, $end_date, $order, $dir); ?></th>
              <th><?php echo sortLink('identificacion', 'Identificación', $search, $start_date, $end_date, $order, $dir); ?></th>
              <th><?php echo sortLink('rol', 'Rol', $search, $start_date, $end_date, $order, $dir); ?></th>
              <th><?php echo sortLink('hora_acceso', 'Hora de Acceso', $search, $start_date, $end_date, $order, $dir); ?></th>
            </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
              <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                  <td><?php echo $row['user_id']; ?></td>
                  <td><?php echo $row['nombres']; ?></td>
                  <td><?php echo $row['apellidos']; ?></td>
                  <td><?php echo $row['identificacion']; ?></td>
                  <td><?php echo $row['rol']; ?></td>
                  <td><?php echo $row['hora_acceso']; ?></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="7">No se encontraron registros.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>

    </div>
  </div>

  <!-- Gráficas Tab -->
<div class="tab-pane fade" id="graficas" role="tabpanel" aria-labelledby="graficas-tab">

<div class="container mt-5">

<div id="chartsCarousel" class="carousel carousel-dark slide" data-bs-ride="carousel" data-bs-interval="8000" data-bs-pause="hover">

    <div class="carousel-inner">


      <div class="carousel-item active">

        <div class="chart-wrapper">
          <h5 class="text-center mb-3 boldtext">Accesos por Rol</h5>
          <canvas id="rolChart" class="access-chart"></canvas>
        </div>

      </div>

      <div class="carousel-item">

        <div class="chart-wrapper">
          <h5 class="text-center mb-3 boldtext">Accesos por Día</h5>
          <canvas id="accesosPorDiaChart" class="access-chart"></canvas>
        </div>

      </div>

      <div class="carousel-item">

        <div class="chart-wrapper">
          <h5 class="text-center mb-3 boldtext">Accesos por Usuario</h5>
          <canvas id="usuarioChart" class="access-chart"></canvas>
        </div>

      </div>

      <div class="carousel-item">

        <div class="chart-wrapper">
          <h5 class="text-center mb-3 boldtext">Accesos Acumulados</h5>
          <canvas id="lineaAccesosChart" class="access-chart"></canvas>
        </div>

      </div>

    </div>

    <button class="carousel-control-prev" type="button" data-bs-target="#chartsCarousel" data-bs-slide="prev">
      <span class="carousel-control-prev-icon" aria-hidden="true"></span>
      <span class="visually-hidden">Previous</span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#chartsCarousel" data-bs-slide="next">
      <span class="carousel-control-next-icon" aria-hidden="true"></span>
      <span class="visually-hidden">Next</span>
    </button>

  </div>

<script>
  const rolData = <?php echo json_encode($rolData); ?>;
  const fechaData = <?php echo json_encode($fechaData); ?>;
  const usuarioData = <?php echo json_encode($usuarioData); ?>;
  const identificacionData = <?php echo json_encode($identificacionData); ?>;

  document.addEventListener("DOMContentLoaded", function () {


    // Roles Chart (Bar)
    new Chart(document.getElementById('rolChart'), {
      type: 'bar',
      data: {
        labels: Object.keys(rolData),
        datasets: [{
          data: Object.values(rolData),
          backgroundColor: ['#2980b9', '#f39c12', '#27ae60', '#e74c3c', '#8e44ad'],
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } }
        
      }
    });

  // Accesos por Día (Bar)
    new Chart(document.getElementById('accesosPorDiaChart'), {
      type: 'bar',
      data: {
        labels: Object.keys(fechaData),
        datasets: [{
          label: 'Accesos por Día',
          data: Object.values(fechaData),
          backgroundColor: '#1c699c'
        }]
      },
      options: {
        responsive: true,
        scales: {
          x: { title: { display: true, text: 'Fecha' }},
          y: { title: { display: true, text: 'Cantidad' }}
        }
      }
    });


    // Accesos por Usuario (Horizontal Bar)
    new Chart(document.getElementById('usuarioChart'), {
      type: 'bar',
      data: {
        labels: Object.keys(usuarioData),
        datasets: [{
          label: 'Accesos por Usuario',
          data: Object.values(usuarioData),
          backgroundColor: '#f39c12'
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        scales: {
          x: { title: { display: true, text: 'Cantidad' }},
          y: { title: { display: true, text: 'Usuario' }}
        }
      }
    });

        // Accesos Acumulados (Line)
    new Chart(document.getElementById('lineaAccesosChart'), {
      type: 'line',
      data: {
        labels: Object.keys(fechaData),
        datasets: [{
          label: 'Número de Accesos',
          data: Object.values(fechaData).reduce((acc, val, i) => {
            acc.push((acc[i - 1] || 0) + val);
            return acc;
          }, []),
          borderColor: '#27ae60',
          fill: false
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { position: 'top' } }
      }
    });
  });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  
</body>
</html>
