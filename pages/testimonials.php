<?php
require_once '../includes/config.php';

$error = '';
$success = '';
$name = '';
$position = '';
$testimonial = '';

// Get existing testimonials
$testimonials = [];

try {
    $stmt = $pdo->query("SELECT * FROM testimonials ORDER BY created_at DESC");
    $testimonials = $stmt->fetchAll();
} catch (\PDOException $e) {
    $error = 'Error al cargar testimonios: ' . $e->getMessage();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $testimonial = trim($_POST['testimonial'] ?? '');

    if (empty($name) || empty($testimonial) || empty($position)) {
        $error = 'Nombre, cargo y texto del testimonio son campos obligatorios.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO testimonials (name, position, testimonial_text) 
              VALUES (:name, :position, :testimonial)");
            $stmt->execute([
                ':name' => $name,
                ':position' => $position,
                ':testimonial' => $testimonial
            ]);
            
            $success = '¡Gracias por tu testimonio!';
            // Clear form fields after successful submission
            $name = $position = $testimonial = '';
            header("Refresh:2"); // Refresh to show new testimonial
        } catch (PDOException $e) {
            $error = 'Error al enviar el testimonio: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Envía Tu Testimonio</title>
  <link rel="stylesheet" href="../assets/css/styles.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@300;400;700&display=swap" rel="stylesheet" />
</head>

<body class="testimonialsbody">
<header>
    <nav class="navbar navbar-expand-xxl">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.html">
                <img src="../assets/images/logo.svg" alt="Logo" class="headerlogo me-3">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="about.html">Sobre Nosotros</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="services.html">Nuestros Servicios</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="testimonials.php">Testimonios</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.html">Contáctanos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../auth/auth.php">Acceder</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</header>

  <!-- Main Content -->
  <main class="container testimonialscontainer py-4">
    <h1 class="testimonialpagetitle text-center mb-5">COMPARTE TU EXPERIENCIA</h1>
    <div class="row g-5">
      <!-- Testimonial Form -->
      <div class="col-lg-4">
        <div class="testimonial-form p-4 shadow-md bg-light">
          <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>

          <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
          <?php endif; ?>

          <form method="post">
            <div class="mb-3">
              <label for="name" class="form-label">Tu Nombre:</label>
              <input type="text" id="name" name="name" required class="form-control"
                value="<?php echo htmlspecialchars($name); ?>" placeholder="Ingresa tu nombre">
            </div>

            <div class="mb-3">
              <label for="position" class="form-label">Tu Cargo/Rol:</label>
              <input type="text" id="position" name="position" required class="form-control"
                value="<?php echo htmlspecialchars($position); ?>" placeholder="Ingresa tu cargo/rol">
            </div>

            <div class="mb-3">
              <label for="testimonial" class="form-label">Tu Testimonio:</label>
              <textarea id="testimonial" name="testimonial" required rows="5" class="form-control"
                placeholder="Escribe tu testimonio aquí"><?php echo htmlspecialchars($testimonial); ?></textarea>
            </div>

            <button type="submit" class="boton btn-primary w-100">
              Enviar Testimonio
            </button>
          </form>
        </div>
      </div>

      <!-- Testimonials Display -->
      <div class="col-lg-8">
        <div class="row g-4">
          <?php if (!empty($testimonials)): ?>
            <?php foreach ($testimonials as $testimonial): ?>
              <div class="col-12 col-md-6">
                <div class="testimonial-card h-100 p-4 shadow-md bg-white d-flex flex-column">
                  <div class="mb-3">
                    <h3 class="testimonialtitle mb-1 fw-bold"><?php echo htmlspecialchars($testimonial['name']); ?></h3>
                    <?php if (!empty($testimonial['position'])): ?>
                      <p class="text-muted boldtext small mb-0"><?php echo htmlspecialchars($testimonial['position']); ?></p>
                    <?php endif; ?>
                  </div>

                  <div class="flex-grow-1 mb-3">
                    <p class="fst-italic mb-0">
                      <?php echo "“" . htmlspecialchars($testimonial['testimonial_text']) . "”"; ?>
                    </p>
                  </div>

                  <div class="text-end">
                    <small class="text-muted">
                     Fecha de publicación:  <?php echo date('d/m/Y', strtotime($testimonial['created_at'])); ?>
                    </small>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="col-12">
              <div class="alert alert-info text-center">
                Aún no hay testimonios disponibles.
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>

  <!-- Footer -->
    <footer class="py-5">
        <div class="container text-center">
            <h2>Contáctanos</h2>
            <p class="mb-1">Email: <a href="mailto:tagnova444@gmail.com">tagnova444@gmail.com</a></p>
            <p class="mb-3">Teléfono: +57 317 886 2778</p>
            <p class="social-media mb-3">&copy; 2024 TagNova. Todos los derechos reservados.</p>
        </div>
    </footer>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
