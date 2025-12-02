-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 02-12-2025 a las 01:05:48
-- Versión del servidor: 10.4.25-MariaDB
-- Versión de PHP: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `tramites_facil`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logs_sistema`
--

CREATE TABLE `logs_sistema` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `accion` varchar(100) NOT NULL,
  `detalles` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `logs_sistema`
--

INSERT INTO `logs_sistema` (`id`, `id_usuario`, `accion`, `detalles`, `ip_address`, `fecha_registro`) VALUES
(1, NULL, 'REGISTRO', 'Nuevo usuario registrado: nose@gmail.com', '::1', '2025-12-01 20:31:45'),
(2, NULL, 'LOGIN_FALLIDO', 'Intento fallido: sdsdgs@gmail.com', '::1', '2025-12-01 20:31:56'),
(3, 2, 'LOGIN', 'Usuario logueado: nose@gmail.com', '::1', '2025-12-01 20:32:48');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificaciones`
--

CREATE TABLE `notificaciones` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `mensaje` text NOT NULL,
  `tipo` enum('info','turno','cancelacion','recordatorio') DEFAULT 'info',
  `leida` tinyint(1) DEFAULT 0,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `oficinas`
--

CREATE TABLE `oficinas` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `direccion` varchar(255) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `horario_atencion` varchar(200) DEFAULT NULL,
  `capacidad_turno` int(11) DEFAULT 10,
  `tiempo_atencion_minutos` int(11) DEFAULT 15,
  `activa` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `oficinas`
--

INSERT INTO `oficinas` (`id`, `nombre`, `direccion`, `telefono`, `email`, `horario_atencion`, `capacidad_turno`, `tiempo_atencion_minutos`, `activa`) VALUES
(1, 'Municipalidad Central', 'Av. Principal 123, Centro', '351-1234567', 'central@municipalidad.gob.ar', 'Lunes a Viernes 8:00-14:00', 15, 20, 1),
(2, 'Oficina de Registro Civil', 'Calle San Martín 456', '351-2345678', 'civil@municipalidad.gob.ar', 'Lunes a Viernes 7:30-13:30', 20, 15, 1),
(3, 'Centro de Atención Vecinal Norte', 'Av. Donato Álvarez 789', '351-3456789', 'norte@municipalidad.gob.ar', 'Lunes a Viernes 8:00-16:00', 10, 25, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_tramites`
--

CREATE TABLE `tipo_tramites` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `requisitos` text DEFAULT NULL,
  `tiempo_estimado` varchar(50) DEFAULT NULL,
  `costo` decimal(10,2) DEFAULT 0.00,
  `documentos_necesarios` text DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `tipo_tramites`
--

INSERT INTO `tipo_tramites` (`id`, `nombre`, `descripcion`, `requisitos`, `tiempo_estimado`, `costo`, `documentos_necesarios`, `activo`) VALUES
(1, 'DNI - Renovación', 'Renovación de Documento Nacional de Identidad', 'Ser mayor de 16 años', '15 días hábiles', '450.00', 'DNI anterior, comprobante de domicilio, foto 4x4', 1),
(2, 'Partida de Nacimiento', 'Obtención de partida de nacimiento', 'Presentar DNI del solicitante', '5 días hábiles', '150.00', 'DNI, formulario de solicitud', 1),
(3, 'Licencia de Conducir', 'Renovación o primera licencia de conducir', 'Examen médico y teórico', '30 días hábiles', '850.00', 'DNI, examen médico, certificado de conductor', 1),
(4, 'Habilitación Comercial', 'Habilitación para local comercial', 'Planos del local', '20 días hábiles', '5000.00', 'Planos, certificado bomberos, CUIT', 1),
(5, 'Certificado de Antecedentes', 'Certificado de antecedentes penales', 'DNI y huella digital', '24 horas', '200.00', 'DNI, pago de arancel', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tramites_oficina`
--

CREATE TABLE `tramites_oficina` (
  `id` int(11) NOT NULL,
  `id_oficina` int(11) NOT NULL,
  `id_tipo_tramite` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `tramites_oficina`
--

INSERT INTO `tramites_oficina` (`id`, `id_oficina`, `id_tipo_tramite`) VALUES
(1, 1, 1),
(2, 1, 2),
(3, 1, 3),
(4, 1, 4),
(5, 1, 5),
(6, 2, 1),
(7, 2, 2),
(8, 3, 3),
(9, 3, 4),
(10, 3, 5);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `turnos`
--

CREATE TABLE `turnos` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_oficina` int(11) NOT NULL,
  `id_tipo_tramite` int(11) NOT NULL,
  `fecha_hora` datetime NOT NULL,
  `numero_turno` varchar(20) NOT NULL,
  `estado` enum('pendiente','confirmado','atendido','cancelado') DEFAULT 'pendiente',
  `fecha_reserva` timestamp NOT NULL DEFAULT current_timestamp(),
  `notas` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `dni` varchar(20) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `rol` enum('admin','ciudadano','empleado') DEFAULT 'ciudadano',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password`, `dni`, `telefono`, `rol`, `fecha_registro`, `activo`) VALUES
(1, 'Administrador', 'admin@tramitesfacil.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '12345678', NULL, 'admin', '2025-12-01 20:11:11', 1),
(2, 'nose', 'nose@gmail.com', '$2y$10$UiM616wvOmuxCwjRnLo0x.rt6t4pL4gwaeGWMqdtjWlfATG75ybJ2', '1243253', '11 3424 1264', 'ciudadano', '2025-12-01 20:31:45', 1);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `logs_sistema`
--
ALTER TABLE `logs_sistema`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `oficinas`
--
ALTER TABLE `oficinas`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `tipo_tramites`
--
ALTER TABLE `tipo_tramites`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `tramites_oficina`
--
ALTER TABLE `tramites_oficina`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_oficina` (`id_oficina`),
  ADD KEY `id_tipo_tramite` (`id_tipo_tramite`);

--
-- Indices de la tabla `turnos`
--
ALTER TABLE `turnos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_oficina` (`id_oficina`),
  ADD KEY `id_tipo_tramite` (`id_tipo_tramite`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `dni` (`dni`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `logs_sistema`
--
ALTER TABLE `logs_sistema`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `oficinas`
--
ALTER TABLE `oficinas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `tipo_tramites`
--
ALTER TABLE `tipo_tramites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `tramites_oficina`
--
ALTER TABLE `tramites_oficina`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `turnos`
--
ALTER TABLE `turnos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `logs_sistema`
--
ALTER TABLE `logs_sistema`
  ADD CONSTRAINT `logs_sistema_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD CONSTRAINT `notificaciones_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `tramites_oficina`
--
ALTER TABLE `tramites_oficina`
  ADD CONSTRAINT `tramites_oficina_ibfk_1` FOREIGN KEY (`id_oficina`) REFERENCES `oficinas` (`id`),
  ADD CONSTRAINT `tramites_oficina_ibfk_2` FOREIGN KEY (`id_tipo_tramite`) REFERENCES `tipo_tramites` (`id`);

--
-- Filtros para la tabla `turnos`
--
ALTER TABLE `turnos`
  ADD CONSTRAINT `turnos_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `turnos_ibfk_2` FOREIGN KEY (`id_oficina`) REFERENCES `oficinas` (`id`),
  ADD CONSTRAINT `turnos_ibfk_3` FOREIGN KEY (`id_tipo_tramite`) REFERENCES `tipo_tramites` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
