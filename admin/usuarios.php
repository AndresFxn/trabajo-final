<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

$message = '';
$error = '';


if ($_POST) {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'cambiar_tipo':
                    $query = "UPDATE usuarios SET tipo = :tipo WHERE id = :usuario_id AND id != :admin_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':tipo', $_POST['tipo']);
                    $stmt->bindParam(':usuario_id', $_POST['usuario_id']);
                    $stmt->bindParam(':admin_id', $_SESSION['user_id']);
                    $stmt->execute();
                    $message = 'Tipo de usuario actualizado exitosamente';
                    break;
                    
                case 'crear_usuario':

                    $check_query = "SELECT id FROM usuarios WHERE email = :email";
                    $check_stmt = $db->prepare($check_query);
                    $check_stmt->bindParam(':email', $_POST['email']);
                    $check_stmt->execute();
                    
                    if ($check_stmt->rowCount() == 0) {
                        $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                        
                        $query = "INSERT INTO usuarios (nombre, email, password, telefono, licencia, tipo) 
                                  VALUES (:nombre, :email, :password, :telefono, :licencia, :tipo)";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':nombre', $_POST['nombre']);
                        $stmt->bindParam(':email', $_POST['email']);
                        $stmt->bindParam(':password', $hashed_password);
                        $stmt->bindParam(':telefono', $_POST['telefono']);
                        $stmt->bindParam(':licencia', $_POST['licencia']);
                        $stmt->bindParam(':tipo', $_POST['tipo']);
                        $stmt->execute();
                        
                        $message = 'Usuario creado exitosamente';
                    } else {
                        $error = 'El email ya está registrado';
                    }
                    break;
            }
        }
    } catch (PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}


try {
    $query = "SELECT u.*, 
                     COUNT(DISTINCT r.id) as total_reservas,
                     COUNT(DISTINCT a.id) as total_alquileres,
                     COALESCE(SUM(CASE WHEN a.estado = 'finalizado' THEN a.precio_total ELSE 0 END), 0) as total_gastado
              FROM usuarios u
              LEFT JOIN reservas r ON u.id = r.usuario_id
              LEFT JOIN alquileres a ON u.id = a.usuario_id
              GROUP BY u.id
              ORDER BY u.fecha_registro DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'Error al cargar usuarios: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navegación -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <a href="dashboard.php" class="text-xl font-semibold text-gray-900">Panel de Administración</a>
                    </div>
                    <div class="hidden md:block">
                        <div class="ml-10 flex items-baseline space-x-4">
                            <a href="dashboard.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Dashboard</a>
                            <a href="vehiculos.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Vehículos</a>
                            <a href="reservas.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Reservas</a>
                            <a href="alquileres.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Alquileres</a>
                            <a href="usuarios.php" class="bg-gray-900 text-white px-3 py-2 rounded-md text-sm font-medium">Usuarios</a>
                            <a href="precios.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Precios</a>
                            <a href="reportes.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Reportes</a>
                        </div>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-700"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="../auth/logout.php" class="text-gray-500 hover:text-gray-700 text-sm font-medium">
                        Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Gestión de Usuarios</h1>
        </div>

        <?php if ($message): ?>
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Pestañas -->
        <div class="mb-6">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex space-x-8">
                    <button onclick="showTab('lista')" id="tab-lista" class="tab-button border-b-2 border-indigo-500 text-indigo-600 py-2 px-1 text-sm font-medium">
                        Lista de Usuarios
                    </button>
                    <button onclick="showTab('crear')" id="tab-crear" class="tab-button border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-2 px-1 text-sm font-medium">
                        Crear Usuario
                    </button>
                </nav>
            </div>
        </div>

        <!-- Tab Lista de Usuarios -->
        <div id="content-lista" class="tab-content">
            <!-- Filtros -->
            <div class="mb-6 bg-white shadow rounded-lg p-4">
                <div class="flex space-x-4">
                    <button onclick="filtrarUsuarios('todos')" class="filter-btn bg-indigo-600 text-white px-4 py-2 rounded-md text-sm font-medium">
                        Todos
                    </button>
                    <button onclick="filtrarUsuarios('admin')" class="filter-btn bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium">
                        Administradores
                    </button>
                    <button onclick="filtrarUsuarios('cliente')" class="filter-btn bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium">
                        Clientes
                    </button>
                </div>
            </div>

            <!-- Lista de Usuarios -->
            <div class="bg-white shadow overflow-hidden sm:rounded-md">
                <ul class="divide-y divide-gray-200">
                    <?php foreach ($usuarios as $usuario): ?>
                        <li class="usuario-item" data-tipo="<?php echo $usuario['tipo']; ?>">
                            <div class="px-6 py-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <h3 class="text-lg font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($usuario['nombre']); ?>
                                                    <?php if ($usuario['id'] == $_SESSION['user_id']): ?>
                                                        <span class="text-sm text-blue-600">(Tú)</span>
                                                    <?php endif; ?>
                                                </h3>
                                                <p class="text-sm text-gray-600">
                                                    <?php echo htmlspecialchars($usuario['email']); ?>
                                                </p>
                                                <?php if ($usuario['telefono']): ?>
                                                    <p class="text-sm text-gray-600">
                                                        Tel: <?php echo htmlspecialchars($usuario['telefono']); ?>
                                                    </p>
                                                <?php endif; ?>
                                                <?php if ($usuario['licencia']): ?>
                                                    <p class="text-sm text-gray-600">
                                                        Licencia: <?php echo htmlspecialchars($usuario['licencia']); ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-right">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                                    <?php echo $usuario['tipo'] === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'; ?>">
                                                    <?php echo ucfirst($usuario['tipo']); ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-2 grid grid-cols-1 md:grid-cols-4 gap-4 text-sm text-gray-600">
                                            <div>
                                                <span class="font-medium">Registro:</span>
                                                <?php echo date('d/m/Y', strtotime($usuario['fecha_registro'])); ?>
                                            </div>
                                            <div>
                                                <span class="font-medium">Reservas:</span>
                                                <?php echo $usuario['total_reservas']; ?>
                                            </div>
                                            <div>
                                                <span class="font-medium">Alquileres:</span>
                                                <?php echo $usuario['total_alquileres']; ?>
                                            </div>
                                            <div>
                                                <span class="font-medium">Total gastado:</span>
                                                $<?php echo number_format($usuario['total_gastado'], 2); ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Acciones -->
                                        <?php if ($usuario['id'] != $_SESSION['user_id']): ?>
                                            <div class="mt-4">
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="action" value="cambiar_tipo">
                                                    <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                                    <select name="tipo" onchange="this.form.submit()" 
                                                            class="text-sm border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                                                        <option value="cliente" <?php echo $usuario['tipo'] === 'cliente' ? 'selected' : ''; ?>>Cliente</option>
                                                        <option value="admin" <?php echo $usuario['tipo'] === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                                    </select>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- Tab Crear Usuario -->
        <div id="content-crear" class="tab-content hidden">
            <div class="max-w-2xl mx-auto">
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Crear Nuevo Usuario</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="crear_usuario">
                        <div class="grid grid-cols-1 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Nombre Completo *</label>
                                <input type="text" name="nombre" required 
                                       class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Email *</label>
                                <input type="email" name="email" required 
                                       class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Contraseña *</label>
                                <input type="password" name="password" required minlength="6"
                                       class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                <p class="mt-1 text-sm text-gray-500">Mínimo 6 caracteres</p>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Teléfono</label>
                                    <input type="tel" name="telefono" 
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Número de Licencia</label>
                                    <input type="text" name="licencia" 
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Tipo de Usuario *</label>
                                <select name="tipo" required 
                                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">Seleccionar tipo...</option>
                                    <option value="cliente">Cliente</option>
                                    <option value="admin">Administrador</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mt-6">
                            <button type="submit" 
                                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-md">
                                Crear Usuario
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {

            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.add('hidden');
            });
            

            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('border-indigo-500', 'text-indigo-600');
                button.classList.add('border-transparent', 'text-gray-500');
            });
            

            document.getElementById('content-' + tabName).classList.remove('hidden');
            
            const activeButton = document.getElementById('tab-' + tabName);
            activeButton.classList.remove('border-transparent', 'text-gray-500');
            activeButton.classList.add('border-indigo-500', 'text-indigo-600');
        }
        
        function filtrarUsuarios(tipo) {
            const items = document.querySelectorAll('.usuario-item');
            const buttons = document.querySelectorAll('.filter-btn');
            

            buttons.forEach(btn => {
                btn.classList.remove('bg-indigo-600', 'text-white');
                btn.classList.add('bg-gray-200', 'text-gray-700');
            });
            
            event.target.classList.remove('bg-gray-200', 'text-gray-700');
            event.target.classList.add('bg-indigo-600', 'text-white');
            

            items.forEach(item => {
                if (tipo === 'todos' || item.dataset.tipo === tipo) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>