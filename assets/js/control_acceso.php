<?php
require_once __DIR__ . '/../../includes/config.php';

$accion = isset($_GET['accion']) ? $_GET['accion'] : '';

if ($accion == "registro_tag") {
    // Asignar el RFID al usuario pendiente (modo registro)
    if (isset($_GET['rfid'])) {
        $rfid = $_GET['rfid'];
        $modoFile = MODO_FILE_PATH;
        if (file_exists($modoFile)) {
            $data = json_decode(file_get_contents($modoFile), true);
            if (isset($data['modo']) && $data['modo'] == "registro" && isset($data['user_id'])) {
                $user_id = intval($data['user_id']);
                $sql = "UPDATE users SET rfid = :rfid WHERE id = :user_id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':rfid' => $rfid, ':user_id' => $user_id]);
                
                // Reiniciar el modo a "validar"
                file_put_contents($modoFile, json_encode(array("modo" => "validar")));
                echo "RFID asignado al usuario ID $user_id";
            } else {
                echo "No hay usuario pendiente de registro de RFID.";
            }
        } else {
            echo "Archivo de modo no encontrado.";
        }
    } else {
        echo "RFID no especificado.";
    }
} elseif ($accion == "validar") {
    // Validar acceso: buscar si el RFID está registrado
    if (isset($_GET['rfid'])) {
        $rfid = $_GET['rfid'];
        $sql = "SELECT id, nombres, apellidos, identificacion, rol FROM users WHERE rfid = :rfid";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':rfid' => $rfid]);
        $row = $stmt->fetch();
        
        if ($row) {
            $idUsuario = $row['id'];
            $horaActual = date("Y-m-d H:i:s");
            // Insertar un registro de acceso en la tabla "accesos"
            $insertSql = "INSERT INTO accesos (user_id, nombres, apellidos, identificacion, rol, hora_acceso) 
                          VALUES (:user_id, :nombres, :apellidos, :identificacion, :rol, :hora_acceso)";
            $insertStmt = $pdo->prepare($insertSql);
            $insertStmt->execute([
                ':user_id' => $idUsuario,
                ':nombres' => $row['nombres'],
                ':apellidos' => $row['apellidos'],
                ':identificacion' => $row['identificacion'],
                ':rol' => $row['rol'],
                ':hora_acceso' => $horaActual
            ]);
            echo $row['nombres'] . " " . $row['apellidos'] . " - Acceso validado a las " . $horaActual;
        } else {
            echo "RFID no registrado.";
        }
    } else {
        echo "RFID no especificado.";
    }
} else {
    echo "Acción no válida";
}
?>
