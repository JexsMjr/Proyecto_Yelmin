<?php
// Configuración de la conexión a la base de datos MySQL/MariaDB en XAMPP

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Por defecto en XAMPP, el usuario root no tiene contraseña
define('DB_NAME', 'siga_milano');
define('DB_PORT', '3306');

try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // En producción es mejor no mostrar el mensaje de error directamente, pero en desarrollo es ideal
    die("Error crítico de conexión a la base de datos: " . $e->getMessage());
}
