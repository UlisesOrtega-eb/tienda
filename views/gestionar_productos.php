<?php
session_start();
require '../config/db.php';

// Validar que el usuario sea Admin o Vendedor (no Cliente)
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] === 'Cliente') {
    header("Location: ../index.php");
    exit();
}

$error = '';
$success = '';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// --- ACTIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Agregar Producto
    if ($action === 'add_product') {
        $nombre = trim($_POST['nombre']);
        $desc = trim($_POST['descripcion']);
        $precio = (float)($_POST['precio'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $cat_id = (int)($_POST['categoria_id'] ?? 0);
        $img = 'https://via.placeholder.com/300x200?text=Sin+Imagen'; // default image since user requested removal of input

        if(empty($nombre) || $precio <= 0 || $cat_id <= 0) {
            $error = "Nombre, categoría y precio mayor a 0 son obligatorios.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO productos (nombre, descripcion, precio, stock, imagen_url, categoria_id) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$nombre, $desc, $precio, $stock, $img, $cat_id])) {
                $success = "Producto insertado correctamente.";
            } else {
                $error = "Error al insertar producto.";
            }
        }
    }
    // 2. Editar Producto
    if ($action === 'edit_product') {
        $id = (int)$_POST['id'];
        $nombre = trim($_POST['nombre']);
        $desc = trim($_POST['descripcion']);
        $precio = (float)($_POST['precio'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $cat_id = (int)($_POST['categoria_id'] ?? 0);
        
        // We do not change the image URL during edit anymore

        $stmt = $pdo->prepare("UPDATE productos SET nombre=?, descripcion=?, precio=?, stock=?, categoria_id=? WHERE id=?");
        if ($stmt->execute([$nombre, $desc, $precio, $stock, $cat_id, $id])) {
            $success = "Producto #$id editado correctamente.";
        } else {
            $error = "Error al editar producto.";
        }
    }
    // 3. Eliminar Producto
    if ($action === 'delete_product') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM productos WHERE id=?");
        if ($stmt->execute([$id])) {
            $success = "Producto eliminado.";
        } else {
            $error = "Error al eliminar producto.";
        }
    }
    // 4. Agregar Categoría
    if ($action === 'add_category') {
        $cat_name = trim($_POST['nombre_cat']);
        if (!empty($cat_name)) {
            $stmt = $pdo->prepare("INSERT INTO categorias (nombre) VALUES (?)");
            try {
                $stmt->execute([$cat_name]);
                $success = "Categoría '$cat_name' creada.";
            } catch (PDOException $e) {
                $error = "La categoría ya existe o nombre inválido.";
            }
        }
    }
}

// Fetch all Data
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre ASC")->fetchAll();
$productos = $pdo->query("SELECT p.*, c.nombre as cat_name FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id ORDER BY p.id DESC")->fetchAll();

$back_url = ($_SESSION['role_name'] === 'Administrador') ? 'dashboard_admin.php' : 'dashboard_vendedor.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Inventario</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #3B82F6; --bg-main: #F3F4F6; --card-bg: #FFFFFF; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-main); color: #1F2937; margin:0; padding:0; }
        .navbar { background: var(--card-bg); padding: 1rem 2rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); display:flex; justify-content:space-between; align-items:center; }
        .container { padding: 2rem; max-width: 1400px; margin: 0 auto; display:grid; grid-template-columns: 1fr; gap:2rem;}
        @media(min-width: 1024px){ .container {grid-template-columns: 350px 1fr;} }
        
        .card { background: var(--card-bg); border-radius:12px; padding:1.5rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .card h3 { margin-top:0; color: var(--primary); border-bottom: 2px solid #E5E7EB; padding-bottom: 0.5rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.25rem; }
        .form-group input, .form-group select, .form-group textarea { width:100%; padding:0.5rem; border:1px solid #D1D5DB; border-radius:6px; font-family:'Inter';}
        .btn { display:inline-block; padding: 0.5rem 1rem; border:none; border-radius:6px; font-weight:600; cursor:pointer; font-size: 0.9rem; transition:0.2s; }
        .btn-primary { background: var(--primary); color:white; }
        .btn-primary:hover { background: #2563EB; }
        .btn-danger { background: #EF4444; color:white; }
        .btn-danger:hover { background: #DC2626; }
        .btn-edit { background: #F59E0B; color:white; }
        
        table { width:100%; border-collapse: collapse; font-size:0.9rem;}
        th, td { padding:0.75rem; text-align:left; border-bottom:1px solid #E5E7EB; }
        th { background: #F9FAFB; font-weight:600; color:#4B5563;}
        .alerts { margin-bottom:1rem; }
        .alert { padding:1rem; border-radius:8px; font-weight:600; }
        .alert.error { background:#FEE2E2; color:#DC2626; }
        .alert.success { background:#D1FAE5; color:#059669; }

        /* Modal simple for editing */
        .modal { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); align-items:center; justify-content:center; }
        .modal.active { display:flex; }
        .modal-content { background:white; padding:2rem; border-radius:12px; width:400px; max-width:90%; max-height: 90vh; overflow-y: auto;}
    </style>
</head>
<body>

<nav class="navbar">
    <h2>Quantum PC - Inventario</h2>
    <div>
        <a href="<?php echo $back_url; ?>" class="btn" style="background:#E5E7EB; color:#374151; text-decoration:none;">← Volver al Panel</a>
    </div>
</nav>

<div class="container">
    <div class="sidebar">
        <div class="alerts">
            <?php if($error): ?><div class="alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if($success): ?><div class="alert success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
        </div>

        <div class="card" style="margin-bottom:1rem;">
            <h3>🛒 Nuevo Producto</h3>
            <form action="gestionar_productos.php" method="POST">
                <input type="hidden" name="action" value="add_product">
                <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" name="nombre" required>
                </div>
                <div class="form-group">
                    <label>Categoría</label>
                    <select name="categoria_id" required>
                        <option value="">Seleccione...</option>
                        <?php foreach($categorias as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Precio ($)</label>
                    <input type="number" step="0.01" name="precio" required>
                </div>
                <div class="form-group">
                    <label>Stock Inicial</label>
                    <input type="number" name="stock" value="0" required>
                </div>
                <div class="form-group">
                    <label>Descripción</label>
                    <textarea name="descripcion" rows="2"></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Registrar Producto</button>
            </form>
        </div>

        <div class="card">
            <h3>🏷️ Nueva Categoría</h3>
            <form action="gestionar_productos.php" method="POST">
                <input type="hidden" name="action" value="add_category">
                <div class="form-group" style="display:flex; gap:10px;">
                    <input type="text" name="nombre_cat" placeholder="Ej. Laptops" required style="flex:1;">
                    <button type="submit" class="btn btn-primary">Crear</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MAIN TABLE -->
    <div class="card" style="overflow-x:auto;">
        <h3>Directorio de Productos</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($productos as $p): ?>
                <tr>
                    <td><?php echo $p['id']; ?></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($p['nombre']); ?></td>
                    <td><?php echo htmlspecialchars($p['cat_name']); ?></td>
                    <td>$<?php echo number_format($p['precio'], 2); ?></td>
                    <td>
                        <span style="color: <?php echo $p['stock']>5 ? '#065F46' : '#DC2626'; ?>; font-weight:bold;">
                            <?php echo $p['stock']; ?>
                        </span>
                    </td>
                    <td style="display:flex; gap:5px; align-items:center;">
                        <!-- Edit Button opens Modal -->
                        <button class="btn btn-edit" onclick='openEditModal(<?php echo json_encode($p); ?>)'>Editar</button>
                        
                        <form action="gestionar_productos.php" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar este producto?');" style="margin:0;">
                            <input type="hidden" name="action" value="delete_product">
                            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                            <button type="submit" class="btn btn-danger">X</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($productos)): ?>
                    <tr><td colspan="6" style="text-align:center;">No hay productos registrados.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- EDIT MODAL -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <h3 style="margin-top:0; color:var(--primary);">Editar Producto</h3>
        <form action="gestionar_productos.php" method="POST">
            <input type="hidden" name="action" value="edit_product">
            <input type="hidden" name="id" id="edit_id">
            
            <div class="form-group">
                <label>Nombre</label>
                <input type="text" name="nombre" id="edit_nombre" required>
            </div>
            <div class="form-group">
                <label>Categoría</label>
                <select name="categoria_id" id="edit_categoria" required>
                    <?php foreach($categorias as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="display:flex; gap:10px;">
                <div style="flex:1;">
                    <label>Precio</label>
                    <input type="number" step="0.01" name="precio" id="edit_precio" required>
                </div>
                <div style="flex:1;">
                    <label>Stock</label>
                    <input type="number" name="stock" id="edit_stock" required>
                </div>
            </div>
            <div class="form-group">
                <label>Descripción</label>
                <textarea name="descripcion" id="edit_desc" rows="2"></textarea>
            </div>
            <div style="display:flex; gap:10px; margin-top:1.5rem;">
                <button type="submit" class="btn btn-primary" style="flex:1;">Guardar Cambios</button>
                <button type="button" class="btn" onclick="closeEditModal()" style="background:#E5E7EB; flex:1;">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(prod) {
    document.getElementById('edit_id').value = prod.id;
    document.getElementById('edit_nombre').value = prod.nombre;
    document.getElementById('edit_categoria').value = prod.categoria_id;
    document.getElementById('edit_precio').value = prod.precio;
    document.getElementById('edit_stock').value = prod.stock;
    document.getElementById('edit_desc').value = prod.descripcion;
    document.getElementById('editModal').classList.add('active');
}
function closeEditModal() {
    document.getElementById('editModal').classList.remove('active');
}
</script>

</body>
</html>
