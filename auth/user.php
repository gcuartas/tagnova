<?php
session_start();
require_once '../includes/config.php';

// Redirect to login if the user is not logged in nor user
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin']) {
    header("Location: auth.php");
    exit();
}

// Fetch user data from the database
$user_id = $_SESSION['user_id'];
$query = "SELECT nombres, apellidos, rol, identificacion, email, rfid, created_at FROM users WHERE id = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Handle form submission for updating user info
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

require_csrf_token();

    $new_email = $_POST['email'];
    $new_password = $_POST['password'];
    $new_rol = $_POST['rol'];
  $new_identificacion = $_POST['identificacion'];

    if (filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_query = "UPDATE users SET nombres = ?, apellidos = ?, email = ?, password = ?, rol = ?, identificacion = ? WHERE id = ?";
        $update_stmt = $pdo->prepare($update_query);
        

        if ($update_stmt->execute([$new_email, $hashed_password, $new_rol, $new_identificacion, $user_id]))  {
            $success_message = "Información actualizada con éxito.";
        } else {
            $error_message = "Error al actualizar la información. Inténtalo de nuevo.";
        }
    } else {
        $error_message = "Formato de correo electrónico inválido.";
    }
}

    $accesoQuery = "SELECT nombres, apellidos, identificacion, rol, hora_acceso FROM accesos WHERE user_id = ?";
    $stmtAccesos = $pdo->prepare($accesoQuery);
    $stmtAccesos->execute([$user_id]);
    $accesos = $stmtAccesos->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Usuario - TagNova</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/styles.css" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Exo+2:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="userbody">

<div class="profile-container">

    <div class="profile-header">
        <h2 class="boldtext">Bienvenid@, <?php echo htmlspecialchars($user['nombres']); ?>!</h2>
    </div>

    <ul class="nav nav-tabs mb-4" id="profileTabs" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="btn-tab-custom active" id="datos-tab" data-bs-toggle="tab" data-bs-target="#datos" type="button" role="tab">Perfil</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="btn-tab-custom" id="accesos-tab" data-bs-toggle="tab" data-bs-target="#accesos" type="button" role="tab">Historial de Accesos</button>
  </li>
    <button class="btn-danger-custom" onclick="window.location.href='logout.php'">Cerrar Sesión</button>
</ul>


<div class="tab-content" id="profileTabsContent">

  <!-- PERFIL -->
  <div class="tab-pane fade show active" id="datos" role="tabpanel">
    <section class="panelmiddle">
      <div class="details">
          <div class="user-info">
              <div class="user-details">
                  <div class="usericon">
                      <h3 class="boldtext"><i class="fa-solid fa-user-tie"></i> Información Actual</h3>
                  </div>
                    <p><i class="fa-solid fa-id-card"></i> <strong>Nombres:</strong> <?php echo htmlspecialchars($user['nombres']); ?></p>
                    <p><i class="fa-solid fa-id-card"></i> <strong>Apellidos:</strong> <?php echo htmlspecialchars($user['apellidos']); ?></p>
                    <p><i class="fa-solid fa-envelope"></i> <strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                    <p><i class="fa-solid fa-id-badge"></i> <strong>Identificación:</strong> <?php echo htmlspecialchars($user['identificacion']); ?></p>
                    <p><i class="fa-solid fa-user-tag"></i> <strong>Rol:</strong> <?php echo htmlspecialchars($user['rol']); ?></p>
                    <p><i class="fa-solid fa-microchip"></i> <strong>RFID Asignado:</strong> <?php echo htmlspecialchars($user['rfid']); ?></p>
                    <p><i class="fa-solid fa-calendar-plus"></i> <strong>Creado el:</strong> <?php echo date('d/m/Y', strtotime($user['created_at'])); ?></p>
              </div>
          </div>
      </div>

      <div class="form">
          <h3 class="boldtext">Actualizar Información</h3>
          <form method="POST">
              <div class="form-group">
                  <label for="rol"> Actualizar Nombre</label>
                  <input type="text" id="rol" name="rol" value="<?php echo htmlspecialchars($user['nombres']); ?>" required>
              </div>
              <div class="form-group">
                  <label for="rol"> Actualizar Apellidos</label>
                  <input type="text" id="rol" name="rol" value="<?php echo htmlspecialchars($user['apellidos']); ?>" required>
              </div>
              <div class="form-group">
                  <label for="email">Nuevo Email</label>
                  <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
              </div>
                <div class="form-group">
                  <label for="rol"> Actualizar Rol</label>
                  <input type="text" id="rol" name="rol" placeholder="Ej: Administrador" required>
              </div>
                <div class="form-group">
                  <label for="identificacion">Actualizar Identificación</label>
                  <input type="text" id="identificacion" name="identificacion" placeholder="Ej: 123456" required>
              </div>
              <button type="submit" class="btn-custom">Guardar Cambios</button>
          </form>

          <?php if (isset($success_message)): ?>
              <p class="success-message"><?php echo $success_message; ?></p>
          <?php endif; ?>

          <?php if (isset($error_message)): ?>
              <p class="error-message"><?php echo $error_message; ?></p>
          <?php endif; ?>
      </div>
    </section>
  </div>

  <!-- ACCESOS -->
  <div class="tab-pane fade" id="accesos" role="tabpanel">
    <div class="table-responsive user-accesses">
      <div class="tableheader"><input type="text" id="filterInput" class="form-control" placeholder="Filtrar por cualquier campo...">  
        <button class="btn-excel-custom" onclick="window.location.href='../admin/exportar_accesos.php'"> <i class="fa-solid fa-file-excel"></i> Exportar a Excel </d> </button>
     </div>
      <table class="table table-bordered table-striped">
        <thead class="table-primary">
          <tr>
            <th>Nombres</th>
            <th>Apellidos</th>
            <th>Identificación</th>
            <th>Rol</th>
            <th>Fecha y Hora</th>
          </tr>
        </thead>
        <tbody id="accessTableBody">
          <?php foreach ($accesos as $acceso): ?>
            <tr>
              <td><?= htmlspecialchars($acceso['nombres']) ?></td>
              <td><?= htmlspecialchars($acceso['apellidos']) ?></td>
              <td><?= htmlspecialchars($acceso['identificacion']) ?></td>
              <td><?= htmlspecialchars($acceso['rol']) ?></td>
              <td><?= htmlspecialchars($acceso['hora_acceso']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>


<script>
document.getElementById("filterInput").addEventListener("keyup", function() {
    const filter = this.value.toLowerCase();
    const rows = document.querySelectorAll("#accessTableBody tr");

    rows.forEach(row => {
        const cells = row.querySelectorAll("td");
        const match = Array.from(cells).some(cell => cell.textContent.toLowerCase().includes(filter));
        row.style.display = match ? "" : "none";
    });
});
</script>


</body>
</html>
