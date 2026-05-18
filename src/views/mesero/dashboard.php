<?php
require_once __DIR__ . '/../../config/config.php';

// Validar que el usuario tenga el rol de 'mesero'
checkRole('mesero');

$error_message = '';
$success_message = '';

// Procesar cuando el mesero entrega un pedido listo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'deliver_order') {
    $pedido_id = (int)$_POST['pedido_id'];
    try {
        // Al entregarlo, podemos mantener el estado o dejarlo listo para facturación.
        // Si el estado es 'listo', y el mesero lo entrega, el pedido sigue activo hasta que se facture.
        // Opcionalmente podemos tener un estado "entregado" o directamente pasar a facturación.
        // En nuestro ENUM definimos: 'recibido', 'en_preparacion', 'listo', 'facturado', 'cancelado'.
        // Así que el siguiente paso oficial tras 'listo' es 'facturado'.
        // Sin embargo, agreguemos un mensaje confirmando que está entregado y listo para cobrar.
        $success_message = '¡Pedido entregado a la mesa! Ya puedes proceder a facturar.';
    } catch (PDOException $e) {
        $error_message = 'Error: ' . $e->getMessage();
    }
}

// Cargar estado de las mesas
try {
    $stmt = $pdo->query("SELECT * FROM mesas ORDER BY numero ASC");
    $mesas = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = 'Error al cargar mesas: ' . $e->getMessage();
}

// Cargar pedidos activos (no facturados y no cancelados)
try {
    $stmt = $pdo->query("
        SELECT p.*, m.numero AS numero_mesa, u.nombre AS nombre_cliente 
        FROM pedidos p 
        JOIN mesas m ON p.mesa_id = m.id
        LEFT JOIN usuarios u ON p.cliente_id = u.id
        WHERE p.estado IN ('recibido', 'en_preparacion', 'listo') 
        ORDER BY p.fecha_pedido DESC
    ");
    $pedidos = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = 'Error al cargar pedidos: ' . $e->getMessage();
}

$page_title = "Panel del Mesero";
include_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h2><i class="fa-solid fa-receipt text-primary"></i> Control de Pedidos y Mesas</h2>
        <p style="color: var(--text-secondary);">Administra el estado de las mesas, toma pedidos físicos y gestiona cobros.</p>
    </div>
    
    <div style="display: flex; gap: 0.5rem;">
        <a href="pedido.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Tomar Nuevo Pedido</a>
    </div>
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

<!-- Estado Visual de las Mesas -->
<div class="card" style="margin-bottom: 2.5rem;">
    <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-table-cells-large text-primary"></i> Estado de las Mesas</h3>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1rem;">
        <?php foreach ($mesas as $mesa): ?>
            <?php
                $bg_status_color = 'rgba(255, 255, 255, 0.05)';
                $border_status_color = 'var(--border-color)';
                $icon_color = 'var(--text-muted)';
                if ($mesa['estado'] === 'ocupada') {
                    $bg_status_color = 'rgba(239, 68, 68, 0.08)';
                    $border_status_color = 'var(--danger)';
                    $icon_color = 'var(--danger)';
                } elseif ($mesa['estado'] === 'reservada') {
                    $bg_status_color = 'rgba(245, 158, 11, 0.08)';
                    $border_status_color = 'var(--warning)';
                    $icon_color = 'var(--warning)';
                }
            ?>
            <div style="background: <?php echo $bg_status_color; ?>; border: 1px solid <?php echo $border_status_color; ?>; border-radius: var(--radius-md); padding: 1.25rem; text-align: center; transition: var(--transition);">
                <div style="font-size: 1.5rem; color: <?php echo $icon_color; ?>; margin-bottom: 0.5rem;">
                    <i class="fa-solid fa-chair"></i>
                </div>
                <h4 style="margin-bottom: 0.25rem;">Mesa <?php echo htmlspecialchars($mesa['numero']); ?></h4>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.5rem;">Capacidad: <?php echo htmlspecialchars($mesa['capacidad']); ?> pers.</p>
                <span class="badge <?php echo $mesa['estado'] === 'disponible' ? 'badge-success' : ($mesa['estado'] === 'ocupada' ? 'badge-danger' : 'badge-warning'); ?>">
                    <?php echo ucfirst($mesa['estado']); ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Listado de Pedidos Activos -->
<div class="card">
    <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-clock-rotate-left text-primary"></i> Pedidos Activos en Comedor</h3>
    
    <?php if (empty($pedidos)): ?>
        <p style="color: var(--text-secondary); text-align: center; padding: 2rem 0;">
            No hay ningún pedido activo en el comedor actualmente.
        </p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID Pedido</th>
                        <th>Mesa</th>
                        <th>Cliente</th>
                        <th>Hora Pedido</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pedidos as $pedido): ?>
                        <tr>
                            <td><strong>#<?php echo $pedido['id']; ?></strong></td>
                            <td>Mesa <?php echo htmlspecialchars($pedido['numero_mesa']); ?></td>
                            <td><?php echo $pedido['nombre_cliente'] ? htmlspecialchars($pedido['nombre_cliente']) : '<span style="color: var(--text-muted);">Comensal físico</span>'; ?></td>
                            <td><?php echo date('H:i d/m/Y', strtotime($pedido['fecha_pedido'])); ?></td>
                            <td>
                                <?php if ($pedido['estado'] === 'recibido'): ?>
                                    <span class="badge badge-info"><i class="fa-solid fa-inbox"></i> Recibido</span>
                                <?php elseif ($pedido['estado'] === 'en_preparacion'): ?>
                                    <span class="badge badge-warning"><i class="fa-solid fa-kitchen-set"></i> En Cocina</span>
                                <?php elseif ($pedido['estado'] === 'listo'): ?>
                                    <span class="badge badge-success" style="animation: pulse 1.5s infinite;"><i class="fa-solid fa-bell"></i> ¡LISTO PARA SERVIR!</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 0.5rem;">
                                    <?php if ($pedido['estado'] === 'listo'): ?>
                                        <form action="" method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="deliver_order">
                                            <input type="hidden" name="pedido_id" value="<?php echo $pedido['id']; ?>">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fa-solid fa-mug-hot"></i> Servido
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <a href="cobrar.php?pedido_id=<?php echo $pedido['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-file-invoice-dollar"></i> Cobrar y Facturar
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<style>
@keyframes pulse {
    0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); }
    70% { transform: scale(1.02); box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
    100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}
</style>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
