<?php
// obtener_modo.php
$modoFile = "modo.json";
if (file_exists($modoFile)) {
    header('Content-Type: application/json');
    echo file_get_contents($modoFile);
} else {
    echo json_encode(array("modo" => "validar"));
}
?>
