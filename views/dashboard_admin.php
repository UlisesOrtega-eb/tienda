<?php
session_start();
require '../config/db.php';

// Validar que el usuario esté logueado y sea Administrador
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] !== 'Administrador') {
    header("Location: ../index.php");
    exit();
}

// Fetch metrics
$users_count = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$products_count = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
$low_stock_count = $pdo->query("SELECT COUNT(*) FROM productos WHERE stock < 5")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Administrador</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #4F46E5; --bg-main: #F3F4F6; --text-main: #1F2937; --card-bg: #FFFFFF; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-main); color: var(--text-main); margin: 0; padding: 0; }
        .navbar { background: var(--card-bg); padding: 1rem 2rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; color: var(--primary); }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .badge { background: #EF4444; color: white; padding: 4px 10px; border-radius: 9999px; font-size: 0.8rem; font-weight: 600; }
        .btn-logout { text-decoration: none; color: #EF4444; font-weight: 600; padding: 0.5rem 1rem; border: 1px solid #EF4444; border-radius: 8px; transition: all 0.3s ease; }
        .btn-logout:hover { background: #EF4444; color: white; }
        
        .container { padding: 3rem 2rem; max-width: 1200px; margin: 0 auto; }
        
        .metrics { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-top: 2rem; margin-bottom: 2rem; }
        .metric-card { background: var(--card-bg); border-radius: 12px; padding: 1.5rem; display:flex; align-items:center; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); border-left: 5px solid var(--primary); }
        .metric-info h3 { margin: 0; font-size: 2rem; color: #111827; }
        .metric-info span { color: #6B7280; font-weight:600; font-size:0.875rem; text-transform:uppercase; letter-spacing:0.5px;}
        
        .cards-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; }
        .card { background: var(--card-bg); border-radius: 12px; padding: 1.5rem; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); transition: transform 0.3s ease; border:1px solid #E5E7EB; }
        .card:hover { transform: translateY(-5px); }
        .card h3 { margin-top: 0; font-size: 1.25rem; color: #111827;}
        .card p { color: #6B7280; margin-bottom: 1.5rem;}
        
        .btn-action { display:inline-block; background: var(--primary); color: white; text-decoration: none; padding: 0.75rem 1.5rem; border-radius: 8px; font-weight: 600; transition:0.3s; }
        .btn-action:hover { background: #4338CA; }
    </style>
</head>
<body>

<nav class="navbar">
    <h2>Quantum PC Panel</h2>
    <div class="user-info">
        <span>Hola, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
        <span class="badge">Administrador</span>
        <a href="../auth/logout.php" class="btn-logout">Cerrar Sesión</a>
    </div>
</nav>

<div class="container">
    <h1>Panel de Control Principal</h1>
    
    <div class="metrics">
        <div class="metric-card" style="border-left-color: #3B82F6;">
            <div class="metric-info">
                <span>Usuarios Totales</span>
                <h3><?php echo $users_count; ?></h3>
            </div>
        </div>
        <div class="metric-card" style="border-left-color: #10B981;">
            <div class="metric-info">
                <span>Productos en Catálogo</span>
                <h3><?php echo $products_count; ?></h3>
            </div>
        </div>
        <div class="metric-card" style="border-left-color: #EF4444;">
            <div class="metric-info">
                <span>Alertas Stock Bajo</span>
                <h3><?php echo $low_stock_count; ?></h3>
            </div>
        </div>
    </div>

    <div class="cards-grid">
        <div class="card">
            <h3>Gestión de Usuarios</h3>
            <p>Crear cuentas de Vendedores y Administradores adicionales, o visualizar el directorio actual.</p>
            <a href="gestionar_usuarios.php" class="btn-action">Ir a Usuarios</a>
        </div>
        <div class="card">
            <h3>Inventario Total</h3>
            <p>Añadir nuevos componentes de PC, actualizar stock y precios.</p>
            <a href="gestionar_productos.php" class="btn-action">Ver Inventario</a>
        </div>
        <div class="card">
            <h3>Reportes de Ventas</h3>
            <p>Ver historial detallado de transacciones e ingresos generados.</p>
            <a href="reportes_ventas.php" class="btn-action">Ver Reportes</a>
        </div>
    </div>
</div>

</body>
</html>
