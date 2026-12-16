<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../libs/PHPMailer/src/SMTP.php';

function enviarCorreoRecuperacion(string $toEmail, string $link): bool {
    $smtpUsername = getenv('TAGNOVA_SMTP_USERNAME') ?: (defined('TAGNOVA_SMTP_USERNAME') ? TAGNOVA_SMTP_USERNAME : '');
    $smtpPassword = getenv('TAGNOVA_SMTP_PASSWORD') ?: (defined('TAGNOVA_SMTP_PASSWORD') ? TAGNOVA_SMTP_PASSWORD : '');

    if ($smtpUsername === '' || $smtpPassword === '') {
        error_log('Missing required SMTP credentials: TAGNOVA_SMTP_USERNAME and TAGNOVA_SMTP_PASSWORD.');
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        // Configuración SMTP
        $mail->isSMTP();
        $mail->Host       = getenv('TAGNOVA_SMTP_HOST') ?: 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUsername;
        $mail->Password   = $smtpPassword;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) (getenv('TAGNOVA_SMTP_PORT') ?: 587);
        $mail->CharSet    = 'UTF-8';

        // Remitente y destinatario
        $mail->setFrom($smtpUsername, 'TagNova · Control de Acceso');
        $mail->addAddress($toEmail);

        // Contenido HTML con identidad TagNova
        $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
        $mail->isHTML(true);
        $mail->Subject = 'Recupera tu contraseña en TagNova';
        $mail->Body = "
        <div style='background-color:#eef6fc; padding:32px 16px; font-family:Arial, Helvetica, sans-serif; color:#1e293b;'>
          <div style='max-width:520px; margin:0 auto; background:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #d5e6f3; border-top:5px solid #07689f;'>
            <div style='padding:28px 32px;'>
              <p style='margin:0 0 8px; font-size:12px; font-weight:bold; text-transform:uppercase; letter-spacing:1.2px; color:#07689f;'>
                TagNova · Seguridad de Cuenta
              </p>
              <h2 style='margin:0 0 16px; font-size:22px; color:#07689f;'>
                Restablecimiento de contraseña
              </h2>
              <p style='margin:0 0 16px; font-size:15px; line-height:1.6; color:#475569;'>
                Recibimos una solicitud para restablecer la contraseña de tu cuenta en <strong>TagNova</strong>. Haz clic en el siguiente botón para definir una nueva clave:
              </p>
              <div style='margin:26px 0; text-align:center;'>
                <a href='{$safeLink}' style='display:inline-block; padding:13px 26px; background-color:#07689f; color:#ffffff; font-weight:bold; font-size:14px; text-decoration:none; border-radius:8px; border-bottom:3px solid #ffd700;'>
                  Restablecer Contraseña
                </a>
              </div>
              <p style='margin:0 0 12px; font-size:13px; line-height:1.5; color:#64748b;'>
                Este enlace es válido por <strong>1 hora</strong>. Si no solicitaste este cambio, puedes ignorar este mensaje de forma segura.
              </p>
              <hr style='border:none; border-top:1px solid #e2e8f0; margin:20px 0;'>
              <p style='margin:0; font-size:12px; color:#94a3b8; word-break:break-all;'>
                Si el botón no funciona, copia y pega este enlace en tu navegador:<br>
                <a href='{$safeLink}' style='color:#07689f;'>{$safeLink}</a>
              </p>
            </div>
          </div>
        </div>
        ";

        $mail->AltBody = "Solicitud de restablecimiento de contraseña en TagNova.\n\n"
            . "Abre el siguiente enlace (válido por 1 hora) para definir una nueva contraseña:\n"
            . $link . "\n\n"
            . "Si no solicitaste este cambio, ignora este correo.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Failed to send password recovery email: ' . $e->getMessage());
        return false;
    }
}