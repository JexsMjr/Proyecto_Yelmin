<?php
require_once __DIR__ . '/../../config/config.php';

// Validar que el usuario tenga el rol de 'cliente'
checkRole('cliente');

$user_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';
$mesas_disponibles = [];

// 1. Manejo de Cancelación de Reservas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    $reserva_id = (int)$_POST['reserva_id'];
    try {
        // Asegurarse de que la reserva le pertenece a este cliente antes de cancelarla
        $stmt = $pdo->prepare("UPDATE reservas SET estado = 'cancelada' WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$reserva_id, $user_id]);
        
        if ($stmt->rowCount() > 0) {
            $success_message = 'Reserva cancelada con éxito.';
        } else {
            $error_message = 'No se pudo cancelar la reserva.';
        }
    } catch (PDOException $e) {
        $error_message = 'Error al cancelar la reserva: ' . $e->getMessage();
    }
}

// 2. Manejo de Nueva Reserva
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $mesa_id = (int)$_POST['mesa_id'];
    $fecha_reserva = $_POST['fecha_reserva'];
    $hora_reserva = $_POST['hora_reserva'];
    
    if (empty($mesa_id) || empty($fecha_reserva) || empty($hora_reserva)) {
        $error_message = 'Por favor, completa todos los campos.';
    } else {
        // Validar que la fecha no sea anterior a hoy
        $fecha_actual = date('Y-m-d');
        if ($fecha_reserva < $fecha_actual) {
            $error_message = 'No puedes realizar una reserva en una fecha pasada.';
        } else {
            try {
                // Intentar realizar la inserción.
                // El trigger "trg_verificar_disponibilidad_reserva" validará automáticamente la disponibilidad en un rango de 2 horas.
                $stmt = $pdo->prepare("INSERT INTO reservas (usuario_id, mesa_id, fecha_reserva, hora_reserva, estado) VALUES (?, ?, ?, ?, 'activa')");
                $stmt->execute([$user_id, $mesa_id, $fecha_reserva, $hora_reserva]);
                
                $success_message = '¡Mesa reservada con éxito!';
                // Redirigir al dashboard para ver el listado actualizado después de 2 segundos
                header("Refresh: 2; url=dashboard.php");
            } catch (PDOException $e) {
                // Capturamos el error generado por el SIGNAL del Trigger de la Base de Datos
                $error_message = $e->getMessage();
                // Limpiar el mensaje para hacerlo más amigable al usuario si viene de un error SQL de trigger
                if (strpos($error_message, 'SQLSTATE[45000]') !== false) {
                    $parts = explode(':', $error_message);
                    $error_message = end($parts);
                }
            }
        }
    }
}

// 3. Cargar mesas existentes para mostrarlas en el formulario
try {
    $stmt = $pdo->query("SELECT * FROM mesas ORDER BY numero ASC");
    $mesas = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = 'Error al cargar las mesas: ' . $e->getMessage();
}

$page_title = "Reservar Mesa";
include_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 2rem;">
    <a href="dashboard.php" style="color: var(--primary); text-decoration: none; font-weight: 500;"><i class="fa-solid fa-arrow-left"></i> Volver al Panel</a>
    <h2 style="margin-top: 1rem;">Reservar una Mesa</h2>
    <p style="color: var(--text-secondary);">Selecciona la mesa que mejor se adapte a tus necesidades y la hora en que planeas visitarnos.</p>
</div>

<div class="dashboard-grid">
    <!-- Formulario de Reserva -->
    <div class="card" style="grid-column: span 1;">
        <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-calendar-plus text-primary"></i> Datos de la Reserva</h3>
        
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
            <input type="hidden" name="action" value="create">
            
            <div class="form-group">
                <label for="fecha_reserva" class="form-label">Fecha de la Reserva</label>
                <input type="date" id="fecha_reserva" name="fecha_reserva" class="form-control" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo isset($_POST['fecha_reserva']) ? htmlspecialchars($_POST['fecha_reserva']) : date('Y-m-d'); ?>">
            </div>

            <div class="form-group">
                <label for="hora_reserva" class="form-label">Hora de la Reserva</label>
                <input type="time" id="hora_reserva" name="hora_reserva" class="form-control" required value="<?php echo isset($_POST['hora_reserva']) ? htmlspecialchars($_POST['hora_reserva']) : '13:00'; ?>">
            </div>

            <div class="form-group" style="margin-bottom: 2rem;">
                <label for="mesa_id" class="form-label">Seleccionar Mesa</label>
                <select id="mesa_id" name="mesa_id" class="form-control form-select" required>
                    <option value="">-- Elige una mesa --</option>
                    <?php foreach ($mesas as $mesa): ?>
                        <option value="<?php echo $mesa['id']; ?>" <?php echo (isset($_POST['mesa_id']) && $_POST['mesa_id'] == $mesa['id']) ? 'selected' : ''; ?>>
                            Mesa <?php echo htmlspecialchars($mesa['numero']); ?> (Capacidad: <?php echo htmlspecialchars($mesa['capacidad']); ?> pers.)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <i class="fa-solid fa-check"></i> Confirmar Reserva
            </button>
        </form>
    </div>

    <!-- Información de Mesas y Normativa -->
    <div class="card" style="grid-column: span 1;">
        <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-circle-info text-primary"></i> Información del Servicio</h3>
        
        <div style="color: var(--text-secondary); font-size: 0.95rem;">
            <p style="margin-bottom: 1rem;">
                Nuestras mesas están diseñadas para ofrecerte la mayor comodidad. Asegúrate de seleccionar una mesa acorde a la cantidad de comensales.
            </p>
            
            <h4 style="color: var(--text-primary); margin-top: 1.5rem; margin-bottom: 0.5rem;">Políticas de Reserva:</h4>
            <ul style="padding-left: 1.25rem; margin-bottom: 1.5rem;">
                <li style="margin-bottom: 0.5rem;">Las reservas se mantienen activas durante un lapso de 15 minutos de tolerancia.</li>
                <li style="margin-bottom: 0.5rem;">Cada reserva bloquea la mesa seleccionada por un periodo aproximado de <strong>2 horas</strong>.</li>
                <li style="margin-bottom: 0.5rem;">Si la base de datos detecta un cruce de horarios para la misma mesa en la ventana de 2 horas, el sistema rechazará la solicitud automáticamente.</li>
            </ul>

            <div style="background-color: rgba(245, 158, 11, 0.05); border-left: 4px solid var(--primary); padding: 1rem; border-radius: 0 var(--radius-sm) var(--radius-sm) 0;">
                <strong style="color: var(--text-primary);">Nota del Sistema:</strong><br>
                Estamos probando las reglas de integridad de la base de datos en tiempo real. ¡Intenta reservar la misma mesa a horas cercanas para probar el trigger!
            </div>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
