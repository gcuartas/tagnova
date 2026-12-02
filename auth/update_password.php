<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/log_activity.php';

if (!isset($_SESSION['reset_user_id'])) {
    $_SESSION['flash_message'] = "⚠️ No autorizado. Intenta nuevamente.";
    header("Location: forgot_password.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if (strlen($password) < 6) {
        $_SESSION['flash_message'] = "⚠️ La contraseña debe tener al menos 6 caracteres.";
        header("Location: reset_password.php?token=" . $_GET['token']);
        exit();
    }

    if ($password !== $confirm) {
        $_SESSION['flash_message'] = "⚠️ Las contraseñas no coinciden.";
        header("Location: reset_password.php?token=" . $_GET['token']);
        exit();
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $user_id = $_SESSION['reset_user_id'];

    $update = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiration = NULL WHERE id = ?");
    $update->execute([$hashed, $user_id]);

    unset($_SESSION['reset_user_id']);
    $_SESSION['flash_message'] = "✅ Contraseña actualizada. Ahora puedes iniciar sesión.";
    header("Location: auth.php");
    registrarActividad($pdo, $user_id, "Actualizó su contraseña");
    exit();
}
?>