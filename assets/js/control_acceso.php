<?php
require_once __DIR__ . '/../../includes/config.php';

$providedKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
$expectedKey = DEVICE_API_KEY;

if (!is_string($providedKey) || $providedKey === '' || !hash_equals($expectedKey, $providedKey)) {
    http_response_code(401);
    exit('No autorizado.');
}

$accion = $_GET['accion'] ?? '';

if ($accion === 'registro_tag') {
    if (isset($_GET['rfid'])) {
        $rfid = trim($_GET['rfid']);
        if ($rfid === '') {
            http_response_code(400);
            exit('RFID vacío.');
        }

        if (is_file(MODO_FILE_PATH)) {
            $data = json_decode(file_get_contents(MODO_FILE_PATH), true);
            if (isset($data['modo']) && $data['modo'] === 'registro' && isset($data['user_id'])) {
                $user_id = intval($data['user_id']);
                $stmt = $pdo->prepare('UPDATE users SET rfid = :rfid WHERE id = :user_id');
                $stmt->execute([':rfid' => $rfid, ':user_id' => $user_id]);

                file_put_contents(MODO_FILE_PATH, json_encode(['modo' => 'validar']));
                echo "RFID asignado al usuario ID $user_id";
                exit();
            }
        }
        echo 'No hay usuario pendiente de registro de RFID.';
    } else {
        echo 'Parámetros insuficientes para registro.';
    }
} elseif ($accion === 'validar') {
    if (isset($_GET['rfid'])) {
        $rfid = trim($_GET['rfid']);
        $stmt = $pdo->prepare('SELECT id, nombres, apellidos, identificacion, rol FROM users WHERE rfid = :rfid');
        $stmt->execute([':rfid' => $rfid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $horaActual = date('Y-m-d H:i:s');
            $insertStmt = $pdo->prepare(
                'INSERT INTO accesos (user_id, nombres, apellidos, identificacion, rol, hora_acceso)
                 VALUES (:user_id, :nombres, :apellidos, :identificacion, :rol, :hora_acceso)'
            );
            $insertStmt->execute([
                ':user_id' => $row['id'],
                ':nombres' => $row['nombres'],
                ':apellidos' => $row['apellidos'],
                ':identificacion' => $row['identificacion'],
                ':rol' => $row['rol'],
                ':hora_acceso' => $horaActual,
            ]);
            echo $row['nombres'] . ' ' . $row['apellidos'] . ' - Acceso validado a las ' . $horaActual;
        } else {
            echo 'RFID no registrado.';
        }
    } else {
        echo 'Parámetros insuficientes para validación.';
    }
} else {
    http_response_code(400);
    echo 'Acción no válida';
}