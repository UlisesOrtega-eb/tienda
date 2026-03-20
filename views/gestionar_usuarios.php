<?php
session_start();
require '../config/db.php';

// Validar que el usuario sea Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] !== 'Administrador') {
    header("Location: ../index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_user = trim($_POST['username'] ?? '');
    $new_pass = $_POST['password'] ?? '';
    $new_role = (int)($_POST['role_id'] ?? 2); // default Vendedor

    // Strict Password Validation
    $errors_pwd = [];
    if (!preg_match('/^[A-Z]/', $new_pass)) $errors_pwd[] = "iniciar con mayúscula";
    if (!preg_match('/[a-z]/', $new_pass)) $errors_pwd[] = "tener minúscula";
    if (!preg_match('/[0-9]/', $new_pass)) $errors_pwd[] = "tener número";
    if (!preg_match('/[\W_]/', $new_pass)) $errors_pwd[] = "tener carácter especial";
    if (strlen($new_pass) < 8) $errors_pwd[] = "mín. 8 caracteres";

    if (empty($new_user)) {
        $error = "El usuario es requerido.";
    } elseif (!empty($errors_pwd)) {
        $error = "Contraseña débil: Debe " . implode(", ", $errors_pwd) . ".";
    } else {
        $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE username = ?");
        $stmtCheck->execute([$new_user]);
        if ($stmtCheck->fetch()) {
            $error = "El usuario ya existe.";
        } else {
            $hashedPass = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmtInsert = $pdo->prepare("INSERT INTO usuarios (username, password_hash, role_id) VALUES (?, ?, ?)");
            if ($stmtInsert->execute([$new_user, $hashedPass, $new_role])) {
                $roleName = ($new_role === 1) ? 'Administrador' : (($new_role === 2) ? 'Vendedor' : 'Cliente');
                $success = "El usuario '$new_user' ($roleName) fue creado correctamente.";
            } else {
                $error = "Error al crear el usuario en la base de datos.";
            }
        }
    }
}

// Fetch all users to display
$stmtUsers = $pdo->query("SELECT u.id, u.username, r.nombre as role_name FROM usuarios u JOIN roles r ON u.role_id = r.id ORDER BY u.id DESC");
$usuarios = $stmtUsers->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #4F46E5; --bg-main: #F3F4F6; --text-main: #1F2937; --card-bg: #FFFFFF; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-main); color: var(--text-main); margin: 0; padding: 0; }
        .navbar { background: var(--card-bg); padding: 1rem 2rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; color: var(--primary); }
        .container { padding: 3rem 2rem; max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr 2fr; gap: 2rem; }
        @media (max-width: 768px) { .container { grid-template-columns: 1fr; } }
        .card { background: var(--card-bg); border-radius: 12px; padding: 1.5rem; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); }
        h3 { margin-top: 0; margin-bottom: 1.5rem; color: var(--primary); font-size: 1.25rem; }
        .input-group { margin-bottom: 1rem; }
        .input-group label { display: block; margin-bottom: 0.5rem; font-weight: 600; font-size: 0.85rem; }
        .input-group input, .input-group select { width: 100%; padding: 0.75rem; border: 1px solid #D1D5DB; border-radius: 8px; font-size: 1rem; }
        .btn-submit { display: inline-block; width: 100%; padding: 0.75rem; background: var(--primary); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.3s; }
        .btn-submit:hover { background: #4338CA; }
        .msg-error { background: #FEE2E2; color: #DC2626; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .msg-success { background: #D1FAE5; color: #059669; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #E5E7EB; }
        th { background: #F9FAFB; font-weight: 600; }
        .badge { padding: 4px 10px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge.admin { background: #FEE2E2; color: #DC2626; }
        .badge.vendedor { background: #FEF3C7; color: #D97706; }
        .badge.cliente { background: #E0E7FF; color: #4F46E5; }
        .btn-back { display: inline-block; margin-bottom: 1rem; color: #6B7280; text-decoration: none; font-weight: 600; }
        .btn-back:hover { color: var(--text-main); }
    </style>
</head>
<body>

<nav class="navbar">
    <h2>Quantum PC Panel - Administración</h2>
    <div class="user-info">
        <span>Hola, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
    </div>
</nav>

<div class="container">
    
    <div>
        <a href="dashboard_admin.php" class="btn-back">← Volver al Dashboard</a>
        <div class="card">
            <h3>Registrar Nuevo Empleado</h3>
            <?php if ($error) echo "<div class='msg-error'>$error</div>"; ?>
            <?php if ($success) echo "<div class='msg-success'>$success</div>"; ?>
            
            <form action="gestionar_usuarios.php" method="POST">
                <div class="input-group">
                    <label>Nombre de Usuario</label>
                    <input type="text" name="username" required autocomplete="off">
                </div>
                <div class="input-group">
                    <label>Contraseña Guardián</label>
                    <input type="password" name="password" required autocomplete="new-password">
                    <small style="color: #6B7280; font-size: 0.75rem;">Mayúscula, minúscula, número, esp. y 8+ chars.</small>
                </div>
                <div class="input-group">
                    <label>Asignar Rol</label>
                    <select name="role_id" required>
                        <option value="2">Vendedor</option>
                        <option value="1">Administrador</option>
                    </select>
                </div>
                <button type="submit" class="btn-submit">Crear Usuario</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h3>Directorio de Usuarios</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Usuario</th>
                    <th>Rol</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td>#<?php echo $u['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                    <td>
                        <?php 
                            $roleClass = 'cliente';
                            if ($u['role_name'] === 'Administrador') $roleClass = 'admin';
                            if ($u['role_name'] === 'Vendedor') $roleClass = 'vendedor';
                        ?>
                        <span class="badge <?php echo $roleClass; ?>"><?php echo $u['role_name']; ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
