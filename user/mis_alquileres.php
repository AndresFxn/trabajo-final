<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'cliente') {
    header('Location: ../auth/login.php');
    exit();
}


try {
    $query = "SELECT a.*, v.placa, v.año, v.color, m.nombre as modelo_nombre, m.marca, m.categoria, m.precio_por_km
              FROM alquileres a
              JOIN vehiculos v ON a.vehiculo_id = v.id
              JOIN modelos m ON v.modelo_id = m.id
              WHERE a.usuario_id = :user_id
              ORDER BY a.fecha_alquiler DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $alquileres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

    $conductores = [];
    foreach ($alquileres as $alquiler) {
        $query = "SELECT * FROM conductores_adicionales WHERE alquiler_id = :alquiler_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':alquiler_id', $alquiler['id']);
        $stmt->execute();
        $conductores[$alquiler['id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    $error = 'Error al cargar alquileres: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Alquileres - Alquiler de Autos</title>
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
                            <a href="vehiculos.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Vehículos</a>
                            <a href="mis_reservas.php" class="text-gray-500 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-medium">Mis Reservas</a>
                            <a href="mis_alquileres.php" class="bg-gray-900 text-white px-3 py-2 rounded-md text-sm font-medium">Mis Alquileres</a>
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
            <h1 class="text-3xl font-bold text-gray-900">Mis Alquileres</h1>
            <p class="mt-2 text-sm text-gray-600">
                Historial completo de tus alquileres de vehículos
            </p>
        </div>

        <!-- Filtros por estado -->
        <div class="mb-6 bg-white shadow rounded-lg p-4">
            <div class="flex space-x-4">
                <button onclick="filtrarAlquileres('todos')" class="filter-btn bg-blue-600 text-white px-4 py-2 rounded-md text-sm font-medium">
                    Todos
                </button>
                <button onclick="filtrarAlquileres('activo')" class="filter-btn bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium">
                    Activos
                </button>
                <button onclick="filtrarAlquileres('finalizado')" class="filter-btn bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium">
                    Finalizados
                </button>
                <button onclick="filtrarAlquileres('cancelado')" class="filter-btn bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium">
                    Cancelados
                </button>
            </div>
        </div>

        <?php if (empty($alquileres)): ?>
            <div class="bg-white shadow rounded-lg p-6 text-center">
                <div class="text-gray-500 mb-4">
                    <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No tienes alquileres</h3>
                <p class="text-gray-500 mb-4">Aún no has realizado ningún alquiler de vehículo.</p>
                <a href="vehiculos.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md">
                    Ver Vehículos Disponibles
                </a>
            </div>
        <?php else: ?>
            <!-- Lista de Alquileres -->
            <div class="space-y-6">
                <?php foreach ($alquileres as $alquiler): ?>
                    <div class="alquiler-item bg-white shadow rounded-lg p-6" data-estado="<?php echo $alquiler['estado']; ?>">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-medium text-gray-900">
                                    <?php echo htmlspecialchars($alquiler['marca'] . ' ' . $alquiler['modelo_nombre']); ?>
                                </h3>
                                <p class="text-sm text-gray-600">
                                    <?php echo htmlspecialchars($alquiler['categoria']); ?> - 
                                    Placa: <?php echo htmlspecialchars($alquiler['placa']); ?>
                                </p>
                                <p class="text-sm text-gray-600">
                                    <?php echo $alquiler['año']; ?> - <?php echo htmlspecialchars($alquiler['color']); ?>
                                </p>
                            </div>
                            <div class="text-right">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                    <?php 
                                    switch($alquiler['estado']) {
                                        case 'activo': echo 'bg-green-100 text-green-800'; break;
                                        case 'finalizado': echo 'bg-blue-100 text-blue-800'; break;
                                        case 'cancelado': echo 'bg-red-100 text-red-800'; break;
                                    }
                                    ?>">
                                    <?php echo ucfirst($alquiler['estado']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-sm text-gray-600 mb-4">
                            <div>
                                <span class="font-medium">Fecha de inicio:</span><br>
                                <?php echo date('d/m/Y', strtotime($alquiler['fecha_inicio'])); ?>
                            </div>
                            <div>
                                <span class="font-medium">Fecha de fin:</span><br>
                                <?php echo date('d/m/Y', strtotime($alquiler['fecha_fin'])); ?>
                            </div>
                            <div>
                                <span class="font-medium">KM inicial:</span><br>
                                <?php echo number_format($alquiler['kilometraje_inicial']); ?>
                            </div>
                            <div>
                                <span class="font-medium">Precio total:</span><br>
                                <span class="text-lg font-bold text-green-600">
                                    $<?php echo number_format($alquiler['precio_total'], 2); ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Información adicional para alquileres finalizados -->
                        <?php if ($alquiler['estado'] === 'finalizado' && $alquiler['kilometraje_final']): ?>
                            <div class="bg-blue-50 border border-blue-200 rounded-md p-4 mb-4">
                                <h4 class="font-medium text-blue-900 mb-2">Detalles de Finalización</h4>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                                    <div>
                                        <span class="font-medium text-blue-800">KM final:</span><br>
                                        <span class="text-blue-900"><?php echo number_format($alquiler['kilometraje_final']); ?></span>
                                    </div>
                                    <div>
                                        <span class="font-medium text-blue-800">KM recorridos:</span><br>
                                        <span class="text-blue-900"><?php echo number_format($alquiler['kilometraje_final'] - $alquiler['kilometraje_inicial']); ?></span>
                                    </div>
                                    <div>
                                        <span class="font-medium text-blue-800">Fecha de devolución:</span><br>
                                        <span class="text-blue-900"><?php echo date('d/m/Y', strtotime($alquiler['fecha_devolucion'])); ?></span>
                                    </div>
                                </div>
                                
                                <!-- Cálculo detallado del precio -->
                                <?php 
                                $km_recorridos = $alquiler['kilometraje_final'] - $alquiler['kilometraje_inicial'];
                                $dias = (strtotime($alquiler['fecha_fin']) - strtotime($alquiler['fecha_inicio'])) / (60 * 60 * 24);
                                $costo_km = $km_recorridos * $alquiler['precio_por_km'];
                                $precio_base_estimado = $alquiler['precio_total'] - $costo_km;
                                ?>
                                <div class="mt-3 pt-3 border-t border-blue-200">
                                    <h5 class="font-medium text-blue-900 mb-2">Desglose de Costos:</h5>
                                    <div class="text-sm text-blue-800 space-y-1">
                                        <div class="flex justify-between">
                                            <span>Precio base (<?php echo $dias; ?> días):</span>
                                            <span>$<?php echo number_format($precio_base_estimado, 2); ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span>Kilómetros (<?php echo number_format($km_recorridos); ?> km × $<?php echo number_format($alquiler['precio_por_km'], 2); ?>):</span>
                                            <span>$<?php echo number_format($costo_km, 2); ?></span>
                                        </div>
                                        <div class="flex justify-between font-medium border-t border-blue-200 pt-1">
                                            <span>Total:</span>
                                            <span>$<?php echo number_format($alquiler['precio_total'], 2); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Conductores adicionales -->
                        <?php if (!empty($conductores[$alquiler['id']])): ?>
                            <div class="bg-gray-50 border border-gray-200 rounded-md p-4 mb-4">
                                <h4 class="font-medium text-gray-900 mb-2">Conductores Adicionales:</h4>
                                <div class="space-y-2">
                                    <?php foreach ($conductores[$alquiler['id']] as $conductor): ?>
                                        <div class="text-sm text-gray-700 bg-white p-2 rounded border">
                                            <div class="font-medium"><?php echo htmlspecialchars($conductor['nombre']); ?></div>
                                            <div class="text-gray-600">
                                                Licencia: <?php echo htmlspecialchars($conductor['licencia']); ?>
                                                <?php if ($conductor['telefono']): ?>
                                                    | Tel: <?php echo htmlspecialchars($conductor['telefono']); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Estado específico del alquiler -->
                        <?php if ($alquiler['estado'] === 'activo'): ?>
                            <div class="bg-green-50 border border-green-200 rounded-md p-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-green-800">Alquiler Activo</h3>
                                        <p class="text-sm text-green-700 mt-1">
                                            Tu alquiler está activo. Disfruta tu viaje y recuerda devolver el vehículo 
                                            en la fecha acordada: <?php echo date('d/m/Y', strtotime($alquiler['fecha_fin'])); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($alquiler['estado'] === 'cancelado'): ?>
                            <div class="bg-red-50 border border-red-200 rounded-md p-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-red-800">Alquiler Cancelado</h3>
                                        <p class="text-sm text-red-700 mt-1">
                                            Este alquiler fue cancelado. Si tienes preguntas sobre el reembolso, 
                                            contacta al administrador.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Información de duración -->
                        <div class="mt-4 text-sm text-gray-500">
                            <?php 
                            $dias = (strtotime($alquiler['fecha_fin']) - strtotime($alquiler['fecha_inicio'])) / (60 * 60 * 24);
                            echo "Duración: " . $dias . " día" . ($dias != 1 ? "s" : "");
                            
                            if ($alquiler['reserva_id']) {
                                echo " | Creado desde reserva";
                            }
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function filtrarAlquileres(estado) {
            const items = document.querySelectorAll('.alquiler-item');
            const buttons = document.querySelectorAll('.filter-btn');
            

            buttons.forEach(btn => {
                btn.classList.remove('bg-blue-600', 'text-white');
                btn.classList.add('bg-gray-200', 'text-gray-700');
            });
            

            event.target.classList.remove('bg-gray-200', 'text-gray-700');
            event.target.classList.add('bg-blue-600', 'text-white');
            

            items.forEach(item => {
                if (estado === 'todos' || item.dataset.estado === estado) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>