-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 05-12-2026 a las 02:19:22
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
-- Base de datos: `ms_incapacidades_db`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `incapacidades`
--

CREATE TABLE `incapacidades` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empleado_id` bigint(20) UNSIGNED NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `tipo` enum('enfermedad_general','accidente_laboral','licencia_medica','incapacidad_temporal') NOT NULL,
  `diagnostico_general` text NOT NULL,
  `entidad_medica` varchar(150) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `dias_incapacidad` int(11) NOT NULL,
  `estado` enum('registrada','en_revision','aprobada','rechazada','finalizada') DEFAULT 'registrada',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `incapacidades`
--

INSERT INTO `incapacidades` (`id`, `empleado_id`, `fecha_inicio`, `fecha_fin`, `tipo`, `diagnostico_general`, `entidad_medica`, `observaciones`, `dias_incapacidad`, `estado`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-06-01', '2026-06-05', 'enfermedad_general', 'Infeccion respiratoria', 'Clinica Central', 'reposo', 5, 'aprobada', '2026-11-21 02:49:40', '2026-11-21 02:49:40'),
(2, 2, '2026-06-08', '2026-06-10', 'licencia_medica', 'Control medico general', 'Hospital Regional', 'seguimiento', 3, 'en_revision', '2026-11-21 02:49:40', '2026-11-21 02:49:40'),
(4, 1, '2026-12-03', '2026-12-12', 'enfermedad_general', 'Gripe y fiebre', 'Clinica Central', 'Reposo en casa', 10, 'registrada', '2026-12-03 08:48:06', '2026-12-04 20:59:41'),
(5, 1, '2026-12-10', '2026-12-14', 'enfermedad_general', 'Gripe y fiebre', 'Clinica Central', 'Reposo en casa', 5, 'registrada', '2026-12-03 08:56:36', '2026-12-03 08:56:36');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `incapacidades`
--
ALTER TABLE `incapacidades`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `incapacidades`
--
ALTER TABLE `incapacidades`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
