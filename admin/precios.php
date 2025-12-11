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
                case 'add_temporada':
                    $query = "INSERT INTO temporadas (nombre, fecha_inicio, fecha_fin, multiplicador) 
                              VALUES (:nombre, :fecha_inicio, :fecha_fin, :multiplicador)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':nombre', $_POST['nombre']);
                    $stmt->bindParam(':fecha_inicio', $_POST['fecha_inicio']);
                    $stmt->bindParam(':fecha_fin', $_POST['fecha_fin']);
                    $stmt->bindParam(':multiplicador', $_POST['multiplicador']);
                    $stmt->execute();
                    $message = 'Temporada agregada exitosamente';
                    break;
                    
                case 'update_modelo_precio':
                    $query = "UPDATE modelos SET precio_base = :precio_base, precio_por_km = :precio_por_km 
                              WHERE id = :modelo_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':precio_base', $_POST['precio_base']);
                    $stmt->bindParam(':precio_por_km', $_POST['precio_por_km']);
                    $stmt->bindParam(':modelo_id', $_POST['modelo_id']);
                    $stmt->execute();
                    $message = 'Precios actualizados exitosamente';
                    break;
                    
                case 'toggle_temporada':
                    $query = "UPDATE temporadas SET activo = NOT activo WHERE id = :temporada_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':temporada_id', $_POST['temporada_id']);
                    $stmt->execute();
                    $message = 'Estado de temporada actualizado';
                    break;
            }
        }
    } catch (PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}


$query = "SELECT * FROM temporadas ORDER BY fecha_inicio DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$temporadas = $stmt->fetchAll(PDO::FETCH_ASSOC);


$query = "SELECT * FROM modelos WHERE activo = 1 ORDER BY marca, nombre";
$stmt = $db->prepare($query);
$stmt->execute();
$modelos = $stmt->fetchAll(PDO::FETCH_ASSOC);


$fecha_actual = date('Y-m-d');
$query = "SELECT * FROM temporadas WHERE fecha_inicio <= :fecha AND fecha_fin >= :fecha AND activo = 1 LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(':fecha', $fecha_actual);
$stmt->execute();
$temporada_actual = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Precios y Temporadas - Admin</title>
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
                            <a href="usuarios.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Usuarios</a>
                            <a href="precios.php" class="bg-gray-900 text-white px-3 py-2 rounded-md text-sm font-medium">Precios</a>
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
            <h1 class="text-3xl font-bold text-gray-900">Gestión de Precios y Temporadas</h1>
            <?php if ($temporada_actual): ?>
                <p class="mt-2 text-sm text-gray-600">
                    Temporada actual: <span class="font-medium text-indigo-600"><?php echo htmlspecialchars($temporada_actual['nombre']); ?></span>
                    (<?php echo date('d/m/Y', strtotime($temporada_actual['fecha_inicio'])); ?> - 
                     <?php echo date('d/m/Y', strtotime($temporada_actual['fecha_fin'])); ?>)
                    - Multiplicador: <?php echo $temporada_actual['multiplicador']; ?>x
                </p>
            <?php endif; ?>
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
                    <button onclick="showTab('temporadas')" id="tab-temporadas" class="tab-button border-b-2 border-indigo-500 text-indigo-600 py-2 px-1 text-sm font-medium">
                        Temporadas
                    </button>
                    <button onclick="showTab('precios')" id="tab-precios" class="tab-button border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-2 px-1 text-sm font-medium">
                        Precios de Modelos
                    </button>
                </nav>
            </div>
        </div>

        <!-- Tab Temporadas -->
        <div id="content-temporadas" class="tab-content">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Formulario Agregar Temporada -->
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Agregar Nueva Temporada</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_temporada">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Nombre de la Temporada</label>
                                <input type="text" name="nombre" required 
                                       class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                                       placeholder="Ej: Temporada Alta Verano">
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Fecha de Inicio</label>
                                    <input type="date" name="fecha_inicio" required 
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Fecha de Fin</label>
                                    <input type="date" name="fecha_fin" required 
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Multiplicador de Precio</label>
                                <input type="number" step="0.01" name="multiplicador" required value="1.00"
                                       class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                                       placeholder="1.00 = precio normal, 1.50 = 50% más caro">
                                <p class="mt-1 text-xs text-gray-500">
                                    1.00 = precio normal, 1.50 = 50% más caro, 0.80 = 20% descuento
                                </p>
                            </div>
                        </div>
                        <div class="mt-6">
                            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-md">
                                Agregar Temporada
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Lista de Temporadas -->
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Temporadas Registradas</h3>
                    <div class="space-y-4 max-h-96 overflow-y-auto">
                        <?php foreach ($temporadas as $temporada): ?>
                            <div class="border border-gray-200 rounded-lg p-4">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($temporada['nombre']); ?></h4>
                                        <p class="text-sm text-gray-500">
                                            <?php echo date('d/m/Y', strtotime($temporada['fecha_inicio'])); ?> - 
                                            <?php echo date('d/m/Y', strtotime($temporada['fecha_fin'])); ?>
                                        </p>
                                        <p class="text-sm text-gray-600">
                                            Multiplicador: <span class="font-medium"><?php echo $temporada['multiplicador']; ?>x</span>
                                            <?php if ($temporada['multiplicador'] > 1): ?>
                                                <span class="text-red-600">(+<?php echo ($temporada['multiplicador'] - 1) * 100; ?>%)</span>
                                            <?php elseif ($temporada['multiplicador'] < 1): ?>
                                                <span class="text-green-600">(-<?php echo (1 - $temporada['multiplicador']) * 100; ?>%)</span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div class="flex flex-col items-end space-y-2">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full
                                            <?php echo $temporada['activo'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                            <?php echo $temporada['activo'] ? 'Activa' : 'Inactiva'; ?>
                                        </span>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="action" value="toggle_temporada">
                                            <input type="hidden" name="temporada_id" value="<?php echo $temporada['id']; ?>">
                                            <button type="submit" class="text-xs text-indigo-600 hover:text-indigo-500">
                                                <?php echo $temporada['activo'] ? 'Desactivar' : 'Activar'; ?>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab Precios -->
        <div id="content-precios" class="tab-content hidden">
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Precios de Modelos</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Modelo</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Categoría</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Precio Base ($/día)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Precio por KM ($)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($modelos as $modelo): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($modelo['marca'] . ' ' . $modelo['nombre']); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo htmlspecialchars($modelo['categoria']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <form method="POST" class="inline-flex items-center space-x-2">
                                            <input type="hidden" name="action" value="update_modelo_precio">
                                            <input type="hidden" name="modelo_id" value="<?php echo $modelo['id']; ?>">
                                            <input type="number" step="0.01" name="precio_base" 
                                                   value="<?php echo $modelo['precio_base']; ?>"
                                                   class="w-20 text-sm border-gray-300 rounded">
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                            <input type="number" step="0.01" name="precio_por_km" 
                                                   value="<?php echo $modelo['precio_por_km']; ?>"
                                                   class="w-20 text-sm border-gray-300 rounded">
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                            <button type="submit" class="text-indigo-600 hover:text-indigo-900 text-sm">
                                                Actualizar
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($temporada_actual && $temporada_actual['multiplicador'] != 1.00): ?>
                    <div class="mt-6 bg-yellow-50 border border-yellow-200 rounded-md p-4">
                        <h4 class="text-sm font-medium text-yellow-800">Precios con Temporada Actual</h4>
                        <p class="text-sm text-yellow-700 mt-1">
                            Los precios mostrados arriba son los precios base. Con la temporada actual 
                            "<?php echo htmlspecialchars($temporada_actual['nombre']); ?>" 
                            (multiplicador <?php echo $temporada_actual['multiplicador']; ?>x), 
                            los precios efectivos son diferentes.
                        </p>
                    </div>
                <?php endif; ?>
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