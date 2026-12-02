<?php
require_once '../includes/config.php';
require_once '../includes/log_activity.php';
require_once '../includes/auth_middleware.php';

require_admin();

// Generate CSRF token if not already set
// CSRF is a security measure to prevent unauthorized actions on behalf of the user. It ensures that the request is coming from the authenticated user and not from a malicious source.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch users from the database
$query = "SELECT id, nombres, apellidos, rfid, identificacion, email, is_admin, rol FROM users";
$stmt = $pdo->query($query);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle update admin status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $submittedToken = $_POST['csrf_token'] ?? null;
    $sessionToken = $_SESSION['csrf_token'] ?? null;

    $user_id = $_POST['user_id'];
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;

    if (!is_string($submittedToken) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken) ) {
    http_response_code(403);
    exit('Solicitud no válida.');
    }

    // Update user's admin status
    $update_query = "UPDATE users SET is_admin = ? WHERE id = ?";
    $update_stmt = $pdo->prepare($update_query);
    $update_stmt->execute([$is_admin, $user_id]);
    registrarActividad($pdo, $_SESSION['user_id'], "Modificó privilegios de un usuario (ID $user_id)");
    $_SESSION['flash_message'] = "✅ Usuario actualizado con éxito!";
    header("Location: admin.php");
    exit();


}


$stmt = $pdo->prepare("SELECT accion, fecha FROM actividad_usuario WHERE user_id = ? ORDER BY fecha DESC LIMIT 20");
$stmt->execute([$_SESSION['user_id']]);
$actividades = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel de Administrador - TagNova</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>

<body class="adminbody">

  <!-- Navbar responsive -->
  <header class="mb-4">
    <nav class="navbar navbar-expand-lg navbar-dark bg-gradient px-3" style="background: linear-gradient(to right, #1c699c, rgb(73, 181, 253));">
      <div class="container-fluid">
        <form method="post" action="../auth/logout.php" class="m-0">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
          <button type="submit" class="navbar-brand d-flex align-items-center gap-2 border-0 bg-transparent p-0">
            <img src="../assets/images/logo.svg" alt="Logo" class="headerlogo" />
          </button>
        </form>

        <?php
        if (isset($_SESSION['flash_message'])) {
            echo "<div class='flash-msg'>{$_SESSION['flash_message']}</div>";
            unset($_SESSION['flash_message']);
        }
        ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar"
          aria-controls="adminNavbar" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="adminNavbar">
          <ul class="navbar-nav">
            <li class="nav-item"><a href="registro.php" class="nav-link">Panel de Registro</a></li>
            <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
            <li class="nav-item"><a href="visualizar_accesos.php" class="nav-link">Panel de Accesos</a></li>
            <li class="nav-item"><a href="actividad.php" class="nav-link">Panel de Actividad</a></li>
          </ul>
        </div>
      </div>
    </nav>
  </header>



  <!-- Main Admin Panel -->
  <main class="container mb-5">
    <div class="admin-panel">
      <?php
        if (isset($_GET['message'])) {
            echo "<p class='text-success fw-bold text-center'>" . htmlspecialchars($_GET['message']) . "</p>";
        }
        if (isset($_GET['error'])) {
            echo "<p class='text-danger fw-bold text-center'>" . htmlspecialchars($_GET['error']) . "</p>";
        }
      ?>

      <h2 class="mb-4 text-center boldtext">Manejo de Usuarios</h2>

      <?php if (isset($success_message)) echo "<p class='text-success'>$success_message</p>"; ?>

      <div class="table-responsive">
  <table class="table custom-table text-center align-middle">
    <thead>
      <tr>
        <th>Nombres</th>
        <th>Apellidos</th>
        <th>N° de Identificación</th>
        <th>Email</th>
        <th>Rol</th>
        <th>Tag RFID</th>
        <th>Administrador / Usuario</th>
        <th>Designar Admin</th>
        <th>Acción</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $user): ?>
        <tr>
          <td><?php echo htmlspecialchars($user['nombres']); ?></td>
          <td><?php echo htmlspecialchars($user['apellidos']); ?></td>
          <td><?php echo htmlspecialchars($user['identificacion']); ?></td>
          <td><?php echo htmlspecialchars($user['email']); ?></td>
          <td><?php echo htmlspecialchars($user['rol']); ?></td>
          <td><?php echo htmlspecialchars($user['rfid']); ?></td>
          <td><?php echo $user['is_admin'] ? 'Admin' : 'Usuario'; ?></td>
          <td>
            <form method="POST">
              <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
              <input type="checkbox" name="is_admin" <?php echo $user['is_admin'] ? 'checked' : ''; ?> onchange="this.form.submit();">
            </form>
          </td>
          <td>
            <form method="POST" action="delete_user.php" onsubmit="return confirm('¿Estás segur@ de borrar este usuario?');">
              <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
              <button type="submit" class="boton danger btn-sm">Borrar</button>
          </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
