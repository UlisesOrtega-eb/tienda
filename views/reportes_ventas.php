<?php
session_start();
require '../config/db.php';

// Validar que el usuario sea Admin o Vendedor (no Cliente)
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] === 'Cliente') {
    header("Location: ../index.php");
    exit();
}

// Fetch ventas from database
$stmt = $pdo->query("SELECT v.id, v.total, v.fecha, u.username as cliente FROM ventas v JOIN usuarios u ON v.usuario_id = u.id ORDER BY v.fecha DESC");
$ventas = $stmt->fetchAll();

$back_url = ($_SESSION['role_name'] === 'Administrador') ? 'dashboard_admin.php' : 'dashboard_vendedor.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de Ventas</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #3B82F6; --bg-main: #F3F4F6; --card-bg: #FFFFFF; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-main); color: #1F2937; margin:0; padding:0; }
        .navbar { background: var(--card-bg); padding: 1rem 2rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); display:flex; justify-content:space-between; align-items:center; }
        .container { padding: 3rem 2rem; max-width: 1200px; margin: 0 auto; }
        
        .card { background: var(--card-bg); border-radius:12px; padding:1.5rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .card h3 { margin-top:0; color: var(--primary); border-bottom: 2px solid #E5E7EB; padding-bottom: 0.5rem; }
        .btn { display:inline-block; padding: 0.5rem 1rem; border:none; border-radius:6px; font-weight:600; cursor:pointer; font-size: 0.9rem; transition:0.2s; }
        
        table { width:100%; border-collapse: collapse; font-size:0.9rem;}
        th, td { padding:1rem; text-align:left; border-bottom:1px solid #E5E7EB; }
        th { background: #F9FAFB; font-weight:600; color:#4B5563;}
        .badge { padding: 4px 8px; border-radius: 9999px; font-weight: 600; font-size: 0.75rem; background:#D1FAE5; color:#065F46;}
        
        .detalle-btn { background: #E5E7EB; color: #374151; padding: 4px 10px; border-radius: 6px; cursor: pointer; text-decoration:none; font-size: 0.8rem; font-weight: 600;}
        .detalle-btn:hover { background: #D1D5DB; }
    </style>
</head>
<body>

<nav class="navbar">
    <h2>Quantum PC - Reportes de Ventas</h2>
    <div>
        <a href="<?php echo $back_url; ?>" class="btn" style="background:#E5E7EB; color:#374151; text-decoration:none;">← Volver al Panel</a>
    </div>
</nav>

<div class="container">
    <div class="card" style="overflow-x:auto;">
        <h3>Historial Completo de Transacciones</h3>
        <table>
            <thead>
                <tr>
                    <th>Ticket / ID Venta</th>
                    <th>Fecha y Hora</th>
                    <th>Cliente</th>
                    <th>Total Pagado</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($ventas as $v): ?>
                <tr>
                    <td style="font-weight:600; color: #6B7280;">#<?php echo str_pad($v['id'], 5, '0', STR_PAD_LEFT); ?></td>
                    <td><?php echo date('d/m/Y h:i A', strtotime($v['fecha'])); ?></td>
                    <td><strong><?php echo htmlspecialchars($v['cliente']); ?></strong></td>
                    <td style="font-weight:600; color: #059669;">$<?php echo number_format($v['total'], 2); ?></td>
                    <td><span class="badge">Completada</span></td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($ventas)): ?>
                    <tr><td colspan="5" style="text-align:center;">No hay ventas registradas en el sistema.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
