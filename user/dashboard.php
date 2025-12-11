<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'cliente') {
    header('Location: ../auth/login.php');
    exit();
}


try {
    $query = "SELECT v.*, m.nombre as modelo_nombre, m.marca, m.categoria, m.precio_base, m.precio_por_km, 
                     m.capacidad_pasajeros, m.transmision, m.combustible, m.imagen
              FROM vehiculos v 
              JOIN modelos m ON v.modelo_id = m.id 
              WHERE v.estado = 'disponible' AND m.activo = 1
              ORDER BY m.categoria, m.marca, m.nombre
              LIMIT 6";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $vehiculos_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

    $query = "SELECT r.*, v.placa, m.nombre as modelo_nombre, m.marca
              FROM reservas r
              JOIN vehiculos v ON r.vehiculo_id = v.id
              JOIN modelos m ON v.modelo_id = m.id
              WHERE r.usuario_id = :user_id AND r.estado IN ('pendiente', 'confirmada')
              ORDER BY r.fecha_reserva DESC
              LIMIT 3";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $mis_reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

    $query = "SELECT a.*, v.placa, m.nombre as modelo_nombre, m.marca
              FROM alquileres a
              JOIN vehiculos v ON a.vehiculo_id = v.id
              JOIN modelos m ON v.modelo_id = m.id
              WHERE a.usuario_id = :user_id
              ORDER BY a.fecha_alquiler DESC
              LIMIT 3";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $mis_alquileres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

    $fecha_actual = date('Y-m-d');
    $query = "SELECT * FROM temporadas WHERE fecha_inicio <= :fecha AND fecha_fin >= :fecha AND activo = 1 LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':fecha', $fecha_actual);
    $stmt->execute();
    $temporada_actual = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'Error al cargar datos: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Panel - Alquiler de Autos</title>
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
                            <a href="dashboard.php" class="bg-gray-900 text-white px-3 py-2 rounded-md text-sm font-medium">Inicio</a>
                            <a href="vehiculos.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Vehículos</a>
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

    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-gray-900">Bienvenido, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h2>
            <p class="mt-1 text-sm text-gray-600">Gestiona tus reservas y encuentra el vehículo perfecto</p>
            <?php if ($temporada_actual): ?>
                <div class="mt-2 inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                    Temporada actual: <?php echo htmlspecialchars($temporada_actual['nombre']); ?>
                    <?php if ($temporada_actual['multiplicador'] != 1.00): ?>
                        (<?php echo ($temporada_actual['multiplicador'] - 1) * 100; ?>% ajuste)
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Resumen -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Vehículos Disponibles</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo count($vehiculos_disponibles); ?>+</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Mis Reservas</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo count($mis_reservas); ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Mis Alquileres</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo count($mis_alquileres); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vehículos Destacados -->
        <div class="mb-8">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-lg font-semibold text-gray-900">Vehículos Disponibles</h3>
                <a href="vehiculos.php" class="text-sm text-gray-600 hover:text-gray-900 font-medium">
                    Ver todos →
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($vehiculos_disponibles as $vehiculo): 
                    $precio_temporada = $vehiculo['precio_base'];
                    $precio_km_temporada = $vehiculo['precio_por_km'];
                    
                    if ($temporada_actual && $temporada_actual['multiplicador'] != 1.00) {
                        $precio_temporada = $vehiculo['precio_base'] * $temporada_actual['multiplicador'];
                        $precio_km_temporada = $vehiculo['precio_por_km'] * $temporada_actual['multiplicador'];
                    }
                ?>
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow">
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-4">
                                <div>
                                    <h4 class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($vehiculo['marca'] . ' ' . $vehiculo['modelo_nombre']); ?></h4>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($vehiculo['categoria']); ?></p>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    Disponible
                                </span>
                            </div>
                            
                            <div class="space-y-2 mb-4 text-sm text-gray-600">
                                <div class="flex justify-between">
                                    <span>Placa:</span>
                                    <span class="font-medium"><?php echo htmlspecialchars($vehiculo['placa']); ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Año:</span>
                                    <span class="font-medium"><?php echo $vehiculo['año']; ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Pasajeros:</span>
                                    <span class="font-medium"><?php echo $vehiculo['capacidad_pasajeros']; ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Transmisión:</span>
                                    <span class="font-medium"><?php echo ucfirst($vehiculo['transmision']); ?></span>
                                </div>
                            </div>
                            
                            <div class="border-t pt-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-lg font-bold text-green-600">$<?php echo number_format($precio_temporada, 0); ?>/día</p>
                                        <p class="text-sm text-gray-500">$<?php echo number_format($precio_km_temporada, 2); ?>/km</p>
                                    </div>
                                    <a href="reservar.php?vehiculo_id=<?php echo $vehiculo['id']; ?>" 
                                       class="bg-gray-900 hover:bg-gray-800 text-white px-4 py-2 rounded-md text-sm font-medium transition-colors">
                                        Reservar
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Mis Reservas Recientes -->
        <?php if (!empty($mis_reservas)): ?>
        <div class="mb-8">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-lg font-semibold text-gray-900">Mis Reservas Activas</h3>
                <a href="mis_reservas.php" class="text-sm text-gray-600 hover:text-gray-900 font-medium">
                    Ver todas →
                </a>
            </div>
            <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
                <ul class="divide-y divide-gray-200">
                    <?php foreach ($mis_reservas as $reserva): ?>
                        <li class="px-6 py-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($reserva['marca'] . ' ' . $reserva['modelo_nombre']); ?>
                                        <span class="text-gray-500">(<?php echo htmlspecialchars($reserva['placa']); ?>)</span>
                                    </p>
                                    <p class="text-sm text-gray-600">
                                        <?php echo date('d/m/Y', strtotime($reserva['fecha_inicio'])); ?> - 
                                        <?php echo date('d/m/Y', strtotime($reserva['fecha_fin'])); ?>
                                    </p>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                        <?php echo $reserva['estado'] === 'confirmada' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                        <?php echo ucfirst($reserva['estado']); ?>
                                    </span>
                                    <?php if ($reserva['precio_estimado']): ?>
                                        <span class="text-sm font-medium text-gray-900">
                                            $<?php echo number_format($reserva['precio_estimado'], 0); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <!-- Acciones Rápidas -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <a href="vehiculos.php" class="group bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center group-hover:bg-blue-200 transition-colors">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h4 class="text-sm font-semibold text-gray-900">Explorar Vehículos</h4>
                        <p class="text-sm text-gray-600">Ver todos los vehículos disponibles</p>
                    </div>
                </div>
            </a>

            <a href="mis_reservas.php" class="group bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center group-hover:bg-yellow-200 transition-colors">
                            <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h4 class="text-sm font-semibold text-gray-900">Gestionar Reservas</h4>
                        <p class="text-sm text-gray-600">Ver y administrar tus reservas</p>
                    </div>
                </div>
            </a>
        </div>
    </div>
</body>
</html>