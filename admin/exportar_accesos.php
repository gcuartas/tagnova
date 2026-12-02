<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth_middleware.php';

require_login();

if (!isset($_SESSION['user_id'])) {
    exit('Acceso denegado.');
}

$user_id = $_SESSION['user_id'];

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=mis-accesos.xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "<table border='1'>";
echo "<tr><th>Nombres</th><th>Apellidos</th><th>Identificación</th><th>Rol</th><th>Fecha y Hora</th></tr>";

$query = "SELECT nombres, apellidos, identificacion, rol, hora_acceso FROM accesos WHERE user_id = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['nombres']) . "</td>";
    echo "<td>" . htmlspecialchars($row['apellidos']) . "</td>";
    echo "<td>" . htmlspecialchars($row['identificacion']) . "</td>";
    echo "<td>" . htmlspecialchars($row['rol']) . "</td>";
    echo "<td>" . htmlspecialchars($row['hora_acceso']) . "</td>";
    echo "</tr>";
}
echo "</table>";
?>