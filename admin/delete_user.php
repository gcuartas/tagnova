<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/log_activity.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: auth.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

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

$user_id = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
if ($user_id === false || $user_id < 1) {
    http_response_code(400);
    exit('ID de usuario no válido.');
}

if ($user_id == $_SESSION['user_id']) {
    header('Location: admin.php?error=No puedes eliminar tu propia cuenta.');
    exit();
}

$delete_stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
$delete_stmt->execute([$user_id]);
registrarActividad($pdo, $_SESSION['user_id'], "Eliminó un usuario (ID $user_id)");
header('Location: admin.php?message=Usuario eliminado con éxito.');
exit();
