<?php
require_once __DIR__ . '/../config/config.php';

// Redirigir si ya tiene sesión iniciada
if (isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $contrasena = trim($_POST['contrasena']);
    
    if (empty($email) || empty($contrasena)) {
        $error_message = 'Por favor, completa todos los campos.';
    } else {
        try {
            // Buscar usuario por correo
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            // Verificar contraseña usando bcrypt
            if ($user && password_verify($contrasena, $user['contrasena'])) {
                // Iniciar sesión del usuario
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['nombre'];
                $_SESSION['user_role'] = $user['rol'];
                
                // Redirigir al inicio del sistema
                header("Location: " . BASE_URL . "index.php");
                exit;
            } else {
                $error_message = 'El correo electrónico o la contraseña son incorrectos.';
            }
        } catch (PDOException $e) {
            $error_message = 'Error en el sistema. Inténtalo más tarde.';
        }
    }
}

$page_title = "Iniciar Sesión";
include_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="card auth-card">
        <div class="auth-header">
            <h1 class="auth-title">Iniciar Sesión</h1>
            <p class="auth-subtitle">Accede al Sistema de Gestión Milano (SIGA)</p>
        </div>
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <form action="" method="POST" novalidate>
            <div class="form-group">
                <label for="email" class="form-label">Correo Electrónico</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="ejemplo@milano.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            
            <div class="form-group" style="margin-bottom: 2rem;">
                <label for="contrasena" class="form-label">Contraseña</label>
                <input type="password" id="contrasena" name="contrasena" class="form-control" placeholder="••••••••" required>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <i class="fa-solid fa-right-to-bracket"></i> Entrar al Sistema
            </button>
        </form>
        
        <div style="margin-top: 1.5rem; text-align: center; font-size: 0.9rem;">
            <span style="color: var(--text-secondary);">¿No tienes cuenta?</span> 
            <a href="<?php echo BASE_URL; ?>views/register.php" style="color: var(--primary); text-decoration: none; font-weight: 600;">Regístrate aquí</a>
        </div>

        <div style="margin-top: 2rem; border-top: 1px solid var(--border-color); padding-top: 1rem;">
            <p style="font-size: 0.8rem; color: var(--text-muted); text-align: center;">
                <strong>Usuarios de prueba (Contraseña: 123456):</strong><br>
                Admin: admin@milano.com<br>
                Mesero: mesero@milano.com | Cocinero: cocina@milano.com
            </p>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
