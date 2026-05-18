<?php
require_once __DIR__ . '/../../config/config.php';

// Validar que el usuario tenga el rol de 'mesero'
checkRole('mesero');

$error_message = '';
$success_message = '';

// Procesar cambio manual de estado de mesa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_state') {
    $mesa_id = (int)$_POST['mesa_id'];
    $nuevo_estado = $_POST['nuevo_estado'];
    
    if (in_array($nuevo_estado, ['disponible', 'ocupada', 'reservada'])) {
        try {
            $stmt = $pdo->prepare("UPDATE mesas SET estado = ? WHERE id = ?");
            $stmt->execute([$nuevo_estado, $mesa_id]);
            $success_message = 'Estado de la mesa actualizado correctamente.';
        } catch (PDOException $e) {
            $error_message = 'Error al actualizar estado de la mesa: ' . $e->getMessage();
        }
    }
}

// Cargar todas las mesas
try {
    $stmt = $pdo->query("SELECT * FROM mesas ORDER BY numero ASC");
    $mesas = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = 'Error al cargar mesas: ' . $e->getMessage();
}

$page_title = "Gestión de Mesas";
include_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 2rem;">
    <a href="dashboard.php" style="color: var(--primary); text-decoration: none; font-weight: 500;"><i class="fa-solid fa-arrow-left"></i> Volver al Panel</a>
    <h2 style="margin-top: 1rem;">Gestión de Mesas y Simulación QR</h2>
    <p style="color: var(--text-secondary);">Supervisa el comedor y obtén los enlaces para simular el escaneo de códigos QR.</p>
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

<div class="table-responsive card" style="padding: 0; overflow: hidden;">
    <table class="table">
        <thead>
            <tr>
                <th>N° Mesa</th>
                <th>Capacidad</th>
                <th>Estado Actual</th>
                <th>Acción Rápida de Estado</th>
                <th>Código QR (Simulado)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($mesas as $mesa): ?>
                <?php
                    $qr_url = BASE_URL . "views/cliente/pedido.php?mesa=" . $mesa['numero'];
                ?>
                <tr>
                    <td><strong>Mesa <?php echo htmlspecialchars($mesa['numero']); ?></strong></td>
                    <td><?php echo htmlspecialchars($mesa['capacidad']); ?> Comensales</td>
                    <td>
                        <span class="badge <?php echo $mesa['estado'] === 'disponible' ? 'badge-success' : ($mesa['estado'] === 'ocupada' ? 'badge-danger' : 'badge-warning'); ?>">
                            <?php echo ucfirst($mesa['estado']); ?>
                        </span>
                    </td>
                    <td>
                        <!-- Formulario rápido para cambiar estado de mesa -->
                        <form action="" method="POST" style="display: flex; gap: 0.5rem; align-items: center; max-width: 250px;">
                            <input type="hidden" name="action" value="change_state">
                            <input type="hidden" name="mesa_id" value="<?php echo $mesa['id']; ?>">
                            <select name="nuevo_estado" class="form-control form-select" style="font-size: 0.85rem; padding: 0.25rem 0.5rem;" onchange="this.form.submit()">
                                <option value="disponible" <?php echo $mesa['estado'] === 'disponible' ? 'selected' : ''; ?>>Disponible</option>
                                <option value="ocupada" <?php echo $mesa['estado'] === 'ocupada' ? 'selected' : ''; ?>>Ocupada</option>
                                <option value="reservada" <?php echo $mesa['estado'] === 'reservada' ? 'selected' : ''; ?>>Reservada</option>
                            </select>
                        </form>
                    </td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <!-- Botón para simular escaneo (abrir en pestaña nueva) -->
                            <a href="<?php echo $qr_url; ?>" target="_blank" class="btn btn-secondary btn-sm" style="padding: 0.35rem 0.75rem;">
                                <i class="fa-solid fa-qrcode"></i> Simular Escaneo
                            </a>
                            <button onclick="navigator.clipboard.writeText('<?php echo $qr_url; ?>'); alert('¡Enlace QR copiado al portapapeles!');" class="btn btn-secondary btn-sm" style="padding: 0.35rem 0.75rem;" title="Copiar enlace QR">
                                <i class="fa-solid fa-copy"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
