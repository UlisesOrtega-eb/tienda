<?php
// setup.php

$host = 'localhost';
$user = 'root';
$pass = '';

try {
    // 1. Conectar a MySQL para crear la base de datos si no existe
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sqlCreateDB = "CREATE DATABASE IF NOT EXISTS tienda_db";
    $pdo->exec($sqlCreateDB);
    echo "Base de datos 'tienda_db' creada o ya existe.\n";

    // 2. Conectar a la base de datos recién creada
    $pdo = new PDO("mysql:host=$host;dbname=tienda_db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 3. Crear tabla de roles
    $pdo->exec("CREATE TABLE IF NOT EXISTS roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(50) NOT NULL UNIQUE
    )");
    echo "Tabla 'roles' instalada.\n";

    // 4. Crear tabla de usuarios
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role_id INT NOT NULL,
        FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
    )");
    echo "Tabla 'usuarios' instalada.\n";

    // 5. Crear tabla de categorias
    $pdo->exec("CREATE TABLE IF NOT EXISTS categorias (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL UNIQUE
    )");
    echo "Tabla 'categorias' instalada.\n";

    // 6. Crear tabla de productos
    $pdo->exec("CREATE TABLE IF NOT EXISTS productos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(150) NOT NULL,
        descripcion TEXT,
        precio DECIMAL(10,2) NOT NULL,
        stock INT NOT NULL DEFAULT 0,
        imagen_url VARCHAR(255),
        categoria_id INT,
        FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
    )");
    echo "Tabla 'productos' instalada.\n";

    // NUEVO: Crear tablas de reportes de ventas
    $pdo->exec("CREATE TABLE IF NOT EXISTS ventas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        total DECIMAL(10,2) NOT NULL,
        fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    )");
    echo "Tabla 'ventas' instalada.\n";

    $pdo->exec("CREATE TABLE IF NOT EXISTS ventas_detalle (
        id INT AUTO_INCREMENT PRIMARY KEY,
        venta_id INT NOT NULL,
        producto_id INT NOT NULL,
        cantidad INT NOT NULL,
        precio_unitario DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
        FOREIGN KEY (producto_id) REFERENCES productos(id)
    )");
    echo "Tabla 'ventas_detalle' instalada.\n";

    // 7. Insertar roles básicos
    $pdo->exec("INSERT IGNORE INTO roles (id, nombre) VALUES (1, 'Administrador'), (2, 'Vendedor'), (3, 'Cliente')");
    echo "Roles creados.\n";

    // 8. Preparar usuarios de prueba
    $stmt = $pdo->query("SELECT COUNT(*) FROM usuarios");
    if ($stmt->fetchColumn() == 0) {
        $usuarios = [
            ['username' => 'admin', 'password' => 'Admin123!', 'role_id' => 1],
            ['username' => 'juan_vendedor', 'password' => 'Ventas2026#', 'role_id' => 2],
            ['username' => 'maria_cliente', 'password' => 'Cliente.24!', 'role_id' => 3],
        ];
        $stmtInsert = $pdo->prepare("INSERT INTO usuarios (username, password_hash, role_id) VALUES (?, ?, ?)");
        foreach ($usuarios as $u) {
            $stmtInsert->execute([$u['username'], password_hash($u['password'], PASSWORD_DEFAULT), $u['role_id']]);
        }
        echo "Usuarios de prueba creados.\n";
    }

    // 9. Preparar categorías y productos de prueba
    $stmtCat = $pdo->query("SELECT COUNT(*) FROM categorias");
    if ($stmtCat->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO categorias (id, nombre) VALUES (1, 'Tarjetas Gráficas'), (2, 'Procesadores'), (3, 'Memorias RAM')");
        
        $productos = [
            ['RTX 4090 24GB', 'Tarjeta gráfica gama ultra alta', 1599.99, 5, 'https://via.placeholder.com/300x200?text=RTX+4090', 1],
            ['RX 7900 XTX', 'Excelente rendimiento calidad precio', 999.99, 10, 'https://via.placeholder.com/300x200?text=RX+7900+XTX', 1],
            ['Ryzen 9 7950X', 'Procesador para entusiastas', 699.00, 15, 'https://via.placeholder.com/300x200?text=Ryzen+9', 2],
            ['Intel Core i9-14900K', 'Máximo rendimiento por núcleo', 589.50, 8, 'https://via.placeholder.com/300x200?text=Intel+i9', 2],
            ['Corsair Vengeance 32GB DDR5', 'Kit 2x16GB a 6000MHz', 120.00, 30, 'https://via.placeholder.com/300x200?text=RAM+DDR5', 3],
        ];
        $stmtProd = $pdo->prepare("INSERT INTO productos (nombre, descripcion, precio, stock, imagen_url, categoria_id) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($productos as $p) {
            $stmtProd->execute($p);
        }
        echo "Productos de prueba (catálogo) creados.\n";
    }

    echo "¡Setup completado satisfactoriamente!\n";


}
catch (PDOException $e) {
    die("Error durante la configuración: " . $e->getMessage());
}
?>
