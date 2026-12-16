<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/mail_sender.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash_message'] = "Por favor ingresa un correo electrónico válido.";
        header("Location: forgot_password.php");
        exit();
    }

    // Construir URL base dinámica sin hardcodear localhost
    $appUrl = getenv('APP_URL') ?: (defined('APP_URL') ? APP_URL : '');
    if (empty($appUrl)) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $baseDir = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
        $appUrl = $scheme . '://' . $host . $baseDir;
    }
    $appUrl = rtrim($appUrl, '/');

    // Verifica si existe el correo
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $token = bin2hex(random_bytes(32));
        $expiration = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $update = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expiration = ? WHERE id = ?");
        $update->execute([$token, $expiration, $user['id']]);

        $reset_link = $appUrl . "/auth/reset_password.php?token=" . urlencode($token);
        enviarCorreoRecuperacion($email, $reset_link);
    }

    // Mensaje uniforme para evitar enumeración de correos registrados
    $_SESSION['flash_message'] = "Si el correo está registrado en TagNova, recibirás un enlace de recuperación en unos minutos.";
    header("Location: forgot_password.php");
    exit();
}