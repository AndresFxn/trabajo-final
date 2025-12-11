<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'cliente') {
    header('Location: ../auth/login.php');
    exit();
}

$vehiculo_id = isset($_GET['vehiculo_id']) ? (int)$_GET['vehiculo_id'] : 0;
$error = '';
$success = '';

if (!$vehiculo_id) {
    header('Location: vehiculos.php');
    exit();
}


try {
    $query = "SELECT v.*, m.nombre as modelo_nombre, m.marca, m.categoria, m.precio_base, m.precio_por_km, 
                     m.capacidad_pasajeros, m.transmision, m.combustible
              FROM vehiculos v 
              JOIN modelos m ON v.modelo_id = m.id 
              WHERE v.id = :vehiculo_id AND v.estado = 'disponible'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':vehiculo_id', $vehiculo_id);
    $stmt->execute();
    $vehiculo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$vehiculo) {
        header('Location: vehiculos.php');
        exit();
    }
    

    $fecha_actual = date('Y-m-d');
    $query = "SELECT * FROM temporadas WHERE fecha_inicio <= :fecha AND fecha_fin >= :fecha AND activo = 1 LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':fecha', $fecha_actual);
    $stmt->execute();
    $temporada_actual = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'Error al cargar información del vehículo: ' . $e->getMessage();
}


if ($_POST && isset($_POST['reservar'])) {
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    
    if (!empty($fecha_inicio) && !empty($fecha_fin)) {
        if (strtotime($fecha_inicio) >= strtotime(date('Y-m-d')) && strtotime($fecha_fin) > strtotime($fecha_inicio)) {
            try {

                $query = "SELECT COUNT(*) as conflictos FROM reservas 
                          WHERE vehiculo_id = :vehiculo_id 
                          AND estado IN ('pendiente', 'confirmada')
                          AND (
                              (fecha_inicio <= :fecha_inicio AND fecha_fin >= :fecha_inicio) OR
                              (fecha_inicio <= :fecha_fin AND fecha_fin >= :fecha_fin) OR
                              (fecha_inicio >= :fecha_inicio AND fecha_fin <= :fecha_fin)
                          )";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':vehiculo_id', $vehiculo_id);
                $stmt->bindParam(':fecha_inicio', $fecha_inicio);
                $stmt->bindParam(':fecha_fin', $fecha_fin);
                $stmt->execute();
                $conflictos = $stmt->fetch(PDO::FETCH_ASSOC)['conflictos'];
                
                if ($conflictos == 0) {

                    $dias = (strtotime($fecha_fin) - strtotime($fecha_inicio)) / (60 * 60 * 24);
                    $precio_base = $vehiculo['precio_base'];
                    
                    if ($temporada_actual && $temporada_actual['multiplicador'] != 1.00) {
                        $precio_base = $precio_base * $temporada_actual['multiplicador'];
                    }
                    
                    $precio_estimado = $dias * $precio_base;
                    

                    $query = "INSERT INTO reservas (usuario_id, vehiculo_id, fecha_inicio, fecha_fin, precio_estimado) 
                              VALUES (:usuario_id, :vehiculo_id, :fecha_inicio, :fecha_fin, :precio_estimado)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':usuario_id', $_SESSION['user_id']);
                    $stmt->bindParam(':vehiculo_id', $vehiculo_id);
                    $stmt->bindParam(':fecha_inicio', $fecha_inicio);
                    $stmt->bindParam(':fecha_fin', $fecha_fin);
                    $stmt->bindParam(':precio_estimado', $precio_estimado);
                    
                    if ($stmt->execute()) {

                        $query = "UPDATE vehiculos SET estado = 'reservado' WHERE id = :vehiculo_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':vehiculo_id', $vehiculo_id);
                        $stmt->execute();
                        
                        $success = 'Reserva creada exitosamente. Precio estimado: $' . number_format($precio_estimado, 2);
                    } else {
                        $error = 'Error al crear la reserva';
                    }
                } else {
                    $error = 'El vehículo no está disponible en las fechas seleccionadas';
                }
            } catch (PDOException $e) {
                $error = 'Error al procesar la reserva: ' . $e->getMessage();
            }
        } else {
            $error = 'Las fechas seleccionadas no son válidas';
        }
    } else {
        $error = 'Por favor seleccione las fechas de inicio y fin';
    }
}


$precio_temporada = $vehiculo['precio_base'];
$precio_km_temporada = $vehiculo['precio_por_km'];

if ($temporada_actual && $temporada_actual['multiplicador'] != 1.00) {
    $precio_temporada = $vehiculo['precio_base'] * $temporada_actual['multiplicador'];
    $precio_km_temporada = $vehiculo['precio_por_km'] * $temporada_actual['multiplicador'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar Vehículo - Alquiler de Autos</title>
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

    <div class="max-w-4xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="mb-6">
            <a href="vehiculos.php" class="text-blue-600 hover:text-blue-500">← Volver a vehículos</a>
            <h1 class="text-3xl font-bold text-gray-900 mt-2">Reservar Vehículo</h1>
        </div>

        <?php if ($error): ?>
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                <?php echo htmlspecialchars($success); ?>
                <div class="mt-2">
                    <a href="mis_reservas.php" class="text-green-800 underline">Ver mis reservas</a>
                </div>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Información del Vehículo -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Información del Vehículo</h3>
                
                <div class="space-y-4">
                    <div>
                        <h4 class="text-xl font-bold text-gray-900">
                            <?php echo htmlspecialchars($vehiculo['marca'] . ' ' . $vehiculo['modelo_nombre']); ?>
                        </h4>
                        <p class="text-gray-600"><?php echo htmlspecialchars($vehiculo['categoria']); ?></p>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <span class="text-gray-500">Placa:</span>
                            <span class="font-medium ml-2"><?php echo htmlspecialchars($vehiculo['placa']); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Año:</span>
                            <span class="font-medium ml-2"><?php echo $vehiculo['año']; ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Color:</span>
                            <span class="font-medium ml-2"><?php echo htmlspecialchars($vehiculo['color']); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Kilometraje:</span>
                            <span class="font-medium ml-2"><?php echo number_format($vehiculo['kilometraje']); ?> km</span>
                        </div>
                        <div>
                            <span class="text-gray-500">Pasajeros:</span>
                            <span class="font-medium ml-2"><?php echo $vehiculo['capacidad_pasajeros']; ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Transmisión:</span>
                            <span class="font-medium ml-2"><?php echo ucfirst($vehiculo['transmision']); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Combustible:</span>
                            <span class="font-medium ml-2"><?php echo ucfirst($vehiculo['combustible']); ?></span>
                        </div>
                    </div>
                    
                    <div class="border-t pt-4">
                        <h5 class="font-medium text-gray-900 mb-2">Precios</h5>
                        <div class="space-y-1">
                            <p class="text-lg font-bold text-green-600">
                                $<?php echo number_format($precio_temporada, 2); ?> por día
                            </p>
                            <p class="text-sm text-gray-600">
                                $<?php echo number_format($precio_km_temporada, 2); ?> por kilómetro
                            </p>
                            <?php if ($temporada_actual && $temporada_actual['multiplicador'] != 1.00): ?>
                                <p class="text-xs text-orange-600">
                                    Precio base: $<?php echo number_format($vehiculo['precio_base'], 2); ?>/día
                                    (Temporada: <?php echo htmlspecialchars($temporada_actual['nombre']); ?>)
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulario de Reserva -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Realizar Reserva</h3>
                
                <form method="POST">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Fecha de Inicio</label>
                            <input type="date" name="fecha_inicio" required 
                                   min="<?php echo date('Y-m-d'); ?>"
                                   value="<?php echo isset($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : ''; ?>"
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                   onchange="calcularPrecio()">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Fecha de Fin</label>
                            <input type="date" name="fecha_fin" required 
                                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                   value="<?php echo isset($_POST['fecha_fin']) ? $_POST['fecha_fin'] : ''; ?>"
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                   onchange="calcularPrecio()">
                        </div>
                        
                        <div class="bg-gray-50 p-4 rounded-md">
                            <h5 class="font-medium text-gray-900 mb-2">Resumen de Precio</h5>
                            <div id="precio-resumen" class="text-sm text-gray-600">
                                Seleccione las fechas para ver el precio estimado
                            </div>
                        </div>
                        
                        <div class="bg-yellow-50 p-4 rounded-md">
                            <h5 class="font-medium text-yellow-800 mb-2">Importante</h5>
                            <ul class="text-sm text-yellow-700 space-y-1">
                                <li>• El precio mostrado es estimado y solo incluye el costo por días</li>
                                <li>• Se cobrará adicionalmente por kilómetros recorridos</li>
                                <li>• La reserva debe ser confirmada por el administrador</li>
                                <li>• Puede cancelar su reserva antes de la confirmación</li>
                            </ul>
                        </div>
                        
                        <button type="submit" name="reservar" 
                                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md">
                            Confirmar Reserva
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function calcularPrecio() {
            const fechaInicio = document.querySelector('input[name="fecha_inicio"]').value;
            const fechaFin = document.querySelector('input[name="fecha_fin"]').value;
            const precioPorDia = <?php echo $precio_temporada; ?>;
            const precioResumen = document.getElementById('precio-resumen');
            
            if (fechaInicio && fechaFin) {
                const inicio = new Date(fechaInicio);
                const fin = new Date(fechaFin);
                const diferencia = fin.getTime() - inicio.getTime();
                const dias = Math.ceil(diferencia / (1000 * 3600 * 24));
                
                if (dias > 0) {
                    const precioTotal = dias * precioPorDia;
                    precioResumen.innerHTML = `
                        <div class="space-y-1">
                            <p><strong>${dias} día(s)</strong> × $${precioPorDia.toFixed(2)} = <strong>$${precioTotal.toFixed(2)}</strong></p>
                            <p class="text-xs text-gray-500">+ Costo por kilómetros: $<?php echo number_format($precio_km_temporada, 2); ?>/km</p>
                        </div>
                    `;
                } else {
                    precioResumen.innerHTML = 'La fecha de fin debe ser posterior a la fecha de inicio';
                }
            } else {
                precioResumen.innerHTML = 'Seleccione las fechas para ver el precio estimado';
            }
        }
    </script>
</body>
</html>