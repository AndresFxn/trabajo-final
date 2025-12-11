<?php
session_start();
require_once '../config/database.php';

$error = '';
$success = '';

if ($_POST) {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $telefono = trim($_POST['telefono']);
    $licencia = trim($_POST['licencia']);
    
    if (!empty($nombre) && !empty($email) && !empty($password) && !empty($confirm_password)) {
        if ($password === $confirm_password) {
            if (strlen($password) >= 6) {
                try {

                    $check_query = "SELECT id FROM usuarios WHERE email = :email";
                    $check_stmt = $db->prepare($check_query);
                    $check_stmt->bindParam(':email', $email);
                    $check_stmt->execute();
                    
                    if ($check_stmt->rowCount() == 0) {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        
                        $query = "INSERT INTO usuarios (nombre, email, password, telefono, licencia) VALUES (:nombre, :email, :password, :telefono, :licencia)";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':nombre', $nombre);
                        $stmt->bindParam(':email', $email);
                        $stmt->bindParam(':password', $hashed_password);
                        $stmt->bindParam(':telefono', $telefono);
                        $stmt->bindParam(':licencia', $licencia);
                        
                        if ($stmt->execute()) {
                            $success = 'Usuario registrado exitosamente. Puedes iniciar sesión ahora.';
                        } else {
                            $error = 'Error al registrar usuario';
                        }
                    } else {
                        $error = 'El email ya está registrado';
                    }
                } catch (PDOException $e) {
                    $error = 'Error en el sistema: ' . $e->getMessage();
                }
            } else {
                $error = 'La contraseña debe tener al menos 6 caracteres';
            }
        } else {
            $error = 'Las contraseñas no coinciden';
        }
    } else {
        $error = 'Por favor complete todos los campos obligatorios';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Alquiler de Autos</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen py-12">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="text-center">
            <div class="mx-auto h-12 w-12 bg-gray-900 rounded-lg flex items-center justify-center">
                <svg class="h-8 w-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                </svg>
            </div>
            <h2 class="mt-6 text-3xl font-bold text-gray-900">
                Crear Cuenta
            </h2>
            <p class="mt-2 text-sm text-gray-600">
                Regístrate para acceder al sistema de alquiler
            </p>
        </div>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-6 shadow-sm rounded-lg border border-gray-200">
            <form class="space-y-6" method="POST">
                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md text-sm">
                        Error en el registro
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-md text-sm">
                        <?php echo htmlspecialchars($success); ?>
                        <div class="mt-2">
                            <a href="login.php" class="font-medium text-green-800 hover:text-green-900">
                                Iniciar sesión ahora →
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div>
                    <label for="nombre" class="block text-sm font-medium text-gray-700">
                        Nombre completo *
                    </label>
                    <div class="mt-1">
                        <input id="nombre" name="nombre" type="text" required 
                               class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-gray-900 focus:border-gray-900 sm:text-sm" 
                               placeholder="Tu nombre completo"
                               value="<?php echo isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : ''; ?>">
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">
                        Correo electrónico *
                    </label>
                    <div class="mt-1">
                        <input id="email" name="email" type="email" required 
                               class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-gray-900 focus:border-gray-900 sm:text-sm" 
                               placeholder="tu@email.com"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label for="telefono" class="block text-sm font-medium text-gray-700">
                            Teléfono
                        </label>
                        <div class="mt-1">
                            <input id="telefono" name="telefono" type="tel" 
                                   class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-gray-900 focus:border-gray-900 sm:text-sm" 
                                   placeholder="123-456-7890"
                                   value="<?php echo isset($_POST['telefono']) ? htmlspecialchars($_POST['telefono']) : ''; ?>">
                        </div>
                    </div>

                    <div>
                        <label for="licencia" class="block text-sm font-medium text-gray-700">
                            Licencia de conducir
                        </label>
                        <div class="mt-1">
                            <input id="licencia" name="licencia" type="text" 
                                   class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-gray-900 focus:border-gray-900 sm:text-sm" 
                                   placeholder="Número de licencia"
                                   value="<?php echo isset($_POST['licencia']) ? htmlspecialchars($_POST['licencia']) : ''; ?>">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">
                        Contraseña *
                    </label>
                    <div class="mt-1">
                        <input id="password" name="password" type="password" required 
                               class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-gray-900 focus:border-gray-900 sm:text-sm" 
                               placeholder="Mínimo 6 caracteres">
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Debe tener al menos 6 caracteres</p>
                </div>

                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700">
                        Confirmar contraseña *
                    </label>
                    <div class="mt-1">
                        <input id="confirm_password" name="confirm_password" type="password" required 
                               class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-gray-900 focus:border-gray-900 sm:text-sm" 
                               placeholder="Repite tu contraseña">
                    </div>
                </div>

                <div>
                    <button type="submit" 
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-gray-900 hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-900 transition-colors">
                        Crear Cuenta
                    </button>
                </div>
            </form>

            <div class="mt-6">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white text-gray-500">¿Ya tienes cuenta?</span>
                    </div>
                </div>

                <div class="mt-6">
                    <a href="login.php" 
                       class="w-full flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-900 transition-colors">
                        Iniciar sesión
                    </a>
                </div>
            </div>
        </div>

        <div class="mt-8 text-center">
            <a href="../index.php" class="text-sm text-gray-600 hover:text-gray-900">
                ← Volver al inicio
            </a>
        </div>
    </div>
</body>
</html>