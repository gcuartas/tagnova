<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../libs/PHPMailer/src/Exception.php';
require '../libs/PHPMailer/src/PHPMailer.php';
require '../libs/PHPMailer/src/SMTP.php';

function enviarCorreoRecuperacion($toEmail, $link) {
    $smtpUsername = getenv('TAGNOVA_SMTP_USERNAME');
    $smtpPassword = getenv('TAGNOVA_SMTP_PASSWORD');

    if ($smtpUsername === false || $smtpUsername === '' || $smtpPassword === false || $smtpPassword === '') {
        error_log('Missing required SMTP environment variables: TAGNOVA_SMTP_USERNAME and TAGNOVA_SMTP_PASSWORD.');
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        // Configuración SMTP
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUsername;
        $mail->Password = $smtpPassword;
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // Datos del correo
        $mail->setFrom($smtpUsername, 'TagNova');
        $mail->addAddress($toEmail);
        $mail->isHTML(true);
        $mail->Subject = 'Recupera tu contraseña en TagNova.';
        $mail->Body = "
            <h2>Solicitud de recuperación</h2>
            <p>Haz clic en el siguiente botón para restablecer tu contraseña:</p>
            <a href='$link' style='padding: 10px 20px; background-color: #2980b9; color: white; text-decoration: none; border-radius: 5px;'>Restablecer Contraseña</a>
            <p>Este enlace expirará en 1 hora.</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Failed to send password recovery email: ' . $e->getMessage());
        return false;
    }
}