<?php
require_once __DIR__ . '/../../config/config.php';

// Validar que el usuario tenga el rol de 'administrador'
checkRole('administrador');

$error_message = '';
$success_message = '';

// Procesar creaciones
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // 1. Crear nuevo Plato
    if ($action === 'create_dish') {
        $nombre = trim($_POST['nombre']);
        $descripcion = trim($_POST['descripcion']);
        $precio = (float)$_POST['precio'];
        $disponible = isset($_POST['disponible']) ? 1 : 0;
        
        if (empty($nombre) || $precio <= 0) {
            $error_message = 'El nombre y un precio válido son requeridos.';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO platos (nombre, descripcion, precio, disponible) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nombre, $descripcion, $precio, $disponible]);
                $success_message = 'Plato creado exitosamente.';
            } catch (PDOException $e) {
                $error_message = 'Error al crear plato: ' . $e->getMessage();
            }
        }
    }
    
    // 2. Vincular Ingrediente a Plato (Crear Receta)
    if ($action === 'add_recipe_item') {
        $plato_id = (int)$_POST['plato_id'];
        $ingrediente_id = (int)$_POST['ingrediente_id'];
        $cantidad_requerida = (float)$_POST['cantidad_requerida'];
        
        if (empty($plato_id) || empty($ingrediente_id) || $cantidad_requerida <= 0) {
            $error_message = 'Selecciona plato, ingrediente y una cantidad válida.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO recetas (plato_id, ingrediente_id, cantidad_requerida) 
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE cantidad_requerida = VALUES(cantidad_requerida)
                ");
                $stmt->execute([$plato_id, $ingrediente_id, $cantidad_requerida]);
                $success_message = 'Ingrediente vinculado a la receta correctamente.';
            } catch (PDOException $e) {
                $error_message = 'Error al configurar receta: ' . $e->getMessage();
            }
        }
    }
}

// Cargar todos los platos y sus ingredientes asociados (recetas)
try {
    $stmt = $pdo->query("SELECT * FROM platos ORDER BY nombre ASC");
    $platos = $stmt->fetchAll();
    
    // Cargar ingredientes para el formulario de recetas
    $stmt_ing = $pdo->query("SELECT * FROM ingredientes ORDER BY nombre ASC");
    $ingredientes = $stmt_ing->fetchAll();

    // Estructurar platos con sus recetas
    $menu_platos = [];
    foreach ($platos as $plato) {
        $stmt_rec = $pdo->prepare("
            SELECT r.cantidad_requerida, i.nombre AS nombre_ingrediente, i.unidad_medida 
            FROM recetas r
            JOIN ingredientes i ON r.ingrediente_id = i.id
            WHERE r.plato_id = ?
        ");
        $stmt_rec->execute([$plato['id']]);
        $plato['receta'] = $stmt_rec->fetchAll();
        $menu_platos[] = $plato;
    }
} catch (PDOException $e) {
    $error_message = 'Error al cargar el menú: ' . $e->getMessage();
}

$page_title = "Configurar Menú y Recetas";
include_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 2rem;">
    <a href="dashboard.php" style="color: var(--primary); text-decoration: none; font-weight: 500;"><i class="fa-solid fa-arrow-left"></i> Volver al Panel</a>
    <h2 style="margin-top: 1rem;"><i class="fa-solid fa-burger text-primary"></i> Configuración del Menú Milano</h2>
    <p style="color: var(--text-secondary);">Agrega platos y configura las recetas necesarias para el descuento automático de inventario.</p>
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
    <!-- Listado de Platos y Recetas -->
    <div class="card" style="grid-column: span 2;">
        <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-list-check text-primary"></i> Platos y Recetas</h3>
        
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Plato</th>
                        <th>Precio</th>
                        <th>Estado</th>
                        <th>Receta (Ingredientes Requeridos)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($menu_platos as $mp): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($mp['nombre']); ?></strong>
                                <p style="font-size: 0.8rem; color: var(--text-secondary); max-width: 250px;"><?php echo htmlspecialchars($mp['descripcion']); ?></p>
                            </td>
                            <td><strong style="color: var(--primary);">$<?php echo number_format($mp['precio'], 2); ?></strong></td>
                            <td>
                                <span class="badge <?php echo $mp['disponible'] ? 'badge-success' : 'badge-danger'; ?>">
                                    <?php echo $mp['disponible'] ? 'Disponible' : 'No Disponible'; ?>
                                </span>
                            </td>
                            <td>
                                <?php if (empty($mp['receta'])): ?>
                                    <span style="color: var(--danger); font-size: 0.85rem; font-style: italic;">
                                        <i class="fa-solid fa-triangle-exclamation"></i> Sin ingredientes (No descontará stock)
                                    </span>
                                <?php else: ?>
                                    <ul style="list-style: square; padding-left: 1rem; font-size: 0.85rem; color: var(--text-secondary);">
                                        <?php foreach ($mp['receta'] as $ri): ?>
                                            <li>
                                                <?php echo htmlspecialchars($ri['nombre_ingrediente']); ?>: 
                                                <strong><?php echo number_format($ri['cantidad_requerida'], 2); ?> <?php echo htmlspecialchars($ri['unidad_medida']); ?></strong>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Formularios Laterales -->
    <div style="grid-column: span 1; display: flex; flex-direction: column; gap: 2rem;">
        
        <!-- Crear Plato -->
        <div class="card">
            <h3 style="margin-bottom: 1.25rem;"><i class="fa-solid fa-plus text-primary"></i> Registrar Plato</h3>
            
            <form action="" method="POST" novalidate>
                <input type="hidden" name="action" value="create_dish">
                
                <div class="form-group">
                    <label for="nombre" class="form-label">Nombre del Plato *</label>
                    <input type="text" id="nombre" name="nombre" class="form-control" required placeholder="Lasaña Boloñesa">
                </div>

                <div class="form-group">
                    <label for="descripcion" class="form-label">Descripción</label>
                    <textarea id="descripcion" name="descripcion" class="form-control" placeholder="Descripción corta del plato" rows="2"></textarea>
                </div>

                <div class="form-group">
                    <label for="precio" class="form-label">Precio ($) *</label>
                    <input type="number" id="precio" name="precio" class="form-control" required placeholder="0.00" step="0.01" min="0.1">
                </div>

                <div class="form-group" style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                    <input type="checkbox" id="disponible" name="disponible" checked style="width: 18px; height: 18px; cursor: pointer;">
                    <label for="disponible" class="form-label" style="margin-bottom: 0; cursor: pointer;">Disponible para venta</label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fa-solid fa-floppy-disk"></i> Guardar Plato
                </button>
            </form>
        </div>

        <!-- Armar Receta -->
        <div class="card">
            <h3 style="margin-bottom: 1.25rem;"><i class="fa-solid fa-mortar-pestle text-primary"></i> Configurar Receta</h3>
            
            <form action="" method="POST" novalidate>
                <input type="hidden" name="action" value="add_recipe_item">
                
                <div class="form-group">
                    <label for="plato_id" class="form-label">Seleccionar Plato *</label>
                    <select id="plato_id" name="plato_id" class="form-control form-select" required>
                        <option value="">-- Elige Plato --</option>
                        <?php foreach ($platos as $p): ?>
                            <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ingrediente_id" class="form-label">Ingrediente Necesario *</label>
                    <select id="ingrediente_id" name="ingrediente_id" class="form-control form-select" required>
                        <option value="">-- Elige Ingrediente --</option>
                        <?php foreach ($ingredientes as $i): ?>
                            <option value="<?php echo $i['id']; ?>">
                                <?php echo htmlspecialchars($i['nombre']); ?> (<?php echo htmlspecialchars($i['unidad_medida']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label for="cantidad_requerida" class="form-label">Cantidad Necesaria *</label>
                    <input type="number" id="cantidad_requerida" name="cantidad_requerida" class="form-control" required placeholder="0.00" step="0.01" min="0.01">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fa-solid fa-link"></i> Vincular Ingrediente
                </button>
            </form>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
