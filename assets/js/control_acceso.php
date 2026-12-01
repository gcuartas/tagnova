<?php
// control_acceso.php

require_once __DIR__ . '/../../includes/config.php';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

$accion = isset($_GET['accion']) ? $_GET['accion'] : '';

if ($accion == "registro_tag") {
    // Asignar el RFID al usuario pendiente (modo registro)
    if (isset($_GET['rfid'])) {
        $rfid = $conn->real_escape_string($_GET['rfid']);
        $modoFile = "modo.json";
        if (file_exists($modoFile)) {
            $data = json_decode(file_get_contents($modoFile), true);
            if (isset($data['modo']) && $data['modo'] == "registro" && isset($data['user_id'])) {
                $user_id = intval($data['user_id']);
                $sql = "UPDATE users SET rfid = '$rfid' WHERE id = $user_id";
                if ($conn->query($sql) === TRUE) {
                    // Reiniciar el modo a "validar"
                    file_put_contents($modoFile, json_encode(array("modo" => "validar")));
                    echo "RFID asignado al usuario ID $user_id";
                } else {
                    echo "Error al asignar RFID: " . $conn->error;
                }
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
        $rfid = $conn->real_escape_string($_GET['rfid']);
        $sql = "SELECT id, nombres, apellidos, identificacion, rol FROM users WHERE rfid = '$rfid'";
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $idUsuario = $row['id'];
            $horaActual = date("Y-m-d H:i:s");
            // Insertar un registro de acceso en la tabla "accesos"
            $insertSql = "INSERT INTO accesos (user_id, nombres, apellidos, identificacion, rol, hora_acceso) VALUES (
                            $idUsuario,
                            '" . $conn->real_escape_string($row['nombres']) . "',
                            '" . $conn->real_escape_string($row['apellidos']) . "',
                            '" . $conn->real_escape_string($row['identificacion']) . "',
                            '" . $conn->real_escape_string($row['rol']) . "',
                            '$horaActual'
                          )";
            if ($conn->query($insertSql) === TRUE) {
                echo $row['nombres'] . " " . $row['apellidos'] . " - Acceso validado a las " . $horaActual;
            } else {
                echo "Error al registrar acceso: " . $conn->error;
            }
        } else {
            echo "RFID no registrado.";
        }
    } else {
        echo "RFID no especificado.";
    }
} else {
    echo "Acción no válida";
}

$conn->close();
?>
