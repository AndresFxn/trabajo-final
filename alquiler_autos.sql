-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 10-12-2025 a las 22:55:04
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `alquiler_autos`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `alquileres`
--

CREATE TABLE `alquileres` (
  `id` int(11) NOT NULL,
  `reserva_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `vehiculo_id` int(11) NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `fecha_devolucion` date DEFAULT NULL,
  `kilometraje_inicial` int(11) NOT NULL,
  `kilometraje_final` int(11) DEFAULT NULL,
  `precio_total` decimal(10,2) DEFAULT NULL,
  `estado` enum('activo','finalizado','cancelado') DEFAULT 'activo',
  `fecha_alquiler` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `conductores_adicionales`
--

CREATE TABLE `conductores_adicionales` (
  `id` int(11) NOT NULL,
  `alquiler_id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `licencia` varchar(50) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modelos`
--

CREATE TABLE `modelos` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `marca` varchar(50) NOT NULL,
  `categoria` varchar(50) NOT NULL,
  `precio_base` decimal(10,2) NOT NULL,
  `precio_por_km` decimal(10,2) NOT NULL,
  `capacidad_pasajeros` int(11) NOT NULL,
  `transmision` enum('manual','automatica') NOT NULL,
  `combustible` enum('gasolina','diesel','hibrido','electrico') NOT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `modelos`
--

INSERT INTO `modelos` (`id`, `nombre`, `marca`, `categoria`, `precio_base`, `precio_por_km`, `capacidad_pasajeros`, `transmision`, `combustible`, `imagen`, `activo`) VALUES
(1, 'Corolla', 'Toyota', 'Sedán', 50.00, 0.50, 5, 'automatica', 'gasolina', NULL, 1),
(2, 'Civic', 'Honda', 'Sedán', 55.00, 0.55, 5, 'automatica', 'gasolina', NULL, 1),
(3, 'RAV4', 'Toyota', 'SUV', 80.00, 0.80, 7, 'automatica', 'gasolina', NULL, 1),
(4, 'Spark', 'Chevrolet', 'Compacto', 35.00, 0.35, 4, 'manual', 'gasolina', NULL, 1),
(5, 'Hilux', 'Toyota', 'Pickup', 59.00, 0.69, 8, 'automatica', 'diesel', NULL, 1),
(6, 'Model 3', 'Tesla', 'Sedán', 150.00, 0.15, 6, 'automatica', 'electrico', NULL, 1),
(7, 'andres_fxn', 'Toyota', 'Sedán', 12.00, 0.00, 4, 'manual', 'electrico', NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservas`
--

CREATE TABLE `reservas` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `vehiculo_id` int(11) NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `estado` enum('pendiente','confirmada','cancelada') DEFAULT 'pendiente',
  `precio_estimado` decimal(10,2) DEFAULT NULL,
  `fecha_reserva` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reservas`
--

INSERT INTO `reservas` (`id`, `usuario_id`, `vehiculo_id`, `fecha_inicio`, `fecha_fin`, `estado`, `precio_estimado`, `fecha_reserva`) VALUES
(1, 2, 5, '2025-12-24', '2025-12-25', 'confirmada', 35.00, '2025-12-10 19:54:17'),
(2, 3, 4, '2025-12-12', '2026-01-03', 'confirmada', 1760.00, '2025-12-10 20:29:07');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `temporadas`
--

CREATE TABLE `temporadas` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `multiplicador` decimal(3,2) NOT NULL DEFAULT 1.00,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `temporadas`
--

INSERT INTO `temporadas` (`id`, `nombre`, `fecha_inicio`, `fecha_fin`, `multiplicador`, `activo`) VALUES
(1, 'Temporada Baja', '2024-01-01', '2024-05-31', 1.00, 1),
(2, 'Temporada Alta', '2024-06-01', '2024-08-31', 1.50, 1),
(3, 'Temporada Media', '2024-09-01', '2024-12-31', 1.20, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `licencia` varchar(50) DEFAULT NULL,
  `tipo` enum('admin','cliente') DEFAULT 'cliente',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password`, `telefono`, `licencia`, `tipo`, `fecha_registro`) VALUES
(1, 'Administrador', 'admin@sistema.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, NULL, 'admin', '2025-12-10 19:34:33'),
(2, 'andres_fxn', 'andresfelipeforerolopez.1285@gmail.com', '$2y$10$bHYAW2RdJZ58AtrBgPH6ieODbRXA2/RgQy/Qxm3cz0ln5cE961vXu', '3157149234', '932198912', 'cliente', '2025-12-10 19:48:34'),
(3, 'Andres Felipe Forero Lopez', 'alanortiz1285@gmail.com', '$2y$10$84cbPUXSbhMSd1QxDqeAXORkFZ4Gg/9i1d8w7qvsBlD7x7JbTkzDK', '3157149234', '1274123012', 'cliente', '2025-12-10 20:27:35');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `vehiculos`
--

CREATE TABLE `vehiculos` (
  `id` int(11) NOT NULL,
  `modelo_id` int(11) NOT NULL,
  `placa` varchar(20) NOT NULL,
  `año` int(11) NOT NULL,
  `color` varchar(30) NOT NULL,
  `kilometraje` int(11) DEFAULT 0,
  `estado` enum('disponible','alquilado','mantenimiento','reservado') DEFAULT 'disponible',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `vehiculos`
--

INSERT INTO `vehiculos` (`id`, `modelo_id`, `placa`, `año`, `color`, `kilometraje`, `estado`, `fecha_registro`) VALUES
(1, 1, 'ABC-123', 2022, 'Blanco', 15000, 'disponible', '2025-12-10 19:34:33'),
(2, 1, 'DEF-456', 2023, 'Negro', 8000, 'disponible', '2025-12-10 19:34:33'),
(3, 2, 'GHI-789', 2022, 'Gris', 12000, 'disponible', '2025-12-10 19:34:33'),
(4, 3, 'JKL-012', 2023, 'Azul', 5000, 'reservado', '2025-12-10 19:34:33'),
(5, 4, 'MNO-345', 2021, 'Rojo', 25000, 'reservado', '2025-12-10 19:34:33'),
(6, 5, 'AUD870', 2025, 'Gris Raton', 10000, 'disponible', '2025-12-10 20:49:07');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `alquileres`
--
ALTER TABLE `alquileres`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reserva_id` (`reserva_id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `vehiculo_id` (`vehiculo_id`);

--
-- Indices de la tabla `conductores_adicionales`
--
ALTER TABLE `conductores_adicionales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `alquiler_id` (`alquiler_id`);

--
-- Indices de la tabla `modelos`
--
ALTER TABLE `modelos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `reservas`
--
ALTER TABLE `reservas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `vehiculo_id` (`vehiculo_id`);

--
-- Indices de la tabla `temporadas`
--
ALTER TABLE `temporadas`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indices de la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `placa` (`placa`),
  ADD KEY `modelo_id` (`modelo_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `alquileres`
--
ALTER TABLE `alquileres`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `conductores_adicionales`
--
ALTER TABLE `conductores_adicionales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `modelos`
--
ALTER TABLE `modelos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `reservas`
--
ALTER TABLE `reservas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `temporadas`
--
ALTER TABLE `temporadas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `alquileres`
--
ALTER TABLE `alquileres`
  ADD CONSTRAINT `alquileres_ibfk_1` FOREIGN KEY (`reserva_id`) REFERENCES `reservas` (`id`),
  ADD CONSTRAINT `alquileres_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `alquileres_ibfk_3` FOREIGN KEY (`vehiculo_id`) REFERENCES `vehiculos` (`id`);

--
-- Filtros para la tabla `conductores_adicionales`
--
ALTER TABLE `conductores_adicionales`
  ADD CONSTRAINT `conductores_adicionales_ibfk_1` FOREIGN KEY (`alquiler_id`) REFERENCES `alquileres` (`id`);

--
-- Filtros para la tabla `reservas`
--
ALTER TABLE `reservas`
  ADD CONSTRAINT `reservas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `reservas_ibfk_2` FOREIGN KEY (`vehiculo_id`) REFERENCES `vehiculos` (`id`);

--
-- Filtros para la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  ADD CONSTRAINT `vehiculos_ibfk_1` FOREIGN KEY (`modelo_id`) REFERENCES `modelos` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
