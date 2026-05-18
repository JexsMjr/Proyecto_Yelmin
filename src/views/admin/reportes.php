<?php
require_once __DIR__ . '/../../config/config.php';

// Validar que el usuario tenga el rol de 'administrador'
checkRole('administrador');

$error_message = '';
$totals = ['subtotal' => 0, 'impuestos' => 0, 'propina' => 0, 'total' => 0];
$facturas = [];
$metodos_pago = ['efectivo' => 0, 'tarjeta' => 0, 'pago_movil' => 0];

try {
    // 1. Obtener totales históricos acumulados
    $stmt_totales = $pdo->query("SELECT SUM(subtotal) as sub, SUM(impuestos) as imp, SUM(propina) as prop, SUM(total) as tot FROM facturas");
    $res_totales = $stmt_totales->fetch();
    if ($res_totales['tot'] !== null) {
        $totals = [
            'subtotal' => (float)$res_totales['sub'],
            'impuestos' => (float)$res_totales['imp'],
            'propina' => (float)$res_totales['prop'],
            'total' => (float)$res_totales['tot']
        ];
    }

    // 2. Historial completo de facturas
    $stmt_facturas = $pdo->query("
        SELECT f.*, m.numero AS numero_mesa, u.nombre AS nombre_cliente 
        FROM facturas f
        JOIN pedidos p ON f.pedido_id = p.id
        JOIN mesas m ON p.mesa_id = m.id
        LEFT JOIN usuarios u ON p.cliente_id = u.id
        ORDER BY f.fecha_emision DESC
    ");
    $facturas = $stmt_facturas->fetchAll();

    // 3. Distribución por método de pago
    $stmt_metodos = $pdo->query("SELECT metodo_pago, COUNT(*) as cantidad FROM facturas GROUP BY metodo_pago");
    while ($row = $stmt_metodos->fetch()) {
        $metodos_pago[$row['metodo_pago']] = (int)$row['cantidad'];
    }

} catch (PDOException $e) {
    $error_message = 'Error al generar los reportes financieros: ' . $e->getMessage();
}

$page_title = "Reportes de Ventas";
include_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 2rem;">
    <a href="dashboard.php" style="color: var(--primary); text-decoration: none; font-weight: 500;"><i class="fa-solid fa-arrow-left"></i> Volver al Panel</a>
    <h2 style="margin-top: 1rem;"><i class="fa-solid fa-file-invoice-dollar text-primary"></i> Finanzas y Facturación Electrónica</h2>
    <p style="color: var(--text-secondary);">Análisis financiero detallado y registro de comprobantes de pago emitidos.</p>
</div>

<?php if (!empty($error_message)): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-circle-xmark"></i> <?php echo htmlspecialchars($error_message); ?>
    </div>
<?php endif; ?>

<!-- Resumen Financiero Histórico -->
<div class="dashboard-grid" style="margin-bottom: 3rem;">
    <!-- Facturación Neta -->
    <div class="card" style="border-left: 5px solid var(--info);">
        <p style="color: var(--text-secondary); font-size: 0.9rem; text-transform: uppercase; font-weight: 600;">Subtotal Neto</p>
        <h3 style="font-size: 2rem; font-weight: 700; margin-top: 0.5rem;">$<?php echo number_format($totals['subtotal'], 2); ?></h3>
        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 1rem;">Monto bruto acumulado antes de impuestos y propinas.</p>
    </div>

    <!-- Impuestos Recaudados -->
    <div class="card" style="border-left: 5px solid var(--warning);">
        <p style="color: var(--text-secondary); font-size: 0.9rem; text-transform: uppercase; font-weight: 600;">IVA Recaudado (15%)</p>
        <h3 style="font-size: 2rem; font-weight: 700; margin-top: 0.5rem;">$<?php echo number_format($totals['impuestos'], 2); ?></h3>
        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 1rem;">Impuestos fiscales del 15% declarados por ley.</p>
    </div>

    <!-- Propinas -->
    <div class="card" style="border-left: 5px solid var(--primary);">
        <p style="color: var(--text-secondary); font-size: 0.9rem; text-transform: uppercase; font-weight: 600;">Total Propinas</p>
        <h3 style="font-size: 2rem; font-weight: 700; margin-top: 0.5rem; color: var(--primary);">$<?php echo number_format($totals['propina'], 2); ?></h3>
        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 1rem;">Monto destinado a la bonificación de los meseros.</p>
    </div>

    <!-- Facturación Total -->
    <div class="card" style="border-left: 5px solid var(--success); background-color: rgba(16, 185, 129, 0.02);">
        <p style="color: var(--text-secondary); font-size: 0.9rem; text-transform: uppercase; font-weight: 600;">Recaudación Total</p>
        <h3 style="font-size: 2rem; font-weight: 700; margin-top: 0.5rem; color: var(--success);">$<?php echo number_format($totals['total'], 2); ?></h3>
        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 1rem;">Monto neto total que ingresó a caja (Incluye IVA y Propinas).</p>
    </div>
</div>

<div class="dashboard-grid" style="align-items: start;">
    <!-- Log de Comprobantes Emitidos -->
    <div class="card" style="grid-column: span 2;">
        <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-list text-primary"></i> Registro de Facturas Emitidas</h3>
        
        <?php if (empty($facturas)): ?>
            <p style="color: var(--text-secondary); text-align: center; padding: 2rem 0;">No se han emitido facturas en el sistema todavía.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>N° Factura</th>
                            <th>Mesa</th>
                            <th>Cliente</th>
                            <th>Fecha Emisión</th>
                            <th>Método</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($facturas as $f): ?>
                            <tr>
                                <td><strong>000-00<?php echo $f['id']; ?></strong></td>
                                <td>Mesa <?php echo htmlspecialchars($f['numero_mesa']); ?></td>
                                <td><?php echo $f['nombre_cliente'] ? htmlspecialchars($f['nombre_cliente']) : 'Comensal General'; ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($f['fecha_emision'])); ?></td>
                                <td><span class="badge badge-info"><?php echo str_replace('_', ' ', $f['metodo_pago']); ?></span></td>
                                <td><strong style="color: var(--success);">$<?php echo number_format($f['total'], 2); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Métodos de Pago Distribución -->
    <div class="card" style="grid-column: span 1;">
        <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-chart-pie text-primary"></i> Canales de Pago</h3>
        
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                <span style="color: var(--text-secondary);"><i class="fa-solid fa-money-bill-wave" style="color: var(--success); width: 20px;"></i> Efectivo:</span>
                <strong><?php echo $metodos_pago['efectivo']; ?> transacciones</strong>
            </div>
            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                <span style="color: var(--text-secondary);"><i class="fa-solid fa-credit-card" style="color: var(--info); width: 20px;"></i> Tarjeta:</span>
                <strong><?php echo $metodos_pago['tarjeta']; ?> transacciones</strong>
            </div>
            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                <span style="color: var(--text-secondary);"><i class="fa-solid fa-mobile-screen-button" style="color: var(--primary); width: 20px;"></i> Pago Móvil:</span>
                <strong><?php echo $metodos_pago['pago_movil']; ?> transacciones</strong>
            </div>
        </div>
        
        <div style="margin-top: 2rem; background-color: rgba(255,255,255,0.02); border-radius: var(--radius-md); padding: 1rem; text-align: center; color: var(--text-secondary); font-size: 0.85rem;">
            Se ha registrado un total de <strong><?php echo array_sum($metodos_pago); ?></strong> cobros en el sistema.
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
