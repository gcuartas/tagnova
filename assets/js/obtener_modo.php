<?php
// assets/js/obtener_modo.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$isAdminSession = !empty($_SESSION['user_id']) && !empty($_SESSION['is_admin']);
$providedKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
$expectedKey = defined('TAGNOVA_DEVICE_KEY') ? TAGNOVA_DEVICE_KEY : (getenv('TAGNOVA_DEVICE_KEY') ?: '');
$isValidDevice = ($expectedKey !== '' && is_string($providedKey) && hash_equals($expectedKey, $providedKey));

if (!$isAdminSession && !$isValidDevice) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$defaultResponse = json_encode(['modo' => 'validar']);

if (is_file(MODO_FILE_PATH)) {
    $content = file_get_contents(MODO_FILE_PATH);
    $decoded = json_decode($content, true);

    if (is_array($decoded) && isset($decoded['modo'])) {
        // Exponer user_id solo en modo registro
        $response = ['modo' => $decoded['modo']];
        if ($decoded['modo'] === 'registro' && isset($decoded['user_id'])) {
            $response['user_id'] = (int) $decoded['user_id'];
        }
        echo json_encode($response);
        exit();
    }
}

echo $defaultResponse;