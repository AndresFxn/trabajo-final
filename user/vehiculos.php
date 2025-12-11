<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'cliente') {
    header('Location: ../auth/login.php');
    exit();
}


$categoria_filter = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$precio_max = isset($_GET['precio_max']) ? $_GET['precio_max'] : '';


$where_conditions = ["v.estado = 'disponible'", "m.activo = 1"];
$params = [];

if (!empty($categoria_filter)) {
    $where_conditions[] = "m.categoria = :categoria";
    $params[':categoria'] = $categoria_filter;
}

if (!empty($precio_max)) {
    $where_conditions[] = "m.precio_base <= :precio_max";
    $params[':precio_max'] = $precio_max;
}

$where_clause = implode(' AND ', $where_conditions);

try {

    $query = "SELECT v.*, m.nombre as modelo_nombre, m.marca, m.categoria, m.precio_base, m.precio_por_km, 
                     m.capacidad_pasajeros, m.transmision, m.combustible, m.imagen
              FROM vehiculos v 
              JOIN modelos m ON v.modelo_id = m.id 
              WHERE $where_clause
              ORDER BY m.categoria, m.precio_base, m.marca, m.nombre";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $vehiculos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

    $query = "SELECT DISTINCT categoria FROM modelos WHERE activo = 1 ORDER BY categoria";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $categorias = $stmt->fetchAll(PDO::FETCH_COLUMN);
    

    $fecha_actual = date('Y-m-d');
    $query = "SELECT * FROM temporadas WHERE fecha_inicio <= :fecha AND fecha_fin >= :fecha AND activo = 1 LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':fecha', $fecha_actual);
    $stmt->execute();
    $temporada_actual = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'Error al cargar vehículos: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehículos Disponibles - Alquiler de Autos</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navegación -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <h1 class="text-xl font-semibold text-gray-900">Alquiler de Autos</h1>
                    </div>
                    <div class="hidden md:block">
                        <div class="ml-10 flex items-baseline space-x-4">
                            <a href="dashboard.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Inicio</a>
                            <a href="vehiculos.php" class="bg-gray-900 text-white px-3 py-2 rounded-md text-sm font-medium">Vehículos</a>
                            <a href="mis_reservas.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Mis Reservas</a>
                            <a href="mis_alquileres.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Mis Alquileres</a>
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
            <h1 class="text-3xl font-bold text-gray-900">Vehículos Disponibles</h1>
            <?php if ($temporada_actual): ?>
                <p class="mt-2 text-sm text-gray-600">
                    Temporada actual: <span class="font-medium"><?php echo htmlspecialchars($temporada_actual['nombre']); ?></span>
                    <?php if ($temporada_actual['multiplicador'] != 1.00): ?>
                        (Precios con <?php echo ($temporada_actual['multiplicador'] - 1) * 100; ?>% de ajuste)
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>

        <!-- Filtros -->
        <div class="bg-white shadow rounded-lg p-6 mb-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Filtrar Vehículos</h3>
            <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Categoría</label>
                    <select name="categoria" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo htmlspecialchars($categoria); ?>" 
                                    <?php echo $categoria_filter === $categoria ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($categoria); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Precio máximo por día</label>
                    <input type="number" name="precio_max" step="0.01" 
                           value="<?php echo htmlspecialchars($precio_max); ?>"
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md">
                        Filtrar
                    </button>
                </div>
            </form>
        </div>

        <!-- Lista de Vehículos -->
        <?php if (empty($vehiculos)): ?>
            <div class="bg-white shadow rounded-lg p-6 text-center">
                <p class="text-gray-500">No hay vehículos disponibles que coincidan con los filtros seleccionados.</p>
                <a href="vehiculos.php" class="mt-4 inline-block bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md">
                    Ver todos los vehículos
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($vehiculos as $vehiculo): 
                    $precio_temporada = $vehiculo['precio_base'];
                    $precio_km_temporada = $vehiculo['precio_por_km'];
                    
                    if ($temporada_actual && $temporada_actual['multiplicador'] != 1.00) {
                        $precio_temporada = $vehiculo['precio_base'] * $temporada_actual['multiplicador'];
                        $precio_km_temporada = $vehiculo['precio_por_km'] * $temporada_actual['multiplicador'];
                    }
                ?>
                    <div class="bg-white overflow-hidden shadow rounded-lg hover:shadow-lg transition-shadow">
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-4">
                                <div>
                                    <h3 class="text-lg font-medium text-gray-900">
                                        <?php echo htmlspecialchars($vehiculo['marca'] . ' ' . $vehiculo['modelo_nombre']); ?>
                                    </h3>
                                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($vehiculo['categoria']); ?></p>
                                </div>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                    Disponible
                                </span>
                            </div>
                            
                            <div class="space-y-2 mb-4">
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-500">Placa:</span>
                                    <span class="font-medium"><?php echo htmlspecialchars($vehiculo['placa']); ?></span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-500">Año:</span>
                                    <span class="font-medium"><?php echo $vehiculo['año']; ?></span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-500">Color:</span>
                                    <span class="font-medium"><?php echo htmlspecialchars($vehiculo['color']); ?></span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-500">Kilometraje:</span>
                                    <span class="font-medium"><?php echo number_format($vehiculo['kilometraje']); ?> km</span>
                                </div>
                            </div>
                            
                            <div class="border-t pt-4 mb-4">
                                <div class="flex items-center justify-between text-sm text-gray-600 mb-2">
                                    <span><?php echo $vehiculo['capacidad_pasajeros']; ?> pasajeros</span>
                                    <span><?php echo ucfirst($vehiculo['transmision']); ?></span>
                                    <span><?php echo ucfirst($vehiculo['combustible']); ?></span>
                                </div>
                            </div>
                            
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-lg font-bold text-green-600">
                                        $<?php echo number_format($precio_temporada, 2); ?>/día
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        $<?php echo number_format($precio_km_temporada, 2); ?>/km
                                    </p>
                                    <?php if ($temporada_actual && $temporada_actual['multiplicador'] != 1.00): ?>
                                        <p class="text-xs text-orange-600">
                                            Precio base: $<?php echo number_format($vehiculo['precio_base'], 2); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <a href="reservar.php?vehiculo_id=<?php echo $vehiculo['id']; ?>" 
                                   class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                                    Reservar
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>