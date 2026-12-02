<?php
// registro.php

session_start();
require_once '../includes/config.php';
require_once '../includes/log_activity.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../auth/auth.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$processed = false; // Indica si se procesó alguna acción POST

// Procesar envíos de formularios (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $submittedToken = $_POST['csrf_token'] ?? null;
  $sessionToken = $_SESSION['csrf_token'] ?? null;

  if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
    ) {
    http_response_code(403);
    exit('Solicitud no válida.');
  }
    if (isset($_POST['action'])) {
        // 1. Registrar Nuevo Usuario
        if ($_POST['action'] == 'registrar_usuario') {
            $nombres = $conn->real_escape_string($_POST['nombres']);
            $apellidos = $conn->real_escape_string($_POST['apellidos']);
            $identificacion = $conn->real_escape_string($_POST['identificacion']);
            $rol = $conn->real_escape_string($_POST['rol']);
            $email = $conn->real_escape_string($_POST['email']);
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $sql = "INSERT INTO users (nombres, apellidos, identificacion, rol, email, password ) 
                    VALUES ('$nombres', '$apellidos', '$identificacion', '$rol', '$email', '$hashed_password')";
            registrarActividad($pdo, $_SESSION['user_id'], "Registró un nuevo usuario (ID $user_id)");
            
            if ($conn->query($sql) === TRUE) {
                $newUserId = $conn->insert_id;
                // Activar modo "registro" para que la ESP32 asocie el RFID al nuevo usuario.
                $modoData = array("modo" => "registro", "user_id" => $newUserId);
                file_put_contents("modo.json", json_encode($modoData));
                $message = "Usuario registrado correctamente. ESP en modo registro para asignar el RFID al usuario ID $newUserId.";
            } else {
                $message = "Error al registrar usuario: " . $conn->error;
            }
            $processed = true;
        }
        // 2. Activar modo registro para asignar/modificar RFID a un usuario existente
        elseif ($_POST['action'] == 'asignar_rfid') {
            $user_id = $conn->real_escape_string($_POST['user_id']);
            if (!empty($user_id)) {
                $modoData = array("modo" => "registro", "user_id" => $user_id);
                if (file_put_contents("modo.json", json_encode($modoData))) {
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
            $nombres = $conn->real_escape_string($_POST['nombres']);
            $apellidos = $conn->real_escape_string($_POST['apellidos']);
            $identificacion = $conn->real_escape_string($_POST['identificacion']);
            $rol = $conn->real_escape_string($_POST['rol']);
            $rfid = $conn->real_escape_string($_POST['rfid']);
            
            $sql = "UPDATE users SET 
                      nombres = '$nombres', 
                      apellidos = '$apellidos', 
                      identificacion = '$identificacion', 
                      rol = '$rol',
                      rfid = '$rfid'
                    WHERE id = $user_id";
            if ($conn->query($sql) === TRUE) {
                $message = "Usuario ID $user_id actualizado correctamente.";
                registrarActividad($pdo, $_SESSION['user_id'], "Actualizó un usuario (ID $user_id)");
            } else {
                $message = "Error al actualizar usuario: " . $conn->error;
            }
            $processed = true;
        }
        // 4. Eliminar un usuario
        elseif ($_POST['action'] == 'Eliminar Usuario') {
            $user_id = intval($_POST['user_id']);
            $sql = "DELETE FROM users WHERE id = $user_id";
            if ($conn->query($sql) === TRUE) {
                $message = "Usuario ID $user_id eliminado correctamente.";
                registrarActividad($pdo, $_SESSION['user_id'], "Eliminó un usuario (ID $user_id)");
            } else {
                $message = "Error al eliminar usuario: " . $conn->error;
            }
            $processed = true;
        }
        // 5. Sacar manualmente la ESP del modo registro (poner en modo validación)
        elseif ($_POST['action'] == 'salir_registro') {
            $modoData = array("modo" => "validar");
            if (file_put_contents("modo.json", json_encode($modoData))) {
                $message = "Modo registro desactivado. ESP en modo validación.";
            } else {
                $message = "Error al cambiar el modo del módulo.";
            }
            $processed = true;
        }
    }
    // Si se procesó alguna acción, redireccionar para evitar reenvío del formulario (duplicación)
    if ($processed) {
        header("Location: registro.php?msg=" . urlencode($message));
        exit();
    }
}

// Si se pasa un parámetro GET "msg", capturarlo para mostrar el mensaje
if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
}

// Si se pasa un parámetro GET "editar", cargar los datos del usuario a editar
$usuarioEdit = null;
if (isset($_GET['editar'])) {
    $editId = intval($_GET['editar']);
    $sql = "SELECT * FROM users WHERE id = $editId LIMIT 1";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $usuarioEdit = $result->fetch_assoc();
    }
}

// Obtener listado de users para las secciones de asignación y búsqueda
$sql = "SELECT id, nombres, apellidos, rfid FROM users ORDER BY id DESC";
$result = $conn->query($sql);
$users = array();
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Panel de Registro, Asignación y Gestión de Usuarios | TagNova</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>
<body class="register-body">

  <!-- Header Navbar -->
<header class="mb-4">
  <nav class="navbar navbar-expand-lg navbar-dark bg-gradient px-3 mb-4" style="background: linear-gradient(to right, #1c699c, rgb(73, 181, 253));">
    <div class="container-fluid">
      <a class="navbar-brand d-flex align-items-center gap-2">
        <img src="../assets/images/logo.svg" alt="Logo" class="headerlogo" />
        Panel de Registro
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPanel">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse justify-content-end" id="navbarPanel">
        <ul class="navbar-nav">
          <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
          <li class="nav-item"><a href="admin.php" class="nav-link">Panel de Administrador</a></li>
          <li class="nav-item"><a href="visualizar_accesos.php" class="nav-link">Panel de Accesos</a></li>
          <li class="nav-item"><a href="actividad.php" class="nav-link">Panel de Actividad</a></li>
        </ul>
      </div>
    </div>
  </nav>
  </header>

  <div class="container mb-5 backgroundyes">
    <div class="row g-4">
      <!-- Registro de Usuario -->
      <div class="col-md-6">
        <div class="p-4 border rounded shadow-md bg-light">
          <h2 class="boldtext">Registrar Nuevo Usuario</h2>
          <form method="post" action="registro.php">
            <input type="hidden" name="action" value="registrar_usuario">
            <div class="mb-3"><label>Nombres</label><input type="text" name="nombres" class="form-control" required></div>
            <div class="mb-3"><label>Apellidos</label><input type="text" name="apellidos" class="form-control" required></div>
            <div class="mb-3"><label>Identificación</label><input type="text" name="identificacion" class="form-control" required></div>
            <div class="mb-3"><label>Rol</label><input type="text" name="rol" class="form-control" required></div>
            <div class="mb-3"><label>Email</label><input type="email" name="email" class="form-control" required></div>
            <div class="mb-3"><label>Contraseña</label><input type="password" name="password" class="form-control" required></div>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit" class="boton btn-primary w-100">Registrar Usuario y Activar Modo Registro</button>
          </form>
        </div>
      </div>

      <!-- Asignar RFID -->
      <div class="col-md-6">
        <div class="p-4 border rounded shadow-sm bg-light mb-4">
          <h2 class="boldtext">Asignar o Modificar RFID</h2>
          <p>Seleccione un usuario y haga clic en "Activar Modo Registro".</p>
          <form method="post" action="registro.php">
            <input type="hidden" name="action" value="asignar_rfid">
            <div class="mb-3">
              <label>Seleccione Usuario</label>
              <select name="user_id" class="form-select" required>
                <option value="">Seleccionar...</option>
                <?php foreach($users as $usuario): ?>
                  <option value="<?php echo $usuario['id']; ?>">
                    <?php echo $usuario['nombres'] . " " . $usuario['apellidos']; ?>
                    <?php if ($usuario['rfid']) echo " (RFID: " . $usuario['rfid'] . ")"; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit" class="boton btn-warning w-100">Activar Modo Registro para Asignar RFID</button>
          </form>
        </div>

        <!-- Estado del módulo -->
        <div class="p-3 border rounded shadow-sm bg-white">
          <div id="estadoModulo" class="mb-3"><strong>Estado del Módulo:</strong> Consultando...</div>
          <form method="post" action="registro.php">
            <input type="hidden" name="action" value="salir_registro">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit" class="boton btn-secondary w-100">Sacar ESP del Modo Registro</button>
          </form>
        </div>
        <p class="mt-3 text-muted small boldtext">* Si no se activa la asignación, la ESP32 permanecerá en modo validación.</p>
      </div>
    </div>

    <!-- Buscar, editar y eliminar -->
    <div class="mt-5">
      <div class="p-4 border rounded shadow-sm bg-light">
        <h2 class="boldtext">Buscar, Editar y Eliminar Usuario</h2>
        <p>Utilice el buscador para filtrar usuarios y seleccione uno para editar o eliminar.</p>
        <div class="mb-3">
          <label for="buscador">Buscar Usuario:</label>
          <input type="text" id="buscador" onkeyup="filtrarusers()" class="form-control" placeholder="Ingrese nombre o apellido">
        </div>
        <div class="mb-3">
          <label for="selectusers">Usuarios Registrados:</label>
          <select id="selectusers" class="form-select" onchange="if(this.value) { window.location.href='registro.php?editar='+this.value; }">
            <option value="">Seleccionar...</option>
            <?php foreach($users as $usuario): ?>
              <option value="<?php echo $usuario['id']; ?>">
                <?php echo $usuario['nombres'] . " " . $usuario['apellidos']; ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <?php if ($usuarioEdit): ?>
        <div class="mt-4">
          <h3>Editar / Eliminar Usuario ID <?php echo $usuarioEdit['id']; ?></h3>
          <form method="post" action="registro.php">
            <input type="hidden" name="user_id" value="<?php echo $usuarioEdit['id']; ?>">
            <div class="mb-3"><label>Nombres</label><input type="text" name="nombres" value="<?php echo $usuarioEdit['nombres']; ?>" class="form-control" required></div>
            <div class="mb-3"><label>Apellidos</label><input type="text" name="apellidos" value="<?php echo $usuarioEdit['apellidos']; ?>" class="form-control" required></div>
            <div class="mb-3"><label>Identificación</label><input type="text" name="identificacion" value="<?php echo $usuarioEdit['identificacion']; ?>" class="form-control" required></div>
            <div class="mb-3"><label>Rol</label><input type="text" name="rol" value="<?php echo $usuarioEdit['rol']; ?>" class="form-control" required></div>
            <div class="mb-3"><label>RFID</label><input type="text" name="rfid" value="<?php echo $usuarioEdit['rfid']; ?>" class="form-control"></div>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="d-flex gap-2">
              <button type="submit" name="action" value="Actualizar Usuario" class="boton btn-success">Actualizar</button>
              <button type="submit" name="action" value="Eliminar Usuario" class="boton btn-danger" onclick="return confirm('¿Seguro que desea eliminar este usuario?');">Eliminar</button>
            </div>
          </form>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script>
    function actualizarEstadoModulo() {
      fetch('obtener_modo.php')
        .then(response => response.json())
        .then(data => {
          let estado = "Modo: " + data.modo;
          if (data.modo === "registro" && data.user_id) {
            estado += " - Esperando asignar RFID al usuario ID " + data.user_id;
          } else {
            estado += " - Módulo en modo validación.";
          }
          document.getElementById('estadoModulo').innerText = estado;
        })
        .catch(() => {
          document.getElementById('estadoModulo').innerText = "Error al obtener estado del módulo.";
        });
    }

    setInterval(actualizarEstadoModulo, 5000);
    window.onload = actualizarEstadoModulo;

    function filtrarusers() {
      const input = document.getElementById("buscador");
      const filter = input.value.toUpperCase();
      const select = document.getElementById("selectusers");
      const options = select.getElementsByTagName("option");

      for (let i = 0; i < options.length; i++) {
        const txt = options[i].textContent || options[i].innerText;
        options[i].style.display = txt.toUpperCase().includes(filter) ? "" : "none";
      }
    }
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
