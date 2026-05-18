<?php
require_once __DIR__ . '/../../config/config.php';

// Validar que el usuario tenga el rol de 'cliente'
checkRole('cliente');

$user_id = $_SESSION['user_id'];
$reservas = [];

try {
    // Obtener las reservas activas del cliente junto al número de mesa
    $stmt = $pdo->prepare("
        SELECT r.*, m.numero AS numero_mesa, m.capacidad 
        FROM reservas r
        JOIN mesas m ON r.mesa_id = m.id
        WHERE r.usuario_id = ? AND r.estado = 'activa'
        ORDER BY r.fecha_reserva ASC, r.hora_reserva ASC
    ");
    $stmt->execute([$user_id]);
    $reservas = $stmt->fetchAll();
    
    // Obtener estadísticas rápidas simuladas o calculadas
    $stmt_pedidos = $pdo->prepare("SELECT COUNT(*) FROM pedidos WHERE cliente_id = ?");
    $stmt_pedidos->execute([$user_id]);
    $total_pedidos = $stmt_pedidos->fetchColumn();
    
} catch (PDOException $e) {
    $error_db = "Error al cargar la información: " . $e->getMessage();
}

$page_title = "Panel del Cliente";
include_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 2rem;">
    <h2>¡Hola, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
    <p style="color: var(--text-secondary);">Bienvenido al portal de clientes del Restaurante Milano. ¿Qué te gustaría hacer hoy?</p>
</div>

<!-- Tarjetas de Acciones Rápidas -->
<div class="dashboard-grid" style="margin-bottom: 3rem;">
    <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <div style="font-size: 2.5rem; color: var(--primary); margin-bottom: 1rem;">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
            <h3>Reservas en Línea</h3>
            <p style="color: var(--text-secondary); margin-top: 0.5rem; margin-bottom: 1.5rem; font-size: 0.95rem;">
                Asegura tu lugar reservando una mesa con antelación. Evita filas y esperas al llegar al restaurante.
            </p>
        </div>
        <a href="reserva.php" class="btn btn-primary" style="width: 100%;">Reservar Mesa</a>
    </div>

    <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <div style="font-size: 2.5rem; color: var(--accent); margin-bottom: 1rem;">
                <i class="fa-solid fa-qrcode"></i>
            </div>
            <h3>Ordenar desde Mesa</h3>
            <p style="color: var(--text-secondary); margin-top: 0.5rem; margin-bottom: 1.5rem; font-size: 0.95rem;">
                ¿Ya estás en el restaurante? Escanea el código QR de tu mesa o accede directamente aquí para hacer tu orden digital.
            </p>
        </div>
        <a href="pedido.php" class="btn btn-primary" style="width: 100%;">Pedir Ahora</a>
    </div>

    <!-- Mini Estadísticas -->
    <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <div style="font-size: 2.5rem; color: var(--success); margin-bottom: 1rem;">
                <i class="fa-solid fa-star"></i>
            </div>
            <h3>Tu Actividad</h3>
            <div style="margin-top: 1rem;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                    <span style="color: var(--text-secondary);">Pedidos realizados:</span>
                    <strong style="color: var(--text-primary);"><?php echo $total_pedidos; ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-secondary);">Reservas activas:</span>
                    <strong style="color: var(--text-primary);"><?php echo count($reservas); ?></strong>
                </div>
            </div>
        </div>
        <div style="text-align: center; color: var(--text-muted); font-size: 0.85rem; margin-top: 1rem;">
            ¡Gracias por ser cliente Milano!
        </div>
    </div>
</div>

<!-- Listado de Reservas Activas -->
<div class="card">
    <h3 style="margin-bottom: 1.5rem;"><i class="fa-regular fa-calendar-days text-primary"></i> Tus Reservas Activas</h3>
    
    <?php if (isset($error_db)): ?>
        <div class="alert alert-danger"><?php echo $error_db; ?></div>
    <?php elseif (empty($reservas)): ?>
        <p style="color: var(--text-secondary); text-align: center; padding: 2rem 0;">
            No tienes ninguna reserva activa para los próximos días. ¡Anímate a reservar!
        </p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>N° Mesa</th>
                        <th>Capacidad</th>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservas as $reserva): ?>
                        <tr>
                            <td><strong>Mesa <?php echo htmlspecialchars($reserva['numero_mesa']); ?></strong></td>
                            <td><?php echo htmlspecialchars($reserva['capacidad']); ?> personas</td>
                            <td><?php echo date('d/m/Y', strtotime($reserva['fecha_reserva'])); ?></td>
                            <td><?php echo date('H:i', strtotime($reserva['hora_reserva'])); ?></td>
                            <td><span class="badge badge-success"><?php echo htmlspecialchars($reserva['estado']); ?></span></td>
                            <td>
                                <!-- Permitir cancelar reserva -->
                                <form action="reserva.php" method="POST" onsubmit="return confirm('¿Seguro que deseas cancelar esta reserva?');" style="display: inline;">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="reserva_id" value="<?php echo $reserva['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fa-solid fa-xmark"></i> Cancelar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
