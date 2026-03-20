<?php
// auth/login_action.php
session_start();
require '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validaciones estrictas de contraseña según requisitos
    $errors = [];
    
    // 1. Iniciar con mayúscula
    if (!preg_match('/^[A-Z]/', $password)) {
        $errors[] = "La contraseña debe iniciar con una letra mayúscula.";
    }
    // 2. Al menos una minúscula
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Debe contener al menos una letra minúscula.";
    }
    // 3. Al menos un número
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Debe contener al menos un número.";
    }
    // 4. Al menos un caracter especial
    if (!preg_match('/[\W_]/', $password)) {
        $errors[] = "Debe contener al menos un caracter especial.";
    }
    // 5. Mínimo 8 caracteres
    if (strlen($password) < 8) {
        $errors[] = "Debe tener como mínimo 8 caracteres.";
    }

    if (!empty($errors)) {
        // Redirigir de vuelta al login con el primer error (o todos unidos)
        $errorMsg = implode(" ", $errors);
        header("Location: ../index.php?error=" . urlencode($errorMsg));
        exit();
    }

    // Validar en la base de datos
    try {
        $stmt = $pdo->prepare("SELECT u.*, r.nombre as role_name FROM usuarios u JOIN roles r ON u.role_id = r.id WHERE u.username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Usuario válido, establecer sesión
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['role_name'] = $user['role_name'];

            // Redirección por tipo de usuario
            if ($user['role_name'] === 'Administrador') {
                header("Location: ../views/dashboard_admin.php");
            } elseif ($user['role_name'] === 'Vendedor') {
                header("Location: ../views/dashboard_vendedor.php");
            } else {
                header("Location: ../views/dashboard_cliente.php");
            }
            exit();
        } else {
            // Credenciales incorrectas en la DB
            header("Location: ../index.php?error=" . urlencode("Usuario o contraseña incorrectos."));
            exit();
        }
    } catch (PDOException $e) {
        header("Location: ../index.php?error=" . urlencode("Error de base de datos. Verifique la conexión."));
        exit();
    }
} else {
    header("Location: ../index.php");
    exit();
}
?>
