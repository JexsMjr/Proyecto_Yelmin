<?php
require_once __DIR__ . '/../../config/config.php';

// Validar que el usuario tenga el rol de 'cocinero'
checkRole('cocinero');

$error_message = '';
$success_message = '';

// Procesar actualización de estado del pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $pedido_id = (int)$_POST['pedido_id'];
    $nuevo_estado = $_POST['nuevo_estado'];
    
    if (in_array($nuevo_estado, ['en_preparacion', 'listo'])) {
        try {
            $stmt = $pdo->prepare("UPDATE pedidos SET estado = ? WHERE id = ?");
            $stmt->execute([$nuevo_estado, $pedido_id]);
            $success_message = 'Estado del pedido actualizado con éxito.';
        } catch (PDOException $e) {
            $error_message = 'Error al actualizar el estado: ' . $e->getMessage();
        }
    }
}

// Cargar pedidos activos (no facturados y no cancelados)
try {
    // Obtener los pedidos ordenados por fecha
    $stmt = $pdo->query("
        SELECT p.*, m.numero AS numero_mesa 
        FROM pedidos p 
        JOIN mesas m ON p.mesa_id = m.id 
        WHERE p.estado IN ('recibido', 'en_preparacion') 
        ORDER BY p.fecha_pedido ASC
    ");
    $pedidos = $stmt->fetchAll();

    // Obtener los detalles de los platos para cada pedido activo
    $pedidos_tickets = [];
    foreach ($pedidos as $pedido) {
        $stmt_detalle = $pdo->prepare("
            SELECT dp.*, pl.nombre AS nombre_plato 
            FROM detalle_pedidos dp 
            JOIN platos pl ON dp.plato_id = pl.id 
            WHERE dp.pedido_id = ?
        ");
        $stmt_detalle->execute([$pedido['id']]);
        $pedido['items'] = $stmt_detalle->fetchAll();
        $pedidos_tickets[] = $pedido;
    }
} catch (PDOException $e) {
    $error_message = 'Error al cargar los pedidos de cocina: ' . $e->getMessage();
}

$page_title = "Pantalla de Cocina";
include_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h2><i class="fa-solid fa-fire-burner text-primary"></i> Pantalla de Cocina Activa</h2>
        <p style="color: var(--text-secondary);">Controla y actualiza el estado de preparación de los pedidos en tiempo real.</p>
    </div>
    
    <!-- Botón para recargar pantalla y ver nuevos pedidos -->
    <a href="dashboard.php" class="btn btn-secondary"><i class="fa-solid fa-rotate"></i> Actualizar Pantalla</a>
</div>

<?php if (!empty($error_message)): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-circle-xmark"></i> <?php echo htmlspecialchars($error_message); ?>
    </div>
<?php endif; ?>

<?php if (!empty($success_message)): ?>
    <div class="alert alert-success">
        <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success_message); ?>
    </div>
<?php endif; ?>

<!-- Tickets de Cocina -->
<div class="dashboard-grid">
    <?php if (empty($pedidos_tickets)): ?>
        <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 4rem 0;">
            <div style="font-size: 3.5rem; color: var(--text-muted); margin-bottom: 1rem;">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <h3 style="color: var(--text-primary);">¡Cocina al día!</h3>
            <p style="color: var(--text-secondary); margin-top: 0.5rem;">No hay pedidos pendientes por preparar en este momento.</p>
        </div>
    <?php else: ?>
        <?php foreach ($pedidos_tickets as $ticket): ?>
            <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; border-left: 5px solid <?php echo $ticket['estado'] === 'en_preparacion' ? 'var(--warning)' : 'var(--info)'; ?>;">
                <div>
                    <!-- Encabezado del Ticket -->
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px dashed var(--border-color); padding-bottom: 0.75rem;">
                        <span style="font-size: 1.15rem; font-weight: 700; color: var(--text-primary);">
                            MESA <?php echo htmlspecialchars($ticket['numero_mesa']); ?>
                        </span>
                        <span style="font-size: 0.8rem; color: var(--text-muted);">
                            ID: #<?php echo $ticket['id']; ?> | <?php echo date('H:i', strtotime($ticket['fecha_pedido'])); ?>
                        </span>
                    </div>

                    <!-- Estado actual badge -->
                    <div style="margin-bottom: 1.5rem;">
                        <?php if ($ticket['estado'] === 'recibido'): ?>
                            <span class="badge badge-info"><i class="fa-solid fa-circle-down"></i> Recibido</span>
                        <?php elseif ($ticket['estado'] === 'en_preparacion'): ?>
                            <span class="badge badge-warning"><i class="fa-solid fa-spinner fa-spin"></i> En Preparación</span>
                        <?php endif; ?>
                    </div>

                    <!-- Detalles de los Platos -->
                    <ul style="list-style: none; margin-bottom: 2rem;">
                        <?php foreach ($ticket['items'] as $item): ?>
                            <li style="margin-bottom: 0.75rem; border-bottom: 1px solid rgba(255,255,255,0.02); padding-bottom: 0.5rem;">
                                <div style="display: flex; justify-content: space-between;">
                                    <strong style="color: var(--text-primary);"><?php echo $item['cantidad']; ?>x <?php echo htmlspecialchars($item['nombre_plato']); ?></strong>
                                </div>
                                <?php if (!empty($item['notas'])): ?>
                                    <p style="font-size: 0.8rem; color: var(--primary); font-style: italic; margin-top: 0.25rem;">
                                        <i class="fa-regular fa-comment"></i> "<?php echo htmlspecialchars($item['notas']); ?>"
                                    </p>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Acciones del Cocinero -->
                <div style="border-top: 1px solid var(--border-color); padding-top: 1rem;">
                    <form action="" method="POST" style="width: 100%;">
                        <input type="hidden" name="pedido_id" value="<?php echo $ticket['id']; ?>">
                        
                        <?php if ($ticket['estado'] === 'recibido'): ?>
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="nuevo_estado" value="en_preparacion">
                            <button type="submit" class="btn btn-warning" style="width: 100%;">
                                <i class="fa-solid fa-kitchen-set"></i> Cocinar
                            </button>
                        <?php elseif ($ticket['estado'] === 'en_preparacion'): ?>
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="nuevo_estado" value="listo">
                            <button type="submit" class="btn btn-success" style="width: 100%;">
                                <i class="fa-solid fa-check-double"></i> Terminar Plato
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
