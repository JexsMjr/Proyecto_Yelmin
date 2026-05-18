<?php
require_once __DIR__ . '/../../config/config.php';

// Validar que el usuario tenga el rol de 'administrador'
checkRole('administrador');

$error_message = '';
$success_message = '';

// Procesar adición de stock o nuevo ingrediente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // 1. Agregar stock a un ingrediente existente
    if ($action === 'replenish') {
        $ingrediente_id = (int)$_POST['ingrediente_id'];
        $cantidad_nueva = (float)$_POST['cantidad'];
        
        if ($cantidad_nueva <= 0) {
            $error_message = 'Ingresa una cantidad mayor a cero.';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE ingredientes SET stock_actual = stock_actual + ? WHERE id = ?");
                $stmt->execute([$cantidad_nueva, $ingrediente_id]);
                $success_message = '¡Stock reabastecido con éxito!';
            } catch (PDOException $e) {
                $error_message = 'Error al actualizar el stock: ' . $e->getMessage();
            }
        }
    }
    
    // 2. Crear nuevo ingrediente
    if ($action === 'create_ingredient') {
        $nombre = trim($_POST['nombre']);
        $stock_actual = (float)$_POST['stock_actual'];
        $stock_minimo = (float)$_POST['stock_minimo'];
        $unidad_medida = trim($_POST['unidad_medida']);
        
        if (empty($nombre) || empty($unidad_medida)) {
            $error_message = 'Completa todos los campos obligatorios.';
        } elseif ($stock_actual < 0 || $stock_minimo < 0) {
            $error_message = 'El stock no puede ser negativo.';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO ingredientes (nombre, stock_actual, stock_minimo, unidad_medida) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nombre, $stock_actual, $stock_minimo, $unidad_medida]);
                $success_message = 'Nuevo ingrediente creado con éxito.';
            } catch (PDOException $e) {
                $error_message = 'Error al insertar ingrediente (posiblemente ya existe): ' . $e->getMessage();
            }
        }
    }
}

// Cargar todos los ingredientes
try {
    $stmt = $pdo->query("SELECT * FROM ingredientes ORDER BY nombre ASC");
    $ingredientes = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = 'Error al cargar ingredientes: ' . $e->getMessage();
}

$page_title = "Administrar Inventario";
include_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 2rem;">
    <a href="dashboard.php" style="color: var(--primary); text-decoration: none; font-weight: 500;"><i class="fa-solid fa-arrow-left"></i> Volver al Panel</a>
    <h2 style="margin-top: 1rem;"><i class="fa-solid fa-boxes-stacked text-primary"></i> Control de Stock de Ingredientes</h2>
    <p style="color: var(--text-secondary);">Supervisa las materias primas para tus platos y prevén alertas de desabastecimiento.</p>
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
    <!-- Listado de Ingredientes -->
    <div class="card" style="grid-column: span 2;">
        <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-clipboard-list text-primary"></i> Materias Primas</h3>
        
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Ingrediente</th>
                        <th>Stock Actual</th>
                        <th>Stock Mínimo</th>
                        <th>Estado</th>
                        <th>Reabastecer Rápido</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ingredientes as $ing): ?>
                        <?php
                            $bajo_minimo = $ing['stock_actual'] <= $ing['stock_minimo'];
                        ?>
                        <tr <?php echo $bajo_minimo ? 'style="background-color: rgba(239, 68, 68, 0.02);"' : ''; ?>>
                            <td><strong><?php echo htmlspecialchars($ing['nombre']); ?></strong></td>
                            <td style="<?php echo $bajo_minimo ? 'color: var(--danger); font-weight: 700;' : ''; ?>">
                                <?php echo number_format($ing['stock_actual'], 2); ?> <?php echo htmlspecialchars($ing['unidad_medida']); ?>
                            </td>
                            <td><?php echo number_format($ing['stock_minimo'], 2); ?> <?php echo htmlspecialchars($ing['unidad_medida']); ?></td>
                            <td>
                                <?php if ($bajo_minimo): ?>
                                    <span class="badge badge-danger"><i class="fa-solid fa-triangle-exclamation"></i> Stock Crítico</span>
                                <?php else: ?>
                                    <span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> Saludable</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <!-- Formulario rápido de abastecimiento -->
                                <form action="" method="POST" style="display: flex; gap: 0.5rem; max-width: 200px;">
                                    <input type="hidden" name="action" value="replenish">
                                    <input type="hidden" name="ingrediente_id" value="<?php echo $ing['id']; ?>">
                                    <input type="number" name="cantidad" placeholder="Cant." class="form-control" style="font-size: 0.85rem; padding: 0.25rem 0.5rem; width: 80px;" required min="0.1" step="0.01">
                                    <button type="submit" class="btn btn-primary btn-sm" style="padding: 0.25rem 0.5rem;" title="Sumar Stock">
                                        <i class="fa-solid fa-plus"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Agregar Nuevo Ingrediente -->
    <div class="card" style="grid-column: span 1; align-self: start;">
        <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-circle-plus text-primary"></i> Registrar Ingrediente</h3>
        
        <form action="" method="POST" novalidate>
            <input type="hidden" name="action" value="create_ingredient">
            
            <div class="form-group">
                <label for="nombre" class="form-label">Nombre del Ingrediente *</label>
                <input type="text" id="nombre" name="nombre" class="form-control" placeholder="Pimienta Negra" required>
            </div>

            <div class="form-group">
                <label for="unidad_medida" class="form-label">Unidad de Medida *</label>
                <select id="unidad_medida" name="unidad_medida" class="form-control form-select" required>
                    <option value="g">Gramos (g)</option>
                    <option value="ml">Mililitros (ml)</option>
                    <option value="unidades">Unidades</option>
                    <option value="kg">Kilogramos (kg)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="stock_actual" class="form-label">Stock Inicial *</label>
                <input type="number" id="stock_actual" name="stock_actual" class="form-control" placeholder="0.00" step="0.01" required min="0">
            </div>

            <div class="form-group" style="margin-bottom: 2rem;">
                <label for="stock_minimo" class="form-label">Stock Mínimo (Alerta) *</label>
                <input type="number" id="stock_minimo" name="stock_minimo" class="form-control" placeholder="0.00" step="0.01" required min="0">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <i class="fa-solid fa-floppy-disk"></i> Guardar Ingrediente
            </button>
        </form>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
