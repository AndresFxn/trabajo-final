<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}


try {

    $stats = [];
    

    $query = "SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'cliente'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_usuarios'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    

    $query = "SELECT COUNT(*) as total FROM vehiculos";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_vehiculos'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    

    $query = "SELECT estado, COUNT(*) as cantidad FROM vehiculos GROUP BY estado";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $vehiculos_por_estado = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

    $query = "SELECT estado, COUNT(*) as cantidad FROM reservas GROUP BY estado";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $reservas_por_estado = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

    $query = "SELECT estado, COUNT(*) as cantidad FROM alquileres GROUP BY estado";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $alquileres_por_estado = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

    $query = "SELECT COALESCE(SUM(precio_total), 0) as total FROM alquileres WHERE estado = 'finalizado'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['ingresos_totales'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    

    $query = "SELECT COALESCE(SUM(precio_total), 0) as total FROM alquileres 
              WHERE estado = 'finalizado' AND MONTH(fecha_devolucion) = MONTH(CURDATE()) AND YEAR(fecha_devolucion) = YEAR(CURDATE())";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['ingresos_mes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    

    $query = "SELECT v.placa, m.marca, m.nombre, COUNT(a.id) as total_alquileres, COALESCE(SUM(a.precio_total), 0) as ingresos_generados
              FROM vehiculos v
              JOIN modelos m ON v.modelo_id = m.id
              LEFT JOIN alquileres a ON v.id = a.vehiculo_id AND a.estado = 'finalizado'
              GROUP BY v.id, v.placa, m.marca, m.nombre
              ORDER BY total_alquileres DESC, ingresos_generados DESC
              LIMIT 10";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $vehiculos_populares = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

    $query = "SELECT u.nombre, u.email, COUNT(a.id) as total_alquileres, COALESCE(SUM(a.precio_total), 0) as total_gastado
              FROM usuarios u
              LEFT JOIN alquileres a ON u.id = a.usuario_id AND a.estado = 'finalizado'
              WHERE u.tipo = 'cliente'
              GROUP BY u.id, u.nombre, u.email
              HAVING total_alquileres > 0
              ORDER BY total_alquileres DESC, total_gastado DESC
              LIMIT 10";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $clientes_activos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

    $query = "SELECT 
                DATE_FORMAT(fecha_devolucion, '%Y-%m') as mes,
                COUNT(*) as total_alquileres,
                SUM(precio_total) as ingresos
              FROM alquileres 
              WHERE estado = 'finalizado' 
                AND fecha_devolucion >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
              GROUP BY DATE_FORMAT(fecha_devolucion, '%Y-%m')
              ORDER BY mes DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $ingresos_mensuales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

    $query = "SELECT m.marca, m.nombre, m.categoria,
                     COUNT(a.id) as total_alquileres,
                     COALESCE(SUM(a.precio_total), 0) as ingresos_totales,
                     COALESCE(AVG(a.precio_total), 0) as ingreso_promedio
              FROM modelos m
              LEFT JOIN vehiculos v ON m.id = v.modelo_id
              LEFT JOIN alquileres a ON v.id = a.vehiculo_id AND a.estado = 'finalizado'
              GROUP BY m.id, m.marca, m.nombre, m.categoria
              HAVING total_alquileres > 0
              ORDER BY ingresos_totales DESC
              LIMIT 10";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $modelos_rentables = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'Error al generar reportes: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes y Estadísticas - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                            <a href="precios.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Precios</a>
                            <a href="reportes.php" class="bg-gray-900 text-white px-3 py-2 rounded-md text-sm font-medium">Reportes</a>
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
            <h1 class="text-3xl font-bold text-gray-900">Reportes y Estadísticas</h1>
            <p class="mt-2 text-sm text-gray-600">
                Análisis completo del rendimiento del sistema
            </p>
        </div>

        <!-- Estadísticas Principales -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-blue-500 rounded-md flex items-center justify-center">
                                <span class="text-white font-bold">👥</span>
                            </div>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Usuarios</dt>
                                <dd class="text-lg font-medium text-gray-900"><?php echo $stats['total_usuarios']; ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-indigo-500 rounded-md flex items-center justify-center">
                                <span class="text-white font-bold">🚗</span>
                            </div>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Vehículos</dt>
                                <dd class="text-lg font-medium text-gray-900"><?php echo $stats['total_vehiculos']; ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-green-500 rounded-md flex items-center justify-center">
                                <span class="text-white font-bold">💰</span>
                            </div>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Ingresos Totales</dt>
                                <dd class="text-lg font-medium text-gray-900">$<?php echo number_format($stats['ingresos_totales'], 2); ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-yellow-500 rounded-md flex items-center justify-center">
                                <span class="text-white font-bold">📅</span>
                            </div>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Ingresos Este Mes</dt>
                                <dd class="text-lg font-medium text-gray-900">$<?php echo number_format($stats['ingresos_mes'], 2); ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos y Estados -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Estados de Vehículos -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Estado de Vehículos</h3>
                <div class="space-y-3">
                    <?php foreach ($vehiculos_por_estado as $estado): ?>
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-700"><?php echo ucfirst($estado['estado']); ?></span>
                            <span class="text-sm text-gray-900"><?php echo $estado['cantidad']; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Estados de Reservas -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Estado de Reservas</h3>
                <div class="space-y-3">
                    <?php foreach ($reservas_por_estado as $estado): ?>
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-700"><?php echo ucfirst($estado['estado']); ?></span>
                            <span class="text-sm text-gray-900"><?php echo $estado['cantidad']; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Estados de Alquileres -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Estado de Alquileres</h3>
                <div class="space-y-3">
                    <?php foreach ($alquileres_por_estado as $estado): ?>
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-700"><?php echo ucfirst($estado['estado']); ?></span>
                            <span class="text-sm text-gray-900"><?php echo $estado['cantidad']; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Ingresos Mensuales -->
        <?php if (!empty($ingresos_mensuales)): ?>
        <div class="bg-white shadow rounded-lg p-6 mb-8">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Ingresos Mensuales (Últimos 12 meses)</h3>
            <div class="h-64">
                <canvas id="ingresosChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tablas de Análisis -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Vehículos Más Populares -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Vehículos Más Alquilados</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vehículo</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Alquileres</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ingresos</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($vehiculos_populares as $vehiculo): ?>
                                <tr>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm">
                                        <div class="font-medium text-gray-900"><?php echo htmlspecialchars($vehiculo['marca'] . ' ' . $vehiculo['nombre']); ?></div>
                                        <div class="text-gray-500"><?php echo htmlspecialchars($vehiculo['placa']); ?></div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $vehiculo['total_alquileres']; ?>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                                        $<?php echo number_format($vehiculo['ingresos_generados'], 2); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Clientes Más Activos -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Clientes Más Activos</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Alquileres</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Gastado</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($clientes_activos as $cliente): ?>
                                <tr>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm">
                                        <div class="font-medium text-gray-900"><?php echo htmlspecialchars($cliente['nombre']); ?></div>
                                        <div class="text-gray-500"><?php echo htmlspecialchars($cliente['email']); ?></div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $cliente['total_alquileres']; ?>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                                        $<?php echo number_format($cliente['total_gastado'], 2); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modelos Más Rentables -->
        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Modelos Más Rentables</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Modelo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Categoría</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Alquileres</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ingresos Totales</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ingreso Promedio</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($modelos_rentables as $modelo): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($modelo['marca'] . ' ' . $modelo['nombre']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($modelo['categoria']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo $modelo['total_alquileres']; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    $<?php echo number_format($modelo['ingresos_totales'], 2); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    $<?php echo number_format($modelo['ingreso_promedio'], 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if (!empty($ingresos_mensuales)): ?>
    <script>

        const ctx = document.getElementById('ingresosChart').getContext('2d');
        const ingresosData = <?php echo json_encode(array_reverse($ingresos_mensuales)); ?>;
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ingresosData.map(item => {
                    const [year, month] = item.mes.split('-');
                    const date = new Date(year, month - 1);
                    return date.toLocaleDateString('es-ES', { year: 'numeric', month: 'short' });
                }),
                datasets: [{
                    label: 'Ingresos ($)',
                    data: ingresosData.map(item => parseFloat(item.ingresos)),
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.1,
                    fill: true
                }, {
                    label: 'Número de Alquileres',
                    data: ingresosData.map(item => parseInt(item.total_alquileres)),
                    borderColor: 'rgb(16, 185, 129)',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.1,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Ingresos ($)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Número de Alquileres'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                },
                plugins: {
                    title: {
                        display: true,
                        text: 'Evolución de Ingresos y Alquileres'
                    }
                }
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>