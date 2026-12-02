<?php
// visualizar_accesos.php

session_start();
require_once '../includes/config.php';
require_once '../includes/log_activity.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../auth/auth.php");
    exit();
}

// Obtener parámetros GET para búsqueda, ordenamiento y filtro por fecha
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$order = isset($_GET['order']) && in_array($_GET['order'], ['hora_acceso', 'nombres', 'apellidos', 'identificacion', 'rol']) ? $_GET['order'] : 'hora_acceso';
$dir = isset($_GET['dir']) && strtoupper($_GET['dir']) === 'ASC' ? 'ASC' : 'DESC';
$start_date = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';

// Sólo se permiten ciertos campos para el ordenamiento
$allowedOrders = ['hora_acceso', 'nombres', 'apellidos', 'identificacion', 'rol'];
if (!in_array($order, $allowedOrders)) {
    $order = 'hora_acceso';
}

// Construir consulta base
$sql = "SELECT id, user_id, nombres, apellidos, identificacion, rol, hora_acceso FROM accesos WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (nombres LIKE :search OR apellidos LIKE :search OR identificacion LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($start_date)) {
    $sql .= " AND hora_acceso >= :start_date";
    $params[':start_date'] = $start_date;
}

if (!empty($end_date)) {
    $sql .= " AND hora_acceso <= :end_date";
    $params[':end_date'] = $end_date . " 23:59:59";
}

$sql .= " ORDER BY $order $dir";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$accesos = $stmt->fetchAll();

// Contar total para paginación o info
$countSql = "SELECT COUNT(*) FROM accesos WHERE 1=1";
$countParams = [];

if (!empty($search)) {
    $countSql .= " AND (nombres LIKE :search OR apellidos LIKE :search OR identificacion LIKE :search)";
    $countParams[':search'] = "%$search%";
}

if (!empty($start_date)) {
    $countSql .= " AND hora_acceso >= :start_date";
    $countParams[':start_date'] = $start_date;
}

if (!empty($end_date)) {
    $countSql .= " AND hora_acceso <= :end_date";
    $countParams[':end_date'] = $end_date . " 23:59:59";
}

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($countParams);
$total = $countStmt->fetchColumn();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Panel de Accesos | TagNova</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../assets/css/styles.css" />
</head>
<body class="accesses-body">

<header class="mb-4">
  <nav class="navbar navbar-expand-lg navbar-dark bg-gradient px-3 mb-4" style="background: linear-gradient(to right, #1c699c, rgb(73, 181, 253));">
    <div class="container-fluid">
      <a class="navbar-brand d-flex align-items-center gap-2">
        <img src="../assets/images/logo.svg" alt="Logo" class="headerlogo" />
        Panel de Accesos
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPanel">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse justify-content-end" id="navbarPanel">
        <ul class="navbar-nav">
          <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
          <li class="nav-item"><a href="admin.php" class="nav-link">Panel de Administrador</a></li>
          <li class="nav-item"><a href="registro.php" class="nav-link">Registro de Usuarios</a></li>
          <li class="nav-item"><a href="actividad.php" class="nav-link">Panel de Actividad</a></li>
        </ul>
      </div>
    </div>
  </nav>
</header>

<div class="container mb-5 backgroundyes">
  <div class="row g-4">
    <div class="col-12">
      <div class="p-4 border rounded shadow-md bg-light">
        <h2 class="boldtext">Historial de Accesos RFID</h2>
        <p class="text-muted">Total de registros: <?php echo htmlspecialchars($total); ?></p>

        <!-- Formulario de filtros -->
        <form method="GET" action="visualizar_accesos.php" class="row g-3 mb-4">
          <div class="col-md-3">
            <label class="form-label">Buscar por nombre o identificación</label>
            <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Nombres, apellidos o ID">
          </div>
          <div class="col-md-2">
            <label class="form-label">Fecha inicio</label>
            <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Fecha fin</label>
            <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>">
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <a href="visualizar_accesos.php" class="btn btn-secondary w-100">Limpiar</a>
          </div>
          <div class="col-md-1 d-flex align-items-end">
            <input type="hidden" name="order" value="<?php echo htmlspecialchars($order); ?>">
            <input type="hidden" name="dir" value="<?php echo htmlspecialchars($dir); ?>">
          </div>
        </form>

        <!-- Tabla de accesos -->
        <div class="table-responsive">
          <table class="table table-hover table-striped align-middle">
            <thead class="table-dark">
              <tr>
                <th>ID</th>
                <th>Usuario ID</th>
                <th>Nombre</th>
                <th>Identificación</th>
                <th>Rol</th>
                <th>Fecha y hora de acceso</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($accesos) > 0): ?>
                <?php foreach ($accesos as $acceso): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($acceso['id']); ?></td>
                    <td><?php echo htmlspecialchars($acceso['user_id']); ?></td>
                    <td><?php echo htmlspecialchars($acceso['nombres'] . ' ' . $acceso['apellidos']); ?></td>
                    <td><?php echo htmlspecialchars($acceso['identificacion']); ?></td>
                    <td><?php echo htmlspecialchars($acceso['rol']); ?></td>
                    <td><?php echo htmlspecialchars($acceso['hora_acceso']); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="6" class="text-center text-muted">No se encontraron registros de acceso.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Exportar a Excel -->
        <a href="exportar_accesos.php<?php echo !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''; ?>" class="btn btn-success mt-3">
          📥 Exportar a Excel
        </a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
