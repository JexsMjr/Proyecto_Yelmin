<?php
require_once __DIR__ . '/../../config/config.php';

// Validar que el usuario tenga el rol de 'mesero'
checkRole('mesero');

$mesero_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';

// Cargar todas las mesas para la lista
try {
    $stmt = $pdo->query("SELECT * FROM mesas ORDER BY numero ASC");
    $mesas = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = 'Error al cargar mesas: ' . $e->getMessage();
}

// Cargar platos disponibles en el menú
try {
    $stmt = $pdo->query("SELECT * FROM platos WHERE disponible = TRUE ORDER BY nombre ASC");
    $platos = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = 'Error al cargar el menú: ' . $e->getMessage();
}

// Procesar el pedido tomado por el mesero
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'place_order') {
    $mesa_id = (int)$_POST['mesa_id'];
    $cantidades = $_POST['cantidad']; // Array de plato_id => cantidad
    $notas = $_POST['notas']; // Array de plato_id => notas

    if (empty($mesa_id)) {
        $error_message = 'Por favor, selecciona una mesa para el pedido.';
    } else {
        // Filtrar platos pedidos (cantidad > 0)
        $items_pedidos = [];
        foreach ($cantidades as $plato_id => $cantidad) {
            $cantidad = (int)$cantidad;
            if ($cantidad > 0) {
                $items_pedidos[] = [
                    'plato_id' => (int)$plato_id,
                    'cantidad' => $cantidad,
                    'notas' => isset($notas[$plato_id]) ? trim($notas[$plato_id]) : ''
                ];
            }
        }

        if (empty($items_pedidos)) {
            $error_message = 'Debes ordenar al menos un plato.';
        } else {
            // INICIAR TRANSACCIÓN SQL
            try {
                $pdo->beginTransaction();

                // 1. Crear el Pedido Principal (Asociado a la mesa y registrado por el mesero)
                $stmt = $pdo->prepare("INSERT INTO pedidos (mesa_id, mesero_id, estado) VALUES (?, ?, 'recibido')");
                $stmt->execute([$mesa_id, $mesero_id]);
                $pedido_id = $pdo->lastInsertId();

                // Cambiar el estado de la mesa a "ocupada"
                $stmt_mesa = $pdo->prepare("UPDATE mesas SET estado = 'ocupada' WHERE id = ?");
                $stmt_mesa->execute([$mesa_id]);

                // 2. Insertar cada plato solicitado en detalle_pedidos.
                $stmt_detalle = $pdo->prepare("INSERT INTO detalle_pedidos (pedido_id, plato_id, cantidad, notas) VALUES (?, ?, ?, ?)");
                foreach ($items_pedidos as $item) {
                    $stmt_detalle->execute([
                        $pedido_id,
                        $item['plato_id'],
                        $item['cantidad'],
                        $item['notas']
                    ]);
                }

                $pdo->commit();
                $success_message = '¡Pedido de mesa tomado exitosamente y enviado a cocina!';
                
                // Redirigir al dashboard tras 2 segundos
                header("Refresh: 2; url=dashboard.php");
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error_message = $e->getMessage();
                
                // Extraer el mensaje del trigger si aplica
                if (strpos($error_message, 'SQLSTATE[45000]') !== false) {
                    $parts = explode(':', $error_message);
                    $error_message = end($parts);
                }
            }
        }
    }
}

$page_title = "Tomar Pedido de Mesa";
include_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 2rem;">
    <a href="dashboard.php" style="color: var(--primary); text-decoration: none; font-weight: 500;"><i class="fa-solid fa-arrow-left"></i> Volver al Panel</a>
    <h2 style="margin-top: 1rem;">Tomar Pedido Físico</h2>
    <p style="color: var(--text-secondary);">Selecciona la mesa asignada y los platos ordenados por los clientes.</p>
</div>

<?php if (!empty($error_message)): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-circle-xmark"></i> <?php echo htmlspecialchars(trim($error_message)); ?>
    </div>
<?php endif; ?>

<?php if (!empty($success_message)): ?>
    <div class="alert alert-success">
        <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success_message); ?>
    </div>
<?php endif; ?>

<form action="" method="POST" novalidate>
    <input type="hidden" name="action" value="place_order">

    <div class="card" style="margin-bottom: 2rem;">
        <h3 style="margin-bottom: 1rem;"><i class="fa-solid fa-map-pin text-primary"></i> Asignación de Mesa</h3>
        <div class="form-group" style="max-width: 400px; margin-bottom: 0;">
            <label for="mesa_id" class="form-label">Mesa Comensal</label>
            <select id="mesa_id" name="mesa_id" class="form-control form-select" required>
                <option value="">-- Selecciona mesa --</option>
                <?php foreach ($mesas as $mesa): ?>
                    <option value="<?php echo $mesa['id']; ?>" <?php echo $mesa['estado'] === 'ocupada' ? 'disabled style="color:var(--text-muted);"' : ''; ?>>
                        Mesa <?php echo htmlspecialchars($mesa['numero']); ?> (Capacidad: <?php echo $mesa['capacidad']; ?> - <?php echo ucfirst($mesa['estado']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Menú del Día -->
    <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-utensils text-primary"></i> Menú de Comidas</h3>
    
    <div class="dashboard-grid" style="margin-bottom: 2rem;">
        <?php foreach ($platos as $plato): ?>
            <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                        <h4 style="font-size: 1.25rem; font-weight: 600;"><?php echo htmlspecialchars($plato['nombre']); ?></h4>
                        <span style="color: var(--primary); font-size: 1.25rem; font-weight: 700;">$<?php echo number_format($plato['precio'], 2); ?></span>
                    </div>
                    
                    <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">
                        <?php echo htmlspecialchars($plato['descripcion']); ?>
                    </p>
                </div>
                
                <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: auto;">
                    <div class="form-group" style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <label for="cant_<?php echo $plato['id']; ?>" class="form-label" style="margin-bottom: 0;">Cantidad:</label>
                        <input type="number" id="cant_<?php echo $plato['id']; ?>" name="cantidad[<?php echo $plato['id']; ?>]" class="form-control" value="0" min="0" max="15" style="width: 80px; text-align: center;">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 0;">
                        <input type="text" name="notas[<?php echo $plato['id']; ?>]" class="form-control" placeholder="Notas del cliente" style="font-size: 0.85rem;">
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div style="display: flex; justify-content: flex-end; gap: 1rem;">
        <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-paper-plane"></i> Tomar Orden y Enviar
        </button>
    </div>
</form>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
