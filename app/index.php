<?php
// Conexiones a las bases de datos
$mysqli = new mysqli("mysql", "root", "root", "testdb");
$pg = pg_connect("host=postgres dbname=testdb user=testuser password=123456");

// Crear tablas si no existen
if ($mysqli) {
    $mysqli->query("CREATE TABLE IF NOT EXISTS usuarios (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100), email VARCHAR(100))");
}
if ($pg) {
    pg_query($pg, "CREATE TABLE IF NOT EXISTS productos (id SERIAL PRIMARY KEY, nombre VARCHAR(100), precio DECIMAL(10,2))");
}

// Procesar operaciones CRUD para MySQL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_user' && $mysqli) {
        $nombre = $mysqli->real_escape_string($_POST['nombre']);
        $email = $mysqli->real_escape_string($_POST['email']);
        $mysqli->query("INSERT INTO usuarios (nombre, email) VALUES ('$nombre', '$email')");
    } elseif ($_POST['action'] === 'update_user' && $mysqli) {
        $id = (int)$_POST['id'];
        $nombre = $mysqli->real_escape_string($_POST['nombre']);
        $email = $mysqli->real_escape_string($_POST['email']);
        $mysqli->query("UPDATE usuarios SET nombre='$nombre', email='$email' WHERE id=$id");
    } elseif ($_POST['action'] === 'delete_user' && $mysqli) {
        $id = (int)$_POST['id'];
        $mysqli->query("DELETE FROM usuarios WHERE id=$id");
    }
}

// Procesar operaciones CRUD para PostgreSQL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_pg'])) {
    if ($_POST['action_pg'] === 'add_product' && $pg) {
        $nombre = pg_escape_string($pg, $_POST['nombre']);
        $precio = (float)$_POST['precio'];
        pg_query($pg, "INSERT INTO productos (nombre, precio) VALUES ('$nombre', $precio)");
    } elseif ($_POST['action_pg'] === 'update_product' && $pg) {
        $id = (int)$_POST['id'];
        $nombre = pg_escape_string($pg, $_POST['nombre']);
        $precio = (float)$_POST['precio'];
        pg_query($pg, "UPDATE productos SET nombre='$nombre', precio=$precio WHERE id=$id");
    } elseif ($_POST['action_pg'] === 'delete_product' && $pg) {
        $id = (int)$_POST['id'];
        pg_query($pg, "DELETE FROM productos WHERE id=$id");
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            color: white;
        }
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        .status {
            background: rgba(255, 255, 255, 0.9);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        .section h2 {
            color: #667eea;
            margin-bottom: 20px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        .btn {
            background: #667eea;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-right: 10px;
        }
        .btn:hover {
            background: #5a6fd8;
        }
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #218838;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f8f9fa;
            font-weight: bold;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .actions {
            display: flex;
            gap: 5px;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.4);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 500px;
            border-radius: 10px;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover {
            color: black;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>CRUD</h1>
            <p>Gestión de Usuarios y Productos</p>
        </div>

        <div class="status">
            <?php
            echo $mysqli ? " MySQL conectado" : " MySQL error";
            echo " | ";
            echo $pg ? " PostgreSQL conectado" : " PostgreSQL error";
            ?>
        </div>

        <!-- Sección MySQL - Usuarios -->
        <div class="section">
            <h2>Usuarios (MySQL)</h2>
            
            <form method="POST" style="margin-bottom: 20px;">
                <input type="hidden" name="action" value="add_user">
                <div class="form-group">
                    <label>Nombre:</label>
                    <input type="text" name="nombre" required>
                </div>
                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" name="email" required>
                </div>
                <button type="submit" class="btn btn-success"> Agregar Usuario</button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($mysqli) {
                        $result = $mysqli->query("SELECT * FROM usuarios ORDER BY id");
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>
                                <td>{$row['id']}</td>
                                <td>{$row['nombre']}</td>
                                <td>{$row['email']}</td>
                                <td class='actions'>
                                    <button class='btn' onclick='editUser({$row['id']}, \"{$row['nombre']}\", \"{$row['email']}\")'>✏️ Editar</button>
                                    <form method='POST' style='display:inline;'>
                                        <input type='hidden' name='action' value='delete_user'>
                                        <input type='hidden' name='id' value='{$row['id']}'>
                                        <button type='submit' class='btn btn-danger' onclick='return confirm(\"¿Eliminar usuario?\")'>🗑️ Eliminar</button>
                                    </form>
                                </td>
                            </tr>";
                        }
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <!-- Sección PostgreSQL - Productos -->
        <div class="section">
            <h2>Productos (PostgreSQL)</h2>
            
            <form method="POST" style="margin-bottom: 20px;">
                <input type="hidden" name="action_pg" value="add_product">
                <div class="form-group">
                    <label>Nombre:</label>
                    <input type="text" name="nombre" required>
                </div>
                <div class="form-group">
                    <label>Precio:</label>
                    <input type="number" name="precio" step="0.01" required>
                </div>
                <button type="submit" class="btn btn-success"> Agregar Producto</button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Precio</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($pg) {
                        $result = pg_query($pg, "SELECT * FROM productos ORDER BY id");
                        while ($row = pg_fetch_assoc($result)) {
                            echo "<tr>
                                <td>{$row['id']}</td>
                                <td>{$row['nombre']}</td>
                                <td>\${$row['precio']}</td>
                                <td class='actions'>
                                    <button class='btn' onclick='editProduct({$row['id']}, \"{$row['nombre']}\", {$row['precio']})'>✏️ Editar</button>
                                    <form method='POST' style='display:inline;'>
                                        <input type='hidden' name='action_pg' value='delete_product'>
                                        <input type='hidden' name='id' value='{$row['id']}'>
                                        <button type='submit' class='btn btn-danger' onclick='return confirm(\"¿Eliminar producto?\")'>🗑️ Eliminar</button>
                                    </form>
                                </td>
                            </tr>";
                        }
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal para editar usuario -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editUserModal')">&times;</span>
            <h2>Editar Usuario</h2>
            <form method="POST">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="id" id="editUserId">
                <div class="form-group">
                    <label>Nombre:</label>
                    <input type="text" name="nombre" id="editUserNombre" required>
                </div>
                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" name="email" id="editUserEmail" required>
                </div>
                <button type="submit" class="btn">💾 Guardar Cambios</button>
            </form>
        </div>
    </div>

    <!-- Modal para editar producto -->
    <div id="editProductModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editProductModal')">&times;</span>
            <h2>Editar Producto</h2>
            <form method="POST">
                <input type="hidden" name="action_pg" value="update_product">
                <input type="hidden" name="id" id="editProductId">
                <div class="form-group">
                    <label>Nombre:</label>
                    <input type="text" name="nombre" id="editProductNombre" required>
                </div>
                <div class="form-group">
                    <label>Precio:</label>
                    <input type="number" name="precio" id="editProductPrecio" step="0.01" required>
                </div>
                <button type="submit" class="btn">💾 Guardar Cambios</button>
            </form>
        </div>
    </div>

    <script>
        function editUser(id, nombre, email) {
            document.getElementById('editUserId').value = id;
            document.getElementById('editUserNombre').value = nombre;
            document.getElementById('editUserEmail').value = email;
            document.getElementById('editUserModal').style.display = 'block';
        }

        function editProduct(id, nombre, precio) {
            document.getElementById('editProductId').value = id;
            document.getElementById('editProductNombre').value = nombre;
            document.getElementById('editProductPrecio').value = precio;
            document.getElementById('editProductModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>

