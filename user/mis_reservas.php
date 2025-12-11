<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'cliente') {
    header('Location: ../auth/login.php');
    exit();
}

$message = '';
$error = '';


if ($_POST && isset($_POST['cancelar_reserva'])) {
    try {
        $reserva_id = $_POST['reserva_id'];
        

        $query = "SELECT r.*, v.id as vehiculo_id FROM reservas r 
                  JOIN vehiculos v ON r.vehiculo_id = v.id 
                  WHERE r.id = :reserva_id AND r.usuario_id = :usuario_id AND r.estado = 'pendiente'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':reserva_id', $reserva_id);
        $stmt->bindParam(':usuario_id', $_SESSION['user_id']);
        $stmt->execute();
        $reserva = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($reserva) {

            $query = "UPDATE reservas SET estado = 'cancelada' WHERE id = :reserva_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':reserva_id', $reserva_id);
            $stmt->execute();
            

            $query = "UPDATE vehiculos SET estado = 'disponible' WHERE id = :vehiculo_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':vehiculo_id', $reserva['vehiculo_id']);
            $stmt->execute();
            
            $message = 'Reserva cancelada exitosamente';
        } else {
            $error = 'No se puede cancelar esta reserva';
        }
    } catch (PDOException $e) {
        $error = 'Error al cancelar reserva: ' . $e->getMessage();
    }
}


try {
    $query = "SELECT r.*, v.placa, v.año, v.color, m.nombre as modelo_nombre, m.marca, m.categoria
              FROM reservas r
              JOIN vehiculos v ON r.vehiculo_id = v.id
              JOIN modelos m ON v.modelo_id = m.id
              WHERE r.usuario_id = :user_id
              ORDER BY r.fecha_reserva DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'Error al cargar reservas: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Reservas - Alquiler de Autos</title>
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
                            <a href="mis_reservas.php" class="bg-gray-900 text-white px-3 py-2 rounded-md text-sm font-medium">Mis Reservas</a>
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
            <h1 class="text-3xl font-bold text-gray-900">Mis Reservas</h1>
            <p class="mt-2 text-sm text-gray-600">
                Gestiona tus reservas de vehículos
            </p>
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
                <button onclick="filtrarReservas('todas')" class="filter-btn bg-blue-600 text-white px-4 py-2 rounded-md text-sm font-medium">
                    Todas
                </button>
                <button onclick="filtrarReservas('pendiente')" class="filter-btn bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium">
                    Pendientes
                </button>
                <button onclick="filtrarReservas('confirmada')" class="filter-btn bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium">
                    Confirmadas
                </button>
                <button onclick="filtrarReservas('cancelada')" class="filter-btn bg-gray-200 text-gray-700 px-4 py-2 rounded-md text-sm font-medium">
                    Canceladas
                </button>
            </div>
        </div>

        <?php if (empty($reservas)): ?>
            <div class="bg-white shadow rounded-lg p-6 text-center">
                <div class="text-gray-500 mb-4">
                    <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No tienes reservas</h3>
                <p class="text-gray-500 mb-4">Aún no has realizado ninguna reserva de vehículo.</p>
                <a href="vehiculos.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md">
                    Ver Vehículos Disponibles
                </a>
            </div>
        <?php else: ?>
            <!-- Lista de Reservas -->
            <div class="space-y-6">
                <?php foreach ($reservas as $reserva): ?>
                    <div class="reserva-item bg-white shadow rounded-lg p-6" data-estado="<?php echo $reserva['estado']; ?>">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-medium text-gray-900">
                                    <?php echo htmlspecialchars($reserva['marca'] . ' ' . $reserva['modelo_nombre']); ?>
                                </h3>
                                <p class="text-sm text-gray-600">
                                    <?php echo htmlspecialchars($reserva['categoria']); ?> - 
                                    Placa: <?php echo htmlspecialchars($reserva['placa']); ?>
                                </p>
                                <p class="text-sm text-gray-600">
                                    <?php echo $reserva['año']; ?> - <?php echo htmlspecialchars($reserva['color']); ?>
                                </p>
                            </div>
                            <div class="text-right">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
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
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-gray-600 mb-4">
                            <div>
                                <span class="font-medium">Fecha de reserva:</span><br>
                                <?php echo date('d/m/Y H:i', strtotime($reserva['fecha_reserva'])); ?>
                            </div>
                            <div>
                                <span class="font-medium">Período del alquiler:</span><br>
                                <?php echo date('d/m/Y', strtotime($reserva['fecha_inicio'])); ?> - 
                                <?php echo date('d/m/Y', strtotime($reserva['fecha_fin'])); ?>
                            </div>
                            <div>
                                <span class="font-medium">Precio estimado:</span><br>
                                <span class="text-lg font-bold text-green-600">
                                    $<?php echo number_format($reserva['precio_estimado'], 2); ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Información adicional según estado -->
                        <?php if ($reserva['estado'] === 'pendiente'): ?>
                            <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4 mb-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-yellow-800">Reserva Pendiente</h3>
                                        <p class="text-sm text-yellow-700 mt-1">
                                            Tu reserva está pendiente de confirmación por parte del administrador. 
                                            Recibirás una notificación cuando sea confirmada.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($reserva['estado'] === 'confirmada'): ?>
                            <div class="bg-green-50 border border-green-200 rounded-md p-4 mb-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-green-800">Reserva Confirmada</h3>
                                        <p class="text-sm text-green-700 mt-1">
                                            ¡Excelente! Tu reserva ha sido confirmada. El administrador se pondrá en contacto contigo 
                                            para coordinar la entrega del vehículo.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($reserva['estado'] === 'cancelada'): ?>
                            <div class="bg-red-50 border border-red-200 rounded-md p-4 mb-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-red-800">Reserva Cancelada</h3>
                                        <p class="text-sm text-red-700 mt-1">
                                            Esta reserva ha sido cancelada. El vehículo está nuevamente disponible para otros usuarios.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Acciones -->
                        <div class="flex justify-between items-center">
                            <div class="text-sm text-gray-500">
                                <?php 
                                $dias = (strtotime($reserva['fecha_fin']) - strtotime($reserva['fecha_inicio'])) / (60 * 60 * 24);
                                echo "Duración: " . $dias . " día" . ($dias != 1 ? "s" : "");
                                ?>
                            </div>
                            
                            <?php if ($reserva['estado'] === 'pendiente'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="reserva_id" value="<?php echo $reserva['id']; ?>">
                                    <button type="submit" name="cancelar_reserva" 
                                            class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-md text-sm font-medium"
                                            onclick="return confirm('¿Está seguro de cancelar esta reserva?')">
                                        Cancelar Reserva
                                    </button>
                                </form>
                            <?php elseif ($reserva['estado'] === 'confirmada'): ?>
                                <div class="text-sm text-green-600 font-medium">
                                    Esperando coordinación para entrega
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function filtrarReservas(estado) {
            const items = document.querySelectorAll('.reserva-item');
            const buttons = document.querySelectorAll('.filter-btn');
            

            buttons.forEach(btn => {
                btn.classList.remove('bg-blue-600', 'text-white');
                btn.classList.add('bg-gray-200', 'text-gray-700');
            });
            

            event.target.classList.remove('bg-gray-200', 'text-gray-700');
            event.target.classList.add('bg-blue-600', 'text-white');
            

            items.forEach(item => {
                if (estado === 'todas' || item.dataset.estado === estado) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>