<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';
require_once '../includes/auth_middleware.php';

date_default_timezone_set('America/Bogota');
require_login();

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$isAdmin = !empty($_SESSION['is_admin']);
$userId  = (int) $_SESSION['user_id'];

$tzLocal = new DateTimeZone('America/Bogota');
$tzUtc   = new DateTimeZone('UTC');

$whereClauses = [];
$params       = [];

if (!$isAdmin) {
    // Un usuario estándar solo puede exportar sus propios accesos
    $whereClauses[] = 'user_id = ?';
    $params[]       = $userId;
    $filename       = 'mis-accesos-' . date('Y-m-d') . '.xls';
    $orderBy        = 'hora_acceso DESC';
} else {
    $filename = 'accesos-tagnova-' . date('Y-m-d') . '.xls';

    $search    = trim($_GET['search'] ?? '');
    $startDate = trim($_GET['start_date'] ?? '');
    $endDate   = trim($_GET['end_date'] ?? '');
    $sort      = $_GET['sort'] ?? 'hora_acceso';
    $order     = strtoupper($_GET['order'] ?? 'DESC');

    $allowedSorts = ['nombres', 'apellidos', 'identificacion', 'rol', 'hora_acceso'];
    if (!in_array($sort, $allowedSorts, true)) {
        $sort = 'hora_acceso';
    }
    $order   = ($order === 'ASC') ? 'ASC' : 'DESC';
    $orderBy = "$sort $order";

    if ($search !== '') {
        $whereClauses[] = '(nombres LIKE ? OR apellidos LIKE ? OR identificacion LIKE ? OR rol LIKE ?)';
        $term = "%$search%";
        array_push($params, $term, $term, $term, $term);
    }

    if ($startDate !== '') {
        $dtStart = DateTime::createFromFormat('Y-m-d H:i:s', $startDate . ' 00:00:00', $tzLocal);
        if ($dtStart) {
            $dtStart->setTimezone($tzUtc);
            $whereClauses[] = 'hora_acceso >= ?';
            $params[]       = $dtStart->format('Y-m-d H:i:s');
        }
    }

    if ($endDate !== '') {
        $dtEnd = DateTime::createFromFormat('Y-m-d H:i:s', $endDate . ' 23:59:59', $tzLocal);
        if ($dtEnd) {
            $dtEnd->setTimezone($tzUtc);
            $whereClauses[] = 'hora_acceso <= ?';
            $params[]       = $dtEnd->format('Y-m-d H:i:s');
        }
    }
}

$sql = 'SELECT nombres, apellidos, identificacion, rol, hora_acceso FROM accesos';
if (!empty($whereClauses)) {
    $sql .= ' WHERE ' . implode(' AND ', $whereClauses);
}
$sql .= " ORDER BY $orderBy";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

echo '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>';
echo '<table border="1">';
echo '<thead><tr style="background-color:#07689f; color:#ffffff; font-weight:bold;">';
echo '<th>#</th><th>Nombres</th><th>Apellidos</th><th>Identificación</th><th>Rol</th><th>Fecha (COT)</th><th>Hora (COT)</th>';
echo '</tr></thead><tbody>';

foreach ($rows as $index => $row) {
    $dt = new DateTime($row['hora_acceso'], $tzUtc);
    $dt->setTimezone($tzLocal);

    echo '<tr>';
    echo '<td>' . ($index + 1) . '</td>';
    echo '<td>' . htmlspecialchars($row['nombres'], ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($row['apellidos'], ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($row['identificacion'], ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . htmlspecialchars($row['rol'], ENT_QUOTES, 'UTF-8') . '</td>';
    echo '<td>' . $dt->format('d/m/Y') . '</td>';
    echo '<td>' . $dt->format('h:i:s A') . '</td>';
    echo '</tr>';
}

echo '</tbody></table></body></html>';
exit();