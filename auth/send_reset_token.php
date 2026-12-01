<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/mail_sender.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email']);

    // Verifica si existe el correo
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Genera un token seguro
        $token = bin2hex(random_bytes(32));
        $expiration = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Guarda el token y expiración en la DB
        $update = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expiration = ? WHERE email = ?");
        $update->execute([$token, $expiration, $email]);

        // Genera el link de recuperación
        $reset_link = "http://localhost/TAGNOVA/auth/reset_password.php?token=$token";

        if (enviarCorreoRecuperacion($email, $reset_link)) {
            $_SESSION['flash_message'] = "📧 Se ha enviado un enlace a tu correo.";
        } else {
            $_SESSION['flash_message'] = "⚠️ No se pudo enviar el enlace. Inténtalo más tarde.";
        }
    } else {
        $_SESSION['flash_message'] = "⚠️ No existe ningún usuario con ese correo.";
    }

    header("Location: forgot_password.php");
    exit();
}
?>