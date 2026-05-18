<?php
require_once __DIR__ . '/../../config/config.php';

// Validar que el usuario tenga el rol de 'administrador'
checkRole('administrador');

$error_message = '';
$ventas_hoy = 0.00;
$ingredientes_alerta = 0;
$reservas_activas = 0;

try {
    // 1. Calcular ingresos de hoy
    $stmt = $pdo->query("SELECT SUM(total) FROM facturas WHERE DATE(fecha_emision) = CURDATE()");
    $ventas_hoy = (float)$stmt->fetchColumn();

    // 2. Contar ingredientes bajo el stock mínimo (alerta de stock mínimo)
    $stmt_ing = $pdo->query("SELECT COUNT(*) FROM ingredientes WHERE stock_actual <= stock_minimo");
    $ingredientes_alerta = (int)$stmt_ing->fetchColumn();

    // 3. Contar reservas activas de hoy
    $stmt_res = $pdo->query("SELECT COUNT(*) FROM reservas WHERE fecha_reserva = CURDATE() AND estado = 'activa'");
    $reservas_activas = (int)$stmt_res->fetchColumn();

} catch (PDOException $e) {
    $error_message = 'Error al cargar las métricas administrativas: ' . $e->getMessage();
}

$page_title = "Panel de Administración";
include_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 2.5rem;">
    <h2>Panel de Administración - SIGA Milano</h2>
    <p style="color: var(--text-secondary);">Supervisa el estado del restaurante, el inventario de ingredientes y los reportes de facturación.</p>
</div>

<?php if (!empty($error_message)): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-circle-xmark"></i> <?php echo htmlspecialchars($error_message); ?>
    </div>
<?php endif; ?>

<!-- Resumen Operativo (KPIs) -->
<div class="dashboard-grid" style="margin-bottom: 3rem;">
    <!-- Ventas de Hoy -->
    <div class="card" style="border-left: 5px solid var(--success);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <p style="color: var(--text-secondary); font-size: 0.9rem; text-transform: uppercase; font-weight: 600;">Ingresos de Hoy</p>
                <h3 style="font-size: 2.25rem; font-weight: 700; margin-top: 0.5rem; color: var(--success);">$<?php echo number_format($ventas_hoy, 2); ?></h3>
            </div>
            <div style="font-size: 2.5rem; color: var(--success); opacity: 0.8;">
                <i class="fa-solid fa-scale-balanced"></i>
            </div>
        </div>
        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 1rem;">Calculado en tiempo real de facturas cobradas hoy.</p>
    </div>

    <!-- Alertas de Stock Mínimo -->
    <div class="card" style="border-left: 5px solid <?php echo $ingredientes_alerta > 0 ? 'var(--danger)' : 'var(--border-color)'; ?>;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <p style="color: var(--text-secondary); font-size: 0.9rem; text-transform: uppercase; font-weight: 600;">Alertas de Stock</p>
                <h3 style="font-size: 2.25rem; font-weight: 700; margin-top: 0.5rem; color: <?php echo $ingredientes_alerta > 0 ? 'var(--danger)' : 'var(--text-primary)'; ?>;">
                    <?php echo $ingredientes_alerta; ?>
                </h3>
            </div>
            <div style="font-size: 2.5rem; color: <?php echo $ingredientes_alerta > 0 ? 'var(--danger)' : 'var(--text-muted)'; ?>; opacity: 0.8;">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </div>
        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 1rem;">
            <?php echo $ingredientes_alerta > 0 ? 'Hay ingredientes por debajo del stock mínimo.' : 'Inventario con stock saludable.'; ?>
        </p>
    </div>

    <!-- Reservas de Hoy -->
    <div class="card" style="border-left: 5px solid var(--primary);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <p style="color: var(--text-secondary); font-size: 0.9rem; text-transform: uppercase; font-weight: 600;">Reservas para Hoy</p>
                <h3 style="font-size: 2.25rem; font-weight: 700; margin-top: 0.5rem; color: var(--primary);"><?php echo $reservas_activas; ?></h3>
            </div>
            <div style="font-size: 2.5rem; color: var(--primary); opacity: 0.8;">
                <i class="fa-solid fa-calendar-day"></i>
            </div>
        </div>
        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 1rem;">Comensales esperados según el módulo de reservas.</p>
    </div>
</div>

<!-- Opciones Administrativas -->
<h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-gears text-primary"></i> Accesos Rápidos del Sistema</h3>
<div class="dashboard-grid">
    <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; gap: 1rem;">
        <div>
            <h4>Control de Inventario</h4>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-top: 0.5rem;">
                Administra ingredientes, añade stock, ajusta cantidades mínimas y visualiza el reporte de insumos críticos.
            </p>
        </div>
        <a href="inventario.php" class="btn btn-primary" style="width: 100%;"><i class="fa-solid fa-boxes-stacked"></i> Ir al Inventario</a>
    </div>

    <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; gap: 1rem;">
        <div>
            <h4>Diseño del Menú</h4>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-top: 0.5rem;">
                Agrega nuevos platos al menú, define sus precios y configura recetas específicas vinculando los ingredientes.
            </p>
        </div>
        <a href="menu.php" class="btn btn-primary" style="width: 100%;"><i class="fa-solid fa-burger"></i> Configurar Platos</a>
    </div>

    <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; gap: 1rem;">
        <div>
            <h4>Reportes de Ventas</h4>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-top: 0.5rem;">
                Visualiza el historial detallado de facturación, desglose por métodos de pago y métricas de rendimiento del negocio.
            </p>
        </div>
        <a href="reportes.php" class="btn btn-primary" style="width: 100%;"><i class="fa-solid fa-file-invoice-dollar"></i> Ver Finanzas</a>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
