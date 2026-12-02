<?php
// obtener_modo.php
require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$defaultResponse = json_encode(['modo' => 'validar']);

if (is_file(MODO_FILE_PATH)) {
    $content = file_get_contents(MODO_FILE_PATH);
    $decoded = json_decode($content, true);

    if (is_array($decoded) && isset($decoded['modo'])) {
        echo json_encode($decoded);
        exit();
    }
}

echo $defaultResponse;