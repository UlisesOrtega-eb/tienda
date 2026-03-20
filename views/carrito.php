<?php
session_start();
require '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] !== 'Cliente') {
    header("Location: ../index.php");
    exit();
}

// Inicializar carrito si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Agregar al carrito
if ($action === 'add' && isset($_POST['producto_id'])) {
    $id = (int)$_POST['producto_id'];
    
    // Check if product exists and has stock
    $stmt = $pdo->prepare("SELECT stock FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    $prod = $stmt->fetch();
    
    if ($prod && $prod['stock'] > 0) {
        if (isset($_SESSION['carrito'][$id])) {
            // Verificar no exceder el stock disponible
            if ($_SESSION['carrito'][$id] < $prod['stock']) {
                $_SESSION['carrito'][$id]++;
            }
        } else {
            $_SESSION['carrito'][$id] = 1;
        }
        header("Location: dashboard_cliente.php?add_success=1");
        exit();
    }
}

// Eliminar del carrito
if ($action === 'remove' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if (isset($_SESSION['carrito'][$id])) {
        unset($_SESSION['carrito'][$id]);
    }
    header("Location: carrito.php");
    exit();
}

// Vaciar carrito
if ($action === 'clear') {
    $_SESSION['carrito'] = [];
    header("Location: carrito.php");
    exit();
}

// Simular Compra (Checkout)
$checkout_success = false;
if ($action === 'checkout' && !empty($_SESSION['carrito'])) {
    try {
        $pdo->beginTransaction();
        
        $total_compra = 0;
        
        // Calcular el total a partir del precio actual de la bd para seguridad
        foreach ($_SESSION['carrito'] as $id => $qty) {
            $stmtCheck = $pdo->prepare("SELECT precio FROM productos WHERE id = ?");
            $stmtCheck->execute([$id]);
            $prod = $stmtCheck->fetch();
            if ($prod) {
                $total_compra += $prod['precio'] * $qty;
            }
        }

        // Insertar en ventas
        $stmtVenta = $pdo->prepare("INSERT INTO ventas (usuario_id, total) VALUES (?, ?)");
        $stmtVenta->execute([$_SESSION['user_id'], $total_compra]);
        $venta_id = $pdo->lastInsertId();
        
        foreach ($_SESSION['carrito'] as $id => $qty) {
            // Descontar stock
            $stmtUpdate = $pdo->prepare("UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?");
            $stmtUpdate->execute([$qty, $id, $qty]);
            
            // Registrar detalle de venta
            $stmtDetalle = $pdo->prepare("INSERT INTO ventas_detalle (venta_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, (SELECT precio FROM productos WHERE id = ?))");
            $stmtDetalle->execute([$venta_id, $id, $qty, $id]);
        }
        
        $pdo->commit();
        $_SESSION['carrito'] = []; // Vaciar carrito tras la compra
        $checkout_success = true;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error al procesar la compra.";
    }
}

// Obtener detalles de productos en el carrito
$productos_carrito = [];
$total_compra = 0;

if (!empty($_SESSION['carrito'])) {
    // Preparar placeholders
    $ids = array_keys($_SESSION['carrito']);
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    
    $stmtCart = $pdo->prepare("SELECT * FROM productos WHERE id IN ($placeholders)");
    $stmtCart->execute($ids);
    $items = $stmtCart->fetchAll();
    
    foreach ($items as $item) {
        $qty = $_SESSION['carrito'][$item['id']];
        $subtotal = $item['precio'] * $qty;
        $total_compra += $subtotal;
        
        $item['cantidad'] = $qty;
        $item['subtotal'] = $subtotal;
        $productos_carrito[] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito de Compras</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #10B981; --primary-hover: #059669; --bg-main: #F3F4F6; --text-main: #1F2937; --card-bg: #FFFFFF; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-main); color: var(--text-main); margin: 0; padding: 0; }
        .navbar { background: var(--card-bg); padding: 1rem 2rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); display: flex; justify-content: space-between; align-items: center; position: sticky; top:0; z-index: 10;}
        .navbar h2 { margin: 0; color: #3B82F6; }
        .container { padding: 3rem 2rem; max-width: 1000px; margin: 0 auto; }
        .btn-back { display: inline-block; margin-bottom: 2rem; color: #6B7280; text-decoration: none; font-weight: 600; }
        .btn-back:hover { color: #1F2937; }
        
        .card { background: var(--card-bg); border-radius: 12px; padding: 2rem; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); }
        .table-cart { width: 100%; border-collapse: collapse; margin-bottom: 2rem; }
        .table-cart th, .table-cart td { padding: 1rem; text-align: left; border-bottom: 1px solid #E5E7EB; }
        .table-cart th { font-weight: 600; color: #6B7280; text-transform: uppercase; font-size: 0.75rem; }
        
        .prod-info { display: flex; align-items: center; gap: 15px; }
        .prod-img { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; background: #F3F4F6; }
        .prod-name { font-weight: 600; color: #111827; }
        
        .btn-remove { color: #EF4444; font-size: 0.875rem; text-decoration: none; font-weight: 600; }
        .btn-remove:hover { text-decoration: underline; }
        
        .cart-footer { display: flex; justify-content: space-between; align-items: flex-end; border-top: 2px solid #E5E7EB; padding-top: 2rem; }
        .total-box { text-align: right; }
        .total-label { font-size: 0.875rem; color: #6B7280; text-transform: uppercase; font-weight: 600; }
        .total-price { font-size: 2rem; font-weight: 700; color: #111827; margin-top: 0.5rem; }
        
        .btn-checkout { background: var(--primary); color: white; border: none; padding: 1rem 2rem; border-radius: 8px; font-weight: 700; font-size: 1.1rem; cursor: pointer; transition: 0.3s; margin-top: 1rem;}
        .btn-checkout:hover { background: var(--primary-hover); transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(16,185,129,0.3); }
        .btn-checkout:disabled { background: #9CA3AF; cursor: not-allowed; transform: none; box-shadow: none; }
        
        .btn-clear { background: #F3F4F6; color: #4B5563; border: 1px solid #D1D5DB; padding: 0.75rem 1.5rem; border-radius: 8px; font-weight: 600; cursor: pointer; text-decoration:none; }
        .btn-clear:hover { background: #E5E7EB; }

        .success-box { text-align: center; padding: 3rem; background: #ECFDF5; border-radius: 16px; border: 2px dashed #34D399; }
        .success-box h2 { color: #065F46; font-size: 2rem; margin-bottom: 1rem;}
        .success-box p { color: #047857; margin-bottom: 2rem; }
        .success-btn { background: #10B981; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 8px; font-weight: 600; }
    </style>
</head>
<body>

<nav class="navbar">
    <h2>Quantum PC</h2>
    <div class="user-info">
        <span>Hola, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
        <a href="../auth/logout.php" style="color: #EF4444; font-weight:600; text-decoration:none;">Salir</a>
    </div>
</nav>

<div class="container">
    <a href="dashboard_cliente.php" class="btn-back">← Volver al Catálogo</a>

    <div class="card">
        <?php if ($checkout_success): ?>
            <div class="success-box">
                <h2>¡Compra Exitosa! 🎉</h2>
                <p>Tu pedido ha sido procesado. El inventario se ha actualizado correctamente.</p>
                <a href="dashboard_cliente.php" class="success-btn">Seguir Comprando</a>
            </div>
        <?php else: ?>
        
            <h1 style="margin-top:0; margin-bottom:2rem;">Mi Carrito</h1>

            <?php if (empty($productos_carrito)): ?>
                <div style="text-align:center; color:#6B7280; padding:2rem 0;">
                    <h3 style="margin-bottom:1rem;">Tu carrito está vacío</h3>
                    <p>Agrega algunos componentes espectaculares a tu carrito de compras.</p>
                </div>
            <?php else: ?>
                <table class="table-cart">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Precio Unitario</th>
                            <th>Cantidad</th>
                            <th>Subtotal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($productos_carrito as $item): ?>
                            <tr>
                                <td>
                                    <div class="prod-info">
                                        <img src="<?php echo htmlspecialchars($item['imagen_url']); ?>" alt="img" class="prod-img">
                                        <div>
                                            <div class="prod-name"><?php echo htmlspecialchars($item['nombre']); ?></div>
                                            <div style="font-size:0.8rem; color:#6B7280;">Quedan <?php echo $item['stock']; ?> disp.</div>
                                        </div>
                                    </div>
                                </td>
                                <td>$<?php echo number_format($item['precio'], 2); ?></td>
                                <td><strong><?php echo $item['cantidad']; ?></strong></td>
                                <td style="font-weight:600;">$<?php echo number_format($item['subtotal'], 2); ?></td>
                                <td>
                                    <a href="carrito.php?action=remove&id=<?php echo $item['id']; ?>" class="btn-remove">Eliminar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="cart-footer">
                    <div>
                        <a href="carrito.php?action=clear" class="btn-clear">Vaciar Carrito</a>
                    </div>
                    <div class="total-box">
                        <div class="total-label">Total a Pagar</div>
                        <div class="total-price">$<?php echo number_format($total_compra, 2); ?></div>
                        
                        <form action="carrito.php" method="POST">
                            <input type="hidden" name="action" value="checkout">
                            <button type="submit" class="btn-checkout">Comprar Ahora</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</div>

</body>
</html>
