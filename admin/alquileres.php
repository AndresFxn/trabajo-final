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
                case 'finalizar_alquiler':
                    $kilometraje_final = $_POST['kilometraje_final'];
                    $alquiler_id = $_POST['alquiler_id'];
                    

                    $query = "SELECT a.*, v.kilometraje, m.precio_por_km 
                              FROM alquileres a 
                              JOIN vehiculos v ON a.vehiculo_id = v.id 
                              JOIN modelos m ON v.modelo_id = m.id 
                              WHERE a.id = :alquiler_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':alquiler_id', $alquiler_id);
                    $stmt->execute();
                    $alquiler = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($alquiler) {

                        $km_recorridos = $kilometraje_final - $alquiler['kilometraje_inicial'];
                        $costo_km = $km_recorridos * $alquiler['precio_por_km'];
                        $precio_final = $alquiler['precio_total'] + $costo_km;
                        

                        $query = "UPDATE alquileres SET 
                                  fecha_devolucion = CURDATE(), 
                                  kilometraje_final = :kilometraje_final, 
                                  precio_total = :precio_final, 
                                  estado = 'finalizado' 
                                  WHERE id = :alquiler_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':kilometraje_final', $kilometraje_final);
                        $stmt->bindParam(':precio_final', $precio_final);
                        $stmt->bindParam(':alquiler_id', $alquiler_id);
                        $stmt->execute();
                        

                        $query = "UPDATE vehiculos SET kilometraje = :kilometraje_final, estado = 'disponible' 
                                  WHERE id = :vehiculo_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':kilometraje_final', $kilometraje_final);
                        $stmt->bindParam(':vehiculo_id', $alquiler['vehiculo_id']);
                        $stmt->execute();
                        
                        $message = "Alquiler finalizado. Precio final: $" . number_format($precio_final, 2) . 
                                  " (KM recorridos: $km_recorridos, Costo KM: $" . number_format($costo_km, 2) . ")";
                    }
                    break;
                    
                case 'agregar_conductor':
                    $query = "INSERT INTO conductores_adicionales (alquiler_id, nombre, licencia, telefono) 
                              VALUES (:alquiler_id, :nombre, :licencia, :telefono)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':alquiler_id', $_POST['alquiler_id']);
                    $stmt->bindParam(':nombre', $_POST['nombre']);
                    $stmt->bindParam(':licencia', $_POST['licencia']);
                    $stmt->bindParam(':telefono', $_POST['telefono']);
                    $stmt->execute();
                    $message = 'Conductor adicional agregado exitosamente';
                    break;
                    
                case 'cancelar_alquiler':
                    $query = "UPDATE alquileres SET estado = 'cancelado' WHERE id = :alquiler_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':alquiler_id', $_POST['alquiler_id']);
                    $stmt->execute();
                    

                    $query = "SELECT vehiculo_id FROM alquileres WHERE id = :alquiler_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':alquiler_id', $_POST['alquiler_id']);
                    $stmt->execute();
                    $alquiler = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($alquiler) {
                        $query = "UPDATE vehiculos SET estado = 'disponible' WHERE id = :vehiculo_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':vehiculo_id', $alquiler['vehiculo_id']);
                        $stmt->execute();
                    }
                    
                    $message = 'Alquiler cancelado y vehículo liberado';
                    break;
            }
        }
    } catch (PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}


$query = "SELECT a.*, u.nombre as cliente_nombre, u.email, u.telefono, 
                 v.placa, v.kilometraje as km_actual, m.nombre as modelo_nombre, m.marca, m.categoria, m.precio_por_km
          FROM alquileres a
          JOIN usuarios u ON a.usuario_id = u.id
          JOIN vehiculos v ON a.vehiculo_id = v.id
          JOIN modelos m ON v.modelo_id = m.id
          ORDER BY a.fecha_alquiler DESC";
$stmt = $db->prepare($query);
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
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Alquileres - Admin</title>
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
                            <a href="alquileres.php" class="bg-gray-900 text-white px-3 py-2 rounded-md text-sm font-medium">Alquileres</a>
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
            <h1 class="text-3xl font-bold text-gray-900">Gestión de Alquileres</h1>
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

        <!-- Filtros por estado -->
        <div class="mb-6 bg-white shadow rounded-lg p-4">
            <div class="flex space-x-4">
                <button onclick="filtrarAlquileres('todos')" class="filter-btn bg-gray-200 px-4 py-2 rounded-md text-sm font-medium">
                    Todos
                </button>
                <button onclick="filtrarAlquileres('activo')" class="filter-btn bg-green-100 text-green-800 px-4 py-2 rounded-md text-sm font-medium">
                    Activos
                </button>
                <button onclick="filtrarAlquileres('finalizado')" class="filter-btn bg-blue-100 text-blue-800 px-4 py-2 rounded-md text-sm font-medium">
                    Finalizados
                </button>
                <button onclick="filtrarAlquileres('cancelado')" class="filter-btn bg-red-100 text-red-800 px-4 py-2 rounded-md text-sm font-medium">
                    Cancelados
                </button>
            </div>
        </div>

        <!-- Lista de Alquileres -->
        <div class="space-y-6">
            <?php foreach ($alquileres as $alquiler): ?>
                <div class="alquiler-item bg-white shadow rounded-lg p-6" data-estado="<?php echo $alquiler['estado']; ?>">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">
                                <?php echo htmlspecialchars($alquiler['marca'] . ' ' . $alquiler['modelo_nombre']); ?>
                                <span class="text-gray-500">(<?php echo htmlspecialchars($alquiler['placa']); ?>)</span>
                            </h3>
                            <p class="text-sm text-gray-600">
                                Cliente: <?php echo htmlspecialchars($alquiler['cliente_nombre']); ?> 
                                (<?php echo htmlspecialchars($alquiler['email']); ?>)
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
                            <span class="font-medium">Fecha inicio:</span><br>
                            <?php echo date('d/m/Y', strtotime($alquiler['fecha_inicio'])); ?>
                        </div>
                        <div>
                            <span class="font-medium">Fecha fin:</span><br>
                            <?php echo date('d/m/Y', strtotime($alquiler['fecha_fin'])); ?>
                        </div>
                        <div>
                            <span class="font-medium">KM inicial:</span><br>
                            <?php echo number_format($alquiler['kilometraje_inicial']); ?>
                        </div>
                        <div>
                            <span class="font-medium">Precio:</span><br>
                            $<?php echo number_format($alquiler['precio_total'], 2); ?>
                        </div>
                    </div>
                    
                    <?php if ($alquiler['kilometraje_final']): ?>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-gray-600 mb-4 bg-gray-50 p-3 rounded">
                            <div>
                                <span class="font-medium">KM final:</span><br>
                                <?php echo number_format($alquiler['kilometraje_final']); ?>
                            </div>
                            <div>
                                <span class="font-medium">KM recorridos:</span><br>
                                <?php echo number_format($alquiler['kilometraje_final'] - $alquiler['kilometraje_inicial']); ?>
                            </div>
                            <div>
                                <span class="font-medium">Fecha devolución:</span><br>
                                <?php echo $alquiler['fecha_devolucion'] ? date('d/m/Y', strtotime($alquiler['fecha_devolucion'])) : 'N/A'; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Conductores adicionales -->
                    <?php if (!empty($conductores[$alquiler['id']])): ?>
                        <div class="mb-4">
                            <h4 class="font-medium text-gray-900 mb-2">Conductores Adicionales:</h4>
                            <div class="space-y-1">
                                <?php foreach ($conductores[$alquiler['id']] as $conductor): ?>
                                    <div class="text-sm text-gray-600 bg-gray-50 p-2 rounded">
                                        <?php echo htmlspecialchars($conductor['nombre']); ?> - 
                                        Licencia: <?php echo htmlspecialchars($conductor['licencia']); ?>
                                        <?php if ($conductor['telefono']): ?>
                                            - Tel: <?php echo htmlspecialchars($conductor['telefono']); ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Acciones según estado -->
                    <?php if ($alquiler['estado'] === 'activo'): ?>
                        <div class="flex flex-wrap gap-2">
                            <button onclick="mostrarFormularioFinalizacion(<?php echo $alquiler['id']; ?>)" 
                                    class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm">
                                Finalizar Alquiler
                            </button>
                            <button onclick="mostrarFormularioConductor(<?php echo $alquiler['id']; ?>)" 
                                    class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm">
                                Agregar Conductor
                            </button>
                            <form method="POST" class="inline">
                                <input type="hidden" name="action" value="cancelar_alquiler">
                                <input type="hidden" name="alquiler_id" value="<?php echo $alquiler['id']; ?>">
                                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm"
                                        onclick="return confirm('¿Está seguro de cancelar este alquiler?')">
                                    Cancelar Alquiler
                                </button>
                            </form>
                        </div>
                        
                        <!-- Formulario oculto para finalizar -->
                        <div id="form-finalizar-<?php echo $alquiler['id']; ?>" class="hidden mt-4 bg-gray-50 p-4 rounded">
                            <h5 class="font-medium mb-2">Finalizar Alquiler</h5>
                            <form method="POST">
                                <input type="hidden" name="action" value="finalizar_alquiler">
                                <input type="hidden" name="alquiler_id" value="<?php echo $alquiler['id']; ?>">
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Kilometraje Final</label>
                                        <input type="number" name="kilometraje_final" required 
                                               min="<?php echo $alquiler['kilometraje_inicial']; ?>"
                                               value="<?php echo $alquiler['km_actual']; ?>"
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                        <p class="text-xs text-gray-500 mt-1">
                                            KM inicial: <?php echo number_format($alquiler['kilometraje_inicial']); ?> | 
                                            KM actual: <?php echo number_format($alquiler['km_actual']); ?>
                                        </p>
                                    </div>
                                    <div class="flex items-end">
                                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded text-sm mr-2">
                                            Finalizar
                                        </button>
                                        <button type="button" onclick="ocultarFormularioFinalizacion(<?php echo $alquiler['id']; ?>)" 
                                                class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded text-sm">
                                            Cancelar
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Formulario oculto para agregar conductor -->
                        <div id="form-conductor-<?php echo $alquiler['id']; ?>" class="hidden mt-4 bg-gray-50 p-4 rounded">
                            <h5 class="font-medium mb-2">Agregar Conductor Adicional</h5>
                            <form method="POST">
                                <input type="hidden" name="action" value="agregar_conductor">
                                <input type="hidden" name="alquiler_id" value="<?php echo $alquiler['id']; ?>">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Nombre Completo</label>
                                        <input type="text" name="nombre" required 
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Número de Licencia</label>
                                        <input type="text" name="licencia" required 
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Teléfono</label>
                                        <input type="tel" name="telefono" 
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded text-sm mr-2">
                                        Agregar Conductor
                                    </button>
                                    <button type="button" onclick="ocultarFormularioConductor(<?php echo $alquiler['id']; ?>)" 
                                            class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded text-sm">
                                        Cancelar
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        function filtrarAlquileres(estado) {
            const items = document.querySelectorAll('.alquiler-item');
            const buttons = document.querySelectorAll('.filter-btn');
            

            buttons.forEach(btn => {
                btn.classList.remove('bg-indigo-600', 'text-white');
                btn.classList.add('bg-gray-200', 'text-gray-700');
            });
            

            event.target.classList.remove('bg-gray-200', 'text-gray-700');
            event.target.classList.add('bg-indigo-600', 'text-white');
            

            items.forEach(item => {
                if (estado === 'todos' || item.dataset.estado === estado) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
        
        function mostrarFormularioFinalizacion(alquilerId) {
            document.getElementById('form-finalizar-' + alquilerId).classList.remove('hidden');
        }
        
        function ocultarFormularioFinalizacion(alquilerId) {
            document.getElementById('form-finalizar-' + alquilerId).classList.add('hidden');
        }
        
        function mostrarFormularioConductor(alquilerId) {
            document.getElementById('form-conductor-' + alquilerId).classList.remove('hidden');
        }
        
        function ocultarFormularioConductor(alquilerId) {
            document.getElementById('form-conductor-' + alquilerId).classList.add('hidden');
        }
    </script>
</body>
</html>