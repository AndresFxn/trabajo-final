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
    if (isset($_POST['action'])) {
        try {
            switch ($_POST['action']) {
                case 'add_modelo':
                    $query = "INSERT INTO modelos (nombre, marca, categoria, precio_base, precio_por_km, capacidad_pasajeros, transmision, combustible) 
                              VALUES (:nombre, :marca, :categoria, :precio_base, :precio_por_km, :capacidad_pasajeros, :transmision, :combustible)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':nombre', $_POST['nombre']);
                    $stmt->bindParam(':marca', $_POST['marca']);
                    $stmt->bindParam(':categoria', $_POST['categoria']);
                    $stmt->bindParam(':precio_base', $_POST['precio_base']);
                    $stmt->bindParam(':precio_por_km', $_POST['precio_por_km']);
                    $stmt->bindParam(':capacidad_pasajeros', $_POST['capacidad_pasajeros']);
                    $stmt->bindParam(':transmision', $_POST['transmision']);
                    $stmt->bindParam(':combustible', $_POST['combustible']);
                    $stmt->execute();
                    $message = 'Modelo agregado exitosamente';
                    break;
                    
                case 'add_vehiculo':
                    $query = "INSERT INTO vehiculos (modelo_id, placa, año, color, kilometraje) 
                              VALUES (:modelo_id, :placa, :anio, :color, :kilometraje)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':modelo_id', $_POST['modelo_id']);
                    $stmt->bindParam(':placa', $_POST['placa']);
                    $stmt->bindParam(':anio', $_POST['año']);
                    $stmt->bindParam(':color', $_POST['color']);
                    $stmt->bindParam(':kilometraje', $_POST['kilometraje']);
                    $stmt->execute();
                    $message = 'Vehículo agregado exitosamente';
                    break;
                    
                case 'update_estado':
                    $query = "UPDATE vehiculos SET estado = :estado WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':estado', $_POST['estado']);
                    $stmt->bindParam(':id', $_POST['vehiculo_id']);
                    $stmt->execute();
                    $message = 'Estado actualizado exitosamente';
                    break;
            }
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}


$query = "SELECT * FROM modelos WHERE activo = 1 ORDER BY marca, nombre";
$stmt = $db->prepare($query);
$stmt->execute();
$modelos = $stmt->fetchAll(PDO::FETCH_ASSOC);


$query = "SELECT v.*, m.nombre as modelo_nombre, m.marca, m.categoria, m.precio_base 
          FROM vehiculos v 
          JOIN modelos m ON v.modelo_id = m.id 
          ORDER BY m.marca, m.nombre, v.placa";
$stmt = $db->prepare($query);
$stmt->execute();
$vehiculos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Vehículos - Admin</title>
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
                            <a href="vehiculos.php" class="bg-gray-900 text-white px-3 py-2 rounded-md text-sm font-medium">Vehículos</a>
                            <a href="reservas.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Reservas</a>
                            <a href="alquileres.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Alquileres</a>
                            <a href="usuarios.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Usuarios</a>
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
            <h1 class="text-3xl font-bold text-gray-900">Gestión de Vehículos</h1>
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
                    <button onclick="showTab('modelos')" id="tab-modelos" class="tab-button border-b-2 border-indigo-500 text-indigo-600 py-2 px-1 text-sm font-medium">
                        Modelos
                    </button>
                    <button onclick="showTab('vehiculos')" id="tab-vehiculos" class="tab-button border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-2 px-1 text-sm font-medium">
                        Vehículos
                    </button>
                </nav>
            </div>
        </div>

        <!-- Tab Modelos -->
        <div id="content-modelos" class="tab-content">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Formulario Agregar Modelo -->
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Agregar Nuevo Modelo</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_modelo">
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Nombre del Modelo</label>
                                <input type="text" name="nombre" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Marca</label>
                                <input type="text" name="marca" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Categoría</label>
                                <select name="categoria" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">Seleccionar...</option>
                                    <option value="Compacto">Compacto</option>
                                    <option value="Sedán">Sedán</option>
                                    <option value="SUV">SUV</option>
                                    <option value="Pickup">Pickup</option>
                                    <option value="Deportivo">Deportivo</option>
                                    <option value="Lujo">Lujo</option>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Precio Base ($/día)</label>
                                    <input type="number" step="0.01" name="precio_base" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Precio por KM ($)</label>
                                    <input type="number" step="0.01" name="precio_por_km" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Capacidad de Pasajeros</label>
                                <input type="number" name="capacidad_pasajeros" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Transmisión</label>
                                    <select name="transmision" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                        <option value="">Seleccionar...</option>
                                        <option value="manual">Manual</option>
                                        <option value="automatica">Automática</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Combustible</label>
                                    <select name="combustible" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                        <option value="">Seleccionar...</option>
                                        <option value="gasolina">Gasolina</option>
                                        <option value="diesel">Diesel</option>
                                        <option value="hibrido">Híbrido</option>
                                        <option value="electrico">Eléctrico</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mt-6">
                            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-md">
                                Agregar Modelo
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Lista de Modelos -->
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Modelos Registrados</h3>
                    <div class="space-y-4 max-h-96 overflow-y-auto">
                        <?php foreach ($modelos as $modelo): ?>
                            <div class="border border-gray-200 rounded-lg p-4">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($modelo['marca'] . ' ' . $modelo['nombre']); ?></h4>
                                        <p class="text-sm text-gray-500"><?php echo htmlspecialchars($modelo['categoria']); ?></p>
                                        <p class="text-sm text-gray-600">
                                            $<?php echo number_format($modelo['precio_base'], 2); ?>/día + 
                                            $<?php echo number_format($modelo['precio_por_km'], 2); ?>/km
                                        </p>
                                        <p class="text-sm text-gray-600">
                                            <?php echo $modelo['capacidad_pasajeros']; ?> pasajeros • 
                                            <?php echo ucfirst($modelo['transmision']); ?> • 
                                            <?php echo ucfirst($modelo['combustible']); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab Vehículos -->
        <div id="content-vehiculos" class="tab-content hidden">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Formulario Agregar Vehículo -->
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Agregar Nuevo Vehículo</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_vehiculo">
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Modelo</label>
                                <select name="modelo_id" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">Seleccionar modelo...</option>
                                    <?php foreach ($modelos as $modelo): ?>
                                        <option value="<?php echo $modelo['id']; ?>">
                                            <?php echo htmlspecialchars($modelo['marca'] . ' ' . $modelo['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Placa</label>
                                <input type="text" name="placa" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Año</label>
                                    <input type="number" name="año" min="2000" max="2025" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Color</label>
                                    <input type="text" name="color" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Kilometraje Inicial</label>
                                <input type="number" name="kilometraje" min="0" value="0" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                        </div>
                        <div class="mt-6">
                            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-md">
                                Agregar Vehículo
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Lista de Vehículos -->
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Vehículos Registrados</h3>
                    <div class="space-y-4 max-h-96 overflow-y-auto">
                        <?php foreach ($vehiculos as $vehiculo): ?>
                            <div class="border border-gray-200 rounded-lg p-4">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h4 class="font-medium text-gray-900">
                                            <?php echo htmlspecialchars($vehiculo['marca'] . ' ' . $vehiculo['modelo_nombre']); ?>
                                        </h4>
                                        <p class="text-sm text-gray-500">
                                            Placa: <?php echo htmlspecialchars($vehiculo['placa']); ?> • 
                                            <?php echo $vehiculo['año']; ?> • 
                                            <?php echo htmlspecialchars($vehiculo['color']); ?>
                                        </p>
                                        <p class="text-sm text-gray-600">
                                            Kilometraje: <?php echo number_format($vehiculo['kilometraje']); ?> km
                                        </p>
                                    </div>
                                    <div class="flex flex-col items-end space-y-2">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full
                                            <?php 
                                            switch($vehiculo['estado']) {
                                                case 'disponible': echo 'bg-green-100 text-green-800'; break;
                                                case 'alquilado': echo 'bg-red-100 text-red-800'; break;
                                                case 'reservado': echo 'bg-yellow-100 text-yellow-800'; break;
                                                case 'mantenimiento': echo 'bg-gray-100 text-gray-800'; break;
                                            }
                                            ?>">
                                            <?php echo ucfirst($vehiculo['estado']); ?>
                                        </span>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="action" value="update_estado">
                                            <input type="hidden" name="vehiculo_id" value="<?php echo $vehiculo['id']; ?>">
                                            <select name="estado" onchange="this.form.submit()" class="text-xs border-gray-300 rounded">
                                                <option value="disponible" <?php echo $vehiculo['estado'] === 'disponible' ? 'selected' : ''; ?>>Disponible</option>
                                                <option value="alquilado" <?php echo $vehiculo['estado'] === 'alquilado' ? 'selected' : ''; ?>>Alquilado</option>
                                                <option value="reservado" <?php echo $vehiculo['estado'] === 'reservado' ? 'selected' : ''; ?>>Reservado</option>
                                                <option value="mantenimiento" <?php echo $vehiculo['estado'] === 'mantenimiento' ? 'selected' : ''; ?>>Mantenimiento</option>
                                            </select>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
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
    </script>
</body>
</html>