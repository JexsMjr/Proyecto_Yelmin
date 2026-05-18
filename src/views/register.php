<?php
require_once __DIR__ . '/../config/config.php';

// Redirigir si ya tiene sesión iniciada
if (isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $contrasena = trim($_POST['contrasena']);
    $confirmar_contrasena = trim($_POST['confirmar_contrasena']);
    $rol = $_POST['rol']; // Permitido para fines de prueba/desarrollo facil
    
    // Validaciones
    if (empty($nombre) || empty($email) || empty($contrasena) || empty($confirmar_contrasena) || empty($rol)) {
        $error_message = 'Por favor, completa todos los campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'El formato del correo electrónico no es válido.';
    } elseif (strlen($contrasena) < 6) {
        $error_message = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($contrasena !== $confirmar_contrasena) {
        $error_message = 'Las contraseñas ingresadas no coinciden.';
    } elseif (!in_array($rol, ['cliente', 'mesero', 'cocinero', 'administrador'])) {
        $error_message = 'El rol seleccionado no es válido.';
    } else {
        try {
            // Verificar si el correo ya está registrado
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error_message = 'El correo electrónico ya se encuentra registrado.';
            } else {
                // Hash de contraseña
                $hashed_password = password_hash($contrasena, PASSWORD_BCRYPT);
                
                // Insertar usuario
                $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, contrasena, rol) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nombre, $email, $hashed_password, $rol]);
                
                $success_message = 'Usuario registrado exitosamente. Ya puedes iniciar sesión.';
                
                // Limpiar campos del formulario
                $_POST = [];
            }
        } catch (PDOException $e) {
            $error_message = 'Error en el registro. Detalle: ' . $e->getMessage();
        }
    }
}

$page_title = "Registro de Usuario";
include_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="card auth-card">
        <div class="auth-header">
            <h1 class="auth-title">Crear Cuenta</h1>
            <p class="auth-subtitle">Regístrate en el sistema SIGA del restaurante Milano</p>
        </div>
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        
        <form action="" method="POST" novalidate>
            <div class="form-group">
                <label for="nombre" class="form-label">Nombre Completo</label>
                <input type="text" id="nombre" name="nombre" class="form-control" placeholder="Juan Pérez" required value="<?php echo isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Correo Electrónico</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="juan@gmail.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="rol" class="form-label">Rol del Usuario</label>
                <select id="rol" name="rol" class="form-control form-select" required>
                    <option value="cliente" <?php echo (isset($_POST['rol']) && $_POST['rol'] === 'cliente') ? 'selected' : ''; ?>>Cliente (Vista Menú y Reservas)</option>
                    <option value="mesero" <?php echo (isset($_POST['rol']) && $_POST['rol'] === 'mesero') ? 'selected' : ''; ?>>Mesero (Toma pedidos, Mesas y Facturación)</option>
                    <option value="cocinero" <?php echo (isset($_POST['rol']) && $_POST['rol'] === 'cocinero') ? 'selected' : ''; ?>>Cocinero (Pantalla de Cocina)</option>
                    <option value="administrador" <?php echo (isset($_POST['rol']) && $_POST['rol'] === 'administrador') ? 'selected' : ''; ?>>Administrador (Control Total)</option>
                </select>
                <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">
                    *Nota: En producción, los roles de personal son asignados únicamente por la gerencia.
                </p>
            </div>
            
            <div class="form-group">
                <label for="contrasena" class="form-label">Contraseña</label>
                <input type="password" id="contrasena" name="contrasena" class="form-control" placeholder="Mínimo 6 caracteres" required>
            </div>

            <div class="form-group" style="margin-bottom: 2rem;">
                <label for="confirmar_contrasena" class="form-label">Confirmar Contraseña</label>
                <input type="password" id="confirmar_contrasena" name="confirmar_contrasena" class="form-control" placeholder="••••••••" required>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <i class="fa-solid fa-user-plus"></i> Registrarse
            </button>
        </form>
        
        <div style="margin-top: 1.5rem; text-align: center; font-size: 0.9rem;">
            <span style="color: var(--text-secondary);">¿Ya tienes una cuenta?</span> 
            <a href="<?php echo BASE_URL; ?>views/login.php" style="color: var(--primary); text-decoration: none; font-weight: 600;">Inicia sesión aquí</a>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
