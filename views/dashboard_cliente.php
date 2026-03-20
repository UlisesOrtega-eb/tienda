<?php
session_start();
require '../config/db.php';

// Validar que el usuario esté logueado y sea Cliente
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] !== 'Cliente') {
    header("Location: ../index.php");
    exit();
}

// Fetch products
$stmt = $pdo->query("SELECT p.*, c.nombre as categoria FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id WHERE p.stock > 0 ORDER BY p.id DESC");
$productos = $stmt->fetchAll();

// Contar ítems en el carrito
$cart_count = 0;
if (isset($_SESSION['carrito'])) {
    foreach ($_SESSION['carrito'] as $qty) {
        $cart_count += $qty;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo - Cliente</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #3B82F6; --primary-hover: #2563EB; --bg-main: #F3F4F6; --text-main: #1F2937; --card-bg: #FFFFFF; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-main); color: var(--text-main); margin: 0; padding: 0; }
        .navbar { background: var(--card-bg); padding: 1rem 2rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); display: flex; justify-content: space-between; align-items: center; position: sticky; top:0; z-index: 10;}
        .navbar h2 { margin: 0; color: var(--primary); }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .badge { background: var(--primary); color: white; padding: 4px 10px; border-radius: 9999px; font-size: 0.8rem; font-weight: 600; text-decoration: none;}
        .cart-btn { background: #10B981; color: white; padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; font-weight: 600; display:flex; align-items:center; gap: 5px; transition: 0.3s;}
        .cart-btn:hover { background: #059669; }
        .btn-logout { text-decoration: none; color: #EF4444; font-weight: 600; padding: 0.5rem 1rem; border: 1px solid #EF4444; border-radius: 8px; transition: all 0.3s ease; }
        .btn-logout:hover { background: #EF4444; color: white; }
        
        .container { padding: 3rem 2rem; max-width: 1200px; margin: 0 auto; }
        .catalog-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 2rem; margin-top: 2rem; }
        .product-card { background: var(--card-bg); border-radius: 16px; overflow: hidden; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); display: flex; flex-direction: column; transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1); border: 1px solid #E5E7EB;}
        .product-card:hover { transform: translateY(-8px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); }
        .prod-content { padding: 1.5rem; flex-grow: 1; display: flex; flex-direction: column;}
        .prod-cat { font-size: 0.75rem; font-weight: 600; color: var(--primary); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 0.5rem;}
        .prod-title { font-size: 1.25rem; font-weight: 700; color: #111827; margin: 0 0 0.5rem 0; line-height: 1.2;}
        .prod-desc { color: #6B7280; font-size: 0.875rem; margin-bottom: 1.5rem; flex-grow: 1; }
        .prod-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #F3F4F6; padding-top: 1rem;}
        .prod-price { font-size: 1.5rem; font-weight: 700; color: #111827; }
        
        .add-cart-form { margin: 0; }
        .btn-add { background: var(--primary); color: white; border: none; padding: 0.75rem 1rem; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.2s; }
        .btn-add:hover { background: var(--primary-hover); transform: scale(1.05); }
        
        /* Success/Error flashes */
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1rem; font-weight: 600; text-align:center;}
        .alert.success { background: #D1FAE5; color: #065F46; }
    </style>
</head>
<body>

<nav class="navbar">
    <h2>Catálogo Quantum PC</h2>
    <div class="user-info">
        <a href="carrito.php" class="cart-btn">🛒 Carrito (<?php echo $cart_count; ?>)</a>
        <span>Hola, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
        <span class="badge">Cliente VIP</span>
        <a href="../auth/logout.php" class="btn-logout">Salir</a>
    </div>
</nav>

<div class="container">
    <h1>Tienda de Componentes y Accesorios</h1>
    <p style="color: #6B7280; margin-bottom: 2rem;">Los mejores precios para ensamblar tu PC Gamer o de Trabajo.</p>
    
    <?php if(isset($_GET['add_success'])): ?>
        <div class="alert success">¡Producto agregado al carrito exitosamente!</div>
    <?php endif; ?>

    <div class="catalog-grid">
        <?php foreach($productos as $p): ?>
        <div class="product-card">
            <div class="prod-content">
                <div class="prod-cat"><?php echo htmlspecialchars($p['categoria']); ?></div>
                <h3 class="prod-title"><?php echo htmlspecialchars($p['nombre']); ?></h3>
                <p class="prod-desc"><?php echo htmlspecialchars($p['descripcion']); ?></p>
                
                <div class="prod-footer">
                    <span class="prod-price">$<?php echo number_format($p['precio'], 2); ?></span>
                    
                    <form action="carrito.php" method="POST" class="add-cart-form">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="producto_id" value="<?php echo $p['id']; ?>">
                        <button type="submit" class="btn-add">Agregar</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>