<?php
session_start();
require_once '../includes/config.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: auth.php");
    exit();
}

// Check if an ID is passed as a query parameter
if (isset($_GET['id'])) {
    $user_id = intval($_GET['id']);

    // Prevent deleting the currently logged-in admin
    if ($user_id == $_SESSION['user_id']) {
        header("Location: admin.php?error=No puedes eliminar tu propia cuenta.");
        exit();
    }

    // Delete the user from the database
    $delete_query = "DELETE FROM users WHERE id = ?";
    $delete_stmt = $pdo->prepare($delete_query);

    if ($delete_stmt->execute([$user_id])) {
        // Redirect back to admin panel with a success message
        header("Location: admin.php?message=Usuario eliminado con éxito.");
        registrarActividad($pdo, $_SESSION['user_id'], "Eliminó un usuario (ID $user_id)");
        exit();
    } else {
        header("Location: admin.php?error=Error al eliminar el usuario.");
        exit();
    }
} else {
    header("Location: admin.php?error=ID del usuario no especificado.");
    exit();
}
