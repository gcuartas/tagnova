<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/config.php';
require_once '../includes/auth_middleware.php';
require_once '../includes/config.php';
require_once '../includes/auth_middleware.php';

date_default_timezone_set('America/Bogota');

// Redirigir si no ha iniciado sesión o si es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin']) {
    header("Location: auth.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];
$success_message = null;
$error_message = null;

// Procesar actualización de perfil y contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();

    $fields = [];
    foreach (['nombres', 'apellidos', 'email', 'rol', 'identificacion'] as $field) {
        $value = $_POST[$field] ?? null;
        if (!is_string($value)) {
            $error_message = 'Datos del formulario no válidos.';
            break;
        }
        $fields[$field] = trim($value);
    }

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!is_string($currentPassword) || !is_string($newPassword) || !is_string($confirmPassword)) {
        $error_message = 'Datos de contraseña no válidos.';
    }

    if (!isset($error_message)) {
        foreach ($fields as $value) {
            if ($value === '') {
                $error_message = 'Todos los campos del perfil son obligatorios.';
                break;
            }
        }
    }

    if (!isset($error_message) && !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Formato de correo electrónico inválido.';
    }

    $changingPassword = $currentPassword !== '' || $newPassword !== '' || $confirmPassword !== '';

    if (!isset($error_message) && $changingPassword) {
        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $error_message = 'Para cambiar la contraseña, completa los tres campos.';
        } elseif (strlen($newPassword) < 6) {
            $error_message = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } elseif ($newPassword !== $confirmPassword) {
            $error_message = 'Las contraseñas nuevas no coinciden.';
        } else {
            $passwordStmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
            $passwordStmt->execute([$user_id]);
            $account = $passwordStmt->fetch();

            if (!$account || !password_verify($currentPassword, $account['password'])) {
                $error_message = 'La contraseña actual no es válida.';
            }
        }
    }

    if (!isset($error_message)) {
        if ($changingPassword) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare(
                'UPDATE users SET nombres = ?, apellidos = ?, email = ?, password = ?, rol = ?, identificacion = ? WHERE id = ?'
            );
            $updateStmt->execute([
                $fields['nombres'],
                $fields['apellidos'],
                $fields['email'],
                $hashedPassword,
                $fields['rol'],
                $fields['identificacion'],
                $user_id
            ]);
        } else {
            $updateStmt = $pdo->prepare(
                'UPDATE users SET nombres = ?, apellidos = ?, email = ?, rol = ?, identificacion = ? WHERE id = ?'
            );
            $updateStmt->execute([
                $fields['nombres'],
                $fields['apellidos'],
                $fields['email'],
                $fields['rol'],
                $fields['identificacion'],
                $user_id
            ]);
        }

        $success_message = 'Información actualizada con éxito.';
    }
}

// Consultar datos actualizados del usuario
$query = "SELECT nombres, apellidos, rol, identificacion, email, rfid, created_at FROM users WHERE id = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Consultar historial de accesos del usuario
$accesoQuery = 'SELECT nombres, apellidos, identificacion, rol, hora_acceso FROM accesos WHERE user_id = ? ORDER BY hora_acceso DESC';
$stmtAccesos = $pdo->prepare($accesoQuery);
$stmtAccesos->execute([$user_id]);
$accesos = $stmtAccesos->fetchAll(PDO::FETCH_ASSOC);

$totalAccesos = count($accesos);

function formatUserLocalTime(string $dbDateTime): array {
    $dt = new DateTime($dbDateTime, new DateTimeZone('UTC'));
    $dt->setTimezone(new DateTimeZone('America/Bogota'));
    return [
        'fecha' => $dt->format('d/m/Y'),
        'hora'  => $dt->format('h:i:s A')
    ];
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Mi Panel - TagNova</title>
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

  <!-- Navbar Usuario -->
  <header>
    <nav class="navbar navbar-expand-lg admin-navbar">
      <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="user.php">
          <img src="../assets/images/logo.svg" alt="Logo TagNova" class="headerlogo me-2" />
          <span class="admin-badge-nav">Usuario</span>
        </a>

        <div class="ms-auto d-flex align-items-center gap-3">
          <span class="text-white small d-none d-sm-inline fw-semibold">
            <i class="bi bi-person-circle me-1"></i>
            <?= htmlspecialchars($user['nombres'] . ' ' . $user['apellidos']) ?>
          </span>
          <form method="post" action="logout.php" class="m-0">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn-logout">
              <i class="bi bi-box-arrow-right me-1"></i> Salir
            </button>
          </form>
        </div>
      </div>
    </nav>
  </header>

  <main class="container py-4 py-md-5 flex-grow-1">

    <!-- Alertas de actualización -->
    <?php if ($success_message): ?>
      <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?= htmlspecialchars($success_message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
      <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?= htmlspecialchars($error_message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <div class="admin-panel">
      <!-- Encabezado y navegación por pestañas -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-3 mb-4 admin-panel-header">
        <div>
          <h1 class="admin-page-title mb-1">Hola, <?= htmlspecialchars($user['nombres']) ?></h1>
          <p class="text-muted small mb-0">Gestiona tu información personal, credencial RFID y revisa tu historial de ingresos.</p>
        </div>

        <div class="user-tabs-switcher" role="tablist">
          <button class="user-tab-btn active" id="datos-tab" data-bs-toggle="tab" data-bs-target="#datos" type="button" role="tab">
            <i class="bi bi-person-vcard me-1"></i> Mi Perfil
          </button>
          <button class="user-tab-btn" id="accesos-tab" data-bs-toggle="tab" data-bs-target="#accesos" type="button" role="tab">
            <i class="bi bi-clock-history me-1"></i> Mis Accesos (<?= $totalAccesos ?>)
          </button>
        </div>
      </div>

      <div class="tab-content" id="profileTabsContent">

        <!-- PESTAÑA 1: PERFIL -->
        <div class="tab-pane fade show active" id="datos" role="tabpanel">
          <div class="row g-4">
            <!-- Columna Izquierda: Tarjeta de Resumen / Credencial RFID -->
            <div class="col-lg-5">
              <div class="user-credential-card h-100">
                <div class="d-flex justify-content-between align-items-start mb-3">
                  <div>
                    <span class="channel-kicker">Credencial TagNova</span>
                    <h2 class="h4 fw-bold text-primary mb-0 mt-1">
                      <?= htmlspecialchars($user['nombres'] . ' ' . $user['apellidos']) ?>
                    </h2>
                  </div>
                  <span class="role-pill role-admin">
                    <?= htmlspecialchars($user['rol'] ?: 'Usuario') ?>
                  </span>
                </div>

                <div class="rfid-credential-banner my-3">
                  <div class="small text-muted fw-semibold mb-1">
                    <i class="bi bi-broadcast me-1"></i> Tag RFID Asignado
                  </div>
                  <?php if (!empty($user['rfid'])): ?>
                    <code class="rfid-chip fs-6"><?= htmlspecialchars($user['rfid']) ?></code>
                  <?php else: ?>
                    <span class="badge-unassigned">Pendiente de asignación por administrador</span>
                  <?php endif; ?>
                </div>

                <ul class="user-meta-list list-unstyled mb-0 mt-4">
                  <li>
                    <span class="text-muted"><i class="bi bi-person-badge me-2 text-primary"></i>Identificación</span>
                    <strong class="text-dark"><?= htmlspecialchars($user['identificacion']) ?></strong>
                  </li>
                  <li>
                    <span class="text-muted"><i class="bi bi-envelope me-2 text-primary"></i>Correo</span>
                    <strong class="text-dark text-break"><?= htmlspecialchars($user['email']) ?></strong>
                  </li>
                  <li>
                    <span class="text-muted"><i class="bi bi-calendar-check me-2 text-primary"></i>Miembro desde</span>
                    <strong class="text-dark"><?= !empty($user['created_at']) ? date('d/m/Y', strtotime($user['created_at'])) : 'N/A' ?></strong>
                  </li>
                  <li>
                    <span class="text-muted"><i class="bi bi-door-open me-2 text-primary"></i>Accesos registrados</span>
                    <strong class="text-dark"><?= $totalAccesos ?></strong>
                  </li>
                </ul>
              </div>
            </div>

            <!-- Columna Derecha: Formulario de Actualización -->
            <div class="col-lg-7">
              <div class="p-3 p-md-4 rounded-3 border bg-white h-100">
                <h2 class="h5 fw-bold text-primary mb-3">Editar Datos Personales</h2>

                <form method="POST" class="admin-form">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                  <div class="row g-3">
                    <div class="col-sm-6">
                      <label for="nombres" class="form-label">Nombres</label>
                      <input type="text" id="nombres" name="nombres" class="form-control" value="<?= htmlspecialchars($user['nombres']) ?>" required>
                    </div>

                    <div class="col-sm-6">
                      <label for="apellidos" class="form-label">Apellidos</label>
                      <input type="text" id="apellidos" name="apellidos" class="form-control" value="<?= htmlspecialchars($user['apellidos']) ?>" required>
                    </div>

                    <div class="col-sm-6">
                      <label for="identificacion" class="form-label">Identificación</label>
                      <input type="text" id="identificacion" name="identificacion" class="form-control" value="<?= htmlspecialchars($user['identificacion']) ?>" required>
                    </div>

                    <div class="col-sm-6">
                      <label for="rol" class="form-label">Rol</label>
                      <input type="text" id="rol" name="rol" class="form-control" value="<?= htmlspecialchars($user['rol']) ?>" required>
                    </div>

                    <div class="col-12">
                      <label for="email" class="form-label">Correo electrónico</label>
                      <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                  </div>

                  <hr class="my-4 opacity-25">

                  <h3 class="h6 fw-bold text-primary mb-1">Cambiar Contraseña <span class="text-muted fw-normal">(opcional)</span></h3>
                  <p class="text-muted small mb-3">Deja estos campos en blanco si no deseas modificar tu contraseña actual.</p>

                  <div class="row g-3">
                    <div class="col-md-4">
                      <label for="current_password" class="form-label">Contraseña actual</label>
                      <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password" placeholder="••••••••">
                    </div>

                    <div class="col-md-4">
                      <label for="new_password" class="form-label">Nueva contraseña</label>
                      <input type="password" id="new_password" name="new_password" class="form-control" autocomplete="new-password" placeholder="Mínimo 6 caracteres">
                    </div>

                    <div class="col-md-4">
                      <label for="confirm_password" class="form-label">Confirmar</label>
                      <input type="password" id="confirm_password" name="confirm_password" class="form-control" autocomplete="new-password" placeholder="Repite contraseña">
                    </div>
                  </div>

                  <div class="mt-4 text-end">
                    <button type="submit" class="boton">
                      <i class="bi bi-check2-circle me-1"></i> Guardar Cambios
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>

        <!-- PESTAÑA 2: HISTORIAL DE ACCESOS -->
        <div class="tab-pane fade" id="accesos" role="tabpanel">
          <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
            <p class="text-muted small mb-0">
              Historial personal de lecturas RFID · Hora local Colombia (COT)
            </p>
            <div class="admin-search-box">
              <i class="bi bi-search"></i>
              <input type="text" id="filterInput" class="form-control" placeholder="Filtrar por fecha, rol o ID...">
            </div>
          </div>

          <div class="table-responsive">
            <table class="table custom-table align-middle mb-0">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Usuario</th>
                  <th>Identificación</th>
                  <th>Rol</th>
                  <th class="text-end">Fecha y Hora</th>
                </tr>
              </thead>
              <tbody id="accessTableBody">
                <?php if ($totalAccesos > 0): ?>
                  <?php foreach ($accesos as $idx => $acceso): ?>
                    <?php $localTime = formatUserLocalTime($acceso['hora_acceso']); ?>
                    <tr>
                      <td class="text-muted small fw-semibold"><?= $idx + 1 ?></td>
                      <td class="fw-bold text-dark">
                        <?= htmlspecialchars($acceso['nombres'] . ' ' . $acceso['apellidos']) ?>
                      </td>
                      <td class="fw-semibold text-secondary">
                        <?= htmlspecialchars($acceso['identificacion']) ?>
                      </td>
                      <td>
                        <span class="role-pill role-user"><?= htmlspecialchars($acceso['rol'] ?: 'Usuario') ?></span>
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
                      <i class="bi bi-credit-card fs-2 d-block mb-2 opacity-50"></i>
                      Aún no tienes registros de acceso con tu tag RFID.
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>
  </main>

  <footer class="text-center py-3">
    <small class="text">&copy; 2024 TagNova · Portal de Usuario</small>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const filterInput = document.getElementById("filterInput");
    if (filterInput) {
      filterInput.addEventListener("input", function () {
        const filter = this.value.toLowerCase().trim();
        const rows = document.querySelectorAll("#accessTableBody tr");
        rows.forEach(row => {
          row.style.display = row.textContent.toLowerCase().includes(filter) ? "" : "none";
        });
      });
    }
  </script>
</body>

</html>