<?php
/**
 * Middleware de autenticación y autorización
 * Centraliza la validación de sesiones y roles para el panel de administración
 */

require_once __DIR__ . '/config.php';

/**
 * Verifica que el usuario tenga una sesión activa
 * Redirige a login si no está autenticado
 */
function require_login(): void {
    if (session_status() === PHP_SESSION_NONE){
        session_start();
    }
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../auth/auth.php');
        exit();
    }
}

/**
 * Verifica que el usuario sea administrador
 * Redirige a login si no tiene permisos de admin
 */
function require_admin(): void {
    require_login();
    
    if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true && $_SESSION['is_admin'] !== 1) {
        header('Location: ../auth/auth.php');
        exit();
    }
}

/**
 * Genera y devuelve el token CSRF de la sesión
 */
function get_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida el token CSRF enviado en el formulario
 */
function validate_csrf_token(?string $submittedToken): bool {
    $sessionToken = $_SESSION['csrf_token'] ?? null;
    
    if (
        !is_string($submittedToken) ||
        !is_string($sessionToken) ||
        $sessionToken === '' ||
        !hash_equals($sessionToken, $submittedToken)
    ) {
        return false;
    }
    return true;
}

/**
 * Maneja la validación CSRF y lanza error 403 si falla
 */
function require_csrf_token(): void {
    $submittedToken = $_POST['csrf_token'] ?? null;
    
    if (!validate_csrf_token($submittedToken)) {
        http_response_code(403);
        exit('Solicitud no válida: token CSRF inválido.');
    }
}