<?php
require_once '../includes/config.php';
require_once '../includes/log_activity.php';
require_once '../includes/auth_middleware.php';

require_admin();

// Generate CSRF token if not already set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch users from the database
$query = "SELECT id, nombres, apellidos, rfid, identificacion, email, is_admin, rol FROM users ORDER BY is_admin DESC, nombres ASC";
$stmt = $pdo->query($query);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle update admin status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $submittedToken = $_POST['csrf_token'] ?? null;
    $sessionToken = $_SESSION['csrf_token'] ?? null;

    $user_id = $_POST['user_id'];
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;

    if (!is_string($submittedToken) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
        http_response_code(403);
        exit('Solicitud no válida.');
    }

    // Update user's admin status
    $update_query = "UPDATE users SET is_admin = ? WHERE id = ?";
    $update_stmt = $pdo->prepare($update_query);
    $update_stmt->execute([$is_admin, $user_id]);
    registrarActividad($pdo, $_SESSION['user_id'], "Modificó privilegios de un usuario (ID $user_id)");
    $_SESSION['flash_message'] = "Privilegios del usuario actualizados correctamente.";
    header("Location: admin.php");
    exit();
}

$totalUsers = count($users);
$totalAdmins = count(array_filter($users, fn($u) => !empty($u['is_admin'])));
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel de Administrador - TagNova</title>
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
            <li class="nav-item"><a href="admin.php" class="nav-link active">Usuarios</a></li>
            <li class="nav-item"><a href="registro.php" class="nav-link">Registro RFID</a></li>
            <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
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

  <!-- Main Admin Panel -->
  <main class="container py-4 py-md-5 flex-grow-1">

    <!-- Alertas de estado -->
    <?php if (isset($_SESSION['flash_message'])): ?>
      <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?= htmlspecialchars($_SESSION['flash_message']) ?>
        <?php unset($_SESSION['flash_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['message'])): ?>
      <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?= htmlspecialchars($_GET['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?= htmlspecialchars($_GET['error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <!-- Tarjeta Principal -->
    <div class="admin-panel">
      <!-- Encabezado y controles -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-4 mb-4 admin-panel-header">
        <div>
          <h1 class="admin-page-title mb-1">Gestión de Usuarios</h1>
          <p class="text-muted mb-0 small">
            Administra roles, permisos de administrador y tags RFID asociados ·
            <strong><?= $totalUsers ?></strong> registrados (<strong><?= $totalAdmins ?></strong> admin)
          </p>
        </div>

        <div class="d-flex flex-wrap gap-2 align-items-center">
          <div class="admin-search-box">
            <i class="bi bi-search"></i>
            <input type="text" id="userSearchInput" class="form-control" placeholder="Buscar nombre, ID, correo o tag...">
          </div>
          <a href="registro.php" class="boton py-2 px-3">
            <i class="bi bi-plus-lg me-1"></i> Nuevo registro
          </a>
        </div>
      </div>

      <!-- Tabla de usuarios -->
      <div class="table-responsive">
        <table class="table custom-table align-middle mb-0" id="usersTable">
          <thead>
            <tr>
              <th>Usuario</th>
              <th>Identificación</th>
              <th>Rol</th>
              <th>Tag RFID</th>
              <th class="text-center">Nivel</th>
              <th class="text-center">Permiso Admin</th>
              <th class="text-end">Acción</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($users)): ?>
              <?php foreach ($users as $user): ?>
                <tr>
                  <td>
                    <div class="fw-bold text-dark">
                      <?= htmlspecialchars($user['nombres'] . ' ' . $user['apellidos']) ?>
                    </div>
                    <small class="text-muted"><?= htmlspecialchars($user['email']) ?></small>
                  </td>
                  <td class="fw-semibold text-secondary">
                    <?= htmlspecialchars($user['identificacion']) ?>
                  </td>
                  <td>
                    <?= !empty($user['rol']) ? htmlspecialchars($user['rol']) : '<span class="text-muted small">Sin rol</span>' ?>
                  </td>
                  <td>
                    <?php if (!empty($user['rfid'])): ?>
                      <code class="rfid-chip"><?= htmlspecialchars($user['rfid']) ?></code>
                    <?php else: ?>
                      <span class="badge-unassigned">Sin asignar</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <?php if ($user['is_admin']): ?>
                      <span class="role-pill role-admin">Admin</span>
                    <?php else: ?>
                      <span class="role-pill role-user">Usuario</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <form method="POST" class="d-inline-flex justify-content-center m-0">
                      <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                      <div class="form-check form-switch m-0">
                        <input class="form-check-input admin-switch" type="checkbox" role="switch" name="is_admin"
                          <?= $user['is_admin'] ? 'checked' : '' ?> onchange="this.form.submit();"
                          title="Alternar privilegios de administrador">
                      </div>
                    </form>
                  </td>
                  <td class="text-end">
                    <form method="POST" action="delete_user.php" class="m-0" onsubmit="return confirm('¿Estás seguro de eliminar este usuario? Esta acción no se puede deshacer.');">
                      <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                      <button type="submit" class="btn-delete-row" title="Eliminar usuario">
                        <i class="bi bi-trash3"></i> Borrar
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="7" class="text-center py-4 text-muted">No hay usuarios registrados en el sistema.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <footer class="text-center py-3">
    <small class="text">&copy; 2024 TagNova · Panel Administrativo</small>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Filtro instantáneo de usuarios en la tabla
    const searchInput = document.getElementById('userSearchInput');
    const tableRows = document.querySelectorAll('#usersTable tbody tr');

    searchInput.addEventListener('input', function () {
      const term = this.value.toLowerCase().trim();
      tableRows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(term) ? '' : 'none';
      });
    });
  </script>
</body>

</html>