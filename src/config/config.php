<?php
// Configuración General del Proyecto SIGA

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configurar zona horaria por defecto
date_default_timezone_set('America/Bogota');

// Definir BASE_URL dinámicamente para evitar enlaces rotos en XAMPP
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'];
    
    // Normalizar separadores de ruta de Windows a Unix
    $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    
    // Limpiar subdirectorios como /views o /config de la ruta base
    $base_dir = preg_replace('/\/views.*/', '', $script_dir);
    $base_dir = preg_replace('/\/config.*/', '', $base_dir);
    
    if (substr($base_dir, -1) !== '/') {
        $base_dir .= '/';
    }
    
    define('BASE_URL', $protocol . $host . $base_dir);
}

// Cargar la conexión a la base de datos
require_once __DIR__ . '/db.php';

// Función auxiliar para verificar roles y redirigir si no está autorizado
function checkRole($allowed_roles) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "views/login.php");
        exit;
    }
    
    if (!in_array($_SESSION['user_role'], (array)$allowed_roles)) {
        // Redirigir a su dashboard correspondiente según el rol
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
                header("Location: " . BASE_URL . "views/login.php");
                break;
        }
        exit;
    }
}
