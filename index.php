<?php
session_start();
require 'config/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role_name'] ?? '';
    if ($role === 'Administrador') header("Location: views/dashboard_admin.php");
    elseif ($role === 'Vendedor') header("Location: views/dashboard_vendedor.php");
    else header("Location: views/dashboard_cliente.php");
    exit();
}

// Handle Registration Logic on POST if action is 'register'
$reg_error = '';
$reg_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $username = trim($_POST['reg_username'] ?? '');
    $password = $_POST['reg_password'] ?? '';
    
    // Strict password regex validation
    $errors_pwd = [];
    if (!preg_match('/^[A-Z]/', $password)) $errors_pwd[] = "iniciar con mayúscula";
    if (!preg_match('/[a-z]/', $password)) $errors_pwd[] = "tener minúscula";
    if (!preg_match('/[0-9]/', $password)) $errors_pwd[] = "tener número";
    if (!preg_match('/[\W_]/', $password)) $errors_pwd[] = "tener carácter especial";
    if (strlen($password) < 8) $errors_pwd[] = "mín. 8 caracteres";

    if (empty($username)) {
        $reg_error = "El usuario es requerido.";
    } elseif (!empty($errors_pwd)) {
        $reg_error = "Contraseña débil: Debe " . implode(", ", $errors_pwd) . ".";
    } else {
        $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE username = ?");
        $stmtCheck->execute([$username]);
        if ($stmtCheck->fetch()) {
            $reg_error = "El nombre de usuario ya está ocupado.";
        } else {
            $hashedPass = password_hash($password, PASSWORD_DEFAULT);
            $stmtInsert = $pdo->prepare("INSERT INTO usuarios (username, password_hash, role_id) VALUES (?, ?, 3)"); // 3 = Cliente
            if ($stmtInsert->execute([$username, $hashedPass])) {
                // Auto-Login the newly created user
                $newUserId = $pdo->lastInsertId();
                $_SESSION['user_id'] = $newUserId;
                $_SESSION['username'] = $username;
                $_SESSION['role_id'] = 3;
                $_SESSION['role_name'] = 'Cliente';
                
                header("Location: views/dashboard_cliente.php");
                exit();
            } else {
                $reg_error = "Ocurrió un error al crear la cuenta.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quantum PC - Acceso</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4F46E5;
            --primary-hover: #4338CA;
            --bg-gradient-start: #111827;
            --bg-gradient-end: #374151;
            --glass-bg: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
            --text-main: #F9FAFB;
            --text-muted: #9CA3AF;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-main);
        }

        .container-wrapper {
            background: var(--glass-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--glass-border);
            padding: 3rem;
            border-radius: 20px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .logo {
            text-align: center;
            margin-bottom: 2rem;
        }

        .logo h1 {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(to right, #60A5FA, #A78BFA);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .logo p {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .input-group { margin-bottom: 1.25rem; }
        .input-group label { display: block; margin-bottom: 0.5rem; font-size: 0.85rem; font-weight: 600; color: var(--text-muted); }
        .input-group input { width: 100%; padding: 0.75rem 1rem; background: rgba(0, 0, 0, 0.2); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; color: var(--text-main); font-size: 1rem; transition: all 0.3s ease; }
        .input-group input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.2); background: rgba(0, 0, 0, 0.3); }

        .btn-submit { width: 100%; padding: 0.875rem; background: var(--primary); color: white; border: none; border-radius: 10px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; margin-top: 0.5rem; }
        .btn-submit:hover { background: var(--primary-hover); transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.4); }
        .btn-submit.btn-register { background: #10B981; }
        .btn-submit.btn-register:hover { background: #059669; box-shadow: 0 10px 15px -3px rgba(16, 185, 129, 0.4); }

        .form-panel { display: none; }
        .form-panel.active { display: block; animation: fadeIn 0.4s ease; }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .toggle-text { margin-top: 1.5rem; text-align: center; font-size: 0.9rem; color: var(--text-muted); }
        .toggle-text a { color: #60A5FA; text-decoration: none; font-weight: 600; cursor: pointer; transition: 0.3s; }
        .toggle-text a:hover { color: #93C5FD; text-decoration: underline; }

        .alert-box { padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-size: 0.875rem; }
        .alert-error { background: rgba(239, 68, 68, 0.1); border-left: 4px solid #EF4444; color: #FCA5A5; }
        .alert-success { background: rgba(16, 185, 129, 0.1); border-left: 4px solid #10B981; color: #A7F3D0; }
        
        .helper-text { margin-top: 1rem; font-size: 0.75rem; color: #9CA3AF; line-height: 1.4; text-align: center; }
    </style>
</head>
<body>

<div class="container-wrapper">
    <div class="logo">
        <h1>Quantum PC</h1>
        <p>Sistema de Gestión de Componentes</p>
    </div>

    <!-- Panel de Iniciar Sesión -->
    <div id="login-panel" class="form-panel <?php echo ($reg_error || $reg_success) ? '' : 'active'; ?>">
        <?php if (isset($_GET['error'])): ?>
            <div class="alert-box alert-error">
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>
        <?php if ($reg_success): ?>
            <div class="alert-box alert-success"><?php echo $reg_success; ?></div>
        <?php endif; ?>

        <form action="auth/login_action.php" method="POST">
            <div class="input-group">
                <label for="username">Usuario</label>
                <input type="text" id="username" name="username" required autocomplete="username">
            </div>

            <div class="input-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn-submit">Ingresar al Sistema</button>
        </form>

        <div class="toggle-text">
            ¿No tienes cuenta? <a onclick="toggleForms('register')">Regístrate como Cliente</a>
        </div>
    </div>

    <!-- Panel de Registro -->
    <div id="register-panel" class="form-panel <?php echo ($reg_error && !$reg_success) ? 'active' : ''; ?>">
        <?php if ($reg_error): ?>
            <div class="alert-box alert-error"><?php echo htmlspecialchars($reg_error); ?></div>
        <?php endif; ?>

        <form action="index.php" method="POST">
            <input type="hidden" name="action" value="register">
            <div class="input-group">
                <label for="reg_username">Nuevo Usuario</label>
                <input type="text" id="reg_username" name="reg_username" required autocomplete="off">
            </div>

            <div class="input-group">
                <label for="reg_password">Contraseña Segura</label>
                <input type="password" id="reg_password" name="reg_password" required autocomplete="new-password">
                <div class="helper-text">Debe iniciar en Mayúscula, minúscula, número, esp. y mín. 8 caracteres.</div>
            </div>

            <button type="submit" class="btn-submit btn-register">Crear mi Cuenta</button>
        </form>

        <div class="toggle-text">
            ¿Ya tienes cuenta? <a onclick="toggleForms('login')">Inicia sesión</a>
        </div>
    </div>
</div>

<script>
    function toggleForms(formType) {
        document.getElementById('login-panel').classList.remove('active');
        document.getElementById('register-panel').classList.remove('active');
        
        if (formType === 'register') {
            document.getElementById('register-panel').classList.add('active');
            // Remove GET error if switching to register to keep it clean
            window.history.replaceState({}, document.title, "index.php"); 
        } else {
            document.getElementById('login-panel').classList.add('active');
        }
    }
</script>

</body>
</html>
