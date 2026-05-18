<?php
require_once __DIR__ . '/config/config.php';

// Redirigir según el estado de la sesión y el rol del usuario
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['user_role']) {
        case 'administrador':
            header("Location: " . BASE_URL . "views/admin/dashboard.php");
            break;
        case 'cocinero':
            header("Location: " . BASE_URL . "views/cocina/dashboard.php");
            break;
        case 'mesero':
            header("Location: " . BASE_URL . "views/mesero/dashboard.php");
            break;
        case 'cliente':
            header("Location: " . BASE_URL . "views/cliente/dashboard.php");
            break;
        default:
            // Rol no reconocido, cerrar sesión
            header("Location: " . BASE_URL . "views/logout.php");
            break;
    }
} else {
    // Si no ha iniciado sesión, redirigir al login
    header("Location: " . BASE_URL . "views/login.php");
}
exit;
