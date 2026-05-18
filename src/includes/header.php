<?php
require_once __DIR__ . '/../config/config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . " - SIGA Milano" : "SIGA Milano - Sistema Gastronómico"; ?></title>
    <!-- Estilos de la aplicación -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
    <!-- Iconos de FontAwesome para dar un toque visual premium -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    
    <!-- Barra de Navegación Glassmorphism -->
    <nav class="navbar">
        <div class="container">
            <a href="<?php echo BASE_URL; ?>" class="brand">
                <i class="fa-solid fa-utensils text-primary"></i> SIGA <span>Milano</span>
            </a>
            <ul class="nav-menu">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- Opciones de Navegación según el Rol -->
                    <?php if ($_SESSION['user_role'] === 'administrador'): ?>
                        <li><a href="<?php echo BASE_URL; ?>views/admin/dashboard.php" class="nav-link"><i class="fa-solid fa-chart-line"></i> Dashboard</a></li>
                        <li><a href="<?php echo BASE_URL; ?>views/admin/inventario.php" class="nav-link"><i class="fa-solid fa-boxes-stacked"></i> Inventario</a></li>
                        <li><a href="<?php echo BASE_URL; ?>views/admin/menu.php" class="nav-link"><i class="fa-solid fa-burger"></i> Menú</a></li>
                        <li><a href="<?php echo BASE_URL; ?>views/admin/reportes.php" class="nav-link"><i class="fa-solid fa-file-invoice-dollar"></i> Reportes</a></li>
                    <?php elseif ($_SESSION['user_role'] === 'cocinero'): ?>
                        <li><a href="<?php echo BASE_URL; ?>views/cocina/dashboard.php" class="nav-link"><i class="fa-solid fa-fire-burner"></i> Cocina Activa</a></li>
                    <?php elseif ($_SESSION['user_role'] === 'mesero'): ?>
                        <li><a href="<?php echo BASE_URL; ?>views/mesero/dashboard.php" class="nav-link"><i class="fa-solid fa-receipt"></i> Pedidos</a></li>
                        <li><a href="<?php echo BASE_URL; ?>views/mesero/mesas.php" class="nav-link"><i class="fa-solid fa-table"></i> Mesas</a></li>
                    <?php elseif ($_SESSION['user_role'] === 'cliente'): ?>
                        <li><a href="<?php echo BASE_URL; ?>views/cliente/dashboard.php" class="nav-link"><i class="fa-solid fa-house"></i> Inicio</a></li>
                        <li><a href="<?php echo BASE_URL; ?>views/cliente/reserva.php" class="nav-link"><i class="fa-solid fa-calendar-days"></i> Reservas</a></li>
                        <li><a href="<?php echo BASE_URL; ?>views/cliente/pedido.php" class="nav-link"><i class="fa-solid fa-pizza-slice"></i> Ordenar</a></li>
                    <?php endif; ?>
                    
                    <!-- Información de Perfil y Cierre de Sesión -->
                    <li>
                        <span style="color: var(--text-secondary); margin-right: 0.5rem; font-size: 0.9rem;">
                            <i class="fa-regular fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?> (<?php echo ucfirst($_SESSION['user_role']); ?>)
                        </span>
                    </li>
                    <li><a href="<?php echo BASE_URL; ?>views/logout.php" class="btn btn-secondary btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Salir</a></li>
                <?php else: ?>
                    <!-- Opciones para Invitados -->
                    <li><a href="<?php echo BASE_URL; ?>views/login.php" class="nav-link"><i class="fa-solid fa-right-to-bracket"></i> Iniciar Sesión</a></li>
                    <li><a href="<?php echo BASE_URL; ?>views/register.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-user-plus"></i> Registrarse</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    
    <!-- Contenedor Principal Abierto (Se cerrará en footer.php) -->
    <main style="flex: 1; padding: 2rem 0;">
        <div class="container animate-fade-in">
