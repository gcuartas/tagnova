<?php
require_once '../includes/config.php';
require_once '../includes/log_activity.php';
require_once '../includes/auth_middleware.php';

require_admin();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$processed = false;

// Procesar envíos de formularios (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    if (isset($_POST['action'])) {

        // 1. Registrar Nuevo Usuario
        if ($_POST['action'] == 'registrar_usuario') {
            $nombres = trim($_POST['nombres']);
            $apellidos = trim($_POST['apellidos']);
            $identificacion = trim($_POST['identificacion']);
            $rol = trim($_POST['rol']);
            $email = trim($_POST['email']);
            $new_password = $_POST['password'];
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users (nombres, apellidos, identificacion, rol, email, password) 
                    VALUES (:nombres, :apellidos, :identificacion, :rol, :email, :password)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nombres' => $nombres,
                ':apellidos' => $apellidos,
                ':identificacion' => $identificacion,
                ':rol' => $rol,
                ':email' => $email,
                ':password' => $hashed_password
            ]);
            $newUserId = $pdo->lastInsertId();
            registrarActividad($pdo, $_SESSION['user_id'], "Registró un nuevo usuario (ID $newUserId)");

            // Activar modo "registro" para que la ESP32 asocie el RFID al nuevo usuario
            $modoData = array("modo" => "registro", "user_id" => $newUserId);
            file_put_contents(MODO_FILE_PATH, json_encode($modoData));
            $message = "Usuario registrado correctamente. ESP en modo registro para asignar el RFID al usuario ID $newUserId.";
            $processed = true;
        }

        // 2. Asignar RFID a usuario existente
        elseif ($_POST['action'] == 'asignar_rfid') {
            $user_id = intval($_POST['user_id']);
            if ($user_id > 0) {
                $modoData = array("modo" => "registro", "user_id" => $user_id);
                if (file_put_contents(MODO_FILE_PATH, json_encode($modoData))) {
                    $message = "Modo registro activado para el usuario ID $user_id. Acerque un tag al módulo RFID para asignarlo.";
                } else {
                    $message = "Error al activar modo registro.";
                }
            } else {
                $message = "Debe seleccionar un usuario.";
            }
            $processed = true;
        }

        // 3. Actualizar (editar) un usuario
        elseif ($_POST['action'] == 'Actualizar Usuario') {
            $user_id = intval($_POST['user_id']);
            $nombres = trim($_POST['nombres']);
            $apellidos = trim($_POST['apellidos']);
            $identificacion = trim($_POST['identificacion']);
            $rol = trim($_POST['rol']);
            $rfid = trim($_POST['rfid']);

            $sql = "UPDATE users SET 
                      nombres = :nombres, 
                      apellidos = :apellidos, 
                      identificacion = :identificacion, 
                      rol = :rol,
                      rfid = :rfid
                    WHERE id = :user_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nombres' => $nombres,
                ':apellidos' => $apellidos,
                ':identificacion' => $identificacion,
                ':rol' => $rol,
                ':rfid' => $rfid,
                ':user_id' => $user_id
            ]);
            $message = "Usuario ID $user_id actualizado correctamente.";
            registrarActividad($pdo, $_SESSION['user_id'], "Actualizó un usuario (ID $user_id)");
            $processed = true;
        }

        // 4. Eliminar un usuario
        elseif ($_POST['action'] == 'Eliminar Usuario') {
            $user_id = intval($_POST['user_id']);
            $sql = "DELETE FROM users WHERE id = :user_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':user_id' => $user_id]);
            $message = "Usuario ID $user_id eliminado correctamente.";
            registrarActividad($pdo, $_SESSION['user_id'], "Eliminó un usuario (ID $user_id)");
            $processed = true;
        }

        // 5. Sacar manualmente la ESP del modo registro
        elseif ($_POST['action'] == 'salir_registro') {
            $modoData = array("modo" => "validar");
            if (file_put_contents(MODO_FILE_PATH, json_encode($modoData))) {
                $message = "Modo registro desactivado. ESP en modo validación.";
            } else {
                $message = "Error al cambiar el modo del módulo.";
            }
            $processed = true;
        }
    }

    if ($processed) {
        header("Location: registro.php?msg=" . urlencode($message));
        exit();
    }
}

if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
}

$usuarioEdit = null;
if (isset($_GET['editar'])) {
    $editId = intval($_GET['editar']);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $usuarioEdit = $stmt->fetch();
}

$stmt = $pdo->query("SELECT id, nombres, apellidos, identificacion, rfid FROM users ORDER BY id DESC");
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Registro y Asignación RFID - TagNova</title>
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
            <li class="nav-item"><a href="registro.php" class="nav-link active">Registro RFID</a></li>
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

  <main class="container py-4 py-md-5 flex-grow-1">

    <!-- Mensaje de confirmación -->
    <?php if (!empty($message)): ?>
      <div class="alert alert-info alert-dismissible fade show shadow-sm mb-4" role="alert">
        <i class="bi bi-info-circle-fill me-2"></i>
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <!-- Fila superior: Registro + Control ESP32/RFID -->
    <div class="row g-4 mb-4">
      <!-- Registrar Nuevo Usuario -->
      <div class="col-lg-6">
        <div class="admin-panel h-100">
          <div class="pb-3 mb-4 admin-panel-header">
            <h1 class="admin-page-title fs-4 mb-1">Registrar Nuevo Usuario</h1>
            <p class="text-muted small mb-0">Crea el perfil y activa automáticamente el modo de lectura RFID en la ESP32.</p>
          </div>

          <form method="post" action="registro.php" class="admin-form">
            <input type="hidden" name="action" value="registrar_usuario">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="row g-3">
              <div class="col-sm-6">
                <label class="form-label">Nombres</label>
                <input type="text" name="nombres" class="form-control" placeholder="Ej. Camila" required>
              </div>
              <div class="col-sm-6">
                <label class="form-label">Apellidos</label>
                <input type="text" name="apellidos" class="form-control" placeholder="Ej. Silva" required>
              </div>
              <div class="col-sm-6">
                <label class="form-label">Identificación</label>
                <input type="text" name="identificacion" class="form-control" placeholder="Documento" required>
              </div>
              <div class="col-sm-6">
                <label class="form-label">Rol</label>
                <input type="text" name="rol" class="form-control" placeholder="Ej. Estudiante / Docente" required>
              </div>
              <div class="col-sm-6">
                <label class="form-label">Correo electrónico</label>
                <input type="email" name="email" class="form-control" placeholder="correo@ejemplo.com" required>
              </div>
              <div class="col-sm-6">
                <label class="form-label">Contraseña</label>
                <input type="password" name="password" class="form-control" placeholder="Contraseña inicial" required>
              </div>
            </div>

            <button type="submit" class="boton w-100 mt-4">
              <i class="bi bi-person-plus-fill me-1"></i> Registrar y Activar Modo RFID
            </button>
          </form>
        </div>
      </div>

      <!-- Columna derecha: Estado ESP32 + Asignar RFID -->
      <div class="col-lg-6 d-flex flex-column gap-4">
        <!-- Estado en vivo del módulo -->
        <div class="admin-panel esp-status-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold text-primary mb-0">
              <i class="bi bi-cpu me-1"></i> Estado del Módulo ESP32
            </h2>
            <span class="esp-live-dot" id="espDot" title="Actualización automática cada 5s">Estado en vivo</span>
          </div>

          <div class="esp-status-box mb-3" id="estadoModulo">
            Consultando estado del lector RFID...
          </div>

          <form method="post" action="registro.php" class="m-0">
            <input type="hidden" name="action" value="salir_registro">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn-outline-tagnova w-100">
              <i class="bi bi-shield-check me-1"></i> Pasar ESP a Modo Validación
            </button>
          </form>
        </div>

        <!-- Asignar / Modificar RFID -->
        <div class="admin-panel flex-grow-1">
          <div class="pb-3 mb-3 admin-panel-header">
            <h2 class="h5 fw-bold text-primary mb-1">Asignar o Reasignar Tag RFID</h2>
            <p class="text-muted small mb-0">Selecciona un usuario existente y acerca su tarjeta al lector.</p>
          </div>

          <form method="post" action="registro.php" class="admin-form">
            <input type="hidden" name="action" value="asignar_rfid">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="mb-3">
              <label class="form-label">Usuario registrado</label>
              <select name="user_id" class="form-select" required>
                <option value="">Seleccionar usuario...</option>
                <?php foreach ($users as $usuario): ?>
                  <option value="<?= $usuario['id'] ?>">
                    <?= htmlspecialchars($usuario['nombres'] . ' ' . $usuario['apellidos']) ?>
                    <?= $usuario['rfid'] ? ' — RFID: ' . htmlspecialchars($usuario['rfid']) : ' (Sin tag)' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <button type="submit" class="boton-gold w-100">
              <i class="bi bi-broadcast me-1"></i> Activar Modo Registro para Asignar Tag
            </button>
          </form>
        </div>
      </div>
    </div>

    <!-- Sección Inferior: Buscar, Editar y Eliminar Usuario -->
    <div class="admin-panel" id="editarUsuarioSection">
      <div class="pb-3 mb-4 admin-panel-header">
        <h2 class="h4 fw-bold text-primary mb-1">Editar o Eliminar Usuario</h2>
        <p class="text-muted small mb-0">Filtra por nombre o identificación y selecciona un usuario para modificar sus datos o su código RFID manualmente.</p>
      </div>

      <div class="row g-3 align-items-end">
        <div class="col-md-5">
          <label for="buscador" class="form-label fw-semibold text-primary small">Filtrar lista</label>
          <div class="admin-search-box w-100">
            <i class="bi bi-search"></i>
            <input type="text" id="buscador" onkeyup="filtrarusers()" class="form-control" placeholder="Escribe nombre, apellido o ID...">
          </div>
        </div>

        <div class="col-md-7">
          <label for="selectusers" class="form-label fw-semibold text-primary small">Seleccionar usuario</label>
          <select id="selectusers" class="form-select" onchange="if(this.value) { window.location.href='registro.php?editar='+this.value+'#editarUsuarioSection'; }">
            <option value="">Seleccionar usuario para editar...</option>
            <?php foreach ($users as $usuario): ?>
              <option value="<?= $usuario['id'] ?>" <?= ($usuarioEdit && $usuarioEdit['id'] == $usuario['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($usuario['nombres'] . ' ' . $usuario['apellidos'] . ' (' . $usuario['identificacion'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <?php if ($usuarioEdit): ?>
        <div class="edit-user-box mt-4 pt-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="h5 fw-bold text-primary mb-0">
              Editando: <?= htmlspecialchars($usuarioEdit['nombres'] . ' ' . $usuarioEdit['apellidos']) ?>
              <span class="text-muted fw-normal small">(ID #<?= $usuarioEdit['id'] ?>)</span>
            </h3>
            <a href="registro.php" class="text-muted small text-decoration-none">
              <i class="bi bi-x-lg"></i> Cerrar edición
            </a>
          </div>

          <form method="post" action="registro.php" class="admin-form">
            <input type="hidden" name="user_id" value="<?= $usuarioEdit['id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label">Nombres</label>
                <input type="text" name="nombres" value="<?= htmlspecialchars($usuarioEdit['nombres']) ?>" class="form-control" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Apellidos</label>
                <input type="text" name="apellidos" value="<?= htmlspecialchars($usuarioEdit['apellidos']) ?>" class="form-control" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Identificación</label>
                <input type="text" name="identificacion" value="<?= htmlspecialchars($usuarioEdit['identificacion']) ?>" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Rol</label>
                <input type="text" name="rol" value="<?= htmlspecialchars($usuarioEdit['rol']) ?>" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Código Tag RFID</label>
                <input type="text" name="rfid" value="<?= htmlspecialchars($usuarioEdit['rfid'] ?? '') ?>" class="form-control font-monospace" placeholder="Ej. A1B2C3D4">
              </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
              <button type="submit" name="action" value="Actualizar Usuario" class="boton">
                <i class="bi bi-check2-circle me-1"></i> Guardar cambios
              </button>
              <button type="submit" name="action" value="Eliminar Usuario" class="btn-delete-row px-3 py-2" onclick="return confirm('¿Seguro que desea eliminar este usuario?');">
                <i class="bi bi-trash3"></i> Eliminar usuario
              </button>
            </div>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="text-center py-3">
    <small class="text">&copy; 2024 TagNova · Panel de Registro</small>
  </footer>

  <script>
    function actualizarEstadoModulo() {
      const box = document.getElementById('estadoModulo');
      fetch('obtener_modo.php')
        .then(response => response.json())
        .then(data => {
          if (data.modo === "registro" && data.user_id) {
            box.className = 'esp-status-box is-register mb-3';
            box.innerHTML = '<strong>Modo: REGISTRO</strong> — Esperando acercar tag RFID para asignar al usuario <strong>ID #' + data.user_id + '</strong>.';
          } else {
            box.className = 'esp-status-box is-validate mb-3';
            box.innerHTML = '<strong>Modo: VALIDACIÓN</strong> — Módulo leyendo accesos normalmente.';
          }
        })
        .catch(() => {
          box.className = 'esp-status-box mb-3';
          box.innerText = "No se pudo consultar el estado del módulo ESP32.";
        });
    }

    setInterval(actualizarEstadoModulo, 5000);
    window.onload = actualizarEstadoModulo;

    function filtrarusers() {
      const input = document.getElementById("buscador");
      const filter = input.value.toUpperCase();
      const select = document.getElementById("selectusers");
      const options = select.getElementsByTagName("option");

      for (let i = 1; i < options.length; i++) {
        const txt = options[i].textContent || options[i].innerText;
        options[i].style.display = txt.toUpperCase().includes(filter) ? "" : "none";
      }
    }
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>