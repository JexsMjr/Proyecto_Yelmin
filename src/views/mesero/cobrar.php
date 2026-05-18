<?php
require_once __DIR__ . '/../../config/config.php';

// Validar que el usuario tenga el rol de 'mesero'
checkRole('mesero');

$error_message = '';
$success_message = '';
$pedido = null;
$items = [];
$subtotal = 0;
$impuestos = 0;
$total = 0;
$factura_emitida = null;

// Obtener el ID del pedido a cobrar
$pedido_id = isset($_GET['pedido_id']) ? (int)$_GET['pedido_id'] : null;

if (!$pedido_id) {
    header("Location: dashboard.php");
    exit;
}

try {
    // 1. Cargar datos del pedido
    $stmt = $pdo->prepare("
        SELECT p.*, m.numero AS numero_mesa, u.nombre AS nombre_cliente 
        FROM pedidos p 
        JOIN mesas m ON p.mesa_id = m.id
        LEFT JOIN usuarios u ON p.cliente_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$pedido_id]);
    $pedido = $stmt->fetch();

    if (!$pedido) {
        $error_message = 'El pedido especificado no existe.';
    } else {
        // Verificar si ya tiene factura emitida
        $stmt_fact = $pdo->prepare("SELECT * FROM facturas WHERE pedido_id = ?");
        $stmt_fact->execute([$pedido_id]);
        $factura_emitida = $stmt_fact->fetch();
        
        // 2. Cargar platos asociados al pedido
        $stmt_items = $pdo->prepare("
            SELECT dp.*, pl.nombre AS nombre_plato, pl.precio 
            FROM detalle_pedidos dp 
            JOIN platos pl ON dp.plato_id = pl.id 
            WHERE dp.pedido_id = ?
        ");
        $stmt_items->execute([$pedido_id]);
        $items = $stmt_items->fetchAll();

        // 3. Calcular subtotal
        foreach ($items as $item) {
            $subtotal += $item['cantidad'] * $item['precio'];
        }
        
        // 15% de impuestos (IVA)
        $impuestos = $subtotal * 0.15;
    }
} catch (PDOException $e) {
    $error_message = 'Error en la base de datos: ' . $e->getMessage();
}

// Procesar el pago y generación de factura
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_billing') {
    $metodo_pago = $_POST['metodo_pago'];
    $propina = isset($_POST['propina']) ? (float)$_POST['propina'] : 0.00;
    
    if ($propina < 0) {
        $error_message = 'La propina no puede ser un valor negativo.';
    } elseif (!in_array($metodo_pago, ['efectivo', 'tarjeta', 'pago_movil'])) {
        $error_message = 'Selecciona un método de pago válido.';
    } else {
        try {
            // INICIAR TRANSACCIÓN SQL
            $pdo->beginTransaction();

            // RE-VERIFICAR QUE NO HAYA SIDO FACTURADO
            $stmt_check = $pdo->prepare("SELECT id FROM facturas WHERE pedido_id = ? FOR UPDATE");
            $stmt_check->execute([$pedido_id]);
            if ($stmt_check->fetch()) {
                throw new Exception('CRÍTICO: Este pedido ya ha sido facturado previamente.');
            }

            // Calcular total definitivo
            $total = $subtotal + $impuestos + $propina;

            // 1. Crear Factura
            $stmt_factura = $pdo->prepare("
                INSERT INTO facturas (pedido_id, subtotal, impuestos, propina, total, metodo_pago) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt_factura->execute([$pedido_id, $subtotal, $impuestos, $propina, $total, $metodo_pago]);
            
            // 2. Cambiar estado de Pedido a 'facturado'
            $stmt_pedido_update = $pdo->prepare("UPDATE pedidos SET estado = 'facturado' WHERE id = ?");
            $stmt_pedido_update->execute([$pedido_id]);

            // 3. Liberar la mesa (Cambiar estado a 'disponible')
            $stmt_mesa_update = $pdo->prepare("UPDATE mesas SET estado = 'disponible' WHERE id = ?");
            $stmt_mesa_update->execute([$pedido['mesa_id']]);

            $pdo->commit();
            $success_message = '¡Factura generada y procesada con éxito!';
            
            // Recargar datos para mostrar el recibo
            header("Location: cobrar.php?pedido_id=" . $pedido_id);
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = $e->getMessage();
        }
    }
}

$page_title = "Facturación";
include_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 2rem;">
    <a href="dashboard.php" style="color: var(--primary); text-decoration: none; font-weight: 500;"><i class="fa-solid fa-arrow-left"></i> Volver al Panel</a>
    <h2 style="margin-top: 1rem;"><i class="fa-solid fa-file-invoice-dollar text-primary"></i> Procesar Facturación</h2>
    <p style="color: var(--text-secondary);">Genera la factura electrónica final para el pedido.</p>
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

<div class="dashboard-grid">
    <?php if ($pedido): ?>
        
        <?php if ($factura_emitida): ?>
            <!-- RECIBO DE FACTURA ELECTRÓNICA YACREADA (Doble Facturación Bloqueada) -->
            <div class="card" style="grid-column: span 2; max-width: 600px; margin: 0 auto; border: 2px solid var(--success);">
                <div style="text-align: center; border-bottom: 1px dashed var(--border-color); padding-bottom: 1.5rem; margin-bottom: 1.5rem;">
                    <div style="font-size: 3rem; color: var(--success); margin-bottom: 0.5rem;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <h3 style="text-transform: uppercase; letter-spacing: 1px;">FACTURA ELECTRÓNICA</h3>
                    <p style="color: var(--text-muted); font-size: 0.85rem;">RESTAURANTE MILANO - RUC 1209384801</p>
                    <p style="color: var(--text-secondary); font-size: 0.9rem; margin-top: 0.5rem;">Factura N°: 000-00<?php echo $factura_emitida['id']; ?></p>
                </div>

                <div style="margin-bottom: 1.5rem; font-size: 0.95rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.4rem;">
                        <span style="color: var(--text-secondary);">Mesa:</span>
                        <strong style="color: var(--text-primary);">Mesa N° <?php echo htmlspecialchars($pedido['numero_mesa']); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.4rem;">
                        <span style="color: var(--text-secondary);">Cliente:</span>
                        <strong style="color: var(--text-primary);"><?php echo $pedido['nombre_cliente'] ? htmlspecialchars($pedido['nombre_cliente']) : 'Comensal General'; ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.4rem;">
                        <span style="color: var(--text-secondary);">Fecha de Pago:</span>
                        <strong style="color: var(--text-primary);"><?php echo date('d/m/Y H:i', strtotime($factura_emitida['fecha_emision'])); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.4rem;">
                        <span style="color: var(--text-secondary);">Método de Pago:</span>
                        <strong style="color: var(--text-primary); text-transform: uppercase;"><?php echo str_replace('_', ' ', $factura_emitida['metodo_pago']); ?></strong>
                    </div>
                </div>

                <!-- Detalles de Items -->
                <h4 style="margin-bottom: 0.75rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.25rem;">Consumo</h4>
                <div style="margin-bottom: 2rem;">
                    <?php foreach ($items as $item): ?>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.95rem;">
                            <span><?php echo $item['cantidad']; ?>x <?php echo htmlspecialchars($item['nombre_plato']); ?></span>
                            <span>$<?php echo number_format($item['cantidad'] * $item['precio'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Totales -->
                <div style="border-top: 1px dashed var(--border-color); padding-top: 1rem; font-size: 0.95rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.4rem;">
                        <span style="color: var(--text-secondary);">Subtotal:</span>
                        <span>$<?php echo number_format($factura_emitida['subtotal'], 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.4rem;">
                        <span style="color: var(--text-secondary);">IVA (15%):</span>
                        <span>$<?php echo number_format($factura_emitida['impuestos'], 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.8rem;">
                        <span style="color: var(--text-secondary);">Propina:</span>
                        <span>$<?php echo number_format($factura_emitida['propina'], 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-top: 1px solid var(--border-color); padding-top: 0.75rem; font-size: 1.25rem; font-weight: 700; color: var(--success);">
                        <span>TOTAL PAGADO:</span>
                        <span>$<?php echo number_format($factura_emitida['total'], 2); ?></span>
                    </div>
                </div>

                <div style="margin-top: 3rem; text-align: center;">
                    <button onclick="window.print();" class="btn btn-secondary"><i class="fa-solid fa-print"></i> Imprimir Comprobante</button>
                    <p style="font-size: 0.75rem; color: var(--danger); margin-top: 1rem;">
                        <i class="fa-solid fa-lock"></i> Factura Cerrada. Protegida contra doble facturación por llave de unicidad relacional.
                    </p>
                </div>
            </div>
            
        <?php else: ?>
            <!-- FORMULARIO DE LIQUIDACIÓN DE CUENTA -->
            <div class="card" style="grid-column: span 1;">
                <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-file-invoice text-primary"></i> Resumen de Cuenta</h3>
                
                <div style="margin-bottom: 2rem;">
                    <p style="margin-bottom: 0.5rem; color: var(--text-secondary);">Consumo de la <strong>Mesa <?php echo htmlspecialchars($pedido['numero_mesa']); ?></strong></p>
                    <p style="font-size: 0.85rem; color: var(--text-muted);">Pedido ID: #<?php echo $pedido['id']; ?></p>
                </div>

                <div style="list-style: none; margin-bottom: 2rem;">
                    <?php foreach ($items as $item): ?>
                        <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid rgba(255,255,255,0.02);">
                            <span><?php echo $item['cantidad']; ?>x <?php echo htmlspecialchars($item['nombre_plato']); ?></span>
                            <strong style="color: var(--text-primary);">$<?php echo number_format($item['cantidad'] * $item['precio'], 2); ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="border-top: 1px solid var(--border-color); padding-top: 1rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span style="color: var(--text-secondary);">Subtotal:</span>
                        <strong>$<?php echo number_format($subtotal, 2); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span style="color: var(--text-secondary);">IVA (15%):</span>
                        <strong>$<?php echo number_format($impuestos, 2); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 1.2rem; border-top: 1px solid var(--border-color); padding-top: 0.75rem; color: var(--primary);">
                        <span>Total Sugerido:</span>
                        <strong>$<?php echo number_format($subtotal + $impuestos, 2); ?></strong>
                    </div>
                </div>
            </div>

            <!-- Datos de Pago -->
            <div class="card" style="grid-column: span 1;">
                <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-credit-card text-primary"></i> Procesamiento de Pago</h3>
                
                <form action="" method="POST" novalidate>
                    <input type="hidden" name="action" value="process_billing">

                    <div class="form-group">
                        <label for="metodo_pago" class="form-label">Método de Pago</label>
                        <select id="metodo_pago" name="metodo_pago" class="form-control form-select" required>
                            <option value="efectivo">Efectivo</option>
                            <option value="tarjeta">Tarjeta de Crédito / Débito</option>
                            <option value="pago_movil">Pago Móvil</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 2rem;">
                        <label for="propina" class="form-label">Propina Adicional ($)</label>
                        <input type="number" id="propina" name="propina" class="form-control" placeholder="0.00" step="0.01" min="0" value="0.00" oninput="updateTotalFinal()">
                    </div>

                    <div style="background-color: rgba(255,255,255,0.02); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-weight: 600;">Total a Cobrar:</span>
                        <span id="total-final-lbl" style="font-size: 1.5rem; font-weight: 700; color: var(--success);">$<?php echo number_format($subtotal + $impuestos, 2); ?></span>
                    </div>

                    <button type="submit" class="btn btn-success" style="width: 100%;">
                        <i class="fa-solid fa-cash-register"></i> Confirmar Pago e Imprimir
                    </button>
                </form>
            </div>
            
            <script>
                const subtotal = <?php echo $subtotal; ?>;
                const impuestos = <?php echo $impuestos; ?>;
                
                function updateTotalFinal() {
                    const propinaInput = document.getElementById('propina');
                    let propina = parseFloat(propinaInput.value);
                    if (isNaN(propina) || propina < 0) {
                        propina = 0;
                    }
                    const total = subtotal + impuestos + propina;
                    document.getElementById('total-final-lbl').innerText = '$' + total.toFixed(2);
                }
            </script>
        <?php endif; ?>
        
    <?php endif; ?>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
