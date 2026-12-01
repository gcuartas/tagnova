<?php
function registrarActividad($pdo, $user_id, $accion) {
    $stmt = $pdo->prepare("INSERT INTO actividad_usuario (user_id, accion) VALUES (?, ?)");
    $stmt->execute([$user_id, $accion]);
}

