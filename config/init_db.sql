-- Crear base de datos
CREATE DATABASE IF NOT EXISTS alquiler_autos;
USE alquiler_autos;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    telefono VARCHAR(20),
    licencia VARCHAR(50),
    tipo ENUM('admin', 'cliente') DEFAULT 'cliente',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de modelos de vehículos
CREATE TABLE modelos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    marca VARCHAR(50) NOT NULL,
    categoria VARCHAR(50) NOT NULL,
    precio_base DECIMAL(10,2) NOT NULL,
    precio_por_km DECIMAL(10,2) NOT NULL,
    capacidad_pasajeros INT NOT NULL,
    transmision ENUM('manual', 'automatica') NOT NULL,
    combustible ENUM('gasolina', 'diesel', 'hibrido', 'electrico') NOT NULL,
    imagen VARCHAR(255),
    activo BOOLEAN DEFAULT TRUE
);

-- Tabla de temporadas
CREATE TABLE temporadas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    multiplicador DECIMAL(3,2) NOT NULL DEFAULT 1.00,
    activo BOOLEAN DEFAULT TRUE
);

-- Tabla de vehículos
CREATE TABLE vehiculos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    modelo_id INT NOT NULL,
    placa VARCHAR(20) UNIQUE NOT NULL,
    año INT NOT NULL,
    color VARCHAR(30) NOT NULL,
    kilometraje INT DEFAULT 0,
    estado ENUM('disponible', 'alquilado', 'mantenimiento', 'reservado') DEFAULT 'disponible',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (modelo_id) REFERENCES modelos(id)
);

-- Tabla de reservas
CREATE TABLE reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    vehiculo_id INT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    estado ENUM('pendiente', 'confirmada', 'cancelada') DEFAULT 'pendiente',
    precio_estimado DECIMAL(10,2),
    fecha_reserva TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (vehiculo_id) REFERENCES vehiculos(id)
);

-- Tabla de alquileres
CREATE TABLE alquileres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reserva_id INT,
    usuario_id INT NOT NULL,
    vehiculo_id INT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    fecha_devolucion DATE,
    kilometraje_inicial INT NOT NULL,
    kilometraje_final INT,
    precio_total DECIMAL(10,2),
    estado ENUM('activo', 'finalizado', 'cancelado') DEFAULT 'activo',
    fecha_alquiler TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reserva_id) REFERENCES reservas(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (vehiculo_id) REFERENCES vehiculos(id)
);

-- Tabla de conductores adicionales
CREATE TABLE conductores_adicionales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    alquiler_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    licencia VARCHAR(50) NOT NULL,
    telefono VARCHAR(20),
    FOREIGN KEY (alquiler_id) REFERENCES alquileres(id)
);

-- Insertar usuario administrador por defecto
INSERT INTO usuarios (nombre, email, password, tipo) VALUES 
('Administrador', 'admin@sistema.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insertar algunos modelos de ejemplo
INSERT INTO modelos (nombre, marca, categoria, precio_base, precio_por_km, capacidad_pasajeros, transmision, combustible) VALUES
('Corolla', 'Toyota', 'Sedán', 50.00, 0.50, 5, 'automatica', 'gasolina'),
('Civic', 'Honda', 'Sedán', 55.00, 0.55, 5, 'automatica', 'gasolina'),
('RAV4', 'Toyota', 'SUV', 80.00, 0.80, 7, 'automatica', 'gasolina'),
('Spark', 'Chevrolet', 'Compacto', 35.00, 0.35, 4, 'manual', 'gasolina');

-- Insertar temporadas
INSERT INTO temporadas (nombre, fecha_inicio, fecha_fin, multiplicador) VALUES
('Temporada Baja', '2024-01-01', '2024-05-31', 1.00),
('Temporada Alta', '2024-06-01', '2024-08-31', 1.50),
('Temporada Media', '2024-09-01', '2024-12-31', 1.20);

-- Insertar algunos vehículos de ejemplo
INSERT INTO vehiculos (modelo_id, placa, año, color, kilometraje) VALUES
(1, 'ABC-123', 2022, 'Blanco', 15000),
(1, 'DEF-456', 2023, 'Negro', 8000),
(2, 'GHI-789', 2022, 'Gris', 12000),
(3, 'JKL-012', 2023, 'Azul', 5000),
(4, 'MNO-345', 2021, 'Rojo', 25000);