<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}


if (!$db) {
    die('Error: No se pudo conectar a la base de datos');
}

$message = '';
$error = '';


if ($_POST) {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'confirmar_reserva':
                    $query = "UPDATE reservas SET estado = 'confirmada' WHERE id = :reserva_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':reserva_id', $_POST['reserva_id']);
                    $stmt->execute();
                    $message = 'Reserva confirmada exitosamente';
                    break;
                    
                case 'cancelar_reserva':

                    $query = "SELECT vehiculo_id FROM reservas WHERE id = :reserva_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':reserva_id', $_POST['reserva_id']);
                    $stmt->execute();
                    $reserva = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($reserva) {
                        $query = "UPDATE vehiculos SET estado = 'disponible' WHERE id = :vehiculo_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':vehiculo_id', $reserva['vehiculo_id']);
                        $stmt->execute();
                        
                        $query = "UPDATE reservas SET estado = 'cancelada' WHERE id = :reserva_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':reserva_id', $_POST['reserva_id']);
                        $stmt->execute();
                        
                        $message = 'Reserva cancelada y vehículo liberado';
                    }
                    break;
                    
                case 'crear_alquiler':

                    $query = "SELECT * FROM reservas WHERE id = :reserva_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':reserva_id', $_POST['reserva_id']);
                    $stmt->execute();
                    $reserva = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($reserva) {
                        $query = "INSERT INTO alquileres (reserva_id, usuario_id, vehiculo_id, fecha_inicio, fecha_fin, kilometraje_inicial, precio_total) 
                                  VALUES (:reserva_id, :usuario_id, :vehiculo_id, :fecha_inicio, :fecha_fin, :kilometraje_inicial, :precio_total)";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':reserva_id', $reserva['id']);
                        $stmt->bindParam(':usuario_id', $reserva['usuario_id']);
                        $stmt->bindParam(':vehiculo_id', $reserva['vehiculo_id']);
                        $stmt->bindParam(':fecha_inicio', $reserva['fecha_inicio']);
                        $stmt->bindParam(':fecha_fin', $reserva['fecha_fin']);
                        $stmt->bindParam(':kilometraje_inicial', $_POST['kilometraje_inicial']);
                        $stmt->bindParam(':precio_total', $reserva['precio_estimado']);
                        $stmt->execute();
                        

                        $query = "UPDATE vehiculos SET estado = 'alquilado' WHERE id = :vehiculo_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':vehiculo_id', $reserva['vehiculo_id']);
                        $stmt->execute();
                        
                        $message = 'Alquiler creado exitosamente desde la reserva';
                    }
                    break;
            }
        }
    } catch (PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}


try {
    $query = "SELECT r.*, u.nombre as cliente_nombre, u.email, u.telefono, 
                     v.placa, m.nombre as modelo_nombre, m.marca, m.categoria
              FROM reservas r
              JOIN usuarios u ON r.usuario_id = u.id
              JOIN vehiculos v ON r.vehiculo_id = v.id
              JOIN modelos m ON v.modelo_id = m.id
              ORDER BY r.fecha_reserva DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Error al cargar reservas: ' . $e->getMessage();
    $reservas = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Reservas - Admin</title>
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
                            <a href="reservas.php" class="bg-gray-900 text-white px-3 py-2 rounded-md text-sm font-medium">Reservas</a>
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

    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900">Gestión de Reservas</h1>
            <p class="mt-1 text-sm text-gray-600">Administra las reservas de vehículos del sistema</p>
        </div>

        <?php if ($message): ?>
            <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-md">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Estadísticas rápidas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <?php
            $stats_pendientes = count(array_filter($reservas, function($r) { return $r['estado'] === 'pendiente'; }));
            $stats_confirmadas = count(array_filter($reservas, function($r) { return $r['estado'] === 'confirmada'; }));
            $stats_canceladas = count(array_filter($reservas, function($r) { return $r['estado'] === 'cancelada'; }));
            $stats_total = count($reservas);
            ?>
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $stats_total; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Pendientes</p>
                        <p class="text-2xl font-semibold text-yellow-600"><?php echo $stats_pendientes; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Confirmadas</p>
                        <p class="text-2xl font-semibold text-green-600"><?php echo $stats_confirmadas; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Canceladas</p>
                        <p class="text-2xl font-semibold text-red-600"><?php echo $stats_canceladas; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros por estado -->
        <div class="mb-6 bg-white shadow-sm rounded-lg border border-gray-200 p-4">
            <div class="flex flex-wrap gap-2">
                <button onclick="filtrarReservas('todas')" class="filter-btn bg-gray-900 text-white px-4 py-2 rounded-md text-sm font-medium transition-colors">
                    Todas
                </button>
                <button onclick="filtrarReservas('pendiente')" class="filter-btn bg-gray-100 text-gray-700 hover:bg-yellow-100 hover:text-yellow-800 px-4 py-2 rounded-md text-sm font-medium transition-colors">
                    Pendientes
                </button>
                <button onclick="filtrarReservas('confirmada')" class="filter-btn bg-gray-100 text-gray-700 hover:bg-green-100 hover:text-green-800 px-4 py-2 rounded-md text-sm font-medium transition-colors">
                    Confirmadas
                </button>
                <button onclick="filtrarReservas('cancelada')" class="filter-btn bg-gray-100 text-gray-700 hover:bg-red-100 hover:text-red-800 px-4 py-2 rounded-md text-sm font-medium transition-colors">
                    Canceladas
                </button>
            </div>
        </div>

        <!-- Lista de Reservas -->
        <?php if (empty($reservas)): ?>
            <div class="bg-white shadow-sm rounded-lg border border-gray-200 p-8 text-center">
                <div class="text-gray-400 mb-4">
                    <svg class="mx-auto h-16 w-16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">No hay reservas</h3>
                <p class="text-gray-600 mb-6">Aún no se han realizado reservas en el sistema.</p>
                <a href="vehiculos.php" class="bg-gray-900 hover:bg-gray-800 text-white px-6 py-2 rounded-md font-medium transition-colors">
                    Gestionar Vehículos
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-6">
                <?php foreach ($reservas as $reserva): ?>
                    <div class="reserva-item bg-white shadow-sm rounded-lg border border-gray-200 p-6" data-estado="<?php echo $reserva['estado']; ?>">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <div class="flex items-center justify-between mb-2">
                                    <h3 class="text-lg font-semibold text-gray-900">
                                        <?php echo htmlspecialchars($reserva['marca'] . ' ' . $reserva['modelo_nombre']); ?>
                                        <span class="text-gray-500 font-normal">(<?php echo htmlspecialchars($reserva['placa']); ?>)</span>
                                    </h3>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                                        <?php 
                                        switch($reserva['estado']) {
                                            case 'pendiente': echo 'bg-yellow-100 text-yellow-800'; break;
                                            case 'confirmada': echo 'bg-green-100 text-green-800'; break;
                                            case 'cancelada': echo 'bg-red-100 text-red-800'; break;
                                        }
                                        ?>">
                                        <?php echo ucfirst($reserva['estado']); ?>
                                    </span>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div class="space-y-2">
                                        <h4 class="text-sm font-medium text-gray-900">Información del Cliente</h4>
                                        <div class="text-sm text-gray-600 space-y-1">
                                            <p><span class="font-medium">Nombre:</span> <?php echo htmlspecialchars($reserva['cliente_nombre']); ?></p>
                                            <p><span class="font-medium">Email:</span> <?php echo htmlspecialchars($reserva['email']); ?></p>
                                            <?php if ($reserva['telefono']): ?>
                                                <p><span class="font-medium">Teléfono:</span> <?php echo htmlspecialchars($reserva['telefono']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="space-y-2">
                                        <h4 class="text-sm font-medium text-gray-900">Detalles de la Reserva</h4>
                                        <div class="text-sm text-gray-600 space-y-1">
                                            <p><span class="font-medium">Fecha de reserva:</span> <?php echo date('d/m/Y H:i', strtotime($reserva['fecha_reserva'])); ?></p>
                                            <p><span class="font-medium">Período:</span> <?php echo date('d/m/Y', strtotime($reserva['fecha_inicio'])); ?> - <?php echo date('d/m/Y', strtotime($reserva['fecha_fin'])); ?></p>
                                            <p><span class="font-medium">Precio estimado:</span> <span class="text-green-600 font-semibold">$<?php echo number_format($reserva['precio_estimado'], 0); ?></span></p>
                                        </div>
                                    </div>
                                </div>
                                    
                                    <!-- Acciones -->
                                    <?php if ($reserva['estado'] === 'pendiente'): ?>
                                        <div class="mt-4 flex space-x-2">
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="action" value="confirmar_reserva">
                                                <input type="hidden" name="reserva_id" value="<?php echo $reserva['id']; ?>">
                                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm">
                                                    Confirmar
                                                </button>
                                            </form>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="action" value="cancelar_reserva">
                                                <input type="hidden" name="reserva_id" value="<?php echo $reserva['id']; ?>">
                                                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm"
                                                        onclick="return confirm('¿Está seguro de cancelar esta reserva?')">
                                                    Cancelar
                                                </button>
                                            </form>
                                        </div>
                                    <?php elseif ($reserva['estado'] === 'confirmada'): ?>
                                        <div class="mt-4">
                                            <button onclick="mostrarFormularioAlquiler(<?php echo $reserva['id']; ?>)" 
                                                    class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm">
                                                Crear Alquiler
                                            </button>
                                            <form method="POST" class="inline ml-2">
                                                <input type="hidden" name="action" value="cancelar_reserva">
                                                <input type="hidden" name="reserva_id" value="<?php echo $reserva['id']; ?>">
                                                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm"
                                                        onclick="return confirm('¿Está seguro de cancelar esta reserva?')">
                                                    Cancelar
                                                </button>
                                            </form>
                                        </div>
                                        
                                        <!-- Formulario oculto para crear alquiler -->
                                        <div id="form-alquiler-<?php echo $reserva['id']; ?>" class="hidden mt-4 bg-gray-50 p-4 rounded">
                                            <form method="POST">
                                                <input type="hidden" name="action" value="crear_alquiler">
                                                <input type="hidden" name="reserva_id" value="<?php echo $reserva['id']; ?>">
                                                <div class="grid grid-cols-2 gap-4">
                                                    <div>
                                                        <label class="block text-sm font-medium text-gray-700">Kilometraje Inicial</label>
                                                        <input type="number" name="kilometraje_inicial" required 
                                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                                    </div>
                                                    <div class="flex items-end">
                                                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded text-sm">
                                                            Crear Alquiler
                                                        </button>
                                                        <button type="button" onclick="ocultarFormularioAlquiler(<?php echo $reserva['id']; ?>)" 
                                                                class="ml-2 bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded text-sm">
                                                            Cancelar
                                                        </button>
                                                    </div>
                                                </div>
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
        <?php endif; ?>
    </div>

    <script>
        function filtrarReservas(estado) {
            const items = document.querySelectorAll('.reserva-item');
            const buttons = document.querySelectorAll('.filter-btn');
            

            buttons.forEach(btn => {
                btn.classList.remove('bg-gray-900', 'text-white');
                btn.classList.add('bg-gray-100', 'text-gray-700');
            });
            

            event.target.classList.remove('bg-gray-100', 'text-gray-700');
            event.target.classList.add('bg-gray-900', 'text-white');
            

            items.forEach(item => {
                if (estado === 'todas' || item.dataset.estado === estado) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
        
        function mostrarFormularioAlquiler(reservaId) {
            document.getElementById('form-alquiler-' + reservaId).classList.remove('hidden');
        }
        
        function ocultarFormularioAlquiler(reservaId) {
            document.getElementById('form-alquiler-' + reservaId).classList.add('hidden');
        }
    </script>
</body>
</html>