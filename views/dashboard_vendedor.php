<?php
session_start();
require '../config/db.php';

// Validar que el usuario esté logueado y sea Vendedor
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] !== 'Vendedor') {
    header("Location: ../index.php");
    exit();
}

// Fetch Inventory
$stmt = $pdo->query("SELECT p.id, p.nombre, p.stock, p.precio, c.nombre as categoria FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id ORDER BY p.stock ASC");
$inventario = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Vendedor</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #10B981; --bg-main: #F3F4F6; --text-main: #1F2937; --card-bg: #FFFFFF; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-main); color: var(--text-main); margin: 0; padding: 0; }
        .navbar { background: var(--card-bg); padding: 1rem 2rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; color: var(--primary); }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .badge { background: var(--primary); color: white; padding: 4px 10px; border-radius: 9999px; font-size: 0.8rem; font-weight: 600; }
        .btn-logout { text-decoration: none; color: #EF4444; font-weight: 600; padding: 0.5rem 1rem; border: 1px solid #EF4444; border-radius: 8px; transition: all 0.3s ease; }
        .btn-logout:hover { background: #EF4444; color: white; }
        
        .container { padding: 3rem 2rem; max-width: 1200px; margin: 0 auto; }
        
        .card { background: var(--card-bg); border-radius: 12px; padding: 1.5rem; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); border-top: 4px solid var(--primary); }
        h3 { margin-top: 0; font-size: 1.25rem; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #E5E7EB; }
        th { background: #F9FAFB; font-weight: 600; font-size: 0.875rem; color:#6B7280; text-transform:uppercase; }
        .stock-badge { padding: 4px 10px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;}
        .stock-ok { background: #D1FAE5; color:#065F46; }
        .stock-low { background: #FEE2E2; color:#DC2626; }
    </style>
</head>
<body>

<nav class="navbar">
    <h2>Quantum PC POS</h2>
    <div class="user-info">
        <span>Hola, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
        <span class="badge">Vendedor</span>
        <a href="../auth/logout.php" class="btn-logout">Cerrar Sesión</a>
    </div>
</nav>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom:0.5rem;">
        <h1 style="margin: 0;">Terminal de Control</h1>
        <div>
            <a href="gestionar_productos.php" class="btn-logout" style="border-color:var(--primary); color:var(--primary); margin-right: 10px;">Actualizar Precios / Stock</a>
            <a href="reportes_ventas.php" class="btn-logout" style="border-color:#3B82F6; color:#3B82F6;">Historial de Ventas</a>
        </div>
    </div>
    <p style="color:#6B7280; margin-bottom: 2rem;">Revisión rápida de inventario y existencias.</p>
    
    <div class="card">
        <h3>Vista Rápida de Inventario</h3>
        <table>
            <thead>
                <tr>
                    <th>Categoría</th>
                    <th>Producto</th>
                    <th>Precio</th>
                    <th>Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inventario as $item): ?>
                <tr>
                    <td style="color:#6B7280; font-size:0.875rem;"><?php echo htmlspecialchars($item['categoria']); ?></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($item['nombre']); ?></td>
                    <td>$<?php echo number_format($item['precio'], 2); ?></td>
                    <td>
                        <?php 
                            $class = $item['stock'] < 5 ? 'stock-low' : 'stock-ok';
                            $text = $item['stock'] == 0 ? 'Agotado' : $item['stock'] . ' unid.';
                        ?>
                        <span class="stock-badge <?php echo $class; ?>"><?php echo $text; ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
