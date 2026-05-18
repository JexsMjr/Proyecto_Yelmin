<?php
require_once __DIR__ . '/../../config/config.php';

// Validar que el usuario tenga el rol de 'cliente'
checkRole('cliente');

$user_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';

// Simular escaneo de QR mediante parámetro GET "mesa"
$mesa_preseleccionada_numero = isset($_GET['mesa']) ? (int)$_GET['mesa'] : null;
$mesa_preseleccionada_id = null;

// Cargar todas las mesas para la lista
try {
    $stmt = $pdo->query("SELECT * FROM mesas ORDER BY numero ASC");
    $mesas = $stmt->fetchAll();
    
    // Si se pasó un número de mesa por GET, encontrar su ID correspondiente
    if ($mesa_preseleccionada_numero !== null) {
        foreach ($mesas as $m) {
            if ($m['numero'] === $mesa_preseleccionada_numero) {
                $mesa_preseleccionada_id = $m['id'];
                break;
            }
        }
    }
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

// Procesar el pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'place_order') {
    $mesa_id = (int)$_POST['mesa_id'];
    $cantidades = $_POST['cantidad']; // Array de plato_id => cantidad
    $notas = $_POST['notas']; // Array de plato_id => notas

    if (empty($mesa_id)) {
        $error_message = 'Por favor, selecciona una mesa para realizar tu pedido.';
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
            $error_message = 'Debes pedir al menos un plato.';
        } else {
            // INICIAR TRANSACCIÓN SQL
            // Esto garantiza que si falla la resta de stock de algún ingrediente por medio de los triggers,
            // todo el pedido se deshace (rollback) y no se crean filas inconsistentes.
            try {
                $pdo->beginTransaction();

                // 1. Crear el Pedido Principal (Asociado a la mesa y cliente)
                $stmt = $pdo->prepare("INSERT INTO pedidos (mesa_id, cliente_id, estado) VALUES (?, ?, 'recibido')");
                $stmt->execute([$mesa_id, $user_id]);
                $pedido_id = $pdo->lastInsertId();

                // Cambiar el estado de la mesa a "ocupada"
                $stmt_mesa = $pdo->prepare("UPDATE mesas SET estado = 'ocupada' WHERE id = ?");
                $stmt_mesa->execute([$mesa_id]);

                // 2. Insertar cada plato solicitado en detalle_pedidos.
                // Aquí se disparará el trigger 'trg_descontar_inventario_insert' por cada plato.
                $stmt_detalle = $pdo->prepare("INSERT INTO detalle_pedidos (pedido_id, plato_id, cantidad, notas) VALUES (?, ?, ?, ?)");
                foreach ($items_pedidos as $item) {
                    $stmt_detalle->execute([
                        $pedido_id,
                        $item['plato_id'],
                        $item['cantidad'],
                        $item['notas']
                    ]);
                }

                // Si todo fue bien, guardamos los cambios en la base de datos
                $pdo->commit();
                $success_message = '¡Tu pedido ha sido recibido y enviado a la cocina!';
                
                // Redirigir al dashboard tras 2 segundos
                header("Refresh: 2; url=dashboard.php");
            } catch (PDOException $e) {
                // Si ocurre algún fallo (por ejemplo, trigger lanza señal de stock insuficiente), revertimos todo.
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
$page_title = "Realizar Pedido";
include_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 2rem;">
    <a href="dashboard.php" style="color: var(--primary); text-decoration: none; font-weight: 500;"><i class="fa-solid fa-arrow-left"></i> Volver al Panel</a>
    
    <?php if ($mesa_preseleccionada_numero !== null): ?>
        <h2 style="margin-top: 1rem;">Pedir desde Mesa N° <?php echo htmlspecialchars($mesa_preseleccionada_numero); ?></h2>
        <p style="color: var(--text-secondary);">Código QR validado con éxito. Arma tu orden a continuación.</p>
    <?php else: ?>
        <h2 style="margin-top: 1rem;">Toma de Orden Digital</h2>
        <p style="color: var(--text-secondary);">Selecciona tu número de mesa y los platos que deseas ordenar.</p>
    <?php endif; ?>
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
        <h3 style="margin-bottom: 1rem;"><i class="fa-solid fa-map-pin text-primary"></i> Ubicación del Cliente</h3>
        <div class="form-group" style="max-width: 400px; margin-bottom: 0;">
            <label for="mesa_id" class="form-label">Número de Mesa</label>
            <?php if ($mesa_preseleccionada_id !== null): ?>
                <!-- Si fue por QR, bloquear campo y enviar ID en hidden -->
                <input type="hidden" name="mesa_id" value="<?php echo $mesa_preseleccionada_id; ?>">
                <input type="text" class="form-control" value="Mesa <?php echo htmlspecialchars($mesa_preseleccionada_numero); ?>" readonly style="background-color: rgba(255,255,255,0.02); color: var(--text-secondary);">
            <?php else: ?>
                <select id="mesa_id" name="mesa_id" class="form-control form-select" required>
                    <option value="">-- Selecciona tu mesa --</option>
                    <?php foreach ($mesas as $mesa): ?>
                        <option value="<?php echo $mesa['id']; ?>">Mesa <?php echo htmlspecialchars($mesa['numero']); ?> (Estado: <?php echo htmlspecialchars($mesa['estado']); ?>)</option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>
    </div>

    <!-- Menú del Día -->
    <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-utensils text-primary"></i> Menú de Hoy</h3>
    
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
                
                <!-- Campos para ordenar -->
                <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: auto;">
                    <div class="form-group" style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <label for="cant_<?php echo $plato['id']; ?>" class="form-label" style="margin-bottom: 0;">Cantidad:</label>
                        <input type="number" id="cant_<?php echo $plato['id']; ?>" name="cantidad[<?php echo $plato['id']; ?>]" class="form-control" value="0" min="0" max="10" style="width: 80px; text-align: center;">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 0;">
                        <input type="text" name="notas[<?php echo $plato['id']; ?>]" class="form-control" placeholder="Notas (ej. sin cebolla, bien cocido)" style="font-size: 0.85rem;">
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div style="display: flex; justify-content: flex-end; gap: 1rem;">
        <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-paper-plane"></i> Enviar Pedido a Cocina
        </button>
    </div>
</form>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
