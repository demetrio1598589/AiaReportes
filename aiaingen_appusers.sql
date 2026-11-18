-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 03-10-2026 a las 23:00:41
-- Versión del servidor: 10.11.19-MariaDB-cll-lve
-- Versión de PHP: 8.4.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `aiaingen_appusers`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `areas_empresa`
--

CREATE TABLE `areas_empresa` (
  `id_area` int(11) NOT NULL,
  `nombre_area` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `descripcion_area_empresa` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `areas_empresa`
--

INSERT INTO `areas_empresa` (`id_area`, `nombre_area`, `descripcion_area_empresa`) VALUES
(1, 'Gerencia General', 'Máxima autoridad ejecutiva, responsable de la toma de decisiones estratégicas y representación legal.'),
(2, 'Gerencia Administrativa', 'Supervisión de recursos humanos, asuntos legales y soporte administrativo general.'),
(3, 'Área Técnica', 'Núcleo operativo encargado de la elaboración de expedientes técnicos y ejecución física de obras.'),
(4, 'Área Comercial', 'Gestión de marketing, ventas, publicidad y atención directa al cliente.'),
(5, 'Área Sistemas TI', 'Soporte tecnológico, desarrollo de software interno e implementación de soluciones basadas en IA.'),
(6, 'Área Administrativa y Financiera', 'Control presupuestario, contabilidad, tesorería y gestión de la cadena de suministro (logística).'),
(7, 'Elaboración de Expedientes', 'Sub-área técnica enfocada en el diseño, planos y presupuestos de proyectos de ingeniería.'),
(8, 'Ejecución de Proyectos', 'Sub-área técnica responsable del trabajo en campo, supervisión de obra y cumplimiento de plazos.'),
(9, 'Campañas Publicitarias', 'Unidad de Marketing enfocada en el posicionamiento de marca y atracción de nuevos clientes.'),
(10, 'Seguridad y Salud en el trabajo', 's');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asignaciones_proyecto`
--

CREATE TABLE `asignaciones_proyecto` (
  `id_asignacion` int(11) NOT NULL,
  `id_proyecto` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_asignacion` timestamp NULL DEFAULT current_timestamp(),
  `es_responsable` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `asignaciones_proyecto`
--

INSERT INTO `asignaciones_proyecto` (`id_asignacion`, `id_proyecto`, `id_usuario`, `fecha_asignacion`, `es_responsable`) VALUES
(1, 1, 5, '2026-04-17 05:47:45', 0),
(2, 1, 6, '2026-04-17 05:48:01', 0),
(3, 1, 9, '2026-04-17 05:48:23', 0),
(5, 1, 3, '2026-04-17 05:48:44', 0),
(6, 1, 8, '2026-04-17 05:48:53', 0),
(7, 1, 7, '2026-04-17 05:49:26', 0),
(9, 1, 2, '2026-04-17 05:49:49', 0),
(11, 1, 1, '2026-04-17 06:08:03', 0),
(12, 1, 10, '2026-04-20 19:55:51', 0),
(13, 1, 4, '2026-04-20 20:05:21', 0),
(14, 1, 11, '2026-04-20 22:42:56', 0),
(15, 1, 12, '2026-08-24 17:13:11', 0),
(16, 1, 13, '2026-08-24 17:13:21', 0),
(17, 1, 14, '2026-08-24 18:10:18', 0),
(18, 1, 15, '2026-08-24 18:40:29', 0),
(19, 1, 16, '2026-08-24 19:35:44', 0),
(20, 1, 17, '2026-08-24 21:23:59', 0),
(21, 1, 18, '2026-08-24 21:32:50', 0),
(22, 1, 19, '2026-08-24 23:04:28', 0),
(23, 1, 20, '2026-09-07 19:55:41', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asistencias`
--

CREATE TABLE `asistencias` (
  `id_asistencia` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_proyecto` int(11) NOT NULL,
  `id_tipo_horario` int(11) DEFAULT NULL,
  `fecha` date NOT NULL,
  `hora_entrada` time NOT NULL,
  `hora_salida` time DEFAULT NULL,
  `latitud_entrada` decimal(10,8) DEFAULT NULL,
  `longitud_entrada` decimal(11,8) DEFAULT NULL,
  `latitud_salida` decimal(10,8) DEFAULT NULL,
  `longitud_salida` decimal(11,8) DEFAULT NULL,
  `observaciones` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `estado_asistencia` enum('Puntual','Tardanza','Falta','Permiso','Justificada') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Puntual'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `asistencias`
--

INSERT INTO `asistencias` (`id_asistencia`, `id_usuario`, `id_proyecto`, `id_tipo_horario`, `fecha`, `hora_entrada`, `hora_salida`, `latitud_entrada`, `longitud_entrada`, `latitud_salida`, `longitud_salida`, `observaciones`, `estado_asistencia`) VALUES
(1, 1, 1, 4, '2026-04-17', '10:11:39', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(2, 8, 1, 1, '2026-04-20', '08:30:46', '12:02:08', -15.85292655, -70.01436849, NULL, NULL, NULL, 'Puntual'),
(3, 7, 1, 1, '2026-04-20', '12:03:43', '12:03:49', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(4, 5, 1, 2, '2026-04-20', '14:28:41', '14:28:55', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(5, 4, 1, 2, '2026-04-20', '14:42:13', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(6, 10, 1, 4, '2026-04-20', '14:56:40', NULL, -15.85297943, -70.01424634, NULL, NULL, NULL, 'Puntual'),
(7, 2, 1, 4, '2026-04-20', '00:00:00', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(8, 9, 1, 1, '2026-04-20', '00:00:00', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(9, 3, 1, 2, '2026-04-20', '00:00:00', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(10, 6, 1, 2, '2026-04-20', '00:00:00', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(11, 11, 1, 4, '2026-04-20', '17:43:12', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(12, 1, 1, 4, '2026-04-20', '18:00:15', '18:00:29', -15.85309360, -70.01419390, NULL, NULL, NULL, 'Puntual'),
(13, 8, 1, 1, '2026-04-21', '08:01:38', '11:59:43', -15.85312160, -70.01426010, NULL, NULL, NULL, 'Puntual'),
(14, 7, 1, 1, '2026-04-21', '08:07:20', '12:00:33', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(15, 4, 1, 4, '2026-04-21', '14:09:54', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(16, 5, 1, 2, '2026-04-21', '15:44:56', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(17, 6, 1, 2, '2026-04-21', '16:26:25', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(18, 3, 1, 2, '2026-04-21', '16:26:27', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(19, 10, 1, 4, '2026-04-21', '16:26:29', '17:20:14', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(20, 2, 1, 4, '2026-04-21', '16:26:41', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(21, 1, 1, 4, '2026-04-21', '16:27:13', '18:04:44', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(22, 4, 1, 4, '2026-04-22', '00:08:27', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(23, 1, 1, 4, '2026-04-22', '00:20:27', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(24, 8, 1, 1, '2026-04-22', '08:01:30', '12:04:37', -15.85310360, -70.01426240, NULL, NULL, NULL, 'Puntual'),
(25, 7, 1, 1, '2026-04-22', '08:14:36', '12:04:08', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(26, 10, 1, 4, '2026-04-22', '14:20:06', NULL, -15.85297901, -70.01424847, NULL, NULL, NULL, 'Puntual'),
(27, 3, 1, 2, '2026-04-22', '14:33:14', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(28, 6, 1, 2, '2026-04-22', '17:26:39', '17:26:49', NULL, NULL, -15.85295027, -70.01429948, NULL, 'Tardanza'),
(29, 5, 1, 2, '2026-04-22', '17:27:24', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(30, 7, 1, 1, '2026-04-23', '08:12:55', '12:03:24', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(31, 5, 1, 2, '2026-04-23', '15:08:45', '17:59:15', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(32, 6, 1, 2, '2026-04-23', '17:31:29', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(33, 3, 1, 2, '2026-04-23', '19:48:54', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(34, 4, 1, 4, '2026-04-23', '20:47:18', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(35, 9, 1, 1, '2026-04-23', '20:47:36', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(36, 8, 1, 1, '2026-04-23', '20:47:52', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(37, 10, 1, 4, '2026-04-23', '20:47:56', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(38, 8, 1, 1, '2026-04-24', '08:05:41', '12:04:09', -15.85310210, -70.01428150, NULL, NULL, NULL, 'Puntual'),
(39, 7, 1, 1, '2026-04-24', '08:19:29', '12:05:56', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(40, 9, 1, 1, '2026-04-24', '11:13:46', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(41, 5, 1, 2, '2026-04-24', '14:22:10', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(42, 8, 1, 1, '2026-04-27', '08:06:45', '12:00:33', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(43, 7, 1, 1, '2026-04-27', '08:21:27', '12:02:29', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(44, 9, 1, 1, '2026-04-27', '11:34:19', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(45, 4, 1, 4, '2026-04-27', '13:15:44', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(46, 3, 1, 2, '2026-04-27', '14:10:42', NULL, -15.85298139, -70.01425935, NULL, NULL, NULL, 'Puntual'),
(47, 5, 1, 2, '2026-04-27', '16:02:57', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(48, 6, 1, 2, '2026-04-27', '17:46:33', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(49, 8, 1, 1, '2026-04-28', '08:03:05', '12:01:44', -15.85305050, -70.01427050, NULL, NULL, NULL, 'Puntual'),
(50, 7, 1, 1, '2026-04-28', '08:11:06', '12:05:23', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(51, 9, 1, 1, '2026-04-28', '11:14:59', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(52, 4, 1, 4, '2026-04-28', '15:47:32', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(53, 5, 1, 2, '2026-04-28', '17:42:47', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(54, 8, 1, 1, '2026-04-29', '07:58:07', '12:04:22', -15.85303390, -70.01426980, NULL, NULL, NULL, 'Puntual'),
(55, 7, 1, 1, '2026-04-29', '11:11:39', '12:01:43', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(56, 9, 1, 1, '2026-04-29', '11:44:01', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(57, 4, 1, 4, '2026-04-29', '17:06:54', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(58, 5, 1, 2, '2026-04-29', '17:08:24', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(59, 3, 1, 2, '2026-04-29', '17:08:26', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(60, 6, 1, 2, '2026-04-29', '17:08:27', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(61, 10, 1, 4, '2026-04-29', '17:08:34', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(62, 8, 1, 1, '2026-04-30', '08:03:03', '13:08:14', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(63, 7, 1, 1, '2026-04-30', '09:29:40', '12:17:53', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(64, 4, 1, 4, '2026-05-01', '15:46:20', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(65, 7, 1, 1, '2026-05-04', '08:32:35', '11:57:08', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(66, 9, 1, 1, '2026-05-04', '10:11:41', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(67, 8, 1, 1, '2026-05-04', '11:32:54', '11:32:59', -15.85290261, -70.01441519, NULL, NULL, NULL, 'Tardanza'),
(68, 4, 1, 4, '2026-05-04', '14:50:30', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(69, 5, 1, 2, '2026-05-04', '16:50:48', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(70, 3, 1, 2, '2026-05-04', '17:00:49', '17:00:55', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(71, 10, 1, 4, '2026-05-04', '17:02:45', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(72, 8, 1, 1, '2026-05-05', '08:08:35', '12:00:20', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(73, 7, 1, 1, '2026-05-05', '08:14:57', '12:02:41', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(74, 9, 1, 1, '2026-05-05', '10:50:46', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(75, 3, 1, 2, '2026-05-05', '14:05:32', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(76, 5, 1, 2, '2026-05-05', '16:21:13', '16:21:17', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(77, 4, 1, 4, '2026-05-05', '17:14:43', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(78, 10, 1, 4, '2026-05-05', '17:16:00', '17:16:07', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(79, 8, 1, 1, '2026-05-06', '08:07:16', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(80, 7, 1, 1, '2026-05-06', '08:09:08', '12:00:25', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(81, 9, 1, 1, '2026-05-06', '10:23:44', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(82, 3, 1, 2, '2026-05-06', '16:47:59', '17:12:43', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(83, 5, 1, 2, '2026-05-06', '18:50:59', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(84, 4, 1, 4, '2026-05-06', '21:02:13', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(85, 8, 1, 1, '2026-05-07', '08:03:43', '12:05:33', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(86, 7, 1, 1, '2026-05-07', '08:16:16', '11:58:20', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(87, 9, 1, 1, '2026-05-07', '11:48:04', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(88, 3, 1, 2, '2026-05-07', '15:11:38', NULL, -15.85287667, -70.01439879, NULL, NULL, NULL, 'Tardanza'),
(89, 4, 1, 4, '2026-05-07', '15:30:15', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(90, 5, 1, 2, '2026-05-07', '19:33:20', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(91, 7, 1, 1, '2026-05-08', '08:17:33', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(92, 9, 1, 1, '2026-05-08', '10:06:58', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(93, 3, 1, 2, '2026-05-08', '14:17:24', '14:17:40', NULL, NULL, -15.85295774, -70.01429140, NULL, 'Tardanza'),
(94, 5, 1, 2, '2026-05-08', '15:14:24', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(95, 6, 1, 2, '2026-05-08', '17:56:54', '17:56:58', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(96, 4, 1, 4, '2026-05-09', '00:05:33', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(97, 8, 1, 1, '2026-05-11', '08:24:19', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(98, 7, 1, 1, '2026-05-11', '08:37:04', '12:03:06', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(99, 9, 1, 1, '2026-05-11', '11:07:30', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(100, 10, 1, 4, '2026-05-11', '14:33:07', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(101, 4, 1, 4, '2026-05-11', '14:33:54', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(102, 3, 1, 2, '2026-05-11', '14:43:39', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(103, 5, 1, 2, '2026-05-11', '14:46:05', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(104, 8, 1, 1, '2026-05-12', '08:09:33', '12:04:12', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(105, 7, 1, 1, '2026-05-12', '08:16:51', '12:02:19', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(106, 9, 1, 1, '2026-05-12', '10:27:57', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(107, 3, 1, 2, '2026-05-12', '13:27:42', '17:16:53', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(108, 10, 1, 4, '2026-05-12', '14:45:32', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(109, 4, 1, 4, '2026-05-12', '14:46:59', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(110, 5, 1, 2, '2026-05-12', '15:31:15', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(111, 8, 1, 1, '2026-05-13', '08:01:47', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(112, 7, 1, 1, '2026-05-13', '08:38:10', '12:01:45', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(113, 9, 1, 1, '2026-05-13', '11:23:26', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(114, 3, 1, 2, '2026-05-13', '13:45:56', '17:26:40', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(115, 10, 1, 4, '2026-05-13', '15:20:55', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(116, 4, 1, 4, '2026-05-13', '17:06:16', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(117, 8, 1, 1, '2026-05-14', '08:08:26', '12:03:20', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(118, 7, 1, 1, '2026-05-14', '08:46:54', '13:10:16', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(119, 10, 1, 4, '2026-05-14', '08:51:13', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(120, 4, 1, 4, '2026-05-14', '09:46:02', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(121, 9, 1, 1, '2026-05-14', '11:28:34', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(122, 3, 1, 2, '2026-05-14', '15:43:36', '17:05:01', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(123, 8, 1, 1, '2026-05-15', '08:04:06', '12:11:09', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(124, 7, 1, 1, '2026-05-15', '08:32:03', '12:13:21', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(125, 9, 1, 1, '2026-05-15', '10:07:59', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(126, 3, 1, 2, '2026-05-15', '14:10:16', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(127, 5, 1, 2, '2026-05-15', '14:40:18', '14:40:52', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(128, 10, 1, 4, '2026-05-17', '20:51:12', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(129, 7, 1, 1, '2026-05-18', '08:36:48', '12:02:08', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(130, 9, 1, 1, '2026-05-18', '10:10:22', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(131, 8, 1, 1, '2026-05-18', '11:28:45', '11:30:42', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(132, 10, 1, 4, '2026-05-18', '14:12:05', '17:03:52', -15.85295621, -70.01430797, NULL, NULL, NULL, 'Puntual'),
(133, 4, 1, 4, '2026-05-18', '14:30:43', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(134, 3, 1, 2, '2026-05-18', '14:36:03', '17:02:58', -15.85291857, -70.01442752, NULL, NULL, NULL, 'Tardanza'),
(135, 5, 1, 2, '2026-05-18', '15:44:44', NULL, -15.85297779, -70.01429771, NULL, NULL, NULL, 'Tardanza'),
(136, 6, 1, 2, '2026-05-18', '15:57:25', '15:57:29', -15.85308809, -70.01412766, NULL, NULL, NULL, 'Tardanza'),
(137, 8, 1, 1, '2026-05-19', '08:04:09', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(138, 7, 1, 1, '2026-05-19', '08:35:01', '11:56:25', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(139, 3, 1, 2, '2026-05-19', '14:32:13', '17:14:32', NULL, NULL, -15.85283736, -70.01455840, NULL, 'Tardanza'),
(140, 4, 1, 4, '2026-05-19', '17:15:27', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(141, 10, 1, 4, '2026-05-19', '17:15:50', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(142, 6, 1, 2, '2026-05-19', '17:22:45', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(143, 5, 1, 2, '2026-05-19', '17:22:55', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(144, 7, 1, 1, '2026-05-20', '08:30:50', '12:00:05', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(145, 9, 1, 1, '2026-05-20', '11:17:50', '11:17:59', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(146, 8, 1, 1, '2026-05-20', '11:26:58', '11:27:04', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(147, 10, 1, 4, '2026-05-20', '14:29:05', '17:35:39', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(148, 4, 1, 4, '2026-05-20', '17:43:12', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(149, 7, 1, 1, '2026-05-21', '08:28:03', '13:14:24', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(150, 10, 1, 4, '2026-05-21', '09:30:28', '17:36:51', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(151, 4, 1, 4, '2026-05-21', '09:33:49', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(152, 9, 1, 1, '2026-05-21', '11:10:52', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(153, 8, 1, 1, '2026-05-21', '11:42:12', '11:42:16', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(154, 3, 1, 2, '2026-05-21', '14:11:24', '17:07:41', NULL, NULL, -15.85295400, -70.01432137, NULL, 'Puntual'),
(155, 3, 1, 2, '2026-05-20', '14:11:24', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(156, 7, 1, 1, '2026-05-22', '08:49:01', '11:50:59', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(157, 9, 1, 1, '2026-05-22', '10:45:49', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(158, 8, 1, 1, '2026-05-22', '11:00:53', '11:00:57', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(159, 3, 1, 2, '2026-05-22', '14:19:01', '17:28:40', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(160, 5, 1, 2, '2026-05-22', '18:32:21', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(161, 6, 1, 2, '2026-05-22', '18:34:18', '18:34:27', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(162, 7, 1, 1, '2026-05-25', '08:15:29', '12:29:19', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(163, 9, 1, 1, '2026-05-25', '10:34:26', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(164, 8, 1, 1, '2026-05-25', '11:39:22', '11:39:45', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(165, 10, 1, 4, '2026-05-25', '13:40:38', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(166, 3, 1, 2, '2026-05-25', '13:47:02', '17:27:38', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(167, 5, 1, 2, '2026-05-25', '15:32:01', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(168, 4, 1, 4, '2026-05-25', '14:20:39', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(169, 4, 1, 4, '2026-05-26', '00:22:01', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(170, 7, 1, 1, '2026-05-26', '08:13:29', '11:49:47', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(171, 9, 1, 1, '2026-05-26', '11:04:40', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(172, 8, 1, 1, '2026-05-26', '11:42:26', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(173, 10, 1, 4, '2026-05-26', '14:02:21', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(174, 5, 1, 2, '2026-05-26', '14:40:29', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(175, 3, 1, 2, '2026-05-26', '14:50:51', '17:06:43', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(176, 7, 1, 1, '2026-05-27', '08:28:14', '11:59:28', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(177, 9, 1, 1, '2026-05-27', '09:42:36', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(178, 8, 1, 1, '2026-05-27', '11:17:40', '11:17:44', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(179, 3, 1, 2, '2026-05-27', '15:05:13', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(180, 10, 1, 4, '2026-05-27', '15:36:28', '17:19:19', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(181, 5, 1, 2, '2026-05-27', '17:11:00', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(182, 4, 1, 4, '2026-05-27', '17:17:11', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(183, 7, 1, 1, '2026-05-28', '08:36:49', '11:51:14', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(184, 10, 1, 4, '2026-05-28', '09:40:32', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(185, 9, 1, 1, '2026-05-28', '10:39:17', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(186, 8, 1, 1, '2026-05-28', '11:31:39', '11:31:43', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(187, 3, 1, 2, '2026-05-28', '13:43:00', '17:23:29', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(188, 4, 1, 4, '2026-05-28', '14:29:27', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(189, 7, 1, 1, '2026-05-29', '08:31:05', '12:08:28', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(190, 9, 1, 1, '2026-05-29', '11:14:53', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(191, 8, 1, 1, '2026-05-29', '11:16:38', '11:16:41', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(192, 3, 1, 2, '2026-05-29', '13:57:05', '17:37:14', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(193, 5, 1, 2, '2026-05-29', '14:33:24', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(194, 7, 1, 1, '2026-06-01', '08:54:48', '12:02:12', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(195, 9, 1, 1, '2026-06-01', '11:02:13', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(196, 8, 1, 1, '2026-06-01', '11:50:17', '11:50:19', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(197, 3, 1, 2, '2026-06-01', '14:17:05', '17:13:21', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(198, 4, 1, 4, '2026-06-01', '16:19:48', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(199, 7, 1, 1, '2026-06-02', '08:38:01', '11:50:11', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(200, 8, 1, 1, '2026-06-02', '11:35:33', '11:35:38', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(201, 9, 1, 1, '2026-06-02', '11:57:27', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(202, 4, 1, 4, '2026-06-02', '16:01:38', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(203, 5, 1, 2, '2026-06-02', '16:43:16', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(204, 7, 1, 1, '2026-06-03', '08:10:57', '11:52:26', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(205, 9, 1, 1, '2026-06-03', '10:14:36', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(206, 8, 1, 1, '2026-06-03', '11:31:38', '11:31:53', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(207, 4, 1, 4, '2026-06-03', '14:37:46', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(208, 5, 1, 2, '2026-06-03', '17:22:34', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(209, 9, 1, 1, '2026-06-04', '11:50:34', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(210, 5, 1, 2, '2026-06-04', '15:26:45', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(211, 7, 1, 1, '2026-06-05', '08:48:04', '11:53:38', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(212, 9, 1, 1, '2026-06-05', '11:22:43', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(213, 8, 1, 1, '2026-06-05', '11:24:05', '11:24:08', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(214, 7, 1, 1, '2026-06-08', '09:01:42', '09:02:19', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(215, 7, 1, 1, '2026-06-09', '08:29:45', '08:30:03', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(216, 7, 1, 1, '2026-06-10', '08:38:57', '11:46:51', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(217, 7, 1, 1, '2026-06-11', '09:14:03', '12:20:33', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(218, 7, 1, 1, '2026-06-12', '08:29:25', '12:26:07', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(219, 7, 1, 1, '2026-06-15', '10:45:24', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(220, 7, 1, 1, '2026-06-16', '08:19:48', '17:28:08', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(221, 7, 1, 1, '2026-06-17', '08:16:20', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(222, 7, 1, 1, '2026-06-18', '08:54:10', '08:54:25', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(223, 7, 1, 1, '2026-06-19', '08:30:57', '17:51:18', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(224, 7, 1, 1, '2026-06-20', '09:34:35', '12:03:22', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(225, 7, 1, 1, '2026-06-22', '08:51:07', '17:26:13', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(226, 7, 1, 1, '2026-06-23', '08:14:43', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(227, 7, 1, 1, '2026-06-25', '08:26:31', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(228, 7, 1, 1, '2026-06-26', '08:20:13', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(229, 7, 1, 1, '2026-06-27', '08:23:07', '11:45:51', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(230, 7, 1, 1, '2026-06-29', '09:04:42', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(231, 4, 1, 4, '2026-08-24', '11:49:59', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(232, 13, 1, 1, '2026-08-24', '12:13:34', NULL, -15.85291195, -70.01411470, NULL, NULL, NULL, 'Puntual'),
(233, 14, 1, 2, '2026-08-24', '13:13:25', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(234, 12, 1, 1, '2026-08-24', '13:47:23', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(235, 15, 1, 2, '2026-08-24', '13:48:35', '13:48:45', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(236, 16, 1, 2, '2026-08-24', '14:37:19', NULL, -15.85293102, -70.01409656, NULL, NULL, NULL, 'Puntual'),
(237, 17, 1, 2, '2026-08-24', '16:26:58', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(238, 19, 1, 1, '2026-08-24', '18:06:31', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(239, 6, 1, 2, '2026-08-24', '20:58:51', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(240, 18, 1, 2, '2026-08-24', '20:58:58', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(241, 19, 1, 1, '2026-08-25', '08:18:08', '13:28:18', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(242, 13, 1, 1, '2026-08-25', '08:33:54', '13:12:08', -15.85292526, -70.01410079, -15.85296220, -70.01409140, NULL, 'Puntual'),
(243, 6, 1, 2, '2026-08-25', '09:42:07', '09:42:16', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(244, 16, 1, 2, '2026-08-25', '13:13:30', NULL, -15.85295800, -70.01406600, NULL, NULL, NULL, 'Puntual'),
(245, 12, 1, 1, '2026-08-25', '14:13:45', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(246, 17, 1, 2, '2026-08-25', '14:21:09', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(247, 15, 1, 2, '2026-08-25', '14:24:23', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(248, 4, 1, 4, '2026-08-25', '14:36:12', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(249, 18, 1, 2, '2026-08-25', '14:49:56', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(250, 14, 1, 2, '2026-08-25', '15:42:23', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(251, 13, 1, 1, '2026-08-26', '07:57:14', '13:05:27', -15.85302260, -70.01416130, -15.85308920, -70.01418270, NULL, 'Puntual'),
(252, 19, 1, 1, '2026-08-26', '08:02:12', '13:01:36', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(253, 12, 1, 1, '2026-08-26', '09:12:00', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(254, 17, 1, 2, '2026-08-26', '09:30:30', '09:30:42', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(255, 15, 1, 2, '2026-08-26', '12:27:46', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(256, 16, 1, 2, '2026-08-26', '13:25:58', NULL, -15.85308593, -70.01405557, NULL, NULL, NULL, 'Puntual'),
(257, 18, 1, 2, '2026-08-26', '13:57:15', '13:58:04', -15.85293079, -70.01411846, -15.85295810, -70.01406650, NULL, 'Puntual'),
(258, 14, 1, 2, '2026-08-26', '14:36:25', '14:51:32', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(259, 6, 1, 2, '2026-08-26', '14:36:34', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(260, 4, 1, 4, '2026-08-26', '14:37:00', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(261, 3, 1, 2, '2026-08-26', '15:57:34', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(262, 13, 1, 1, '2026-08-27', '08:04:28', '13:08:05', -15.85302840, -70.01414060, -15.85277110, -70.01429050, NULL, 'Puntual'),
(263, 4, 1, 4, '2026-08-27', '08:44:31', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(264, 15, 1, 2, '2026-08-27', '09:33:52', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(265, 12, 1, 1, '2026-08-27', '11:44:50', NULL, -15.85295810, -70.01406650, NULL, NULL, NULL, 'Puntual'),
(266, 6, 1, 2, '2026-08-27', '12:22:37', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(267, 16, 1, 2, '2026-08-27', '13:05:55', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(268, 18, 1, 2, '2026-08-27', '13:08:44', NULL, -15.85316950, -70.01451470, NULL, NULL, NULL, 'Puntual'),
(269, 17, 1, 2, '2026-08-27', '14:41:02', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(270, 12, 1, 1, '2026-08-28', '09:12:21', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(271, 14, 1, 2, '2026-08-28', '09:13:11', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(272, 16, 1, 2, '2026-08-28', '13:21:14', NULL, -15.85310354, -70.01403606, NULL, NULL, NULL, 'Puntual'),
(273, 18, 1, 2, '2026-08-28', '13:29:14', NULL, -15.85295810, -70.01406650, NULL, NULL, NULL, 'Puntual'),
(274, 15, 1, 2, '2026-08-28', '13:52:16', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(275, 4, 1, 4, '2026-08-28', '21:07:28', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(276, 4, 1, 4, '2026-08-30', '21:20:47', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(277, 13, 1, 1, '2026-08-31', '08:43:32', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(278, 4, 1, 4, '2026-08-31', '10:36:32', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(279, 14, 1, 2, '2026-08-31', '13:27:02', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(280, 17, 1, 2, '2026-08-31', '13:54:44', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(281, 15, 1, 2, '2026-08-31', '14:28:22', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(282, 16, 1, 2, '2026-08-31', '16:11:50', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(283, 18, 1, 2, '2026-08-31', '16:31:12', NULL, -15.85293734, -70.01411925, NULL, NULL, NULL, 'Puntual'),
(284, 6, 1, 2, '2026-08-31', '20:48:21', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(285, 12, 1, 1, '2026-08-31', '20:48:23', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(286, 13, 1, 1, '2026-09-01', '08:31:50', NULL, -15.85313630, -70.01417220, NULL, NULL, NULL, 'Tardanza'),
(287, 15, 1, 2, '2026-09-01', '12:44:44', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(288, 16, 1, 2, '2026-09-01', '13:26:49', NULL, -15.85321320, -70.01411038, NULL, NULL, NULL, 'Puntual'),
(289, 18, 1, 2, '2026-09-01', '13:27:40', NULL, -15.85293734, -70.01411925, NULL, NULL, NULL, 'Puntual'),
(290, 17, 1, 2, '2026-09-01', '14:04:46', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(291, 14, 1, 2, '2026-09-01', '15:00:50', '15:01:12', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(292, 4, 1, 4, '2026-09-01', '16:10:37', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(293, 17, 1, 2, '2026-09-02', '08:06:03', '08:06:11', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(294, 13, 1, 1, '2026-09-02', '08:07:22', NULL, -15.85306730, -70.01412100, NULL, NULL, NULL, 'Puntual'),
(295, 14, 1, 2, '2026-09-02', '13:03:42', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(296, 16, 1, 2, '2026-09-02', '13:54:33', NULL, -15.85312629, -70.01385182, NULL, NULL, NULL, 'Puntual'),
(297, 15, 1, 2, '2026-09-02', '14:14:51', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(298, 6, 1, 2, '2026-09-02', '14:15:25', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(299, 12, 1, 1, '2026-09-02', '14:15:28', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(300, 18, 1, 2, '2026-09-02', '15:33:05', NULL, -15.85295963, -70.01408110, NULL, NULL, NULL, 'Puntual'),
(301, 4, 1, 4, '2026-09-02', '15:45:35', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(302, 13, 1, 1, '2026-09-03', '08:32:31', NULL, -15.85304660, -70.01411550, NULL, NULL, NULL, 'Puntual'),
(303, 4, 1, 4, '2026-09-03', '08:59:10', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(304, 6, 1, 2, '2026-09-03', '14:22:30', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(305, 12, 1, 1, '2026-09-03', '14:22:35', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(306, 17, 1, 2, '2026-09-03', '14:32:31', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(307, 13, 1, 1, '2026-09-04', '07:17:20', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(308, 17, 1, 2, '2026-09-04', '09:09:41', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(309, 16, 1, 2, '2026-09-04', '13:48:17', NULL, -15.85301584, -70.01413750, NULL, NULL, NULL, 'Puntual'),
(310, 18, 1, 2, '2026-09-04', '14:23:45', NULL, -15.85292750, -70.01418532, NULL, NULL, NULL, 'Tardanza'),
(311, 12, 1, 1, '2026-09-04', '14:26:07', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(312, 4, 1, 4, '2026-09-05', '15:41:11', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(313, 13, 1, 1, '2026-09-07', '07:56:17', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(314, 14, 1, 2, '2026-09-07', '14:03:52', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(315, 16, 1, 2, '2026-09-07', '14:18:53', NULL, -15.85302176, -70.01425157, NULL, NULL, NULL, 'Puntual'),
(316, 18, 1, 2, '2026-09-07', '14:52:24', NULL, -15.85292424, -70.01413727, NULL, NULL, NULL, 'Puntual'),
(317, 4, 1, 4, '2026-09-07', '14:56:12', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(318, 20, 1, 1, '2026-09-07', '15:37:50', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(319, 6, 1, 2, '2026-09-07', '18:12:09', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(320, 12, 1, 1, '2026-09-07', '18:13:13', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(321, 17, 1, 2, '2026-09-07', '18:13:20', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(322, 13, 1, 1, '2026-09-08', '08:50:51', NULL, -15.85298300, -70.01433850, NULL, NULL, NULL, 'Tardanza'),
(323, 20, 1, 1, '2026-09-08', '08:51:17', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(324, 4, 1, 4, '2026-09-08', '09:10:52', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(325, 6, 1, 2, '2026-09-08', '09:26:26', '09:27:08', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(326, 16, 1, 2, '2026-09-08', '13:42:52', NULL, -15.85310650, -70.01425033, NULL, NULL, NULL, 'Puntual'),
(327, 17, 1, 2, '2026-09-08', '14:21:27', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(328, 14, 1, 2, '2026-09-08', '15:15:02', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(329, 13, 1, 1, '2026-09-09', '08:13:59', NULL, -15.85313190, -70.01417410, NULL, NULL, NULL, 'Puntual'),
(330, 20, 1, 1, '2026-09-09', '08:17:36', '13:48:21', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(331, 16, 1, 2, '2026-09-09', '14:40:12', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(332, 18, 1, 2, '2026-09-09', '14:43:55', NULL, -15.85297816, -70.01432887, NULL, NULL, NULL, 'Puntual'),
(333, 4, 1, 4, '2026-09-09', '15:53:35', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(334, 6, 1, 2, '2026-09-09', '15:54:20', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(335, 17, 1, 2, '2026-09-09', '15:54:30', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(336, 20, 1, 1, '2026-09-10', '08:05:40', '13:25:08', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(337, 13, 1, 1, '2026-09-10', '08:19:03', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(338, 4, 1, 4, '2026-09-10', '10:44:21', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(339, 17, 1, 2, '2026-09-10', '13:58:43', '13:58:45', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(340, 12, 1, 1, '2026-09-10', '15:26:40', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(341, 20, 1, 1, '2026-09-11', '08:16:47', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(342, 14, 1, 2, '2026-09-11', '09:09:41', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(343, 16, 1, 2, '2026-09-11', '15:49:05', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(344, 4, 1, 4, '2026-09-11', '19:32:16', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(345, 12, 1, 1, '2026-09-11', '19:32:39', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(346, 20, 1, 1, '2026-09-12', '07:18:16', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(347, 14, 1, 2, '2026-09-12', '21:59:55', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(348, 16, 1, 2, '2026-09-13', '12:22:37', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(349, 17, 1, 2, '2026-09-13', '15:42:13', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(350, 1, 1, 4, '2026-09-13', '22:36:48', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(351, 20, 1, 1, '2026-09-14', '08:21:01', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(352, 13, 1, 1, '2026-09-14', '13:04:08', '13:04:16', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(353, 16, 1, 2, '2026-09-14', '14:51:54', '14:52:12', NULL, NULL, -15.85312819, -70.01415658, NULL, 'Tardanza'),
(354, 18, 1, 2, '2026-09-14', '15:12:20', '15:13:11', NULL, NULL, -15.85297053, -70.01433790, NULL, 'Tardanza'),
(355, 4, 1, 4, '2026-09-14', '15:55:22', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(356, 2, 1, 4, '2026-09-14', '17:27:46', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(357, 17, 1, 2, '2026-09-14', '18:49:42', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(358, 13, 1, 1, '2026-09-15', '08:13:44', '08:14:17', NULL, NULL, -15.85289460, -70.01418300, NULL, 'Puntual'),
(359, 20, 1, 1, '2026-09-15', '08:24:13', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(360, 4, 1, 4, '2026-09-15', '09:17:18', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(361, 17, 1, 2, '2026-09-15', '14:02:49', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(362, 14, 1, 2, '2026-09-15', '15:24:06', '15:24:18', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(363, 16, 1, 2, '2026-09-15', '15:56:44', '15:56:57', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(364, 20, 1, 1, '2026-09-16', '10:04:19', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(365, 12, 1, 1, '2026-09-16', '12:50:51', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(366, 18, 1, 2, '2026-09-16', '14:36:55', '14:37:11', NULL, NULL, -15.85298643, -70.01432610, NULL, 'Tardanza'),
(367, 16, 1, 2, '2026-09-16', '14:50:48', '14:50:58', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(368, 14, 1, 2, '2026-09-16', '16:59:42', '16:59:50', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(369, 4, 1, 4, '2026-09-16', '17:22:32', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(370, 6, 1, 2, '2026-09-16', '17:31:34', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(371, 4, 1, 4, '2026-09-17', '09:46:42', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(372, 13, 1, 1, '2026-09-17', '10:24:25', '10:24:32', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(373, 20, 1, 1, '2026-09-17', '22:06:58', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(374, 14, 1, 2, '2026-09-18', '08:28:51', '08:29:05', NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(375, 16, 1, 2, '2026-09-18', '14:00:18', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(376, 4, 1, 4, '2026-09-18', '16:28:58', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(377, 16, 1, 2, '2026-09-20', '17:54:25', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(378, 13, 1, 1, '2026-09-20', '20:09:58', '20:10:07', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(379, 13, 1, 1, '2026-09-21', '13:07:29', '13:07:34', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(380, 13, 1, 1, '2026-09-22', '09:03:21', '09:03:27', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(381, 16, 1, 2, '2026-09-22', '16:03:55', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(382, 14, 1, 2, '2026-09-22', '18:12:34', '18:13:00', NULL, NULL, -15.85308970, -70.01416310, NULL, 'Tardanza'),
(383, 16, 1, 2, '2026-09-23', '12:18:31', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(384, 13, 1, 1, '2026-09-23', '13:11:59', '13:12:04', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(385, 14, 1, 2, '2026-09-23', '17:20:44', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(386, 13, 1, 1, '2026-09-24', '08:48:15', '08:48:22', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(387, 18, 1, 2, '2026-09-25', '17:09:34', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(388, 20, 1, 1, '2026-09-25', '19:11:40', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(389, 16, 1, 2, '2026-09-25', '21:31:40', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(390, 13, 1, 1, '2026-09-26', '14:40:11', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(391, 16, 1, 2, '2026-09-27', '23:04:21', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(392, 13, 1, 1, '2026-09-28', '10:59:21', '10:59:56', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(393, 18, 1, 2, '2026-09-28', '16:29:26', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(394, 4, 1, 4, '2026-09-28', '17:55:50', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(395, 14, 1, 2, '2026-09-28', '17:57:28', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(396, 16, 1, 2, '2026-09-28', '20:33:41', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(397, 13, 1, 1, '2026-09-29', '09:58:03', '10:00:12', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(398, 4, 1, 4, '2026-09-29', '10:15:51', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(399, 14, 1, 2, '2026-09-29', '16:33:25', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(400, 16, 1, 2, '2026-09-29', '19:41:25', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(401, 13, 1, 1, '2026-09-30', '08:42:51', '08:42:56', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(402, 4, 1, 4, '2026-09-30', '17:54:51', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(403, 13, 1, 1, '2026-10-01', '08:30:54', '08:30:59', NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(404, 16, 1, 2, '2026-10-01', '10:21:20', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(405, 4, 1, 4, '2026-10-01', '11:57:59', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(406, 4, 1, 4, '2026-10-02', '10:49:55', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(407, 18, 1, 2, '2026-10-02', '13:41:29', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual'),
(408, 16, 1, 2, '2026-10-02', '22:35:35', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(409, 16, 1, 2, '2026-10-03', '20:41:07', NULL, NULL, NULL, NULL, NULL, NULL, 'Tardanza'),
(410, 4, 1, 4, '2026-10-03', '20:43:07', NULL, NULL, NULL, NULL, NULL, NULL, 'Puntual');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cargos`
--

CREATE TABLE `cargos` (
  `id_cargo` int(11) NOT NULL,
  `nombre_cargo` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `descripcion_cargo` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cargos`
--

INSERT INTO `cargos` (`id_cargo`, `nombre_cargo`, `descripcion_cargo`) VALUES
(1, 'Asistente de Gerencia', 'Apoyo directo a la Gerencia General en gestión de agenda y coordinación institucional.'),
(2, 'Secretaria', 'Gestión documentaria, atención telefónica y recepción de la oficina central.'),
(3, 'Asesor Legal', 'Consultoría en contratos, normativa vigente y cumplimiento legal de la empresa.'),
(4, 'Líder de Personal', 'Gestión de planillas, control de asistencia y bienestar del trabajador.'),
(5, 'Soporte Técnico IA', 'Especialista en mantenimiento de sistemas inteligentes y optimización de procesos mediante tecnología.'),
(6, 'Desarrollo Web', 'Encargado del mantenimiento y actualización de las plataformas y ecosistema digital de la empresa.'),
(7, 'Administración de Servidores', 'Gestión de infraestructura en la nube, seguridad de datos y disponibilidad del sistema.'),
(8, 'Contador', 'Gestión de estados financieros, declaraciones de impuestos y auditoría interna.'),
(9, 'Tesorería', 'Control de flujo de caja, pagos a proveedores y gestión de cobranzas.'),
(10, 'Logística', 'Gestión de compras, control de inventarios de materiales y suministros para obra.'),
(11, 'Ingeniero', 'Profesional responsable del diseño estructural, supervisión técnica y validación de informes de obra.'),
(12, 'Arquitecto', 'Especialista en diseño espacial, acabados y planificación urbana en los proyectos.'),
(13, 'Técnico', 'Personal especializado en labores operativas técnicas de campo o gabinete.'),
(14, 'Maestro', 'Responsable de la dirección de cuadrillas de trabajadores en el frente de obra.'),
(15, 'Obrero', 'Personal de mano de obra para la ejecución de partidas de construcción.'),
(16, 'Mesa de Partes', 'Centro de recepción y registro de documentos, trámites hacia las áreas responsables de la empresa.'),
(17, 'Gerente', 'Responsable de supervisar operaciones, coordinar equipos y asegurar el cumplimiento de objetivos estratégicos de la organización.'),
(18, 'Líder de Sistemas y Desarrollo', 'Responsable de liderar el área de sistemas y desarrollo, garantizando la disponibilidad de la infraestructura tecnológica y la creación de soluciones de software alineadas a los objetivos de la empresa.'),
(19, 'Diseñadora de Contenido Digital', 'Encargada de diseñar y desarrollar contenido visual para redes sociales y medios digitales, contribuyendo a la comunicación, promoción y fortalecimiento de la imagen institucional.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `informes`
--

CREATE TABLE `informes` (
  `id_informe` int(11) NOT NULL,
  `id_asistencia` int(11) DEFAULT NULL,
  `id_usuario` int(11) NOT NULL,
  `tipo_informe` enum('Diario','Semanal','Mensual') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Diario',
  `id_proyecto` int(11) NOT NULL,
  `fecha_informe` date NOT NULL,
  `titulo_informe` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `estado_informe` enum('Borrador','Enviado','Aprobado','Observado','En Correccion') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Borrador',
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `informes`
--

INSERT INTO `informes` (`id_informe`, `id_asistencia`, `id_usuario`, `tipo_informe`, `id_proyecto`, `fecha_informe`, `titulo_informe`, `estado_informe`, `fecha_creacion`) VALUES
(1, 1, 1, 'Diario', 1, '2026-04-17', NULL, 'Borrador', '2026-04-18 00:25:12'),
(2, 2, 8, 'Diario', 1, '2026-04-20', '', 'Enviado', '2026-04-20 13:30:46'),
(3, 3, 7, 'Diario', 1, '2026-04-20', NULL, 'Borrador', '2026-04-20 17:03:43'),
(4, 4, 5, 'Diario', 1, '2026-04-20', '', 'Enviado', '2026-04-20 19:28:41'),
(5, 5, 4, 'Diario', 1, '2026-04-20', '', 'Borrador', '2026-04-20 19:42:13'),
(6, 6, 10, 'Diario', 1, '2026-04-20', NULL, 'Borrador', '2026-04-20 19:56:40'),
(7, 12, 1, 'Diario', 1, '2026-04-20', NULL, 'Borrador', '2026-04-20 23:00:15'),
(8, 13, 8, 'Diario', 1, '2026-04-21', '', 'Enviado', '2026-04-21 13:01:38'),
(9, 14, 7, 'Diario', 1, '2026-04-21', '', 'Enviado', '2026-04-21 13:07:20'),
(10, 15, 4, 'Diario', 1, '2026-04-21', '', 'Borrador', '2026-04-21 19:09:54'),
(11, 16, 5, 'Diario', 1, '2026-04-21', '', 'Enviado', '2026-04-21 20:44:56'),
(12, 17, 6, 'Diario', 1, '2026-04-21', '', 'Enviado', '2026-04-21 21:54:27'),
(13, 22, 4, 'Diario', 1, '2026-04-22', '', 'Borrador', '2026-04-22 05:08:27'),
(14, 23, 1, 'Diario', 1, '2026-04-22', NULL, 'Borrador', '2026-04-22 05:20:27'),
(15, 24, 8, 'Diario', 1, '2026-04-22', '', 'Enviado', '2026-04-22 13:01:30'),
(16, 25, 7, 'Diario', 1, '2026-04-22', '', 'Enviado', '2026-04-22 13:14:36'),
(17, 26, 10, 'Diario', 1, '2026-04-22', NULL, 'Borrador', '2026-04-22 19:20:06'),
(18, 27, 3, 'Diario', 1, '2026-04-22', NULL, 'Borrador', '2026-04-22 19:33:14'),
(19, 28, 6, 'Diario', 1, '2026-04-22', '', 'Enviado', '2026-04-22 22:26:39'),
(20, 29, 5, 'Diario', 1, '2026-04-22', '', 'Enviado', '2026-04-22 22:27:24'),
(21, 30, 7, 'Diario', 1, '2026-04-23', '', 'Enviado', '2026-04-23 13:12:55'),
(22, 31, 5, 'Diario', 1, '2026-04-23', '', 'Enviado', '2026-04-23 20:08:45'),
(23, 32, 6, 'Diario', 1, '2026-04-23', '', 'Enviado', '2026-04-23 22:31:29'),
(24, 33, 3, 'Diario', 1, '2026-04-23', NULL, 'Borrador', '2026-04-24 00:48:54'),
(25, 34, 4, 'Diario', 1, '2026-04-23', '', 'Borrador', '2026-04-24 01:47:18'),
(26, NULL, 4, 'Semanal', 1, '2026-04-26', 'Informe Semanal', 'Borrador', '2026-04-24 02:07:54'),
(27, 38, 8, 'Diario', 1, '2026-04-24', '', 'Enviado', '2026-04-24 13:05:41'),
(28, 39, 7, 'Diario', 1, '2026-04-24', '', 'Enviado', '2026-04-24 13:19:29'),
(29, 40, 9, 'Diario', 1, '2026-04-24', 'organizacion de recibos y boletas de la empresa ', 'Enviado', '2026-04-24 16:13:46'),
(30, 41, 5, 'Diario', 1, '2026-04-24', '', 'Enviado', '2026-04-24 19:22:10'),
(31, NULL, 5, 'Semanal', 1, '2026-04-26', 'AVANCE SEMANAL DEL MANUAL DE MARCA', 'Enviado', '2026-04-24 22:14:49'),
(32, 42, 8, 'Diario', 1, '2026-04-27', '', 'Enviado', '2026-04-27 13:06:45'),
(33, 43, 7, 'Diario', 1, '2026-04-27', '', 'Enviado', '2026-04-27 13:21:27'),
(34, 44, 9, 'Diario', 1, '2026-04-27', '', 'Enviado', '2026-04-27 16:34:19'),
(35, 45, 4, 'Diario', 1, '2026-04-27', '', 'Borrador', '2026-04-27 18:15:44'),
(36, 46, 3, 'Diario', 1, '2026-04-27', NULL, 'Borrador', '2026-04-27 19:10:42'),
(37, 47, 5, 'Diario', 1, '2026-04-27', '', 'Enviado', '2026-04-27 21:02:57'),
(38, 48, 6, 'Diario', 1, '2026-04-27', '', 'Enviado', '2026-04-27 22:46:33'),
(39, 49, 8, 'Diario', 1, '2026-04-28', '', 'Enviado', '2026-04-28 13:03:05'),
(40, 50, 7, 'Diario', 1, '2026-04-28', '', 'Enviado', '2026-04-28 13:11:06'),
(41, 51, 9, 'Diario', 1, '2026-04-28', '', 'Enviado', '2026-04-28 16:14:59'),
(42, 52, 4, 'Diario', 1, '2026-04-28', '', 'Borrador', '2026-04-28 20:47:32'),
(43, 53, 5, 'Diario', 1, '2026-04-28', '', 'Enviado', '2026-04-28 22:42:47'),
(44, 54, 8, 'Diario', 1, '2026-04-29', '', 'Enviado', '2026-04-29 12:58:07'),
(45, 55, 7, 'Diario', 1, '2026-04-29', '', 'Enviado', '2026-04-29 16:11:39'),
(46, 56, 9, 'Diario', 1, '2026-04-29', '', 'Enviado', '2026-04-29 16:44:01'),
(47, 57, 4, 'Diario', 1, '2026-04-29', '', 'Borrador', '2026-04-29 22:06:54'),
(48, 62, 8, 'Diario', 1, '2026-04-30', '', 'Borrador', '2026-04-30 13:03:03'),
(49, 63, 7, 'Diario', 1, '2026-04-30', NULL, 'Borrador', '2026-04-30 14:29:40'),
(50, 64, 4, 'Diario', 1, '2026-04-30', '', 'Borrador', '2026-05-01 20:46:20'),
(51, 64, 4, 'Diario', 1, '2026-05-01', '', 'Borrador', '2026-05-01 20:48:55'),
(52, NULL, 4, 'Semanal', 1, '2026-05-03', 'Informe Semanal - Renovación de pagina web', 'Borrador', '2026-05-01 20:54:54'),
(53, 65, 7, 'Diario', 1, '2026-05-04', '', 'Enviado', '2026-05-04 13:32:35'),
(54, 66, 9, 'Diario', 1, '2026-05-04', '', 'Borrador', '2026-05-04 15:11:41'),
(55, 35, 9, 'Diario', 1, '2026-04-23', NULL, 'Borrador', '2026-05-04 15:20:11'),
(56, 67, 8, 'Diario', 1, '2026-05-04', '', 'Enviado', '2026-05-04 16:32:54'),
(57, 68, 4, 'Diario', 1, '2026-05-04', '', 'Borrador', '2026-05-04 19:50:30'),
(58, 69, 5, 'Diario', 1, '2026-05-04', '', 'Enviado', '2026-05-04 21:50:48'),
(59, 58, 5, 'Diario', 1, '2026-04-29', NULL, 'Borrador', '2026-05-04 21:51:22'),
(60, NULL, 5, 'Semanal', 1, '2026-05-03', 'Informe Semanal', 'Borrador', '2026-05-04 21:54:12'),
(61, 70, 3, 'Diario', 1, '2026-05-04', '', 'Borrador', '2026-05-04 22:00:49'),
(62, 71, 10, 'Diario', 1, '2026-05-04', '', 'Borrador', '2026-05-04 22:02:45'),
(63, 72, 8, 'Diario', 1, '2026-05-05', '', 'Enviado', '2026-05-05 13:08:35'),
(64, 73, 7, 'Diario', 1, '2026-05-05', '', 'Enviado', '2026-05-05 13:14:57'),
(65, NULL, 9, 'Semanal', 1, '2026-05-03', 'Informe Semanal', 'En Correccion', '2026-05-04 21:54:12'),
(66, NULL, 8, 'Semanal', 1, '2026-05-03', 'Informe Semanal', 'En Correccion', '2026-05-04 21:54:12'),
(67, NULL, 8, 'Semanal', 1, '2026-04-26', 'Informe Semanal', 'Enviado', '2026-05-05 15:03:40'),
(68, 36, 8, 'Diario', 1, '2026-04-30', NULL, 'Borrador', '2026-05-05 15:04:08'),
(69, NULL, 9, 'Semanal', 1, '2026-04-26', 'Informe Semanal', 'Enviado', '2026-05-05 15:10:07'),
(70, 36, 9, 'Diario', 1, '2026-04-30', '', 'Borrador', '2026-05-05 15:04:08'),
(71, 74, 9, 'Diario', 1, '2026-05-05', '', 'Enviado', '2026-05-05 15:50:46'),
(72, 75, 3, 'Diario', 1, '2026-05-05', '', 'Borrador', '2026-05-05 19:05:32'),
(73, 76, 5, 'Diario', 1, '2026-05-05', '', 'Enviado', '2026-05-05 21:21:13'),
(74, 77, 4, 'Diario', 1, '2026-05-05', '', 'Borrador', '2026-05-05 22:14:43'),
(75, 78, 10, 'Diario', 1, '2026-05-05', '', 'Borrador', '2026-05-05 22:16:00'),
(76, 79, 8, 'Diario', 1, '2026-05-06', '', 'Enviado', '2026-05-06 13:07:16'),
(77, 80, 7, 'Diario', 1, '2026-05-06', '', 'Enviado', '2026-05-06 13:09:08'),
(78, 81, 9, 'Diario', 1, '2026-05-06', '', 'Enviado', '2026-05-06 15:23:44'),
(79, 82, 3, 'Diario', 1, '2026-05-06', '', 'Borrador', '2026-05-06 21:47:59'),
(80, 83, 5, 'Diario', 1, '2026-05-06', '', 'Enviado', '2026-05-06 23:50:59'),
(81, 84, 4, 'Diario', 1, '2026-05-06', '', 'Borrador', '2026-05-07 02:02:13'),
(82, 85, 8, 'Diario', 1, '2026-05-07', '', 'Enviado', '2026-05-07 13:03:43'),
(83, 86, 7, 'Diario', 1, '2026-05-07', NULL, 'Borrador', '2026-05-07 13:16:16'),
(84, 87, 9, 'Diario', 1, '2026-05-07', '', 'Enviado', '2026-05-07 16:48:04'),
(85, 88, 3, 'Diario', 1, '2026-05-07', '', 'Borrador', '2026-05-07 20:11:38'),
(86, 89, 4, 'Diario', 1, '2026-05-07', '', 'Borrador', '2026-05-07 20:30:15'),
(87, 90, 5, 'Diario', 1, '2026-05-07', '', 'Enviado', '2026-05-08 00:33:20'),
(88, 91, 7, 'Diario', 1, '2026-05-08', NULL, 'Borrador', '2026-05-08 13:17:33'),
(89, 92, 9, 'Diario', 1, '2026-05-08', '', 'Enviado', '2026-05-08 15:06:58'),
(90, NULL, 9, 'Semanal', 1, '2026-05-10', 'Informe Semanal', 'Enviado', '2026-05-08 15:24:12'),
(91, 93, 3, 'Diario', 1, '2026-05-08', NULL, 'Borrador', '2026-05-08 19:17:24'),
(92, 94, 5, 'Diario', 1, '2026-05-08', '', 'Enviado', '2026-05-08 20:14:24'),
(93, NULL, 5, 'Semanal', 1, '2026-05-10', 'Informe Semanal', 'Enviado', '2026-05-08 22:55:29'),
(94, 95, 6, 'Diario', 1, '2026-05-08', '', 'Enviado', '2026-05-08 22:56:54'),
(95, 96, 4, 'Diario', 1, '2026-05-09', NULL, 'Borrador', '2026-05-09 05:05:33'),
(96, NULL, 4, 'Semanal', 1, '2026-05-10', 'Informe Semanal - Renovación de pagina web', 'Enviado', '2026-05-09 05:19:04'),
(97, 97, 8, 'Diario', 1, '2026-05-11', '', 'Enviado', '2026-05-11 13:24:19'),
(98, 98, 7, 'Diario', 1, '2026-05-11', '', 'Enviado', '2026-05-11 13:37:04'),
(99, 99, 9, 'Diario', 1, '2026-05-11', '', 'Enviado', '2026-05-11 16:07:30'),
(100, 100, 10, 'Diario', 1, '2026-05-11', '', 'Borrador', '2026-05-11 19:33:07'),
(101, 101, 4, 'Diario', 1, '2026-05-11', '', 'Borrador', '2026-05-11 19:33:54'),
(102, 102, 3, 'Diario', 1, '2026-05-11', '', 'Borrador', '2026-05-11 19:43:39'),
(103, 103, 5, 'Diario', 1, '2026-05-11', '', 'Enviado', '2026-05-11 19:46:05'),
(104, 59, 3, 'Diario', 1, '2026-04-29', NULL, 'Borrador', '2026-05-11 19:47:00'),
(105, NULL, 3, 'Semanal', 1, '2026-05-10', 'INFORME SEMANAL ', 'Enviado', '2026-05-11 19:59:49'),
(106, 104, 8, 'Diario', 1, '2026-05-12', '', 'Enviado', '2026-05-12 13:09:33'),
(107, 105, 7, 'Diario', 1, '2026-05-12', '', 'Enviado', '2026-05-12 13:16:51'),
(108, 106, 9, 'Diario', 1, '2026-05-12', '', 'Enviado', '2026-05-12 15:27:57'),
(109, 107, 3, 'Diario', 1, '2026-05-12', '', 'Borrador', '2026-05-12 18:27:42'),
(110, NULL, 3, 'Semanal', 1, '2026-05-03', 'INFORME SEMANAL ', 'Enviado', '2026-05-12 19:06:14'),
(111, NULL, 3, 'Semanal', 1, '2026-05-17', 'Informe Semanal', 'Enviado', '2026-05-12 19:07:16'),
(112, 108, 10, 'Diario', 1, '2026-05-12', '', 'Borrador', '2026-05-12 19:45:32'),
(113, 109, 4, 'Diario', 1, '2026-05-12', '', 'Borrador', '2026-05-12 19:46:59'),
(114, 110, 5, 'Diario', 1, '2026-05-12', '', 'Enviado', '2026-05-12 20:31:15'),
(115, NULL, 4, 'Semanal', 1, '2026-05-17', 'Informe Semanal - Desarrollo final de pagina web', 'Borrador', '2026-05-12 22:24:20'),
(116, 111, 8, 'Diario', 1, '2026-05-13', '', 'Enviado', '2026-05-13 13:01:47'),
(117, 112, 7, 'Diario', 1, '2026-05-13', '', 'Enviado', '2026-05-13 13:38:10'),
(118, 113, 9, 'Diario', 1, '2026-05-13', '', 'Enviado', '2026-05-13 16:23:26'),
(119, 114, 3, 'Diario', 1, '2026-05-13', '', 'Borrador', '2026-05-13 18:45:56'),
(120, 115, 10, 'Diario', 1, '2026-05-13', '', 'Borrador', '2026-05-13 20:20:55'),
(121, 19, 10, 'Diario', 1, '2026-04-21', NULL, 'Borrador', '2026-05-13 20:26:52'),
(122, 116, 4, 'Diario', 1, '2026-05-13', '', 'Borrador', '2026-05-13 22:06:16'),
(123, 117, 8, 'Diario', 1, '2026-05-14', '', 'Enviado', '2026-05-14 13:08:26'),
(124, 118, 7, 'Diario', 1, '2026-05-14', '', 'Enviado', '2026-05-14 13:46:54'),
(125, 119, 10, 'Diario', 1, '2026-05-14', '', 'Borrador', '2026-05-14 13:51:13'),
(126, 120, 4, 'Diario', 1, '2026-05-14', '', 'Borrador', '2026-05-14 14:46:02'),
(127, 121, 9, 'Diario', 1, '2026-05-14', '', 'Enviado', '2026-05-14 16:28:34'),
(128, 122, 3, 'Diario', 1, '2026-05-14', '', 'Borrador', '2026-05-14 20:43:36'),
(129, 123, 8, 'Diario', 1, '2026-05-15', '', 'Enviado', '2026-05-15 13:04:06'),
(130, 124, 7, 'Diario', 1, '2026-05-15', '', 'Enviado', '2026-05-15 13:32:03'),
(131, 125, 9, 'Diario', 1, '2026-05-15', '', 'Enviado', '2026-05-15 15:07:59'),
(132, NULL, 9, 'Semanal', 1, '2026-05-17', 'INFORME SEMANAL 13', 'Enviado', '2026-05-15 15:18:49'),
(133, NULL, 8, 'Semanal', 1, '2026-05-17', 'INFORME SEMANAL', 'Enviado', '2026-05-15 15:56:39'),
(134, NULL, 8, 'Semanal', 1, '2026-05-10', 'Informe Semanal', 'Enviado', '2026-05-15 16:16:47'),
(135, NULL, 7, 'Semanal', 1, '2026-05-17', 'Registro semanal de Trabajos efectuados-Semana 14', 'Enviado', '2026-05-15 16:43:35'),
(136, 126, 3, 'Diario', 1, '2026-05-15', '', 'Borrador', '2026-05-15 19:10:16'),
(137, 127, 5, 'Diario', 1, '2026-05-15', '', 'Enviado', '2026-05-15 19:40:18'),
(138, NULL, 5, 'Semanal', 1, '2026-05-17', 'Informe Semanal', 'Enviado', '2026-05-15 20:28:45'),
(139, 128, 10, 'Diario', 1, '2026-05-17', NULL, 'Borrador', '2026-05-18 01:51:12'),
(140, 129, 7, 'Diario', 1, '2026-05-18', '', 'Enviado', '2026-05-18 13:36:48'),
(141, 130, 9, 'Diario', 1, '2026-05-18', '', 'Enviado', '2026-05-18 15:10:22'),
(142, 131, 8, 'Diario', 1, '2026-05-18', '', 'Enviado', '2026-05-18 16:28:45'),
(143, 132, 10, 'Diario', 1, '2026-05-18', '', 'Borrador', '2026-05-18 19:12:05'),
(144, 37, 10, 'Diario', 1, '2026-04-23', NULL, 'Borrador', '2026-05-18 19:13:29'),
(145, 61, 10, 'Diario', 1, '2026-04-29', NULL, 'Borrador', '2026-05-18 19:13:35'),
(146, 133, 4, 'Diario', 1, '2026-05-18', '', 'Borrador', '2026-05-18 19:30:43'),
(147, 134, 3, 'Diario', 1, '2026-05-18', '', 'Borrador', '2026-05-18 19:36:03'),
(148, NULL, 10, 'Semanal', 1, '2026-05-17', 'Informe Semanal', 'Enviado', '2026-05-18 19:38:55'),
(149, 135, 5, 'Diario', 1, '2026-05-18', '', 'Enviado', '2026-05-18 20:44:44'),
(150, 136, 6, 'Diario', 1, '2026-05-18', '', 'Enviado', '2026-05-18 20:57:25'),
(151, NULL, 3, 'Semanal', 1, '2026-05-24', 'Informe Semanal', 'Enviado', '2026-05-18 22:01:38'),
(152, 137, 8, 'Diario', 1, '2026-05-19', NULL, 'Borrador', '2026-05-19 13:04:09'),
(153, 138, 7, 'Diario', 1, '2026-05-19', '', 'Enviado', '2026-05-19 13:35:01'),
(154, 139, 3, 'Diario', 1, '2026-05-19', '', 'Borrador', '2026-05-19 19:32:13'),
(155, 140, 4, 'Diario', 1, '2026-05-19', '', 'Borrador', '2026-05-19 22:15:27'),
(156, 141, 10, 'Diario', 1, '2026-05-19', '', 'Borrador', '2026-05-19 22:15:50'),
(157, 142, 6, 'Diario', 1, '2026-05-19', '', 'Enviado', '2026-05-19 22:22:45'),
(158, 143, 5, 'Diario', 1, '2026-05-19', '', 'Enviado', '2026-05-19 22:22:55'),
(159, NULL, 4, 'Semanal', 1, '2026-05-24', 'Informe Semanal - Desarrollo Gestión Web', 'Borrador', '2026-05-20 04:58:05'),
(160, 144, 7, 'Diario', 1, '2026-05-20', NULL, 'Borrador', '2026-05-20 13:30:50'),
(161, 145, 9, 'Diario', 1, '2026-05-20', '', 'Enviado', '2026-05-20 16:17:50'),
(162, 146, 8, 'Diario', 1, '2026-05-20', '', 'Enviado', '2026-05-20 16:26:58'),
(163, NULL, 8, 'Semanal', 1, '2026-05-24', 'INFORME SEMANAL', 'Enviado', '2026-05-20 16:36:23'),
(164, 147, 10, 'Diario', 1, '2026-05-20', '', 'Borrador', '2026-05-20 19:29:05'),
(165, 148, 4, 'Diario', 1, '2026-05-20', '', 'Borrador', '2026-05-20 22:43:12'),
(166, 149, 7, 'Diario', 1, '2026-05-21', NULL, 'Borrador', '2026-05-21 13:28:03'),
(167, 150, 10, 'Diario', 1, '2026-05-21', '', 'Borrador', '2026-05-21 14:30:28'),
(168, 151, 4, 'Diario', 1, '2026-05-21', '', 'Borrador', '2026-05-21 14:33:49'),
(169, 152, 9, 'Diario', 1, '2026-05-21', '', 'Enviado', '2026-05-21 16:10:52'),
(170, 153, 8, 'Diario', 1, '2026-05-21', '', 'Enviado', '2026-05-21 16:42:12'),
(171, 154, 3, 'Diario', 1, '2026-05-21', '', 'Borrador', '2026-05-21 19:11:24'),
(172, 155, 3, 'Diario', 1, '2026-04-20', '', 'Borrador', '2026-05-21 21:46:10'),
(173, 18, 3, 'Diario', 1, '2026-04-21', NULL, 'Borrador', '2026-05-21 21:58:44'),
(174, 155, 3, 'Diario', 1, '2026-05-20', '', 'Borrador', '2026-05-21 22:06:32'),
(175, 156, 7, 'Diario', 1, '2026-05-22', '', 'Enviado', '2026-05-22 13:49:01'),
(176, 157, 9, 'Diario', 1, '2026-05-22', '', 'Enviado', '2026-05-22 15:45:49'),
(177, 158, 8, 'Diario', 1, '2026-05-22', '', 'Enviado', '2026-05-22 16:00:53'),
(178, NULL, 9, 'Semanal', 1, '2026-05-24', 'Informe Semanal ', 'Enviado', '2026-05-22 16:09:06'),
(179, NULL, 7, 'Semanal', 1, '2026-05-24', 'Informe Semanal', 'Enviado', '2026-05-22 16:27:44'),
(180, 159, 3, 'Diario', 1, '2026-05-22', '', 'Borrador', '2026-05-22 19:19:01'),
(181, 160, 5, 'Diario', 1, '2026-05-22', '', 'Enviado', '2026-05-22 23:32:21'),
(182, 161, 6, 'Diario', 1, '2026-05-22', '', 'Enviado', '2026-05-22 23:34:18'),
(183, NULL, 5, 'Semanal', 1, '2026-05-24', 'Informe Semanal', 'Enviado', '2026-05-22 23:44:01'),
(184, 162, 7, 'Diario', 1, '2026-05-25', '', 'Enviado', '2026-05-25 13:15:29'),
(185, 163, 9, 'Diario', 1, '2026-05-25', '', 'Enviado', '2026-05-25 15:34:26'),
(186, 164, 8, 'Diario', 1, '2026-05-25', '', 'Enviado', '2026-05-25 16:39:22'),
(187, 165, 10, 'Diario', 1, '2026-05-25', '', 'Borrador', '2026-05-25 18:40:38'),
(188, 166, 3, 'Diario', 1, '2026-05-25', '', 'Borrador', '2026-05-25 18:47:02'),
(189, NULL, 10, 'Semanal', 1, '2026-05-24', 'INFORME SEMANAL AIA', 'Borrador', '2026-05-25 19:05:35'),
(190, 21, 1, 'Diario', 1, '2026-04-21', NULL, 'Borrador', '2026-05-25 19:11:52'),
(191, 167, 5, 'Diario', 1, '2026-05-25', '', 'Enviado', '2026-05-25 20:32:01'),
(192, NULL, 3, 'Semanal', 1, '2026-05-31', 'Informe Semanal', 'Enviado', '2026-05-25 22:28:06'),
(193, 168, 4, 'Diario', 1, '2026-05-25', '', 'Borrador', '2026-05-26 05:20:39'),
(194, 169, 4, 'Diario', 1, '2026-05-26', '', 'Borrador', '2026-05-26 05:22:01'),
(195, 170, 7, 'Diario', 1, '2026-05-26', '', 'Enviado', '2026-05-26 13:13:29'),
(196, 171, 9, 'Diario', 1, '2026-05-26', '', 'Enviado', '2026-05-26 16:04:40'),
(197, 172, 8, 'Diario', 1, '2026-05-26', '', 'Enviado', '2026-05-26 16:42:26'),
(198, 173, 10, 'Diario', 1, '2026-05-26', '', 'Borrador', '2026-05-26 19:02:21'),
(199, 174, 5, 'Diario', 1, '2026-05-26', '', 'Enviado', '2026-05-26 19:40:29'),
(200, 175, 3, 'Diario', 1, '2026-05-26', '', 'Borrador', '2026-05-26 19:50:51'),
(201, 176, 7, 'Diario', 1, '2026-05-27', '', 'Enviado', '2026-05-27 13:28:14'),
(202, 177, 9, 'Diario', 1, '2026-05-27', '', 'Enviado', '2026-05-27 14:42:36'),
(203, 178, 8, 'Diario', 1, '2026-05-27', '', 'Enviado', '2026-05-27 16:17:40'),
(204, 179, 3, 'Diario', 1, '2026-05-27', '', 'Borrador', '2026-05-27 20:05:13'),
(205, 180, 10, 'Diario', 1, '2026-05-27', '', 'Borrador', '2026-05-27 20:36:28'),
(206, 181, 5, 'Diario', 1, '2026-05-27', '', 'Enviado', '2026-05-27 22:11:00'),
(207, 182, 4, 'Diario', 1, '2026-05-27', '', 'Borrador', '2026-05-27 22:17:11'),
(208, 183, 7, 'Diario', 1, '2026-05-28', '', 'Enviado', '2026-05-28 13:36:49'),
(209, 184, 10, 'Diario', 1, '2026-05-28', '', 'Enviado', '2026-05-28 14:40:32'),
(210, 185, 9, 'Diario', 1, '2026-05-28', '', 'Enviado', '2026-05-28 15:39:17'),
(211, NULL, 10, 'Semanal', 1, '2026-05-31', 'INFORME SEMANAL AIA', 'Borrador', '2026-05-28 16:22:17'),
(212, 186, 8, 'Diario', 1, '2026-05-28', '', 'Enviado', '2026-05-28 16:31:39'),
(213, 187, 3, 'Diario', 1, '2026-05-28', '', 'Borrador', '2026-05-28 18:43:00'),
(214, 188, 4, 'Diario', 1, '2026-05-28', '', 'Borrador', '2026-05-28 19:29:27'),
(215, NULL, 4, 'Semanal', 1, '2026-05-31', 'INFORME SEMANAL - GESTION WEB', 'Borrador', '2026-05-28 19:50:16'),
(216, 189, 7, 'Diario', 1, '2026-05-29', NULL, 'Borrador', '2026-05-29 13:31:05'),
(217, 190, 9, 'Diario', 1, '2026-05-29', '', 'Enviado', '2026-05-29 16:14:53'),
(218, 191, 8, 'Diario', 1, '2026-05-29', '', 'Enviado', '2026-05-29 16:16:38'),
(219, NULL, 9, 'Semanal', 1, '2026-05-31', 'INFORME 15', 'Enviado', '2026-05-29 16:19:31'),
(220, NULL, 8, 'Semanal', 1, '2026-05-31', 'INFORME SEMANAL', 'Enviado', '2026-05-29 16:25:32'),
(221, 192, 3, 'Diario', 1, '2026-05-29', '', 'Borrador', '2026-05-29 18:57:05'),
(222, 193, 5, 'Diario', 1, '2026-05-29', '', 'Enviado', '2026-05-29 19:33:24'),
(223, NULL, 5, 'Semanal', 1, '2026-05-31', 'Diseño y Elaboración de Material Publicitario para Servicios de Ingeniería, Arquitectura y Asesoría Académica', 'Enviado', '2026-05-29 20:38:36'),
(224, 194, 7, 'Diario', 1, '2026-06-01', NULL, 'Borrador', '2026-06-01 13:54:48'),
(225, 195, 9, 'Diario', 1, '2026-06-01', '', 'Enviado', '2026-06-01 16:02:13'),
(226, 196, 8, 'Diario', 1, '2026-06-01', '', 'Enviado', '2026-06-01 16:50:17'),
(227, 197, 3, 'Diario', 1, '2026-06-01', '', 'Borrador', '2026-06-01 19:17:05'),
(228, 198, 4, 'Diario', 1, '2026-06-01', '', 'Borrador', '2026-06-01 21:19:48'),
(229, NULL, 3, 'Semanal', 1, '2026-06-07', 'Informe Semanal', 'Borrador', '2026-06-01 22:13:14'),
(230, 199, 7, 'Diario', 1, '2026-06-02', NULL, 'Borrador', '2026-06-02 13:38:01'),
(231, 200, 8, 'Diario', 1, '2026-06-02', '', 'Enviado', '2026-06-02 16:35:33'),
(232, 201, 9, 'Diario', 1, '2026-06-02', '', 'Enviado', '2026-06-02 16:57:27'),
(233, 202, 4, 'Diario', 1, '2026-06-02', '', 'Borrador', '2026-06-02 21:01:38'),
(234, 203, 5, 'Diario', 1, '2026-06-02', '', 'Borrador', '2026-06-02 21:43:16'),
(235, 204, 7, 'Diario', 1, '2026-06-03', NULL, 'Borrador', '2026-06-03 13:10:57'),
(236, 205, 9, 'Diario', 1, '2026-06-03', '', 'Enviado', '2026-06-03 15:14:36'),
(237, 206, 8, 'Diario', 1, '2026-06-03', '', 'Enviado', '2026-06-03 16:31:38'),
(238, 207, 4, 'Diario', 1, '2026-06-03', '', 'Borrador', '2026-06-03 19:37:46'),
(239, 208, 5, 'Diario', 1, '2026-06-03', '', 'Borrador', '2026-06-03 22:22:34'),
(240, 209, 9, 'Diario', 1, '2026-06-04', '', 'Enviado', '2026-06-04 16:50:34'),
(241, 210, 5, 'Diario', 1, '2026-06-04', '', 'Borrador', '2026-06-04 20:26:45'),
(242, 211, 7, 'Diario', 1, '2026-06-05', NULL, 'Borrador', '2026-06-05 13:48:04'),
(243, 212, 9, 'Diario', 1, '2026-06-05', '', 'Enviado', '2026-06-05 16:22:43'),
(244, 213, 8, 'Diario', 1, '2026-06-05', '', 'Enviado', '2026-06-05 16:24:05'),
(245, NULL, 9, 'Semanal', 1, '2026-06-07', 'INFORME SEMANA 16', 'Enviado', '2026-06-05 16:25:35'),
(246, NULL, 8, 'Semanal', 1, '2026-06-07', 'INFORME SEMANAL', 'Enviado', '2026-06-05 16:30:00'),
(247, 214, 7, 'Diario', 1, '2026-06-08', '', 'Enviado', '2026-06-08 14:01:42'),
(248, NULL, 7, 'Semanal', 1, '2026-06-14', 'Registro semanal de Trabajos efectuados Semanas 1 - 16', 'Enviado', '2026-06-08 14:18:50'),
(249, NULL, 7, 'Semanal', 1, '2026-04-26', 'Registro semanal de Trabajos efectuados-Semana 11', 'Enviado', '2026-06-08 14:39:12'),
(250, NULL, 7, 'Semanal', 1, '2026-05-03', 'Registro semanal de Trabajos efectuados-Semana 12', 'Enviado', '2026-06-08 15:48:01'),
(251, NULL, 7, 'Semanal', 1, '2026-05-10', 'Registro semanal de Trabajos efectuados-Semana 13', 'Enviado', '2026-06-08 16:02:19'),
(252, NULL, 7, 'Semanal', 1, '2026-05-31', 'Registro semanal de Trabajos efectuados-Semana 15', 'Enviado', '2026-06-08 16:16:24'),
(253, NULL, 7, 'Semanal', 1, '2026-06-07', 'Registro semanal de Trabajos efectuados-Semana 16', 'Enviado', '2026-06-08 16:26:22'),
(254, 215, 7, 'Diario', 1, '2026-06-09', '', 'Enviado', '2026-06-09 13:29:45'),
(255, 216, 7, 'Diario', 1, '2026-06-10', '', 'Enviado', '2026-06-10 13:38:57'),
(256, 217, 7, 'Diario', 1, '2026-06-11', '', 'Enviado', '2026-06-11 14:14:03'),
(257, 218, 7, 'Diario', 1, '2026-06-12', '', 'Enviado', '2026-06-12 13:29:25'),
(258, 219, 7, 'Diario', 1, '2026-06-15', '', 'Enviado', '2026-06-15 15:45:24'),
(259, 220, 7, 'Diario', 1, '2026-06-16', '', 'Enviado', '2026-06-16 13:19:48'),
(260, 221, 7, 'Diario', 1, '2026-06-17', '', 'Enviado', '2026-06-17 13:16:20'),
(261, 222, 7, 'Diario', 1, '2026-06-18', '', 'Enviado', '2026-06-18 13:54:10'),
(262, 223, 7, 'Diario', 1, '2026-06-19', '', 'Enviado', '2026-06-19 13:30:57'),
(263, 224, 7, 'Diario', 1, '2026-06-20', '', 'Enviado', '2026-06-20 14:34:35'),
(264, NULL, 7, 'Semanal', 1, '2026-06-21', 'Informe Semanal de Actividades - Proyecto Sistema de Cursos', 'Enviado', '2026-06-20 16:14:39'),
(265, 225, 7, 'Diario', 1, '2026-06-22', '', 'Enviado', '2026-06-22 13:51:07'),
(266, 226, 7, 'Diario', 1, '2026-06-23', '', 'Enviado', '2026-06-23 13:14:43'),
(267, 227, 7, 'Diario', 1, '2026-06-25', '', 'Enviado', '2026-06-25 13:26:31'),
(268, 228, 7, 'Diario', 1, '2026-06-26', '', 'Enviado', '2026-06-26 13:20:13'),
(269, 229, 7, 'Diario', 1, '2026-06-27', '', 'Enviado', '2026-06-27 13:23:07'),
(270, NULL, 7, 'Semanal', 1, '2026-06-28', 'Migración e Implementación del Sistema Academy LMS - AIA Ingenieros', 'Enviado', '2026-06-27 15:54:44'),
(271, 230, 7, 'Diario', 1, '2026-06-29', NULL, 'Borrador', '2026-06-29 14:04:42'),
(272, 231, 4, 'Diario', 1, '2026-08-24', '', 'Borrador', '2026-08-24 16:49:59'),
(273, 232, 13, 'Diario', 1, '2026-08-24', '', 'Borrador', '2026-08-24 17:13:34'),
(274, 233, 14, 'Diario', 1, '2026-08-24', '', 'Borrador', '2026-08-24 18:13:25'),
(275, 234, 12, 'Diario', 1, '2026-08-24', '', 'Borrador', '2026-08-24 18:47:23'),
(276, 235, 15, 'Diario', 1, '2026-08-24', '', 'Borrador', '2026-08-24 18:48:35'),
(277, 236, 16, 'Diario', 1, '2026-08-24', '', 'Borrador', '2026-08-24 19:37:19'),
(278, 237, 17, 'Diario', 1, '2026-08-24', '', 'Borrador', '2026-08-24 21:26:58'),
(279, 238, 19, 'Diario', 1, '2026-08-24', '', 'Borrador', '2026-08-24 23:06:31'),
(280, 241, 19, 'Diario', 1, '2026-08-25', NULL, 'Borrador', '2026-08-25 13:18:08'),
(281, 242, 13, 'Diario', 1, '2026-08-25', '', 'En Correccion', '2026-08-25 13:33:54'),
(282, 243, 6, 'Diario', 1, '2026-08-25', '', 'Enviado', '2026-08-25 14:42:07'),
(283, 244, 16, 'Diario', 1, '2026-08-25', '', 'Borrador', '2026-08-25 18:13:30'),
(284, 245, 12, 'Diario', 1, '2026-08-25', '', 'Borrador', '2026-08-25 19:13:45'),
(285, 246, 17, 'Diario', 1, '2026-08-25', NULL, 'Borrador', '2026-08-25 19:21:09'),
(286, 247, 15, 'Diario', 1, '2026-08-25', '', 'Borrador', '2026-08-25 19:24:23'),
(287, 248, 4, 'Diario', 1, '2026-08-25', '', 'Borrador', '2026-08-25 19:36:12'),
(288, 250, 14, 'Diario', 1, '2026-08-25', 'informe 24 de agosto 2026  practicas de empresa ', 'Borrador', '2026-08-25 20:42:23'),
(289, 251, 13, 'Diario', 1, '2026-08-26', '', 'Enviado', '2026-08-26 12:57:14'),
(290, 252, 19, 'Diario', 1, '2026-08-26', NULL, 'Borrador', '2026-08-26 13:02:12'),
(291, 253, 12, 'Diario', 1, '2026-08-26', '', 'Borrador', '2026-08-26 14:12:00'),
(292, 254, 17, 'Diario', 1, '2026-08-26', NULL, 'Borrador', '2026-08-26 14:30:30'),
(293, 255, 15, 'Diario', 1, '2026-08-26', '', 'Borrador', '2026-08-26 17:27:46'),
(294, 256, 16, 'Diario', 1, '2026-08-26', '', 'Borrador', '2026-08-26 18:25:58'),
(295, 257, 18, 'Diario', 1, '2026-08-26', '', 'Borrador', '2026-08-26 18:57:15'),
(296, 260, 4, 'Diario', 1, '2026-08-26', '', 'Borrador', '2026-08-26 19:37:00'),
(297, 261, 3, 'Diario', 1, '2026-08-26', '', 'Enviado', '2026-08-26 20:57:34'),
(298, 262, 13, 'Diario', 1, '2026-08-27', '', 'Borrador', '2026-08-27 13:04:28'),
(299, 263, 4, 'Diario', 1, '2026-08-27', '', 'Borrador', '2026-08-27 13:44:31'),
(300, 264, 15, 'Diario', 1, '2026-08-27', NULL, 'Borrador', '2026-08-27 14:33:52'),
(301, 265, 12, 'Diario', 1, '2026-08-27', '', 'Borrador', '2026-08-27 16:44:50'),
(302, 267, 16, 'Diario', 1, '2026-08-27', '', 'Borrador', '2026-08-27 18:05:55'),
(303, 268, 18, 'Diario', 1, '2026-08-27', '', 'Borrador', '2026-08-27 18:08:44'),
(304, 269, 17, 'Diario', 1, '2026-08-27', NULL, 'Borrador', '2026-08-27 19:41:02'),
(305, 270, 12, 'Diario', 1, '2026-08-28', '', 'Borrador', '2026-08-28 14:12:21'),
(306, 271, 14, 'Diario', 1, '2026-08-28', NULL, 'Borrador', '2026-08-28 14:13:11'),
(307, 272, 16, 'Diario', 1, '2026-08-28', '', 'Borrador', '2026-08-28 18:21:14'),
(308, 273, 18, 'Diario', 1, '2026-08-28', NULL, 'Borrador', '2026-08-28 18:29:14'),
(309, 274, 15, 'Diario', 1, '2026-08-28', NULL, 'Borrador', '2026-08-28 18:52:16'),
(310, 275, 4, 'Diario', 1, '2026-08-28', '', 'Borrador', '2026-08-31 02:07:28'),
(311, 276, 4, 'Diario', 1, '2026-08-30', NULL, 'Borrador', '2026-08-31 02:20:47'),
(312, NULL, 4, 'Semanal', 1, '2026-08-30', 'Informe Semanal - Renovación de ambiente laboral', 'Borrador', '2026-08-31 02:34:54'),
(313, 277, 13, 'Diario', 1, '2026-08-31', '', 'Enviado', '2026-08-31 13:43:32'),
(314, 278, 4, 'Diario', 1, '2026-08-31', '', 'Borrador', '2026-08-31 15:36:32'),
(315, 279, 14, 'Diario', 1, '2026-08-31', '', 'Borrador', '2026-08-31 18:27:02'),
(316, 280, 17, 'Diario', 1, '2026-08-31', NULL, 'Borrador', '2026-08-31 18:54:44'),
(317, 281, 15, 'Diario', 1, '2026-08-31', NULL, 'Borrador', '2026-08-31 19:28:22'),
(318, NULL, 15, 'Semanal', 1, '2026-08-30', 'INFORME DE TRABAJO SEMANAL ', 'Enviado', '2026-08-31 20:45:18'),
(319, 282, 16, 'Diario', 1, '2026-08-31', '', 'Borrador', '2026-08-31 21:11:50'),
(320, 283, 18, 'Diario', 1, '2026-08-31', 'ORDEN Y LIMPIEZA DEL CAFETIN Y OFICINAS', 'Borrador', '2026-08-31 21:31:12'),
(321, 286, 13, 'Diario', 1, '2026-09-01', '', 'Enviado', '2026-09-01 13:31:50'),
(322, 287, 15, 'Diario', 1, '2026-09-01', '', 'Borrador', '2026-09-01 17:44:44'),
(323, 288, 16, 'Diario', 1, '2026-09-01', '', 'Borrador', '2026-09-01 18:26:49'),
(324, 289, 18, 'Diario', 1, '2026-09-01', NULL, 'Borrador', '2026-09-01 18:27:40'),
(325, 290, 17, 'Diario', 1, '2026-09-01', NULL, 'Borrador', '2026-09-01 19:04:46'),
(326, 291, 14, 'Diario', 1, '2026-09-01', '', 'Borrador', '2026-09-01 20:00:50'),
(327, NULL, 14, 'Semanal', 1, '2026-09-06', 'Informe Semanal - ', 'Borrador', '2026-09-01 20:05:26'),
(328, 292, 4, 'Diario', 1, '2026-09-01', '', 'Borrador', '2026-09-01 21:10:37'),
(329, 293, 17, 'Diario', 1, '2026-09-02', NULL, 'Borrador', '2026-09-02 13:06:03'),
(330, 294, 13, 'Diario', 1, '2026-09-02', '', 'Enviado', '2026-09-02 13:07:22'),
(331, 295, 14, 'Diario', 1, '2026-09-02', NULL, 'Borrador', '2026-09-02 18:03:42'),
(332, 296, 16, 'Diario', 1, '2026-09-02', '', 'Borrador', '2026-09-02 18:54:33'),
(333, 297, 15, 'Diario', 1, '2026-09-02', NULL, 'Borrador', '2026-09-02 19:14:51'),
(334, 300, 18, 'Diario', 1, '2026-09-02', NULL, 'Borrador', '2026-09-02 20:33:05'),
(335, 301, 4, 'Diario', 1, '2026-09-02', '', 'Borrador', '2026-09-02 20:45:35'),
(336, 302, 13, 'Diario', 1, '2026-09-03', '', 'Enviado', '2026-09-03 13:32:31'),
(337, 303, 4, 'Diario', 1, '2026-09-03', '', 'Borrador', '2026-09-03 13:59:10'),
(338, NULL, 13, 'Semanal', 1, '2026-08-30', 'IFORME SEMANAL - CORRECCION DE LA PAGINA WEB', 'Enviado', '2026-09-03 18:13:05'),
(339, 306, 17, 'Diario', 1, '2026-09-03', NULL, 'Borrador', '2026-09-03 19:32:31'),
(340, NULL, 4, 'Semanal', 1, '2026-09-06', 'INFORME SEMANAL - SISTEMA DE CURSOS', 'Borrador', '2026-09-03 20:09:24'),
(341, 307, 13, 'Diario', 1, '2026-09-04', NULL, 'Borrador', '2026-09-04 12:17:20'),
(342, 308, 17, 'Diario', 1, '2026-09-04', NULL, 'Borrador', '2026-09-04 14:09:41'),
(343, 309, 16, 'Diario', 1, '2026-09-04', '', 'Borrador', '2026-09-04 18:48:17'),
(344, NULL, 13, 'Semanal', 1, '2026-09-06', 'OPTIMIZACIÓN ESTRUCTURAL DEL FRONTEND, CORRECCIÓN DE ENLACES DINÁMICOS Y NORMALIZACIÓN DE CODIFICACIÓN EN LA BASE DE DATOS DEL PORTAL WEB CORPORATIVO', 'Enviado', '2026-09-04 19:09:36'),
(345, 310, 18, 'Diario', 1, '2026-09-04', NULL, 'Borrador', '2026-09-04 19:23:45'),
(346, 311, 12, 'Diario', 1, '2026-09-04', '', 'Borrador', '2026-09-04 19:26:07'),
(347, 299, 12, 'Diario', 1, '2026-09-02', '', 'Borrador', '2026-09-04 19:27:21'),
(348, 305, 12, 'Diario', 1, '2026-09-03', '', 'Borrador', '2026-09-04 19:31:39'),
(349, 285, 12, 'Diario', 1, '2026-08-31', '', 'Borrador', '2026-09-04 19:37:03'),
(350, NULL, 16, 'Semanal', 1, '2026-09-06', 'Actividades de apoyo en Seguridad y Salud en el Trabajo y acondicionamiento de las instalaciones', 'Aprobado', '2026-09-04 22:47:02'),
(351, 312, 4, 'Diario', 1, '2026-09-05', NULL, 'Borrador', '2026-09-05 20:41:11'),
(352, 313, 13, 'Diario', 1, '2026-09-07', '', 'Borrador', '2026-09-07 12:56:17'),
(353, 314, 14, 'Diario', 1, '2026-09-07', 'implementacion de  acciones  a la pagina de gestios web ', 'Enviado', '2026-09-07 19:03:52'),
(354, 315, 16, 'Diario', 1, '2026-09-07', '', 'Borrador', '2026-09-07 19:18:53'),
(355, 316, 18, 'Diario', 1, '2026-09-07', NULL, 'Borrador', '2026-09-07 19:52:24'),
(356, 317, 4, 'Diario', 1, '2026-09-07', '', 'Borrador', '2026-09-07 19:56:12'),
(357, NULL, 4, 'Semanal', 1, '2026-09-13', 'INFORME SEMANAL - PLANIFICACION DE DESARROLLO WEB', 'Borrador', '2026-09-07 19:57:48'),
(358, 318, 20, 'Diario', 1, '2026-09-07', '', 'Enviado', '2026-09-07 20:37:50'),
(359, 322, 13, 'Diario', 1, '2026-09-08', '', 'Borrador', '2026-09-08 13:50:51'),
(360, 323, 20, 'Diario', 1, '2026-09-08', '', 'Aprobado', '2026-09-08 13:51:17'),
(361, 324, 4, 'Diario', 1, '2026-09-08', '', 'Borrador', '2026-09-08 14:10:52'),
(362, 325, 6, 'Diario', 1, '2026-09-08', '', 'Aprobado', '2026-09-08 14:26:26'),
(363, 326, 16, 'Diario', 1, '2026-09-08', '', 'Borrador', '2026-09-08 18:42:52'),
(364, 327, 17, 'Diario', 1, '2026-09-08', NULL, 'Borrador', '2026-09-08 19:21:27'),
(365, 328, 14, 'Diario', 1, '2026-09-08', '', 'Enviado', '2026-09-08 20:15:02'),
(366, 258, 14, 'Diario', 1, '2026-08-26', NULL, 'Borrador', '2026-09-08 22:34:20'),
(367, 329, 13, 'Diario', 1, '2026-09-09', '', 'Borrador', '2026-09-09 13:13:59'),
(368, 330, 20, 'Diario', 1, '2026-09-09', '', 'Enviado', '2026-09-09 13:17:36'),
(369, 331, 16, 'Diario', 1, '2026-09-09', '', 'Borrador', '2026-09-09 19:40:12'),
(370, 332, 18, 'Diario', 1, '2026-09-09', NULL, 'Borrador', '2026-09-09 19:43:55'),
(371, 333, 4, 'Diario', 1, '2026-09-09', '', 'Borrador', '2026-09-09 20:53:35'),
(372, 336, 20, 'Diario', 1, '2026-09-10', NULL, 'Borrador', '2026-09-10 13:05:40'),
(373, 337, 13, 'Diario', 1, '2026-09-10', NULL, 'Borrador', '2026-09-10 13:19:03'),
(374, 338, 4, 'Diario', 1, '2026-09-10', '', 'Borrador', '2026-09-10 15:44:21'),
(375, 339, 17, 'Diario', 1, '2026-09-10', NULL, 'Borrador', '2026-09-10 18:58:43'),
(376, 341, 20, 'Diario', 1, '2026-09-11', NULL, 'Borrador', '2026-09-11 13:16:47'),
(377, 342, 14, 'Diario', 1, '2026-09-11', NULL, 'Borrador', '2026-09-11 14:09:41'),
(378, 343, 16, 'Diario', 1, '2026-09-11', '', 'Borrador', '2026-09-11 20:49:05'),
(379, NULL, 16, 'Semanal', 1, '2026-09-13', 'Apoyo en la elaboración de documentación de Seguridad y Salud en el Trabajo y actividades administrativas', 'Enviado', '2026-09-11 21:12:30'),
(380, 344, 4, 'Diario', 1, '2026-09-11', '', 'Borrador', '2026-09-12 00:32:16'),
(381, 346, 20, 'Diario', 1, '2026-09-12', NULL, 'Borrador', '2026-09-12 12:18:16'),
(382, 347, 14, 'Diario', 1, '2026-09-12', NULL, 'Borrador', '2026-09-13 02:59:55'),
(383, NULL, 14, 'Semanal', 1, '2026-08-30', 'recuperacion de ambientes ', 'Enviado', '2026-09-13 03:04:52'),
(384, NULL, 14, 'Semanal', 1, '2026-09-13', 'Informe Semanal', 'Enviado', '2026-09-13 03:10:44'),
(385, 348, 16, 'Diario', 1, '2026-09-13', NULL, 'Borrador', '2026-09-13 17:22:37'),
(386, 349, 17, 'Diario', 1, '2026-09-13', NULL, 'Borrador', '2026-09-13 20:42:13'),
(387, 350, 1, 'Diario', 1, '2026-09-13', NULL, 'Borrador', '2026-09-14 03:36:48'),
(388, 351, 20, 'Diario', 1, '2026-09-14', NULL, 'Borrador', '2026-09-14 13:21:01'),
(389, 352, 13, 'Diario', 1, '2026-09-14', '', 'Borrador', '2026-09-14 18:04:08'),
(390, 353, 16, 'Diario', 1, '2026-09-14', '', 'Borrador', '2026-09-14 19:51:54'),
(391, 354, 18, 'Diario', 1, '2026-09-14', NULL, 'Borrador', '2026-09-14 20:12:20'),
(392, 355, 4, 'Diario', 1, '2026-09-14', '', 'Borrador', '2026-09-14 20:55:22'),
(393, 356, 2, 'Diario', 1, '2026-09-14', NULL, 'Borrador', '2026-09-14 22:27:46'),
(394, 357, 17, 'Diario', 1, '2026-09-14', '', 'Borrador', '2026-09-14 23:49:42'),
(395, 358, 13, 'Diario', 1, '2026-09-15', '', 'Borrador', '2026-09-15 13:13:44'),
(396, 359, 20, 'Diario', 1, '2026-09-15', '', 'Enviado', '2026-09-15 13:24:13'),
(397, NULL, 13, 'Semanal', 1, '2026-09-13', 'Informe Semanal', 'Borrador', '2026-09-15 13:51:42'),
(398, 360, 4, 'Diario', 1, '2026-09-15', '', 'Borrador', '2026-09-15 14:17:18'),
(399, 361, 17, 'Diario', 1, '2026-09-15', '', 'Borrador', '2026-09-15 19:02:49'),
(400, 335, 17, 'Diario', 1, '2026-09-09', NULL, 'Borrador', '2026-09-15 19:33:13'),
(401, 362, 14, 'Diario', 1, '2026-09-15', NULL, 'Borrador', '2026-09-15 20:24:06'),
(402, 363, 16, 'Diario', 1, '2026-09-15', '', 'Borrador', '2026-09-15 20:56:44'),
(403, 364, 20, 'Diario', 1, '2026-09-16', NULL, 'Borrador', '2026-09-16 15:04:19'),
(404, 365, 12, 'Diario', 1, '2026-09-16', NULL, 'Borrador', '2026-09-16 17:50:51'),
(405, 366, 18, 'Diario', 1, '2026-09-16', NULL, 'Borrador', '2026-09-16 19:36:55'),
(406, 367, 16, 'Diario', 1, '2026-09-16', '', 'Borrador', '2026-09-16 19:50:48'),
(407, 368, 14, 'Diario', 1, '2026-09-16', '', 'Borrador', '2026-09-16 21:59:42'),
(408, 369, 4, 'Diario', 1, '2026-09-16', '', 'Borrador', '2026-09-16 22:22:32'),
(409, 371, 4, 'Diario', 1, '2026-09-17', '', 'Borrador', '2026-09-17 14:46:42'),
(410, 372, 13, 'Diario', 1, '2026-09-17', '', 'Borrador', '2026-09-17 15:24:25'),
(411, NULL, 4, 'Semanal', 1, '2026-09-20', 'INFORME SEMANAL - DESARROLLO LANDING DE CURSOS', 'Borrador', '2026-09-17 16:33:52'),
(412, 373, 20, 'Diario', 1, '2026-09-17', '', 'Enviado', '2026-09-18 03:06:58'),
(413, 374, 14, 'Diario', 1, '2026-09-18', NULL, 'Borrador', '2026-09-18 13:28:51'),
(414, 375, 16, 'Diario', 1, '2026-09-18', '', 'Borrador', '2026-09-18 19:00:18'),
(415, 376, 4, 'Diario', 1, '2026-09-18', NULL, 'Borrador', '2026-09-18 21:28:58'),
(416, NULL, 16, 'Semanal', 1, '2026-09-20', 'Elaboración, revisión y entrega del Plan de Contingencia y desarrollo de actividades administrativas', 'Borrador', '2026-09-19 04:23:20'),
(417, 377, 16, 'Diario', 1, '2026-09-20', NULL, 'Borrador', '2026-09-20 22:54:25'),
(418, 378, 13, 'Diario', 1, '2026-09-20', NULL, 'Borrador', '2026-09-21 01:09:58'),
(419, NULL, 13, 'Semanal', 1, '2026-09-20', 'Informe Semanal', 'Borrador', '2026-09-21 01:10:38'),
(420, 379, 13, 'Diario', 1, '2026-09-21', '', 'Enviado', '2026-09-21 18:07:29'),
(421, 380, 13, 'Diario', 1, '2026-09-22', '', 'Enviado', '2026-09-22 14:03:21'),
(422, 381, 16, 'Diario', 1, '2026-09-22', '', 'Borrador', '2026-09-22 21:03:55'),
(423, 382, 14, 'Diario', 1, '2026-09-22', NULL, 'Borrador', '2026-09-22 23:12:34'),
(424, 383, 16, 'Diario', 1, '2026-09-23', '', 'Borrador', '2026-09-23 17:18:31'),
(425, 384, 13, 'Diario', 1, '2026-09-23', '', 'Enviado', '2026-09-23 18:11:59'),
(426, 385, 14, 'Diario', 1, '2026-09-23', NULL, 'Borrador', '2026-09-23 22:20:44'),
(427, 386, 13, 'Diario', 1, '2026-09-24', '', 'Enviado', '2026-09-24 13:48:15'),
(428, 387, 18, 'Diario', 1, '2026-09-25', '', 'Enviado', '2026-09-25 22:09:34'),
(429, NULL, 18, 'Semanal', 1, '2026-09-27', 'INFORME SEMANAL DE PRÁCTICAS PREPROFESIONALES: VERIFICACIÓN DE CALICATA Y REVISIÓN DEL PLAN DE ACTIVIDADES SEMANALES – AIA CONSULTORES Y CONSTRUCTORES E.I.R.L.', 'Enviado', '2026-09-25 22:10:26'),
(430, 388, 20, 'Diario', 1, '2026-09-25', '', 'Enviado', '2026-09-26 00:11:40'),
(431, 389, 16, 'Diario', 1, '2026-09-25', '', 'Borrador', '2026-09-26 02:31:40'),
(432, 390, 13, 'Diario', 1, '2026-09-26', NULL, 'Borrador', '2026-09-26 19:40:11'),
(433, NULL, 13, 'Semanal', 1, '2026-09-27', 'Desarrollo del Módulo de Cursos, Pasarela de Pagos Dinámica con QR EMVCo y Panel de Control Anti-Fraude para AiaAcademy', 'Enviado', '2026-09-26 20:48:01'),
(434, 391, 16, 'Diario', 1, '2026-09-27', NULL, 'Borrador', '2026-09-28 04:04:21'),
(435, NULL, 16, 'Semanal', 1, '2026-09-27', 'Revisión, mejora y aprobación del Plan de Actividades de SST', 'Enviado', '2026-09-28 04:25:21'),
(436, 392, 13, 'Diario', 1, '2026-09-28', '', 'Enviado', '2026-09-28 15:59:21'),
(437, 393, 18, 'Diario', 1, '2026-09-28', '', 'Borrador', '2026-09-28 21:29:26'),
(438, 394, 4, 'Diario', 1, '2026-09-28', '', 'Borrador', '2026-09-28 22:55:50'),
(439, 395, 14, 'Diario', 1, '2026-09-28', '', 'Borrador', '2026-09-28 22:57:28'),
(440, 396, 16, 'Diario', 1, '2026-09-28', '', 'Borrador', '2026-09-29 01:33:41'),
(441, 397, 13, 'Diario', 1, '2026-09-29', '', 'Enviado', '2026-09-29 14:58:03'),
(442, 398, 4, 'Diario', 1, '2026-09-29', '', 'Borrador', '2026-09-29 15:15:51'),
(443, 399, 14, 'Diario', 1, '2026-09-29', NULL, 'Borrador', '2026-09-29 21:33:25'),
(444, 400, 16, 'Diario', 1, '2026-09-29', '', 'Borrador', '2026-09-30 00:41:25'),
(445, 401, 13, 'Diario', 1, '2026-09-30', '', 'Enviado', '2026-09-30 13:42:51'),
(446, 402, 4, 'Diario', 1, '2026-09-30', '', 'Borrador', '2026-09-30 22:54:51'),
(447, 403, 13, 'Diario', 1, '2026-10-01', NULL, 'Borrador', '2026-10-01 13:30:54'),
(448, 404, 16, 'Diario', 1, '2026-10-01', '', 'Borrador', '2026-10-01 15:21:20'),
(449, 405, 4, 'Diario', 1, '2026-10-01', '', 'Borrador', '2026-10-01 16:57:59'),
(450, 406, 4, 'Diario', 1, '2026-10-02', '', 'Borrador', '2026-10-02 15:49:55'),
(451, 407, 18, 'Diario', 1, '2026-10-02', NULL, 'Borrador', '2026-10-02 18:41:29'),
(452, 408, 16, 'Diario', 1, '2026-10-02', '', 'Borrador', '2026-10-03 03:35:35'),
(453, 409, 16, 'Diario', 1, '2026-10-03', NULL, 'Borrador', '2026-10-04 01:41:07'),
(454, 410, 4, 'Diario', 1, '2026-10-03', NULL, 'Borrador', '2026-10-04 01:43:07'),
(455, NULL, 4, 'Semanal', 1, '2026-10-04', 'Informe Semanal - Reestructuración de landing y de cursos', 'Borrador', '2026-10-04 01:56:03'),
(456, NULL, 16, 'Semanal', 1, '2026-10-04', 'Diagnóstico inicial de SST, elaboración de matriz IPERC y verificación del sistema de puesta a tierra', 'Enviado', '2026-10-04 02:08:47');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `informe_detalles`
--

CREATE TABLE `informe_detalles` (
  `id_detalle` int(11) NOT NULL,
  `id_informe` int(11) NOT NULL,
  `titulo_actividad` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `descripcion_actividad` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `descripcion_es_html` tinyint(1) NOT NULL DEFAULT 0,
  `orden` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `informe_detalles`
--

INSERT INTO `informe_detalles` (`id_detalle`, `id_informe`, `titulo_actividad`, `descripcion_actividad`, `orden`) VALUES
(1, 2, 'UN EJEMPLO DEL CUADRO DE MANDO INTEGRAL PARA  AIA CONSULTORES Y CONSTRUCTORES', 'El presente informe explica cómo se realizó el Cuadro de Mando Integral y para qué sirve dentro de la empresa.\r\n\r\nPara su elaboración, primero se identificaron las áreas más importantes de la empresa: financiera, clientes, procesos internos y aprendizaje y crecimiento. Luego, se seleccionaron algunos indicadores para cada área, como control de gastos, cumplimiento de plazos, avance de obras y capacitaciones del personal.\r\n\r\nEl Cuadro de Mando Integral sirve para evaluar el desempeño de la empresa en un periodo determinado, en este caso mensual. Permite ver si se están cumpliendo los objetivos, identificar problemas a tiempo y tomar mejores decisiones. Además, ayuda a tener una visión general de cómo está funcionando la empresa en diferentes aspectos, no solo en lo económico, sino también en la calidad del servicio, la eficiencia de los procesos y el desarrollo del personal.\r\n\r\nEn conclusión, este cuadro es una herramienta importante porque facilita el control y seguimiento de las actividades de la empresa, ayudando a mejorar su gestión y resultados.', 1),
(2, 4, 'PLANIFICACIÓN DEL MANUAL DE MARCA – AIA CONSULTORES & CONSTRUCTORES', 'Hoy se realizó la planificación para la elaboración del manual de marca de la empresa AIA Consultores & Constructores, en coordinación con mi compañera Claudia. Durante la actividad, se analizaron y definieron los elementos que se considerarán en el desarrollo del manual, como la identidad visual, el uso del logotipo, los colores institucionales y las tipografías.\r\n\r\nAsimismo, se organizaron las ideas y se establecieron los pasos a seguir para su futura elaboración, sin iniciar aún el desarrollo del documento.', 1),
(3, 8, 'INFORME: PLANTILLA DE SEGUIMIENTO DE PROYECTOS, REGISTRO DE FACTURA EN EXEL', 'La plantilla de seguimiento de proyectos es una herramienta que permite organizar, controlar y supervisar el avance de los proyectos que desarrolla la empresa. Su principal función es registrar información clave como actividades, responsables, fechas de inicio y término, estado de avance y posibles observaciones.\r\n\r\nEsta plantilla sirve para tener un control ordenado de cada proyecto, evitando retrasos, desorganización o falta de comunicación entre los integrantes del equipo. Además, facilita la toma de decisiones, ya que permite identificar a tiempo problemas o actividades pendientes.\r\n\r\nEn la empresa AIA Consultores y Constructores, esta plantilla se puede utilizar para hacer seguimiento a obras de construcción, consultorías, elaboración de expedientes técnicos y otros servicios que se brindan. Por ejemplo, permite verificar si una obra está cumpliendo con los plazos establecidos o si un proyecto de asesoría está avanzando según lo planificado.\r\n\r\nLa finalidad de usar esta herramienta es mejorar la gestión de los proyectos, optimizar el uso del tiempo y recursos, y asegurar que los trabajos se entreguen de manera eficiente y dentro de los plazos establecidos. También ayuda a mantener una mejor coordinación entre las áreas de la empresa y brindar un servicio de mayor calidad a los clientes.\r\n\r\nEn conclusión, la plantilla de seguimiento de proyectos es un apoyo fundamental para la empresa, ya que permite un control más claro, ordenado y eficiente de todas las actividades que se realizan, contribuyendo al cumplimiento de los objetivos organización.\r\n \r\nREGISTRO DE FACTURAS EN EXCEL\r\n\r\nFinalmente, se realizó el registro de facturas correspondiente al mes de abril de 2026 en Excel, logrando organizar de manera ordenada la información de ingresos y egresos. Este proceso permitió tener un mejor control de las operaciones financieras, identificar pagos pendientes y facilitar la gestión administrativa dentro de la empresa AIA Consultores y Constructores.', 1),
(4, 9, 'fusionar las paginas  en un localhost privado pt1', 'crear una estrectura usan do lo menor de la pagina de la empresa y otro modelo', 1),
(5, 11, 'INICIO DE LA ELABORACIÓN DEL MANUAL DE MARCA', 'Hoy se comenzó a avanzar en la elaboración del manual de marca, junto con mi compañera Claudia, desarrollando la portada, el índice y la introducción. Estas secciones permitieron dar una estructura inicial al documento y organizar mejor la información que se irá trabajando más adelante.\r\n\r\nAsimismo, la introducción se realizó con el fin de explicar de manera general la importancia del manual dentro de la empresa.', 1),
(6, 12, 'INICIO DE LA ELABORACIÓN DEL MANUAL DE MARCA', 'hoy realizamos portada y indice y introduccion de el manual de marca junto a mi compañera rosa', 1),
(7, 10, 'Revisión funcional de usuarios y ajustes responsivos en producción', 'Se realizaron pruebas funcionales relacionadas con la gestión de usuarios para identificar errores y mejorar el flujo de uso dentro de la plataforma. Además, se llevaron a cabo ajustes en el diseño responsivo, asegurando una correcta visualización y funcionamiento en distintos dispositivos y resoluciones. Todas las mejoras fueron implementadas y verificadas directamente en el entorno de hosting, garantizando estabilidad y correcto rendimiento en producción.', 1),
(8, 10, 'Integración de correcciones de equipo de desarrollo en hosting', 'Se realizó la integración y despliegue de correcciones desarrolladas por el equipo, verificando su correcto funcionamiento dentro del entorno de hosting. Se validó la compatibilidad de los cambios con el sistema existente, asegurando estabilidad y evitando conflictos entre versiones. Además, se llevaron a cabo pruebas posteriores a la implementación para garantizar que las mejoras funcionen adecuadamente en producción.', 2),
(9, 5, 'Elaboración del Documento de Puesta en Marcha del Aplicativo', 'Se realizó la elaboración del documento técnico correspondiente a la puesta en marcha del aplicativo. Asimismo, se incluyeron los requerimientos técnicos, consideraciones operativas y lineamientos necesarios para asegurar un correcto despliegue y funcionamiento en el entorno productivo y actualizaciones futuras.', 1),
(10, 5, 'Elaboración de la Propuesta de Renovación del Sitio Web', 'Se desarrolló la propuesta de renovación del sitio web institucional, contemplando mejoras en el diseño, experiencia de usuario (UX/UI), estructura de contenidos y optimización para dispositivos móviles. Además, se incluyeron recomendaciones tecnológicas y estratégicas orientadas a modernizar la plataforma y fortalecer la presencia digital de la organización.', 2),
(11, 15, 'REGISTRO DE LOS INFERMES DE PRACTICAS DE LOS COLABORADORES EN MESA DE PARTES / AYUDA AL ING. ALEX ', 'Durante el desarrollo de las prácticas preprofesionales, se realizó el registro sistemático de los informes de prácticas presentados por los colaboradores de la empresa. Esta actividad tuvo como finalidad mantener un control ordenado y actualizado de la documentación, permitiendo una adecuada supervisión y seguimiento del desempeño de cada colaborador.\r\n\r\nComo parte del proceso, los informes fueron ingresados y registrados en mesa de partes, asegurando su correcta recepción, codificación y trazabilidad dentro del sistema administrativo. Posteriormente, se efectuó la revisión de los documentos para verificar el cumplimiento de los lineamientos y formatos establecidos por la empresa. Asimismo, se procedió a su clasificación y archivo, tanto en formato físico como digital, facilitando su acceso para futuras consultas.\r\n\r\nAdicionalmente, se brindó apoyo al Ing. Alex en una actividad complementaria, colaborando en la elaboración de manualidades para su hijo pequeño. Esta actividad se realizó con responsabilidad y disposición, aportando creatividad y contribuyendo a un ambiente laboral más colaborativo.\r\n\r\nEn conjunto, estas actividades permitieron fortalecer habilidades organizativas, el manejo adecuado de documentación, así como el desarrollo de una actitud proactiva y de servicio dentro del entorno laboral.', 1),
(12, 16, 'fusionar las paginas  en un localhost privado pt2', 'hacer funcionar la pagina del servidor privado', 1),
(13, 13, 'Estructuración de la página web', 'En esta fase se definió la arquitectura general del sitio web, organizando sus secciones principales como inicio, nosotros, servicios, proyectos y contacto, además de establecer una estructura de carpetas clara (Assets, Pages, Api, Config) para separar estilos, scripts, imágenes y lógica del sistema, lo que permitió mantener un proyecto ordenado, escalable y fácil de mantener.', 1),
(14, 20, 'DESARROLLO DE LA HISTORIA Y VALORES DE LA MARCA', 'Hoy se trabajó en la elaboración de la historia de la marca y en la definición de los valores de la marca, junto con mi compañera Claudia. Durante esta actividad, se buscó reflejar el origen, la trayectoria y el propósito de la empresa, permitiendo dar mayor sentido e identidad a la marca.\r\n\r\nAsimismo, se definieron los valores de la marca, los cuales representan los principios y la esencia que guían sus acciones. Este trabajo fue importante, ya que contribuye a fortalecer la identidad corporativa y sirve como base fundamental para el desarrollo del manual de marca.', 1),
(15, 19, 'DESARROLLO DE LA HISTORIA Y VALORES DE LA MARCA', 'En el día de hoy se desarrolló la historia de la marca y se establecieron los valores de la marca, en coordinación con mi compañera Rosa. Se trabajó en la redacción de la historia con el objetivo de transmitir el origen, evolución y propósito de la empresa, logrando una narrativa clara y representativa.\r\n\r\nDe igual manera, se definieron los valores de la marca, los cuales reflejan los principios que orientan su identidad y forma de trabajo. Este avance es importante, ya que permite consolidar una base sólida para continuar con la elaboración del manual de marca.', 1),
(16, 21, 'Sección Nosotros', '\"Corregir sección nosotros: estructura HTML, misión, visión y valores\"', 1),
(17, 22, 'DESARROLLO DE LOGOTIPOS Y PALETA DE COLORES', 'Hoy se avanzó en el desarrollo de los logotipos, sus diferentes versiones y la definición de la paleta de colores primarios y secundarios. Durante esta actividad, se trabajó en la organización y correcta aplicación de estos elementos, con el fin de mantener una identidad visual coherente y bien estructurada.\r\n\r\nEste avance es importante, ya que permite establecer lineamientos claros para el uso adecuado de la imagen de la empresa dentro del manual de marca.', 1),
(19, 23, 'DESARROLLO DE LOGOTIPOS Y PALETA DE COLORES', 'En el día de hoy se trabajó en la definición de los logotipos, incluyendo sus distintas versiones, así como en la selección de la paleta de colores primarios y secundarios. Este proceso permitió organizar de manera adecuada los elementos visuales que forman parte de la identidad de la empresa.\r\n\r\nAsimismo, se buscó asegurar que estos componentes mantengan coherencia y armonía en su aplicación, contribuyendo a una imagen corporativa sólida dentro del manual de marca.', 1),
(20, 13, 'Asignación de tareas y objetivos', 'Se distribuyeron las responsabilidades entre los integrantes del equipo, asignando a cada uno tareas específicas, además de establecer objetivos claros relacionados con el cumplimiento de plazos, calidad del código y correcta integración de los módulos, lo que facilitó una mejor organización del trabajo.', 2),
(21, 25, 'Desarrollo de la página de inicio', 'Se implementó la página principal del sitio web (inicio.php), desarrollando su estructura HTML, diseño visual mediante CSS y funcionalidades interactivas con JavaScript, además de integrar componentes reutilizables como el encabezado, la barra de navegación y el pie de página, con el objetivo de ofrecer una experiencia atractiva y funcional al usuario.', 1),
(22, 25, 'Integración de desarrollos de compañeros', 'En esta etapa se unificaron los distintos módulos desarrollados por los integrantes del equipo, integrando las páginas dentro de la estructura principal, conectando las APIs correspondientes, corrigiendo errores de compatibilidad y estandarizando rutas y nombres de archivos, asegurando así el correcto funcionamiento del sistema en conjunto.', 2),
(25, 29, 'recepcion de recibos ', 'se hizo todo la organizacion de los recibos de la empresa y lo cual en hojas bonds se hizo todo con la fecha y el año para mas de lante sea mas facil buscar informacion de un recibo asi se hizo con todo los meses', 1),
(26, 27, 'ORDENADO DE FACTURAS DEL AÑO 2026 (ENERO Y ABRIL), FORADO DEL CUADERNO DE REGISTRO PARA CLIENTES DE LA EMPRESA AIA CONSULTORES Y CONSTRUCTORES', 'ORDENADO DE FACTURAS DEL AÑO 2026 (ENERO Y ABRIL)\r\n\r\nEl presente informe describe el proceso de ordenamiento de facturas correspondiente a los meses de enero y abril del año 2026 en la empresa AIA Consultores y Constructores. Esta actividad tuvo como finalidad organizar de manera cronológica y eficiente la documentación contable, facilitando su control, revisión y acceso para futuras consultas o auditorías.\r\nEn primer lugar, se procedió a recopilar todas las facturas emitidas y recibidas durante los meses señalados. Posteriormente, se clasificaron según su fecha de emisión, separándolas por mes (enero y abril). Dentro de cada mes, las facturas fueron ordenadas de forma correlativa, considerando su numeración y fecha, lo cual permitió mantener una secuencia lógica y ordenada.\r\nAsimismo, se verificó que cada factura contara con la información completa, como datos del cliente, monto, concepto y fecha. Aquellas facturas con observaciones fueron separadas para su posterior revisión. Finalmente, toda la documentación fue archivada en carpetas físicas, debidamente rotuladas por mes y año, asegurando un sistema de almacenamiento claro y accesible.\r\nEste ordenamiento contribuye a mejorar la gestión administrativa y contable de la empresa, optimizando tiempos de búsqueda y garantizando un adecuado control de las operaciones realizadas.\r\n\r\nFORADO DEL CUADERNO DE REGISTRO PARA CLIENTES DE LA EMPRESA AIA CONSULTORES Y CONSTRUCTORES\r\n\r\nEl presente informe detalla el proceso de forado del cuaderno de registro de clientes de la empresa AIA Consultores y Constructores. Esta actividad se realizó con el objetivo de organizar y asegurar adecuadamente los documentos físicos relacionados con el registro de clientes.\r\nEn primer lugar, se revisó el cuaderno de registro, verificando que todas las hojas estuvieran completas, ordenadas y sin errores. Luego, se procedió a alinear correctamente las hojas para garantizar un forado uniforme. Posteriormente, se utilizó una perforadora para realizar los orificios correspondientes en el cuaderno, cuidando que estos mantuvieran una distancia adecuada y uniforme.\r\nUna vez realizado el forado, se colocaron las hojas en un archivador de palanca, lo que permitió una mejor organización y facilidad de manipulación. Este sistema facilita la actualización del registro, permitiendo añadir o retirar hojas cuando sea necesario sin afectar el orden del documento.\r\nFinalmente, el cuaderno forado y archivado fue rotulado correctamente, indicando el nombre de la empresa y el tipo de registro, lo cual contribuye a una identificación rápida. Esta actividad mejora la presentación, conservación y accesibilidad de la información de los clientes dentro de la empresa.', 1),
(27, 28, 'servicios.php', '', 1),
(28, 30, 'DESARROLLO DE TIPOGRAFÍAS Y SISTEMA GRÁFICO', 'Durante la jornada de viernes, trabajé de manera individual en la definición de las tipografías y en el análisis del sistema gráfico, enfocándome en seleccionar estilos tipográficos adecuados que representen la identidad de la empresa. Asimismo, se realizó una revisión detallada de los elementos gráficos, buscando coherencia y armonía en su aplicación.\r\n\r\nEste proceso permitió alcanzar un avance aproximado del 40% en esta sección del manual de marca, estableciendo una base sólida para continuar con el desarrollo del documento.', 1),
(30, 34, 'Propuesta de Asignación de Clientes por Tipo de Servicio en una Empresa Constructora', 'En el sector de la construcción, la correcta gestión de clientes es fundamental para garantizar una atención eficiente y una adecuada ejecución de los proyectos. Las empresas constructoras reciben diferentes tipos de solicitudes, como elaboración de proyectos, supervisión de obras, consultoría técnica y ejecución de construcciones. Debido a esta diversidad de servicios, resulta necesario establecer un sistema de asignación de clientes según el tipo de servicio requerido.', 1),
(31, 33, 'actualizar servicios.php', 'actualización del archivo servicios.php', 1),
(32, 32, 'INVESTIGACION DE OECE COLSULTOR Y EJECUSION DE OBRAS, REPORTE TRISMESTRAL DE SATISFACCION, SE REALIZO EL DIVIDICO DE REGISTRO DE CLIENTES', 'INVESTIGACIÓN DE OECE CONSULTOR Y EJECUCIÓN DE OBRAS\r\n\r\nSe realizó una investigación sobre OECE Consultor y Ejecución de Obras, con el objetivo de conocer su funcionamiento, servicios ofrecidos y desempeño en el mercado. La empresa se dedica principalmente a la consultoría técnica y ejecución de proyectos de construcción, brindando asesoramiento profesional y soluciones integrales. Durante el análisis se identificó que la empresa mantiene una estructura organizativa adecuada, enfocada en la calidad del servicio y cumplimiento de plazos establecidos en cada obra.\r\n\r\nREPORTE TRIMESTRAL DE SATISFACCIÓN\r\n\r\nSe elaboró el reporte trimestral de satisfacción de los clientes, con la finalidad de evaluar el nivel de conformidad respecto a los servicios brindados. Para ello, se recopilaron opiniones y resultados de encuestas aplicadas a los clientes durante el periodo correspondiente. Los resultados reflejan un nivel de satisfacción favorable, destacando aspectos como la atención al cliente, cumplimiento de tiempos y calidad del servicio. Asimismo, se identificaron oportunidades de mejora en la comunicación y seguimiento post-servicio.\r\n\r\nREGISTRO DE CLIENTES\r\n\r\nSe realizó la división y organización del registro de clientes, clasificándolos según criterios como tipo de servicio, fecha de atención y estado del proyecto. Este proceso permitió mejorar el orden y control de la información, facilitando la búsqueda de datos y el seguimiento de cada cliente. Además, contribuye a una mejor gestión administrativa y toma de decisiones dentro de la empresa.', 1),
(33, 35, 'Continuación del desarrollo de la página web', 'Se dio continuidad al desarrollo de la página web, enfocándose en la mejora de la estructura base del sitio, así como en la organización de sus componentes principales. Se trabajó en la optimización del diseño responsivo, asegurando que la página se adapte correctamente a distintos dispositivos (computadoras, tablets y móviles). Asimismo, se realizaron ajustes en estilos y secciones clave para garantizar una navegación más intuitiva y una experiencia de usuario más fluida.', 1),
(34, 38, 'AJUSTES Y MEJORAS EN LA JERARQUÍA VISUAL DEL MANUAL DE MARCA', 'En el día de hoy se realizaron nuevas modificaciones en el manual de marca, en coordinación con mi compañera Claudia, debido a la falta de una adecuada jerarquía visual en los contenidos. Se llevó a cabo una revisión general de los elementos trabajados, con el objetivo de mejorar su organización y presentación.\r\n\r\nA partir de estos ajustes, se logró ordenar mejor la información y dar mayor claridad a los elementos visuales, permitiendo que el documento tenga una estructura más coherente y fácil de entender.', 1),
(35, 38, '', '', 2),
(37, 41, 'Plantilla', 'El diseño de la planilla estándar de propuesta técnica–económica de AIA Consultores & Constructores tiene como finalidad presentar de manera ordenada y profesional los servicios que la empresa ofrece a un cliente en un proyecto de construcción o consultoría. Este documento permite detallar información importante como los datos del proyecto, el objetivo del servicio, el alcance de las actividades, la metodología de trabajo, el presupuesto económico y las condiciones de pago. De esta forma, la empresa puede explicar claramente su propuesta técnica y el costo del servicio, facilitando la toma de decisiones del cliente y garantizando una presentación formal similar a la utilizada en procesos de licitación.', 1),
(38, 39, 'INFORME SOBRE LA PLANTILLA DE PROPUESTA TÉCNICA – ECONÓMICA', 'INFORME SOBRE LA PLANTILLA DE PROPUESTA TÉCNICA – ECONÓMICA\r\nEl presente informe tiene como finalidad dar a conocer la importancia y estructura de la plantilla de propuesta técnica – económica, la cual es un documento utilizado en empresas, consultoras y procesos de licitación para presentar de manera ordenada un proyecto o servicio.\r\nLa propuesta técnica – económica es un documento que se divide en dos partes importantes. La primera es la propuesta técnica, donde se explica de manera detallada cómo se va a realizar el trabajo, qué métodos se utilizarán, qué recursos se necesitan, el personal encargado y el tiempo de ejecución. También se incluye la experiencia de la empresa o del equipo de trabajo, con el fin de demostrar capacidad para desarrollar el proyecto.\r\nLa segunda parte es la propuesta económica, en la cual se detallan todos los costos del proyecto. Aquí se incluye el costo de materiales, mano de obra, equipos, gastos operativos, impuestos si corresponde y el monto total del servicio o trabajo a realizar. Esta parte es muy importante porque permite al cliente conocer el presupuesto necesario para la ejecución del proyecto.\r\nLa plantilla de propuesta técnica – económica generalmente contiene datos generales como el nombre de la empresa, el nombre del proyecto, el cliente o entidad a la que se dirige y la fecha de presentación. Luego se desarrolla la parte técnica, donde se explica el objetivo del proyecto, la metodología de trabajo, el cronograma de actividades y los recursos necesarios. Después se presenta la parte económica con el detalle de costos y el presupuesto total.\r\nTambién puede incluir condiciones generales como la forma de pago, el tiempo de ejecución del proyecto, la validez de la propuesta y posibles garantías del servicio ofrecido.\r\nLa importancia de esta plantilla radica en que permite organizar la información de manera clara y profesional, facilita la evaluación del proyecto por parte del cliente, ayuda a tomar decisiones correctas y da mayor transparencia en los costos y en la ejecución del trabajo.\r\nEn conclusión, la plantilla de propuesta técnica – económica es una herramienta fundamental en el ámbito empresarial, ya que permite presentar proyectos de forma ordenada, clara y estructurada, garantizando una mejor comunicación entre la empresa y el cliente, además de facilitar la aprobación de los servicios o trabajos propuestos.', 1),
(39, 40, 'seccion de nosotros y servicio diseño de lo segmentos', 'darme un deseño visual', 1),
(41, 37, 'AJUSTES Y MEJORAS EN LA JERARQUÍA VISUAL DEL MANUAL DE MARCA', 'Hoy se avanzó en la realización de algunas modificaciones en el manual de marca, junto con mi compañera Claudia, debido a que se identificó que no existía una adecuada jerarquía visual en los elementos trabajados anteriormente.\r\n\r\nDurante esta actividad, se revisaron y reorganizaron los contenidos, buscando mejorar la claridad, el orden y la presentación de la información. Estos ajustes permitieron lograr una mejor estructura visual, facilitando la comprensión y coherencia del documento.', 1),
(42, 43, 'APLICACIÓN DEL LOGOTIPO Y SISTEMA GRÁFICO', 'Hoy se trabajó en el uso correcto del logotipo y en la aplicación del sistema gráfico de la empresa, en coordinación con mi compañera Claudia. Durante esta actividad, se revisaron los lineamientos establecidos para asegurar que los elementos visuales se utilicen de manera adecuada y mantengan coherencia en todo el documento.\r\n\r\nAsimismo, se realizaron algunas consultas al ingeniero Alex con el fin de resolver dudas y asegurar que el trabajo se esté desarrollando correctamente según los criterios establecidos. Este proceso permitió mejorar la precisión y calidad en la aplicación de la identidad visual.', 1),
(43, 44, 'SE REALIZO UN INFORME PARA EL AREA DE DISEÑO PARA QUE PUEDAN REALIZAR FLAYERS ALUCIVOS POR EL DIA DEL TRABAJADOR', 'Se elaboró un informe dirigido al área de diseño gráfico con la finalidad de coordinar la creación de flyers alusivos al Día del Trabajador, a celebrarse el 1 de mayo. Este documento tiene como propósito orientar el desarrollo de piezas gráficas que transmitan un mensaje de reconocimiento, agradecimiento y valoración hacia los trabajadores, destacando su esfuerzo, compromiso y aporte al crecimiento de la empresa.\r\nAsimismo, se estableció que los diseños deben incluir el nombre de la empresa AIA Consultores y Constructores, así como mensajes claros y llamativos que refuercen la identidad institucional. Los flyers deberán presentar un estilo moderno, creativo y visualmente atractivo, utilizando colores corporativos e imágenes relacionadas al ámbito laboral y al rubro de la construcción, con el fin de generar mayor impacto en el público.\r\nDe igual manera, se indicó que el contenido de los flyers debe estar orientado tanto al agradecimiento como a la difusión publicitaria, permitiendo fortalecer la presencia de la empresa en redes sociales como Facebook e Instagram. En ese sentido, se sugirió incluir frases representativas como feliz Día del Trabajador, gracias por su esfuerzo y dedicación, y construimos juntos un mejor futuro.\r\nFinalmente, se solicitó al área de diseño la entrega de varias propuestas en formato digital, listas para su publicación y adaptación a diferentes plataformas. Con esta iniciativa, se busca fortalecer la imagen corporativa, mejorar la comunicación institucional y resaltar la importancia del trabajo como base fundamental del desarrollo organizacional.', 1),
(44, 45, 'Actualización de contenido por el Día del Trabajador', 'Modificacion de la Pagina Por el dia del Trabajador', 1),
(45, 46, 'informo y apoyo tecnico de material dia del trabajo', 'se creo un informe de para las diseño grafico como tambien los de sistema para el dia de ltrabajador como se podria remodelar y diseñar en este dia festival miuy importante a nivel nacional', 1),
(46, 47, 'Animación de imágenes de fondo en la página de inicio', 'Se implementaron animaciones en las imágenes de fondo de la página principal, con el objetivo de mejorar la estética y generar una experiencia más dinámica e interactiva para el usuario. Estas animaciones fueron desarrolladas cuidando el rendimiento del sitio, evitando sobrecargar la página y manteniendo tiempos de respuesta adecuados.', 1),
(47, 42, 'Integración de imágenes en la sección de inicio', 'Se llevó a cabo la incorporación de imágenes de prueba en la página principal, seleccionando recursos visuales acordes a la identidad del proyecto. Estas imágenes fueron solo de prueba para ver tiempos de carga y ver su calidad visual. Además, se configuraron adecuadamente para que se adapten a diferentes resoluciones de pantalla, contribuyendo a una presentación más profesional y atractiva del sitio web.', 1),
(48, 42, 'Integración de código de compañeros', 'Se realizó la revisión, depuración e integración del código desarrollado por otros miembros del equipo. Este proceso incluyó la validación de compatibilidad entre módulos, la resolución de posibles conflictos y la unificación de estilos y estructuras. Como resultado, se logró consolidar un entorno de desarrollo más estable, facilitando el trabajo colaborativo y asegurando la coherencia del proyecto.', 2),
(49, 42, 'Presentación de primeras vistas web a gerencia', 'Se preparó una presentación de los primeros avances visuales del sitio web, la cual fue expuesta ante la gerencia. Durante esta actividad se mostraron las principales funcionalidades implementadas, el diseño de la página de inicio y la estructura general del sistema. Asimismo, se recogieron observaciones y sugerencias por parte de los directivos, las cuales servirán como base para futuras mejoras y ajustes del proyecto.', 3),
(50, 50, 'Evento de confraternización por el Día del Trabajador', 'Se participó de un evento de integración por el Día del Trabajador, el cual consistió en una parrillada con el equipo. Esta actividad permitió fortalecer la comunicación, mejorar las relaciones interpersonales y fomentar un ambiente laboral positivo, lo cual repercute directamente en la productividad y el trabajo en equipo.', 1),
(51, 51, 'Identificación y corrección de bug de actualización de página', 'Inicialmente, se analizó el comportamiento de la aplicación de informes, identificando que los cambios realizados no se reflejaban de forma inmediata en la interfaz. Se procedió a revisar el flujo de ejecución del código, así como la gestión de la salida y la interacción entre el cliente y el servidor en PHP.\r\n\r\nSe detectó que el problema estaba relacionado con el manejo inadecuado de la salida y la falta de actualización forzada de la vista. Como parte de la solución, se implementaron ajustes en el control del flujo, incluyendo el uso de técnicas como el buffer de salida (ob_start) y la correcta gestión de redirecciones o recarga de la página.\r\n\r\nFinalmente, se realizaron pruebas para verificar que la información se actualizara correctamente tras cada acción, asegurando una experiencia de usuario consistente y sin necesidad de recargar manualmente la página.\r\n\r\nResultado: El problema fue corregido exitosamente, logrando que los cambios se reflejen de manera inmediata en la interfaz del usuario.', 1),
(52, 54, 'logros de los integrantes de la empresa ', 'sea realizo un pptx de los logros mas resaltantes de la empresa para sus aporte ', 1),
(53, 53, 'Sección Nosotros', 'retoques', 1),
(54, 56, 'SE REALIZO UN FORMATO DE ENCUESTA PARA LA EMPRESA, POR ULTRIMO SE HISO ALGUNOS REGISTROS ', 'ELABORACIÓN DE FORMATO DE ENCUESTA PARA LA EMPRESA\r\n\r\nSe realizó la elaboración de un formato de encuesta con el objetivo de recopilar información relevante sobre la percepción de los clientes y colaboradores respecto a los servicios brindados por la empresa. Para ello, se diseñó una estructura clara y ordenada, incorporando preguntas específicas que permiten evaluar aspectos como la calidad del servicio, el nivel de satisfacción, la atención recibida y posibles sugerencias de mejora. Este formato fue desarrollado considerando la facilidad de aplicación y comprensión por parte de los encuestados, lo que garantiza la obtención de información más precisa y útil. La implementación de esta herramienta permitirá analizar resultados, identificar fortalezas y debilidades, y apoyar en la toma de decisiones orientadas al mejoramiento continuo dentro de AIA Consultores y Constructores.\r\n\r\nREGISTRO DE INFORMACIÓN\r\n\r\nPor último, se realizaron diversos registros de información relacionados con las actividades ejecutadas, con la finalidad de mantener un control ordenado, actualizado y confiable de los procesos administrativos. Esta actividad incluyó el ingreso de datos en formatos establecidos, asegurando que la información quede correctamente documentada y disponible para su consulta cuando sea requerida. Asimismo, estos registros permiten dar seguimiento a las actividades realizadas, evitar pérdidas de información y facilitar la elaboración de reportes. De esta manera, se contribuye a una gestión más eficiente, organizada y transparente dentro de la empresa AIA Consultores y Constructores.', 1),
(55, 61, 'Correccion de la base de datos', 'El día lunes realicé una corrección en la base de datos del sistema, donde agregué una nueva columna para el estado de los proyectos, permitiendo identificar si un proyecto se encuentra “Activo” o “Inactivo”. Esta modificación se hizo con la finalidad de mejorar el control y la organización de la información dentro del sistema.\r\n\r\nDespués de realizar la actualización en la base de datos, también trabajé en la vista de proyectos de la página web. Se configuró la visualización para que únicamente se muestren los últimos 10 proyectos registrados, ordenándolos desde el proyecto más reciente hasta el más antiguo. Con ello, la interfaz quedó más ordenada y facilita una mejor visualización de la información para los usuarios.', 1),
(56, 58, 'MODIFICACIONES Y COMPLEMENTACIÓN DE LOS ELEMENTOS DE LA MARCA', 'Hoy se realizaron algunas modificaciones y la complementación de los contenidos faltantes en el manual de marca, específicamente en la sección de elementos de la marca. Durante esta actividad, se revisaron y ajustaron los aspectos necesarios para lograr mayor claridad, orden y coherencia en la información presentada.\r\n\r\nEste avance permitió completar y fortalecer esta parte del documento, asegurando que los elementos de la marca estén correctamente definidos y estructurados.', 1),
(57, 48, 'Evento de confraternización por el Día del Trabajador', 'Se participó de un evento de integración por el Día del Trabajador, el cual consistió en una parrillada con el equipo. Esta actividad permitió fortalecer la comunicación, mejorar las relaciones interpersonales y fomentar un ambiente laboral positivo, lo cual repercute directamente en la productividad y el trabajo en equipo', 1),
(58, 70, 'Evento de confraternización por el Día del Trabajador', 'Se participó de un evento de integración por el Día del Trabajador, el cual consistió en una parrillada con el equipo. Esta actividad permitió fortalecer la comunicación, mejorar las relaciones interpersonales y fomentar un ambiente laboral positivo, lo cual repercute directamente en la productividad y el trabajo en equipo.', 1),
(59, 71, 'logros y reconocimiento informe ', 'Se reconoce al equipo de Diseño Gráfico por su creatividad, dedicación y por representar con orgullo los valores de nuestra organización durante el presente mes. Se reconoce al equipo de Ingeniería de Software por su innovación, trabajo en equipo y por llevar el producto de la organización al siguiente nivel durante el presente mes. Los logros alcanzados durante este mes por los equipos de Diseño Gráfico e Ingeniería de Software reflejan el alto nivel de compromiso, profesionalismo y capacidad técnica que caracteriza a nuestra organización. Cada entrega, cada innovación y cada esfuerzo colectivo contribuye directamente al crecimiento y consolidación institucional.\r\nEste informe es un reconocimiento formal a las personas que, con su trabajo diario, hacen posible el avance de nuestra organización\r\n', 1),
(60, 64, 'Sección Nosotros', 'arreglos ', 1),
(61, 63, 'EL MEJORADO DE LA MISION Y VISION, AVANSE DE LA CARTA DE PRESENTACION', 'MEJORAMIENTO DE LA MISIÓN Y VISIÓN\r\n\r\nSe realizó el mejoramiento de la misión y visión de la empresa, con el objetivo de definir de manera más clara su propósito, dirección y proyección a futuro. En este proceso se revisaron y ajustaron los enunciados para que reflejen adecuadamente la identidad institucional, los valores organizacionales y el enfoque estratégico de AIA Consultores y Constructores. La actualización permitió lograr una redacción más precisa, coherente y alineada con las actividades que desarrolla la empresa, facilitando su comprensión tanto para el equipo interno como para clientes y aliados. Esta mejora contribuye a fortalecer la cultura organizacional y a orientar las acciones hacia el cumplimiento de objetivos a corto y largo plazo.\r\n\r\nAVANCE DE LA CARTA DE PRESENTACIÓN\r\n\r\nSe realizó el avance en la elaboración de la carta de presentación corporativa, desarrollando y organizando los principales contenidos que describen a la empresa. Durante este proceso se trabajó en la estructuración del documento, incluyendo información sobre los servicios ofrecidos, experiencia, fortalezas y enfoque profesional. Este avance permite contar con una base sólida para la presentación formal de AIA Consultores y Constructores ante clientes potenciales y otras entidades, contribuyendo a mejorar la imagen institucional y apoyar en futuras gestiones comerciales.', 1),
(62, 74, 'Desarrollo de página de noticias con integración API', 'Implementación de la página principal de noticias mediante integración con servicios API para la obtención dinámica de contenido. Se desarrolló la lógica de consumo de datos, renderización de noticias, filtrado de información y actualización automática del contenido. También se trabajó en la optimización de la experiencia de usuario mediante una interfaz intuitiva, adaptable y de rápida carga.', 1),
(63, 74, 'Desarrollo de página de detalles de noticia', 'Desarrollo de la sección de visualización detallada de noticias, permitiendo mostrar información completa de cada publicación, incluyendo título, contenido, imágenes, fecha de publicación, autor y elementos multimedia complementarios. Se implementaron funcionalidades de navegación y diseño responsivo para asegurar una correcta visualización en distintos dispositivos y mejorar la interacción del usuario con la plataforma.', 2),
(64, 57, 'Estructuración de base de datos para noticias', 'Análisis, diseño y organización de la arquitectura de la base de datos destinada a la gestión de noticias dentro de la plataforma. Se definieron tablas, relaciones y estructuras para almacenar información relacionada con noticias, categorías, autores, etiquetas, imágenes y estados de publicación. Además, se optimizó la integridad y escalabilidad de la información para garantizar un manejo eficiente de los datos y facilitar futuras ampliaciones del sistema.', 1),
(65, 62, 'ñp', '', 1),
(66, 75, 'Hola benas noches.', '', 1),
(67, 72, 'correcion de la tabla proyecto y equipo', 'El día martes se realizaron modificaciones en las tablas de “Proyectos” y “Equipo” dentro de la base de datos, con el objetivo de mejorar la estructura y organización de la información utilizada en el sistema. Estas modificaciones ayudaron a optimizar el funcionamiento de algunas secciones de la página web.\r\n\r\nDurante el desarrollo también se presentó un problema en las vistas de la sección de proyectos, específicamente relacionado con el diseño en CSS. Algunas partes de la interfaz no se visualizaban correctamente, por lo que se revisó y corrigió el código de estilos hasta lograr que la página tuviera una mejor apariencia y funcionamiento en la vista de proyectos.', 1),
(68, 73, '“Presentación y Validación del Manual de Marca y Desarrollo de Material Publicitario”', 'Se realizó la presentación formal juntamente con la compañera Claudia , del manual de marca de la empresa ante el gerente general, con la finalidad de obtener su validación y aprobación. Paralelamente, el documento fue remitido al Ing. Víctor y al Lic. David para su respectiva revisión técnica y emisión de observaciones que contribuyan a su mejora.\r\n\r\nAsimismo, como parte de las actividades desarrolladas, se llevó a cabo el diseño de un flyer publicitario del servicio de topografía, empleando la herramienta Adobe Illustrator, considerando criterios de composición visual, jerarquía de información e identidad corporativa.', 1),
(69, 78, 'Informe conmemorativo para el dia de la madre ', 'El presente informe tiene como finalidad solicitar el apoyo del área de diseño gráfico para la elaboración de material publicitario con motivo de la celebración del Día de la Madre. Esta fecha representa una oportunidad importante para fortalecer la imagen institucional de la empresa y transmitir un mensaje de reconocimiento y gratitud hacia las madres. Desarrollar piezas publicitarias creativas y atractivas que permitan difundir un saludo institucional por el Día de la Madre, resaltando los valores de respeto, gratitud y reconocimiento hacia todas las madres.', 1),
(70, 76, 'SE REALIZO EL TERMINADO DE CARTA DE PPRESENTACION EN DOS MODELO CANVA Y WORD', 'TERMINACIÓN DE CARTA DE PRESENTACIÓN EN DOS MODELOS (CANVA Y WORD)\r\n\r\nSe realizó la culminación de la carta de presentación corporativa de la empresa, desarrollándola en dos formatos distintos: Canva y Word, con la finalidad de contar con herramientas versátiles que se adapten a diferentes contextos de uso. Para ello, se revisó y consolidó toda la información institucional, asegurando que el contenido sea claro, coherente y representativo de los servicios, experiencia y propuesta de valor de AIA Consultores y Constructores.\r\n\r\nEl modelo elaborado en Canva fue diseñado con un enfoque más visual y moderno, incorporando elementos gráficos, tipografías adecuadas y colores institucionales que permiten una presentación más atractiva, ideal para envíos digitales o presentaciones a clientes. Por otro lado, el formato en Word se estructuró de manera más formal y técnica, facilitando su edición, impresión y adaptación para documentos oficiales o procesos administrativos.\r\n\r\nDurante este proceso también se cuidó la correcta organización de la información, incluyendo la descripción de la empresa, los servicios ofrecidos, fortalezas, experiencia y datos de contacto, logrando un documento completo y bien estructurado. La elaboración de ambos formatos permite mejorar la imagen corporativa y brinda mayor flexibilidad al momento de presentar la empresa ante distintos públicos.\r\nEsta actividad contribuye significativamente al fortalecimiento de la comunicación institucional, facilitando la presentación profesional de la empresa y apoyando en estrategias comerciales, captación de clientes y posicionamiento de AIA Consultores y Constructores en el mercado.', 1),
(71, 77, ' feliz dia de la madre index.php', 'barra para dia de la madre', 1),
(72, 79, 'correcion de errores de equipo y proyecto', 'El día miércoles se realizaron varias correcciones y mejoras en las vistas de las secciones “Equipo” y “Proyectos” de la página web. Se trabajó principalmente en la parte visual, mejorando el diseño y presentación de los títulos de ambas secciones para que la interfaz tenga una apariencia más ordenada y profesional.\r\nTambién se realizaron correcciones en la tabla de proyectos, ya que existía un error donde los proyectos que estaban marcados como “Inactivos” seguían apareciendo en la vista principal de la página. Después de revisar el código y las consultas realizadas a la base de datos, se logró corregir correctamente este problema para que únicamente se muestren los proyectos activos.\r\nAdemás, se agregaron dos nuevas columnas en la tabla “Equipo”, correspondientes a “Celular” y “Facebook”, con la finalidad de almacenar más información de cada integrante. Finalmente, también se mejoró la vista de la sección “Equipo”, logrando una mejor organización y presentación de los datos dentro de la página web.', 1),
(73, 80, 'CORRECCIONES Y AJUSTES DEL MANUAL DE MARCA', 'Hoy se realizaron correcciones y ajustes en el manual de marca de acuerdo con las recomendaciones brindadas por el equipo de trabajo. Durante esta actividad, se revisaron distintos apartados del documento con el fin de mejorar la organización, coherencia visual y presentación de la información.\r\nAsimismo, se agregaron colores complementarios para fortalecer la identidad visual de la empresa y lograr una mejor armonía en la composición gráfica del manual. Estos cambios permitieron mejorar la calidad y presentación general del documento.', 1),
(74, 81, 'Estructuración y desarrollo de eventos especiales', 'Planificación, análisis y desarrollo de funcionalidades orientadas a la gestión y publicación de eventos especiales dentro de la plataforma. Se definieron estructuras para el registro de eventos, fechas, descripciones, imágenes y contenido asociado, además de implementar interfaces dinámicas para la presentación visual de los eventos y su correcta administración.', 1),
(75, 84, 'partida doble y libreto guion ', 'se creo documento en excel sobre la partida doble y tambien libreto para la bocina para sacar afuera del  local ', 1),
(76, 82, 'EL INTENTO DE REGISTRO EN EL LIBRO DIARIO CONTABLE DEL MES DE ABRIL AÑO 2026', 'INTENTO DE REGISTRO EN EL LIBRO DIARIO CONTABLE – ABRIL 2026\r\n\r\nSe realizó el intento de registro de las operaciones correspondientes al mes de abril del año 2026 en el libro diario contable, con el objetivo de organizar y registrar de manera cronológica las transacciones financieras de la empresa. Durante este proceso se revisaron documentos como facturas, comprobantes y otros registros contables necesarios para el correcto ingreso de la información.\r\n\r\nAsimismo, se verificó la clasificación adecuada de las cuentas contables y el orden de las operaciones realizadas, permitiendo reforzar el conocimiento sobre el manejo del libro diario y los procedimientos contables básicos. Esta actividad contribuye al fortalecimiento del control financiero y administrativo dentro de AIA Consultores y Constructores, facilitando una mejor organización de la información económica de la empresa.', 1),
(77, 86, 'Integración y unificación del desarrollo del equipo', 'Coordinación e integración de los diferentes módulos desarrollados por los integrantes del equipo de trabajo, realizando procesos de validación, compatibilidad y ajuste de funcionalidades. Se ejecutaron pruebas de integración para asegurar la estabilidad del sistema, la correcta comunicación entre componentes y la uniformidad del desarrollo tanto a nivel funcional como visual.', 1),
(78, 85, 'corregi estructuta ', 'El día jueves se realizaron correcciones en la estructura de las secciones “Equipo” y “Proyectos”, reorganizando y adaptando el código en HTML y PHP para mejorar el funcionamiento y la estructura de la página web. Estas modificaciones ayudaron a que ambas secciones tengan una mejor organización y un correcto funcionamiento dentro del sistema.\r\n\r\nAdemás, acompañé al ingeniero a realizar la revisión de un proyecto relacionado con el hospedaje, donde se pudo observar y verificar algunos aspectos del trabajo realizado. Esta actividad permitió conocer mejor el avance y la forma en que se desarrollan los proyectos de la empresa.\r\n\r\nFinalmente, se ingresaron datos reales de la empresa en la sección “Equipo”, agregando información actualizada de los integrantes para que la página web cuente con contenido más completo y realista.', 1),
(79, 87, 'AVANCE EN EL DISEÑO DE FLYER PUBLICITARIO Y REVISIÓN DEL MANUAL DE MARCA', 'Durante la jornada laboral se realizó el avance del 50% en el diseño del flyer publicitario de la empresa, desarrollando la estructura gráfica, distribución de elementos, selección de colores corporativos y organización de la información correspondiente al servicio. Asimismo, se trabajó en la adaptación del diseño de acuerdo con la identidad visual establecida por la empresa.\r\n\r\nSin embargo, el flyer no logró ser culminado en su totalidad debido a que se llevó a cabo una reunión con el equipo de trabajo para la presentación del manual de marca institucional. En dicha reunión participaron los integrantes del área correspondiente, quienes realizaron diversas observaciones, recomendaciones y aportes orientados a mejorar la estructura, contenido y lineamientos gráficos del manual, con la finalidad de optimizar su presentación final y asegurar el correcto uso de la identidad corporativa de la empresa.', 1),
(80, 89, 'Partida doble ', 'se registro todo los recibos que encontramos o que están registrado en el folder lo cual se termino todo hasta la partida doble y solo faltaria completas con sus respectivos codigos de cada uno de los articulos  y tambien las cuentas con lo cual se estan pagando si es en cuenta corriente o si es al contado con tarjeta de credito o otro metodo. si es de una empresa que tambien brinda dicha informacion ', 1),
(81, 92, 'Ajustes Finales y Desarrollo de Piezas Gráficas Corporativas', 'Se realizaron las correcciones y ajustes del Manual Corporativo de acuerdo con las observaciones y recomendaciones brindadas durante la reunión realizada el día anterior, mejorando aspectos relacionados con la organización visual, contenido y presentación gráfica del documento para su entrega final. Asimismo, se elaboró el calendario de cumpleaños institucional de la empresa. De igual manera, se culminó el diseño del flyer publicitario que había quedado avanzado en un 50% el día anterior, finalizando la composición gráfica y organización de contenidos para su entrega final.', 1),
(82, 94, 'elaboracion de manual de marca', 'hoy finalizamos en la elaboracion del manual de marca', 1),
(83, 57, 'Estructuración de base de datos para equipos y proyectos', 'Diseño y desarrollo de la estructura de base de datos orientada a la administración de equipos de trabajo y proyectos. Se establecieron relaciones entre usuarios, roles, proyectos, actividades y estados de avance, permitiendo una gestión organizada y centralizada de la información. Asimismo, se consideraron criterios de seguridad, rendimiento y facilidad de mantenimiento para asegurar la correcta operatividad del sistema.', 2),
(84, 86, 'Presentación del avance del proyecto a gerencia (70%)', 'Elaboración y exposición de un informe de avance del proyecto, alcanzando aproximadamente el 70% de desarrollo. Durante la presentación se mostraron las funcionalidades implementadas, avances técnicos, estructura general del sistema, resultados obtenidos y próximos objetivos de desarrollo. Asimismo, se atendieron observaciones y recomendaciones por parte de gerencia para la continuidad y mejora del proyecto.', 2),
(85, 99, 'PLAN DE PROCEDIMIENTO ', 'El presente Plan de Procedimiento Administrativo tiene como finalidad establecer lineamientos claros para organizar, coordinar y controlar las actividades administrativas dentro de la empresa AIA Consultores & Constructores. En una empresa del sector de consultoría y construcción es fundamental contar con procedimientos definidos que permitan desarrollar las actividades de manera ordenada y eficiente.', 1);
INSERT INTO `informe_detalles` (`id_detalle`, `id_informe`, `titulo_actividad`, `descripcion_actividad`, `orden`) VALUES
(86, 97, 'GUÍA DE PROCEDIMIENTOS ADMINISTRATIVOS (LEGADO)', 'GUÍA DE PROCEDIMIENTOS ADMINISTRATIVOS (LEGADO)\r\n\r\nSe realizó el desarrollo y revisión de la guía de procedimientos administrativos (legado), con el objetivo de recopilar y organizar los procesos administrativos utilizados anteriormente dentro de la empresa. Esta guía permite documentar de manera ordenada las funciones, actividades y procedimientos que se ejecutan en las diferentes áreas, facilitando su comprensión y correcta aplicación.\r\n\r\nAsimismo, el documento sirve como una herramienta de apoyo para mantener la continuidad de los procesos administrativos, conservar la información institucional y orientar al personal en el desarrollo de sus funciones. Durante esta actividad se revisaron procedimientos relacionados con registros documentarios, control administrativo, atención de trámites y manejo de información interna.\r\n\r\nLa elaboración de esta guía contribuye a mejorar la organización, optimizar los procesos y fortalecer la gestión administrativa dentro de AIA Consultores y Constructores, permitiendo contar con un respaldo documentado de las actividades y procedimientos implementados en la empresa.', 1),
(87, 100, 'Desarrollo de la Vista de contacto', 'Durante esta jornada se desarrollo, la implementación de la vista de contacto con la implementación de una pantalla interactiva. La interfaz permite al usuario alternar entre ver datos de comunicación directa o la ubicación geográfica sin abandonar la página, optimizando la experiencia del usuario tanto para consultas rápidas como para visitas presenciales.', 1),
(88, 101, 'Estructuración de arquitectura para gestión web', 'Se realizó el diseño y definición de la arquitectura del sistema web, estableciendo la organización de módulos, componentes y flujos de información necesarios para garantizar un funcionamiento eficiente, escalable y seguro. Se definieron las capas de presentación, lógica de negocio y acceso a datos, así como la integración entre servicios y tecnologías, permitiendo una estructura ordenada que facilite el mantenimiento, la actualización y el crecimiento futuro de la plataforma.', 1),
(89, 103, 'Correcciones Finales del Manual Corporativo y Desarrollo de Material Publicitario', 'Hoy se realizó la última modificación del Manual Corporativo, tomando en cuenta algunas recomendaciones y observaciones brindadas previamente, con el fin de mejorar la presentación y organización del documento final. Asimismo, se elaboró una presentación en diapositivas en PowerPoint junto con la compañera Claudia, destinada a la exposición del manual. Finalmente, se diseñó un post publicitario para Facebook, considerando la identidad visual y los colores corporativos de la empresa.', 1),
(90, 108, 'libreto de audio ', 'se creo un libreto sobre para llamar atencion al cliente y tambien podemos aprecio que se saco los respectivos audios y mas adelante crea mas libretos y guiones o tambien centrarnos profundamente respecto al tema ', 1),
(91, 106, 'LA ELABORACION DEL GUION PARA LA PUBLICIDAD EN PALANTE EN LA EMPRESA', 'ELABORACIÓN DEL GUION PARA LA PUBLICIDAD EN PARLANTE DE LA EMPRESA\r\n\r\nSe realizó la elaboración del guion para la publicidad en parlante de la empresa, con la finalidad de promover los servicios y fortalecer la imagen corporativa de AIA Consultores y Constructores. Durante esta actividad se desarrolló un contenido claro, dinámico y llamativo, orientado a captar la atención del público y transmitir de manera efectiva la información más importante sobre la empresa.\r\n\r\nEl guion fue estructurado considerando un lenguaje adecuado y fácil de comprender, incluyendo mensajes relacionados con los servicios ofrecidos, asesorías, proyectos de construcción y compromiso profesional de la empresa. Asimismo, se buscó generar mayor interés en los clientes potenciales y mejorar la difusión de la marca mediante una comunicación más atractiva.\r\n\r\nEsta actividad contribuye al fortalecimiento de las estrategias de publicidad y marketing de la empresa, permitiendo una mejor promoción de sus servicios y una mayor cercanía con el público.', 1),
(92, 107, 'equipo.php', 'lenar el equipo.php', 1),
(93, 102, 'correcion de secion equipos', 'El día lunes se realizaron correcciones en la sección “Equipo” de la página web, donde se agregaron las fotografías de los usuarios que aún faltaban completar dentro del sistema. Con ello, la información del personal quedó más completa y mejor presentada visualmente.\r\n\r\nTambién se eliminó el botón de “Twitter” de la vista de equipo, debido a que no era necesario para la información que maneja actualmente la empresa. Esto ayudó a que la interfaz quede más limpia y ordenada.\r\n\r\nFinalmente, acompañé al ingeniero a realizar la toma de medidas de un hospedaje, donde también se elaboró un croquis del lugar para tener una mejor referencia de la distribución y dimensiones del proyecto. Esta actividad permitió apoyar en el trabajo de campo y conocer más sobre el levantamiento de información para futuros proyectos.', 1),
(94, 109, 'correcion de tabla equipos', 'El día lunes se realizaron correcciones en la sección “Equipo” de la página web, donde se agregaron las fotografías de los usuarios que aún faltaban completar dentro del sistema. Con ello, la información del personal quedó más completa y mejor presentada visualmente.\r\n\r\nTambién se corrigieron algunos errores en la vista de “Equipo”, mejorando la organización y visualización de la información para que la página tenga un mejor funcionamiento y una apariencia más ordenada. Además, se eliminó el botón de “Twitter” debido a que no era necesario dentro de la información mostrada por la empresa.\r\n\r\nFinalmente, acompañé al ingeniero a realizar la toma de medidas de un hospedaje, donde también se elaboró un croquis del lugar para tener una mejor referencia de la distribución y dimensiones del proyecto. Esta actividad permitió apoyar en el trabajo de campo y conocer más sobre el levantamiento de información para futuros proyectos.', 1),
(95, 113, 'Desarrollo de conexión a base de datos y control de permisos', 'Se implementó la conexión entre la aplicación web y la base de datos mediante configuraciones seguras y mecanismos de autenticación adecuados, asegurando una comunicación estable y eficiente para las operaciones del sistema. Además, se desarrolló el control de permisos y validaciones de acceso, permitiendo restringir funcionalidades y recursos según los roles definidos, fortaleciendo la seguridad y el control de acceso dentro de la plataforma.', 1),
(96, 112, 'Desarrollo de la vista de Asesoría de Tesis', 'Durante esta jornada se desarrolló la vista correspondiente al servicio de Asesoría de Tesis, realizando la actualización e implementación de la información requerida para su correcta visualización dentro del sistema web. Asimismo, se organizó el contenido de manera estructurada con el fin de mejorar la presentación y experiencia del usuario.', 1),
(97, 101, 'Desarrollo de tablas para usuarios y roles', 'Se desarrolló la estructura de base de datos correspondiente a la gestión de usuarios y roles, creando tablas relacionales orientadas al almacenamiento seguro y organizado de la información. Se definieron campos, claves primarias y foráneas, restricciones y relaciones necesarias para administrar perfiles, credenciales y niveles de acceso dentro del sistema, garantizando integridad de datos y una correcta administración de permisos según el tipo de usuario.', 2),
(98, 113, 'Desarrollo de login', 'Se implementó un módulo de autenticación básica para el acceso de usuarios al sistema web, permitiendo el inicio de sesión mediante validación de credenciales registradas en la base de datos. El desarrollo incluyó formularios de acceso, verificación de usuario y contraseña, manejo de sesiones y validación de permisos según el rol asignado, garantizando un acceso seguro y controlado a las funcionalidades de la plataforma.', 2),
(99, 118, 'Atencion al cliente ', 'la atencion de cliente fue intermedio clave para que fue, ahora con el nuevo documento para que este puede conllevar a la empresa mas adelante en su trayecto y mejora constante todo el equipo fue clave para la realizacion ', 1),
(100, 117, 'Sección Nosotros', '', 1),
(101, 116, 'INCORPORACIÓN DE PROTOCOLO CREADO EN LA EMPRESA, MANUAL DE ATENCIÓN AL CLIENTE ACTUALIZADO', 'INCORPORACIÓN DE PROTOCOLO CREADO EN LA EMPRESA\r\n\r\nSe realizó la incorporación del protocolo creado en la empresa, con la finalidad de establecer normas y procedimientos claros para el desarrollo adecuado de las actividades internas. Este protocolo permite organizar mejor las funciones, definir responsabilidades y asegurar que los procesos se realicen de manera ordenada y eficiente dentro de AIA Consultores y Constructores.\r\n\r\nAsimismo, la implementación de este documento contribuye a mejorar la coordinación entre las áreas, reducir errores en los procedimientos y fortalecer el cumplimiento de las actividades establecidas. La incorporación del protocolo también ayuda a mantener una mejor organización administrativa y operativa dentro de la empresa.\r\n\r\nMANUAL DE ATENCIÓN AL CLIENTE ACTUALIZADO\r\n\r\nSe trabajó en la elaboración del manual de atención al cliente, documento orientado a establecer pautas y procedimientos para brindar una atención adecuada y de calidad a los usuarios. Durante esta actividad se desarrollaron lineamientos relacionados con la comunicación, trato cordial, solución de consultas y seguimiento de requerimientos de los clientes.\r\n\r\nEste manual permite orientar al personal sobre la forma correcta de interactuar con los clientes, mejorando la imagen institucional y fortaleciendo la confianza hacia la empresa. Además, contribuye a ofrecer un servicio más eficiente, organizado y profesional dentro de AIA Consultores y Constructores.', 1),
(102, 120, 'Corrección de Errores en la Base de Datos', 'Durante esta jornada, se realizó la corrección y actualización de datos en la base de datos del sistema, verificando la integridad y consistencia de la información almacenada para garantizar el correcto funcionamiento de la aplicación web.', 1),
(103, 122, 'Desarrollo final de página de inicio', 'Se realizó la etapa final de desarrollo y ajuste de la página de inicio del sitio web, optimizando la estructura visual, distribución de contenidos y elementos interactivos para mejorar la experiencia del usuario. Asimismo, se efectuaron correcciones de diseño, adaptación responsiva para diferentes dispositivos y validaciones funcionales, garantizando una presentación clara, moderna y alineada con los objetivos de la plataforma.', 1),
(104, 119, 'revición de informes', 'El día miércoles revisé los informes realizados por mis compañeros, verificando la estructura, redacción y algunos detalles para mantener una mejor organización en los trabajos desarrollados durante las prácticas.\r\n\r\nDespués, descargué un video que será utilizado en la página web de la empresa. Posteriormente, realicé la compresión del archivo para reducir su tamaño y optimizar su carga dentro del sitio web, permitiendo un mejor rendimiento y visualización.\r\n\r\nFinalmente, subí mis archivos de trabajo a una carpeta compartida en Drive, con la finalidad de integrar mi avance con el trabajo realizado por los demás compañeros. Esto permitió mantener toda la información organizada y centralizada para un mejor trabajo en equipo.', 1),
(105, 125, 'FINALIZACION DE LA PAGINA WEB', 'Durante esta jornada, se culminó el desarrollo de la página web, dejando implementadas y operativas las funcionalidades principales del sistema. Asimismo, se planificó para la siguiente semana el desarrollo de un dashboard administrativo, el cual permitirá gestionar y actualizar la información del sitio web de manera dinámica, sin necesidad de modificar directamente el código fuente de la página.', 1),
(106, 126, 'Unión final de desarrollos distintos', 'Se realizó la integración final de los diferentes módulos y desarrollos del sistema, unificando funcionalidades, estructuras y configuraciones para asegurar el correcto funcionamiento conjunto de la plataforma. Durante esta etapa se verificó la compatibilidad entre componentes, se corrigieron inconsistencias detectadas y se ajustaron parámetros necesarios para garantizar estabilidad y continuidad operativa.', 1),
(107, 127, 'RESUMEN GENERAL DE ACTIVOS', 'El proceso de inventario realizado representa un avance significativo en la organización patrimonial de la empresa. Contar con este registro detallado facilita la toma de decisiones, previene pérdidas, optimiza el uso de recursos y fortalece el control interno. Como parte del proceso de organización y control patrimonial de la empresa, se realizó un inventario exhaustivo de todos los activos fijos. Inicialmente se detectó que muchos equipos, muebles y herramientas no contaban con registro formal.', 1),
(108, 123, 'SE ELABORO UNA NOTICIA PARA LA PAGINA,TAMBIEN SE REALIZO GUION DE VOZ AIA CONSULTORES Y CONSTRUCTORES', 'ELABORACIÓN DE NOTICIA PARA LA PÁGINA\r\n\r\nSe elaboró una noticia informativa para la página de la empresa, con el objetivo de mantener actualizado el contenido y brindar información relevante a los clientes y público en general. Durante esta actividad se desarrolló la redacción de la noticia considerando una estructura clara y ordenada, incluyendo título, contenido principal y detalles relacionados con las actividades o servicios de AIA Consultores y Constructores.\r\n\r\nAsimismo, se buscó utilizar un lenguaje formal y atractivo que permita captar la atención de los lectores y fortalecer la presencia digital de la empresa. La publicación de este tipo de contenido contribuye a mejorar la comunicación institucional, generar mayor interacción con el público y transmitir una imagen más profesional y activa de la empresa.\r\n\r\nELABORACIÓN DE GUION DE VOZ – AIA CONSULTORES Y CONSTRUCTORES\r\n\r\nTambién se realizó la elaboración del guion de voz para AIA Consultores y Constructores, con la finalidad de crear un mensaje claro, dinámico y llamativo para la difusión de los servicios de la empresa. El guion fue desarrollado considerando una adecuada estructura de presentación, incorporando información sobre los servicios, asesorías y compromiso profesional de la empresa.\r\n\r\nDurante esta actividad se trabajó en la redacción de frases precisas y fáciles de comprender, buscando transmitir confianza y captar el interés del público. Este material puede ser utilizado en publicidad por parlantes, videos promocionales o contenido audiovisual, contribuyendo al fortalecimiento de la imagen corporativa y las estrategias de comunicación de la empresa.', 1),
(109, 124, 'Sección Experiencias', '', 1),
(110, 124, 'Seccion de Nosotros', '', 2),
(111, 126, 'Subida a hosting y realización de pruebas de usuario', 'Se efectuó el despliegue del sistema en el servidor de hosting de pruebas correspondiente, configurando el entorno de producción y validando el acceso adecuado a la plataforma. Posteriormente, se realizaron pruebas funcionales y de experiencia de usuario para comprobar el correcto desempeño del sistema, identificar posibles errores y validar la operatividad general antes de su puesta en marcha definitiva.', 2),
(112, 128, 'se subio le pagina a la web', 'El día jueves se finalizó gran parte del trabajo realizado durante las prácticas, reuniendo e integrando los avances desarrollados por todos mis compañeros en un solo proyecto. Se organizó la información y se verificó que cada parte funcione correctamente dentro del sistema.\r\n\r\nAdemás, se realizaron varias correcciones de errores encontrados durante la revisión final, tanto en la estructura como en algunos detalles visuales y funcionales de la página web. Aunque aún quedan pequeños detalles por ajustar, el proyecto quedó aproximadamente en un 98% de avance y funcionamiento correcto.', 1),
(113, 131, 'Protocolo de convivencia ', 'El Protocolo de Convivencia Laboral de AIA Consultores y Constructores es un documento institucional que establece las bases para promover, mantener y fortalecer un ambiente de trabajo respetuoso, seguro, inclusivo y productivo.\r\nEn AIA Consultores y Constructores reconocemos que el principal activo de la empresa son las personas que la integran. Por esta razón, asumimos el compromiso de generar un clima laboral basado en el respeto mutuo, la igualdad, la no discriminación y la valoración de la diversidad, elementos esenciales para el bienestar de nuestros colaboradores y el éxito sostenible de la organización.\r\n', 1),
(114, 129, 'SE REALIZO LAS NOTICIAS PARA LA PAGINA DE LA EMPRESA ', 'ELABORACIÓN DE NOTICIAS PARA LA PÁGINA DE LA EMPRESA\r\n\r\nSe realizó la elaboración de noticias para la página de la empresa, con el objetivo de mantener actualizado el contenido informativo y fortalecer la comunicación con los clientes y el público en general. Durante esta actividad se desarrollaron diferentes notas relacionadas con las actividades, servicios, proyectos y novedades de AIA Consultores y Constructores, utilizando una redacción clara, ordenada y atractiva.\r\n\r\nAsimismo, se consideró una adecuada estructura en cada noticia, incorporando títulos, contenido descriptivo e información relevante que permita captar la atención de los lectores y transmitir una imagen profesional de la empresa. Estas publicaciones contribuyen a mejorar la presencia digital de AIA Consultores y Constructores, generar mayor interacción con el público y mantener informados a los usuarios sobre las actividades y avances de la empresa.\r\n\r\nLa elaboración constante de noticias también ayuda a fortalecer la imagen institucional, promover los servicios ofrecidos y demostrar el desarrollo continuo de la empresa en sus diferentes áreas de trabajo.', 1),
(115, 130, 'Sección Nosotros', 'añadir una nuevo bloque a la pagina den la sección de nosotros', 1),
(116, 137, 'DISEÑO DE POST PUBLICITARIO SOBRE EL SERVICIO DE ASESORÍA DE TESIS', 'Hoy se realizó el diseño de un post publicitario sobre el servicio de asesoría de tesis utilizando el programa Adobe Illustrator. Se elaboró un diseño moderno y llamativo para promocionar el servicio de manera profesional en redes sociales.\r\n\r\nAsimismo, se utilizaron colores adecuados, tipografías modernas y elementos gráficos relacionados con el ámbito académico para lograr una mejor presentación visual. Finalmente, se organizó la información de forma clara y atractiva para captar la atención del público en Facebook.', 1),
(117, 114, 'DISEÑO DE POST PUBLICITARIO PARA FACEBOOK SOBRE SERVICIO DE TOPOGRAFÍA', 'Se diseñó un post para Facebook sobre el servicio de topografía utilizando el programa Adobe Illustrator. Primero se creó el documento con las medidas adecuadas para redes sociales y luego se agregaron imágenes, textos y colores relacionados con la empresa y el servicio ofrecido.\r\n\r\nAsimismo, se utilizaron tipografías modernas como Poppins, Futura y Montserrat para darle una apariencia profesional y llamativa al diseño. También se incorporaron elementos gráficos relacionados con la topografía para mejorar la presentación visual del post.\r\n\r\nFinalmente, se organizó la información de manera clara y ordenada, logrando un diseño atractivo y adecuado para su publicación en Facebook.', 1),
(118, 136, 'pagina web terminada', 'El día viernes se culminó la página web, dejando finalizadas las principales funcionalidades y apartados del sistema. Se realizó una revisión general del proyecto para comprobar que todas las secciones funcionen correctamente y que la información se visualice de manera adecuada.\r\n\r\nAdemás, se verificaron algunos errores que aún se encontraban presentes durante las pruebas finales, logrando corregirlos para mejorar el funcionamiento y estabilidad de la página web. Con ello, el proyecto quedó completamente terminado y listo para su presentación y uso.', 1),
(119, 141, 'SEGURIDAD Y SALUD OCUPACIONAL PARA TRABAJADORES DE LA CONSTRUCTORA', 'La construcción es una de las actividades más importantes para el desarrollo del país, pero también una de las más peligrosas. Cada día enfrentamos riesgos que pueden afectar nuestra integridad física, nuestra salud e incluso nuestra vida. Este informe busca sensibilizarlos sobre los principales riesgos laborales en el sector, las medidas de prevención obligatorias y la enorme importancia de priorizar la seguridad en cada una de nuestras actividades.', 1),
(120, 142, 'LA ELABORACION DE GUION PARA PROMOCINAR SOBRE LA TESIS', 'ELABORACIÓN DE GUION PARA PROMOCIONAR SOBRE LA TESIS\r\n\r\nSe realizó la elaboración de un guion publicitario para promocionar el servicio de asesoría y desarrollo de tesis, con el objetivo de captar la atención de estudiantes y personas interesadas en recibir orientación académica. Durante esta actividad se desarrolló un contenido claro, dinámico y llamativo, destacando la importancia de contar con apoyo profesional en la elaboración de tesis, proyectos de investigación y trabajos académicos.\r\n\r\nAsimismo, el guion fue estructurado utilizando un lenguaje fácil de comprender y persuasivo, incluyendo información sobre los beneficios del servicio, acompañamiento personalizado y apoyo en diferentes etapas de la investigación. Esta actividad contribuye a fortalecer las estrategias de publicidad y difusión de la empresa, permitiendo llegar a un mayor público y mejorar la promoción de los servicios ofrecidos por AIA Consultores y Constructores.', 1),
(121, 140, 'Sección Nosotros', 'ajustar el diseño', 1),
(122, 140, 'Seccion de Nosotros', 'nuevo diseño', 2),
(123, 143, 'Inicio con el desarrollo del Panel de Control', 'Durante esta sesión se dio con el inicio del panel de control de pagina principal de la empresa AIA consultores y constructores, dicho panel de control será como un CRUD para actualizar información a la web sin tocar los códigos, esto nos permite actualizar la pagina de manera remota.\r\n', 1),
(124, 146, 'Desarrollo de estructura inicial de Gestión web', 'Se realizó el desarrollo de la estructura inicial del sistema de gestión web, definiendo la organización base del proyecto tanto a nivel visual como funcional. Se trabajó en la configuración de módulos y entrega a desarrolladores, para facilitar el desarrollo separado  dentro de la plataforma, permitiendo un entorno más ordenado, escalable y eficiente del sistema.', 1),
(125, 149, 'Diseño de Flyer Publicitario de Topografía', 'El día lunes se realizó el diseño de un flyer sobre topografía, utilizando elementos gráficos y colores adecuados para crear una presentación visual atractiva y profesional. Asimismo, se organizó la información principal del servicio para una mejor presentación al público.', 1),
(126, 150, 'diseño de post de topografia', 'realice un post sobre el servicio de toipografia para facebook', 1),
(127, 147, 'estructura para el crud', 'El día lunes se realizó la estructura base para los módulos CRUD de “Equipo” y “Proyecto” dentro del sistema web. Para ello, se organizaron las carpetas y archivos necesarios siguiendo la arquitectura del proyecto, creando controladores, modelos, rutas y vistas correspondientes para cada módulo.\r\n\r\nEn el módulo “Equipo” se desarrollaron los archivos principales como el controlador, modelo, rutas y vistas para el listado y panel principal. De igual manera, en el módulo “Proyecto” se implementó la misma estructura, permitiendo tener una mejor organización del código y facilitando el desarrollo de las funcionalidades de registro, edición, eliminación y visualización de datos.\r\n\r\nEstas actividades ayudaron a dejar preparada la base del sistema para continuar con el desarrollo de las funciones CRUD de manera más ordenada y eficiente.', 1),
(128, 153, 'footer.php', 'corregir un error en el footer.php', 1),
(129, 154, 'desarrollo del crud equipo para la web', 'El día martes se desarrolló el módulo CRUD de “Equipo” para la gestión del personal dentro de la página web. Durante esta actividad se implementaron las funcionalidades principales para registrar, visualizar, editar y eliminar información de los integrantes del equipo.\r\n\r\nAsimismo, se trabajó en la organización de los archivos correspondientes al módulo, incluyendo las vistas, controlador, modelo y rutas, permitiendo una mejor estructura y funcionamiento del sistema. También se realizaron pruebas para verificar que las operaciones del CRUD funcionen correctamente dentro de la plataforma web.\r\n\r\nEstas mejoras permitieron optimizar la administración de la información del equipo y facilitar su gestión desde el sistema.', 1),
(130, 155, 'Desarrollo de Vista CRUD de Usuarios', 'Se desarrolló la vista CRUD de usuarios para el sistema administrativo, implementando funcionalidades que permiten registrar nuevos usuarios que gestionaran la pagina web, editar información existente, visualizar registros y eliminar usuarios cuando sea necesario. Asimismo, se realizaron ajustes visuales y validaciones básicas para optimizar la experiencia de administración y el control de acceso dentro de la plataforma.', 1),
(131, 156, 'Desarrollo la vista CRUD en Encuestas', 'Durante esta jornada se desarrollo la vista de Encuestas, para su actualización en tiempo real, de manera remota en donde la persona encargada de gestionar el panel de control pueda actualizar la vista de encuesta, este CRUD permite al encargado mostrar encuestas que un usuario de AIA se haya atendido y desee llenar una de la encuestas, para se ha previsto mostrar ciertos comentarios en la pagina web asi mismo, restringir comentarios de los usuarios a actualizar con comentarios recientes', 1),
(132, 158, 'Elaboración de Post Publicitario de Asesoría de Tesis', 'El día martes se elaboró un post publicitario sobre asesoría de tesis, utilizando elementos gráficos y textos llamativos para promocionar el servicio de manera profesional y atractiva.', 1),
(133, 157, 'realizacion de flayer', 'hice un flayer de asesoria de tesis', 1),
(134, 146, 'Se realizó el desarrollo del módulo CRUD de noticias para el subdominio de gestión web', 'Se realizó el desarrollo del módulo CRUD de noticias para el subdominio de gestión web, implementando funcionalidades que permiten registrar, visualizar, editar y eliminar noticias desde el panel administrativo. También se trabajó en la estructura de formularios y vistas necesarias para facilitar la administración del contenido, asegurando un manejo dinámico y ordenado de la información publicada en la plataforma.', 2),
(135, 155, 'Backup de Página Web', 'Se efectuó el respaldo completo de la página web con el objetivo de garantizar la seguridad y disponibilidad de la información almacenada. El proceso incluyó la copia de archivos del sistema, así como la verificación de integridad del respaldo generado para asegurar su correcta recuperación en caso de incidentes o fallos del sistema.', 2),
(136, 162, 'SE REALIZO EL AVANSE DEL REGISTRO DE SUNAT', 'AVANCE DEL REGISTRO EN SUNAT\r\n\r\nSe realizó el avance del registro en SUNAT, con el objetivo de organizar, verificar y actualizar la información necesaria relacionada con los procesos tributarios y administrativos de la empresa. Durante esta actividad se revisaron documentos importantes, datos de identificación y registros requeridos para asegurar que la información se encuentre correctamente ordenada y conforme a los requisitos establecidos por la entidad correspondiente.\r\nAsimismo, se efectuó la validación de algunos datos necesarios para facilitar futuros procedimientos administrativos y tributarios, contribuyendo a mantener un mejor control de la documentación empresarial. Este proceso también permitió reforzar el conocimiento sobre los trámites y registros relacionados con SUNAT, así como la importancia del cumplimiento de las obligaciones formales dentro de una empresa.\r\n\r\nEl avance de este registro contribuye a mejorar la organización administrativa y financiera de AIA Consultores y Constructores, facilitando el manejo adecuado de la información tributaria y apoyando en el cumplimiento de las disposiciones legales vigentes. Además, permite contar con documentación más ordenada y actualizada para futuras gestiones y procesos internos de la empresa.', 1),
(137, 161, 'Avance De Registro SUNAT', 'se hizo el procedimiento de registro y búsqueda de los recibos ', 1),
(138, 164, 'Desarrollo la vista de comentarios ', 'Durante esta jornada se desarrollo la vista Comentarios en la panel de gestión para su corrección y actualización asimismo para poder gestionar la autorización de los comentarios para la vista en la pagina web, de la misma manera denegando la vista en la pagina web  ', 1),
(139, 165, 'Subir pagina a web principal.', 'Se realizó la publicación de la página en el hosting principal, verificando previamente el correcto funcionamiento de archivos, enlaces, imágenes y formularios. Posteriormente se procedió con la carga de los archivos actualizados en el servidor. Finalmente, se ejecutaron pruebas de visualización y funcionamiento para asegurar que la página quede disponible correctamente para todos los usuarios. por ultimo se actualizo evento especial para cumpleaños.', 1),
(140, 165, 'Celebramos el cumpleaños de Claudia ', 'Se llevó a cabo la celebración por el cumpleaños de Claudia en un ambiente de compañerismo e integración, compartiendo un momento agradable junto al equipo de trabajo. Durante la actividad se realizaron saludos y buenos deseos, además de compartir torta y bocaditos, fortaleciendo así las relaciones laborales y promoviendo un clima organizacional positivo.', 2),
(141, 168, 'Creación de subdominio para gestión web', 'Se procedió a la creación de un subdominio en el panel de administración del hosting con la finalidad de alojar el sistema de gestión web de manera independiente. Para ello, se configuraron y se establecieron las rutas de acceso al directorio del proyecto. Esta configuración permite separar el sistema principal del entorno de gestión, facilitando su administración, mantenimiento y acceso directo a los usuarios autorizados.', 1),
(142, 169, 'orden de los recibos SUNAT', 'se esta buscando todo los recibos de todo los meses para registar en modo secuencial de la SUNAT', 1),
(143, 170, 'SE CULMINO EL REGISTRO DE SUNAT', 'CULMINACIÓN DEL REGISTRO EN SUNAT\r\n\r\nSe culminó satisfactoriamente el proceso de registro en SUNAT, completando la recopilación, verificación y actualización de la información requerida para el cumplimiento de los procedimientos administrativos y tributarios correspondientes. Durante esta actividad se revisó la documentación necesaria, asegurando que los datos registrados fueran correctos, completos y acordes con los requisitos establecidos.\r\n\r\nAsimismo, se efectuó la validación final de la información ingresada, permitiendo concluir el proceso de manera ordenada y eficiente. La culminación de este registro representa un avance importante para la organización administrativa de la empresa, ya que facilita el cumplimiento de las obligaciones tributarias y contribuye a mantener la documentación empresarial actualizada.\r\n\r\nEsta actividad permitió fortalecer los conocimientos relacionados con los trámites y procedimientos ante SUNAT, así como la importancia de una adecuada gestión documental y tributaria dentro de una organización. Además, contribuye a mejorar el control administrativo de AIA Consultores y Constructores, garantizando que la información necesaria se encuentre correctamente registrada para futuras gestiones y procesos institucionales.', 1),
(144, 172, 'normalizacion de la base de datos', 'El día miércoles se realizaron correcciones en la tabla de “Equipo” dentro de la base de datos y en la visualización de la información en la página web. Se trabajó en la normalización y organización de los datos, ya que existía desorden y mezcla en el formato de las letras y textos registrados.\r\n\r\nAdemás, se corrigieron detalles relacionados con la presentación de la información, logrando una estructura más ordenada, uniforme y entendible para una mejor gestión de los datos del equipo dentro del sistema web.', 1),
(145, 171, 'desarrollo del crud proyecto', 'El día jueves se desarrolló el módulo CRUD de “Proyecto” para la gestión de proyectos dentro de la página web. Durante esta actividad se implementaron las funciones principales para registrar, visualizar, editar y eliminar proyectos dentro del sistema.\r\n\r\nAsimismo, se trabajó en la estructura del módulo mediante la creación y organización de los archivos necesarios, como controladores, modelos, rutas y vistas, permitiendo un mejor funcionamiento y administración de la información en la plataforma web.\r\n\r\nFinalmente, se realizaron pruebas para verificar que las operaciones del CRUD funcionen correctamente y que la gestión de proyectos se realice de manera ordenada y eficiente dentro del sistema.', 1),
(146, 174, 'correcion de tabla equipos', 'El día miércoles se realizaron correcciones en la tabla de “Equipo” dentro de la base de datos y en la visualización de la información en la página web. Se trabajó en la normalización y organización de los datos, ya que existía desorden y mezcla en el formato de las letras y textos registrados.\r\n\r\nAdemás, se corrigieron detalles relacionados con la presentación de la información, logrando una estructura más ordenada, uniforme y entendible para una mejor gestión de los datos del equipo dentro del sistema web.', 1),
(147, 167, 'Desarrollo De la Vista de Preguntas Sobre las Encuestas', 'Durante la jornada se desarrolló el CRUD de la vista de preguntas orientadas al módulo de encuestas. Con esta interfaz, el usuario podrá responder a una serie de preguntas clave relacionadas con la empresa. Esto permitirá recopilar datos valiosos para medir sus expectativas sobre el servicio de atención al cliente. La implementación automatiza el control de los cuestionarios directamente desde el panel administrativo', 1),
(148, 168, 'Unificación de código de distintos desarrolladores', 'Se realizó la integración del código fuente desarrollado por diferentes programadores con el objetivo de consolidar un único sistema funcional. Durante este proceso se revisaron los distintos módulos, se corrigieron incompatibilidades entre versiones, se estandarizaron estructuras de programación y se ajustaron dependencias. Asimismo, se verificó que todas las funcionalidades trabajen de manera coherente dentro del proyecto, garantizando estabilidad y evitando conflictos entre componentes.', 2),
(149, 168, 'Subida de gestión web a hosting', 'Se realizó el despliegue del sistema de gestión web en el servidor de hosting, transfiriendo todos los archivos necesarios y verificando su correcta ubicación en el directorio correspondiente al subdominio. Además, se configuraron los parámetros de conexión a la base de datos y se realizaron pruebas de funcionamiento para asegurar que el sistema opere correctamente en entorno de producción.', 3),
(150, 176, 'Continuidad De La Empresa', 'AIA Consultores & Constructores ha emprendido, en meses recientes, una serie de iniciativas orientadas a fortalecer su capital humano, mejorar el clima laboral y consolidar una cultura organizacional alineada con los valores corporativos y los objetivos estratégicos de la empresa. Este documento formaliza la propuesta de continuidad de dichas mejoras, estableciendo un mapa de ruta claro para cada jefatura.\r\n\r\nLa continuidad de estas acciones es fundamental para asegurar que los avances logrados no queden aislados, sino que se consoliden como parte del ADN institucional de AIA, generando impacto sostenible en el desempeño de los equipos y en la satisfacción del personal.\r\n', 1),
(151, 177, 'SE REALIZO LA REDACTACION DE UN DOCUMENTO', 'REDACCIÓN DE DOCUMENTO\r\n\r\nSe realizó la redacción de un documento administrativo, con la finalidad de comunicar información de manera clara, formal y organizada, de acuerdo con las necesidades de la empresa. Durante esta actividad se elaboró el contenido considerando una estructura adecuada, empleando un lenguaje técnico y profesional que permita transmitir el mensaje de forma precisa y comprensible.\r\n\r\nAsimismo, se revisó la coherencia, ortografía y presentación del documento para garantizar su calidad y correcta comprensión. Esta actividad contribuye al fortalecimiento de las habilidades de comunicación escrita y al adecuado manejo de la documentación institucional, aspectos fundamentales para el desarrollo de los procesos administrativos dentro de AIA Consultores y Constructores.\r\n\r\nLa elaboración de este documento permitió mantener un registro formal de la información requerida, facilitando su uso para trámites, comunicaciones internas o externas y otras gestiones relacionadas con las actividades de la empresa.', 1),
(152, 175, 'Sección Nosotros', 'experiencias.php', 1),
(153, 180, 'Revicion del sistema de gestion web', 'El día viernes se realizó la revisión general de la página web “AIA Gestión Web”, una plataforma administrativa desarrollada para gestionar contenido institucional mediante operaciones CRUD. El sistema cuenta con módulos como Dashboard, Noticias, Eventos, Equipo, Proyectos, Servicios, Usuarios, entre otros, permitiendo registrar, editar, visualizar y eliminar información desde un panel administrativo organizado y funcional. Durante las pruebas finales se identificó un problema en la visualización de imágenes en los módulos de Equipo, Proyectos y Servicios, ya que las imágenes se registran correctamente en la base de datos, pero no se muestran al momento de desplegar el sistema en el servidor web. A pesar de este inconveniente, el resto de funcionalidades del sistema opera correctamente.', 1),
(154, 182, 'flayer ', 'levantyamiento topografico', 1),
(155, 181, 'Elaboración de Post de Levantamiento Topográfico', 'El día de hoy se elaboró un post publicitario sobre levantamiento topográfico, utilizando diseños y elementos visuales relacionados al servicio para lograr una presentación profesional y llamativa.', 1),
(156, 185, 'Beneficios ', 'Las órdenes de servicio representan una herramienta fundamental dentro de toda organización, especialmente en empresas dedicadas a la construcción y consultoría. Estos documentos permiten registrar, controlar y organizar cada actividad que se realiza durante la ejecución de un trabajo, asegurando que los procesos se desarrollen de manera adecuada y eficiente. En empresas como AIA Consultores & Constructores, las órdenes de servicio son utilizadas diariamente para coordinar actividades técnicas, administrativas y operativas.', 1),
(157, 186, 'SE REALIZO EL CUADRO DE SEGUIMIENTO PARA CLIENTES EN LA EMPRESA', 'ELABORACIÓN DE CUADRO DE SEGUIMIENTO PARA CLIENTES EN LA EMPRESA\r\n\r\nSe realizó la elaboración de un cuadro de seguimiento para clientes, con el objetivo de llevar un control ordenado y actualizado de la información relacionada con los servicios brindados por la empresa. En este cuadro se registraron datos importantes como nombres de clientes, fechas de contacto, servicios solicitados, estado de atención, observaciones y seguimiento de cada caso.\r\n\r\nEsta herramienta permite organizar de manera eficiente la información, facilitando el monitoreo de las actividades realizadas con cada cliente y asegurando una atención más oportuna. Asimismo, contribuye a mejorar la comunicación, el control de compromisos pendientes y el seguimiento de los procesos comerciales y administrativos.\r\n\r\nLa implementación de este cuadro favorece una gestión más eficiente de la cartera de clientes, permitiendo identificar avances, necesidades y oportunidades de mejora en la atención brindada. Además, fortalece la organización interna y contribuye a mantener relaciones más sólidas con los clientes de AIA Consultores y Constructores, promoviendo un servicio de calidad y una adecuada gestión de la información.', 1),
(158, 184, 'Sección Nosotros', 'añadir los footer en nosotros.php y experiencias.php', 1),
(159, 187, 'Corrección de Errores En Comentarios', 'Durante esta jornada se realizó la respectiva corrección de errores en la vista de comentarios. El problema identificado correspondía a la visualización de la foto de perfil en el módulo de encuestas, por lo que se efectuaron ajustes en el sistema para garantizar su correcta visualización y funcionamiento.', 1),
(160, 188, 'correccion', 'El día lunes se corrigió un problema relacionado con la dirección y carga de imágenes dentro de la página web, ya que las imágenes de los módulos “Proyecto” y “Equipo” no se mostraban correctamente en la interfaz del sistema. Después de revisar las rutas y configuraciones de los archivos, se logró solucionar el inconveniente para que las imágenes puedan visualizarse correctamente en la página web.', 1),
(161, 191, 'Diseño de Post sobre Levantamiento Catastral', 'El día lunes se realizó el diseño de un post publicitario sobre levantamiento catastral, utilizando elementos gráficos, colores y recursos visuales adecuados para lograr una presentación atractiva y profesional. Asimismo, se organizó información relevante acerca de la medición, delimitación y representación de terrenos, con la finalidad de brindar una mejor difusión del servicio y captar la atención del público.', 1),
(162, 195, 'Sección Nosotros', 'em experiencias en la pagina web el footer no se veia en la versio pruebas2 ya que hay dos versiones el oficia y pruevas dos', 1),
(163, 196, 'GESTIÓN DOCUMENTARIA EMPRESARIAL', 'La empresa actualmente enfrenta desafíos significativos en la gestión de su documentación interna y externa. El crecimiento operativo ha generado un volumen creciente de documentos que no cuentan con un sistema de clasificación, almacenamiento ni trazabilidad adecuados, lo que ocasiona demoras, pérdida de información y riesgos legales y operativos.', 1),
(164, 197, 'SE REALIZO CUADRO COMPARATIVO DE COTIZACIONES DE PROVEEDORES', 'ELABORACIÓN DE CUADRO COMPARATIVO DE COTIZACIONES DE PROVEEDORES\r\n\r\nSe realizó la elaboración de un cuadro comparativo de cotizaciones de proveedores, con la finalidad de analizar y comparar las diferentes propuestas recibidas para la adquisición de bienes o servicios requeridos por la empresa. Durante esta actividad se recopilaron y organizaron datos relevantes como precios, condiciones de pago, tiempos de entrega, características de los productos o servicios ofrecidos y otros aspectos importantes para la evaluación.\r\n\r\nEl cuadro comparativo permitió visualizar de manera clara y ordenada las ventajas y diferencias entre cada propuesta, facilitando el proceso de selección del proveedor más conveniente para la empresa. Asimismo, esta herramienta contribuye a una toma de decisiones más objetiva y eficiente, considerando criterios de calidad, costo y cumplimiento de las necesidades institucionales.\r\n\r\nEsta actividad fortalece la gestión administrativa y de compras dentro de AIA Consultores y Constructores, promoviendo un mejor control de los recursos y asegurando la elección de alternativas que generen mayores beneficios para la organización.', 1),
(165, 198, 'Corrección de Errores En Encuestas', 'Durante esta jornada se realizó la corrección en la vista de Encuestas. El error identificado se encontraba en el funcionamiento del botón de activar y desactivar la visualización de encuestas en la página web principal, por lo que se realizaron los ajustes necesarios para garantizar su correcto funcionamiento.', 1),
(166, 193, 'Implementación del Sistema de Gestión de Noticias', 'Se completó el desarrollo del núcleo del módulo de noticias, enfocándose en la creación para la publicación, edición y gestión de contenido multimedia. El enfoque principal fue garantizar que la estructura de la base de datos permita un flujo de trabajo eficiente para la carga de artículos, asegurando una correcta indexación y visualización que facilite la actualización constante del portal informativo.', 1),
(167, 199, 'Diseño de Post sobre Servicio de Diseño Arquitectónico de Viviendas', 'El día martes se realizó el diseño de un post publicitario sobre el servicio de diseño arquitectónico de viviendas, utilizando elementos gráficos, colores y recursos visuales adecuados para lograr una presentación moderna y profesional. Asimismo, se organizó información relacionada con la planificación, distribución y diseño de espacios habitacionales, con la finalidad de brindar una mejor presentación del servicio y captar la atención del público.', 1),
(168, 200, 'correcion de la rutas de equipo y proyecto', 'El día martes se realizó la corrección de la dirección de las imágenes en el archivo ProyectoController.php, debido a que existían errores en las rutas que impedían la correcta visualización de las imágenes dentro de la página web. Después de revisar y modificar el código correspondiente, se logró solucionar el problema para que las imágenes de los proyectos se muestren correctamente en el sistema.', 1),
(169, 193, 'Configuración del Módulo de Eventos Especiales', 'Se finalizó la lógica de programación necesaria para el módulo de eventos, permitiendo la gestión de fechas, descripciones detalladas y estados de disponibilidad para cada actividad.  Garantizando que la información del evento esté siempre disponible para el uso en la web principal.', 2),
(170, 194, 'Integración de la Galería de Contenido Audiovisual', 'Se llevó a cabo el despliegue del módulo de videos, integrando funcionalidades de carga y optimización para asegurar tiempos de respuesta rápidos y una experiencia de usuario fluida. Este desarrollo incluye la implementación de filtros de búsqueda por categorías y metadatos, optimizando el rendimiento de la plataforma al gestionar el contenido pesado mediante técnicas de streaming o carga eficiente, sin comprometer la velocidad del sitio.', 1),
(171, 194, 'Consolidación y Fusión de Codigo', 'Se ejecutó la fase de unificación de los módulos desarrollados por otros colaboradores, enfocándose en la resolución de conflictos de dependencias y la estandarización del código bajo un mismo patrón de diseño. Esta etapa fue crucial para asegurar la compatibilidad total entre los diferentes componentes, logrando una arquitectura cohesiva que permite la interoperabilidad entre los nuevos módulos y los sistemas previos, manteniendo la integridad del proyecto global.', 2),
(172, 202, 'DIGITAL', 'AIA CONSULTORES & CONSTRUCTORES opera en un entorno dinámico donde la coordinación eficiente de equipos, obras y reuniones resulta fundamental para el éxito de cada proyecto. La adopción de un calendario digital institucional no solo moderniza la gestión del tiempo, sino que también incrementa la productividad, reduce los conflictos de agenda y fortalece la comunicación interna entre las distintas áreas operativas de la empresa.', 1),
(173, 203, 'SE REALIZO PLANILLA DE PROPÚESTA LABORAL', 'ELABORACIÓN DE PLANILLA DE PROPUESTA LABORAL\r\n\r\nSe realizó la elaboración de una planilla de propuesta laboral con el objetivo de presentar de manera clara y organizada las condiciones ofrecidas a los postulantes o futuros colaboradores de la empresa. Durante esta actividad se estructuró la información relacionada con el cargo, funciones, remuneración, horario de trabajo, beneficios y demás aspectos relevantes para el proceso de contratación.\r\n\r\nAsimismo, se verificó que la información consignada sea precisa y acorde con los requerimientos de la empresa, manteniendo una presentación formal y profesional. La elaboración de esta planilla permite estandarizar la información proporcionada a los candidatos, facilitando el proceso de selección y contratación de personal.\r\n\r\nEsta actividad contribuye a mejorar la gestión de recursos humanos dentro de AIA Consultores y Constructores, brindando una herramienta organizada que favorece la transparencia, el orden administrativo y la adecuada comunicación de las condiciones laborales ofrecidas por la empresa.', 1),
(174, 201, 'Sección Nosotros', 'en la parte del segmento experiencias.php de la sección de nosotros se añadió un botón para podes subir mas fácil arriba obio solo en esa parte para ver si sirbe ', 1),
(175, 205, 'Correción de Iconos en Servicios', 'Durante esta jornada se realizó la respectiva corrección de errores en los íconos mostrados en el panel de control, específicamente en la vista CRUD de servicios. El inconveniente fue ocasionado por la ausencia de estilos en algunos elementos de la interfaz. Actualmente, el problema ha sido corregido y la visualización de los íconos funciona correctamente en la página web.', 1),
(176, 206, 'Diseño de Flyer sobre Diseño y Construcción de Viviendas Unifamiliares y Multifamiliares', 'El día de hoy se realizó el diseño de un flyer publicitario sobre el servicio de diseño y construcción de viviendas unifamiliares y multifamiliares, utilizando elementos gráficos, colores y recursos visuales adecuados para lograr una presentación moderna, atractiva y profesional. Asimismo, se organizó información relacionada con la planificación, construcción y distribución de espacios habitacionales, con la finalidad de brindar una mejor presentación del servicio y captar la atención del público.', 1),
(177, 207, 'Estructuración de Tablas para chatbot', 'Se desarrollo la estructuración de las tablas para el chatbot, teniendo en cuenta para guardar las conversaciones con los clientes, así mantener las conversaciones en una próxima visita. se opto por guardar las sesiones de chat con los clientes para mejor optimización del agente de ventas.', 1),
(178, 204, 'correcion del crud proyectos', 'El día miércoles se agregó una nueva columna llamada “Ubicación” dentro de la base de datos del sistema, con la finalidad de almacenar información relacionada con la localización de los proyectos. Además, se corrigió un error relacionado con esta modificación para asegurar el correcto funcionamiento y visualización de los datos dentro de la página web.', 1);
INSERT INTO `informe_detalles` (`id_detalle`, `id_informe`, `titulo_actividad`, `descripcion_actividad`, `orden`) VALUES
(179, 209, 'Entrega de la Documentación de la Pagina Web', 'Durante esta jornada se realizó la entrega de la página web desarrollada, verificando previamente el correcto funcionamiento de sus módulos y funcionalidades. Asimismo, se presentó la estructura general del sistema, destacando las mejoras implementadas y las características principales del proyecto.', 1),
(180, 210, 'Control oficina ', 'El archivo Control de Oficina – AIA CONSULTORES & CONSTRUCTORES es un sistema integral de gestión administrativa diseñado para centralizar y organizar la operación interna de la empresa. Está compuesto por cuatro módulos: el Control de Personal, que permite registrar a cada trabajador, gestionar su asistencia, horas extra, descuentos y calcular automáticamente el neto a pagar; el Control de Correspondencia, que lleva un seguimiento ordenado de todos los documentos entrantes y salientes, con niveles de prioridad y estado de atención; el Control de Equipos y Materiales, que funciona como un inventario actualizado de todos los bienes de la oficina, calculando el valor total del patrimonio y clasificando cada ítem según su estado operativo; y finalmente el Control de Proyectos, q', 1),
(181, 212, 'SE ELABORO EL CUADRO DE CUMPLIMIENTO DE CUMPLIMIENTOS DE AREA', 'ELABORACIÓN DEL CUADRO DE CUMPLIMIENTO DE COMPROMISOS DEL ÁREA\r\n\r\nSe elaboró el cuadro de cumplimiento de compromisos del área, con la finalidad de llevar un control ordenado y detallado de las actividades, tareas y responsabilidades asignadas dentro de la empresa. Durante esta actividad se registraron los compromisos establecidos, responsables, fechas de cumplimiento y el estado de avance de cada actividad, permitiendo realizar un seguimiento continuo de los objetivos planteados.\r\n\r\nAsimismo, este cuadro facilita la supervisión de las funciones desarrolladas por el área, ayudando a identificar actividades pendientes, retrasos o avances en los procesos internos. La información organizada en este documento permite mejorar la coordinación entre los integrantes del equipo y fortalecer el cumplimiento de las responsabilidades asignadas.\r\n\r\nLa elaboración de esta herramienta contribuye a optimizar la gestión administrativa y organizacional de AIA Consultores y Constructores, promoviendo una mejor planificación, control y evaluación de las actividades desarrolladas dentro de la empresa.', 1),
(182, 208, 'pagina Web Informe', 'firma de del documento del trabajo final en equipo\r\nde la pagina web de todos los mienbros', 1),
(183, 207, 'Desarrollo de funciones para chatbot', 'Se desarrollaron las funciones principales del chatbot, incluyendo el procesamiento de mensajes, guardar chats y manejo del flujo conversacional. Además, se implementó la lógica necesaria para interpretar las consultas de los usuarios y brindar respuestas adecuadas, permitiendo una interacción más dinámica y eficiente dentro del sistema.', 2),
(184, 214, 'Integración de API Gemini al chatbot', 'Se realizó la integración de la API Gemini con el chatbot para incorporar capacidades de inteligencia artificial en la generación de respuestas. Durante esta actividad se configuraron las credenciales de acceso, se estableció la conexión con la API y se implementaron los métodos necesarios para enviar consultas y recibir respuestas en tiempo real, optimizando la calidad y rapidez de interacción.', 1),
(185, 214, 'Despliegue del chatbot en página web', 'Se integró el chatbot dentro de la página web mediante el desarrollo de componentes visuales e interfaces de interacción para los usuarios. Asimismo, se realizaron configuraciones en el entorno de servidor y publicación con el fin de garantizar el correcto funcionamiento, accesibilidad y disponibilidad del chatbot en línea.', 2),
(186, 213, 'correcion de la tabla proyectos', 'El día jueves se realizaron correcciones en el CRUD de “Proyectos” para mejorar su funcionamiento dentro de la página web. Además, se agregó un mapa en el módulo CRUD con la finalidad de registrar y visualizar la ubicación de los proyectos de manera más dinámica y organizada.\r\n\r\nTambién se mejoró la carga de imágenes dentro del sistema, permitiendo que las imágenes se visualicen de forma previa al momento de ser cargadas en el CRUD. Esta mejora facilitó una mejor visualización y control de los archivos antes de ser registrados en la base de datos.', 1),
(187, 217, 'cuello de botella', '', 1),
(188, 218, 'SE REALIZO REGISTRO DE LAS RESPECTIVAC FACTURAS A SUNAT MES ENERO, FEBRERO,MARZO,ABRIL', 'REGISTRO DE FACTURAS EN SUNAT – MESES ENERO, FEBRERO, MARZO Y ABRIL\r\n\r\nSe realizó el registro de las respectivas facturas en SUNAT correspondientes a los meses de enero, febrero, marzo y abril del año 2026, con el objetivo de mantener actualizada la información tributaria y financiera de la empresa. Durante esta actividad se revisaron cuidadosamente las facturas emitidas y recibidas, verificando datos importantes como número de comprobante, fecha de emisión, razón social, RUC, montos y tipo de operación, asegurando que toda la información sea correcta y esté conforme a los requisitos establecidos por SUNAT.\r\n\r\nAsimismo, se efectuó el ingreso ordenado de la documentación en los registros correspondientes, permitiendo llevar un mejor control de las operaciones económicas realizadas por la empresa durante esos meses. Este procedimiento ayuda a mantener organizada la información contable, facilitando la consulta y seguimiento de los comprobantes cuando sea necesario para futuras revisiones o procesos administrativos.\r\n\r\nDurante el desarrollo de esta actividad también se reforzaron conocimientos relacionados con los procedimientos tributarios, el manejo de comprobantes de pago y la importancia de cumplir adecuadamente con las obligaciones fiscales de la empresa. Además, el registro oportuno de las facturas contribuye a evitar errores, retrasos o inconvenientes en los procesos contables y tributarios.\r\n\r\nLa realización de esta actividad favorece la correcta gestión administrativa y financiera de AIA Consultores y Constructores, permitiendo contar con información actualizada, ordenada y disponible para la elaboración de reportes, declaraciones y otros trámites relacionados con SUNAT.', 1),
(189, 222, 'Diseño de Post Publicitario para el Servicio de Asesoría de Tesis', 'El día de hoy se elaboró un post publicitario sobre el servicio de Asesoría de Tesis para la empresa AIA Consultores & Constructores. El diseño fue desarrollado con una línea gráfica profesional e institucional, destacando los beneficios del servicio, tales como asesoría personalizada, apoyo en cada etapa de la investigación, redacción académica, análisis estadístico y aplicación de normas APA. Asimismo, se utilizaron elementos visuales relacionados con el ámbito académico para transmitir confianza, profesionalismo y compromiso con el éxito de los estudiantes y tesistas.', 1),
(190, 221, 'correcion del crud proyectos ', 'El día viernes se corrigió el problema relacionado con la ubicación de los proyectos, ya que esta información no se mostraba correctamente en las vistas de la página web. Después de revisar el funcionamiento del sistema y las consultas realizadas, se logró solucionar el error para que la ubicación de cada proyecto pueda visualizarse correctamente dentro de la interfaz web.', 1),
(191, 225, 'ÁREA DE CONSTRUCCIÓN', 'En el sector de la construcción, la mejora continua constituye una estrategia fundamental para garantizar la calidad de los proyectos, optimizar el uso de los recursos y aumentar la satisfacción de los clientes. Las empresas constructoras enfrentan constantemente desafíos relacionados con el cumplimiento de plazos, control de costos, seguridad laboral y calidad de las obras ejecutadas. Por ello, es necesario implementar mecanismos que permitan evaluar y perfeccionar los procesos de manera permanente.', 1),
(192, 226, 'SE REALIZO EL INICIO DE MI SOLICITUD DE CERTIFICADO', 'INICIO DE ELABORACIÓN DE LA SOLICITUD DE CERTIFICADO\r\n\r\nSe dio inicio a la elaboración de la solicitud de certificado, con la finalidad de gestionar de manera formal la emisión del documento requerido. Durante esta actividad se comenzó con la recopilación de información necesaria, la revisión de los datos correspondientes y la estructuración del contenido que formará parte de la solicitud.\r\n\r\nAsimismo, se verificaron los requisitos y documentos que deberán adjuntarse para la correcta presentación del trámite, asegurando que la información consignada sea clara, precisa y acorde a lo solicitado. Esta actividad representa la fase inicial del proceso, permitiendo avanzar de manera organizada en la preparación de la documentación necesaria.\r\n\r\nEl desarrollo de esta labor contribuye a fortalecer la gestión administrativa y documental, garantizando que el trámite se realice de forma ordenada y cumpliendo con los procedimientos establecidos.', 1),
(193, 228, 'd', 'd', 1),
(194, 227, 'correcion de la pagina web proyectos vista', 'El día lunes se realizaron correcciones en la vista del módulo “Proyectos” de la página web. Se revisaron y ajustaron diversos elementos de la interfaz para mejorar la presentación de la información y garantizar un correcto funcionamiento dentro del sistema.\r\n\r\nAdemás, se corrigieron detalles visuales y de estructura en la sección de proyectos, logrando una mejor organización de los contenidos y una experiencia más adecuada para los usuarios al momento de visualizar los proyectos registrados en la página web.', 1),
(195, 231, 'SE COMPLETO LA SOLICITUD PARA MI CERTIFICADO', 'CULMINACIÓN DE LA SOLICITUD DE CERTIFICADO\r\n\r\nSe completó la elaboración de la solicitud para la obtención del certificado, cumpliendo con los requisitos y la información necesaria para su presentación formal. Durante esta actividad se verificaron los datos consignados, asegurando que el documento contenga la información correcta y se encuentre debidamente estructurado de acuerdo con los procedimientos establecidos.\r\n\r\nAsimismo, se revisó la redacción y presentación de la solicitud con el fin de garantizar su claridad, formalidad y correcta comprensión. Esta actividad permitió concluir satisfactoriamente el proceso de preparación del documento, dejándolo listo para su entrega y posterior evaluación por la entidad o área correspondiente.\r\n\r\nLa culminación de esta solicitud contribuye al adecuado desarrollo de los trámites administrativos y fortalece la organización documental, asegurando que la gestión se realice de manera eficiente y conforme a los requisitos establecidos.', 1),
(196, 232, 'Plan mejora area', 'El presente documento establece el diagnóstico de la situación actual del Área de Marketing, identifica las brechas de desempeño más relevantes y propone un conjunto de acciones estratégicas orientadas a mejorar la visibilidad de marca, la generación de leads y la fidelización de clientes para el período 2026', 1),
(197, 233, 'j', '', 1),
(198, 234, '', '', 1),
(199, 236, 'comunicados formales', 'En toda organización, ya sea pública o privada, la comunicación constituye uno de los elementos más importantes para garantizar el desarrollo eficiente de las actividades institucionales. A través de la comunicación se transmiten instrucciones, decisiones, solicitudes, disposiciones y toda aquella información necesaria para el cumplimiento de los objetivos organizacionales. Dentro de este proceso, las cartas y los comunicados administrativos representan herramientas fundamentales para establecer una comunicación formal, ordenada y efectiva.', 1),
(200, 237, 'SE REGISTRO LAS FACTURAS DE SUNAT', 'REGISTRO DE FACTURAS EN SUNAT\r\n\r\nSe realizó el registro de las facturas en SUNAT, con la finalidad de mantener actualizada y organizada la información tributaria y contable de la empresa. Durante esta actividad se revisaron los comprobantes de pago correspondientes, verificando datos importantes como número de factura, fecha de emisión, RUC, razón social y montos registrados, asegurando que toda la información sea correcta y cumpla con los requisitos establecidos.\r\n\r\nAsimismo, se efectuó el ingreso ordenado de las facturas en el sistema correspondiente, permitiendo llevar un adecuado control de las operaciones económicas realizadas por la empresa. Este proceso contribuye a mantener una mejor organización documental y facilita el cumplimiento de las obligaciones tributarias y administrativas.\r\n\r\nLa realización de esta actividad fortalece la gestión contable y financiera de AIA Consultores y Constructores, permitiendo contar con información actualizada, ordenada y disponible para futuras revisiones, reportes y trámites relacionados con SUNAT.', 1),
(201, 238, 's', 's', 1),
(202, 239, '', '', 1),
(203, 240, 'Plan y recibos', 'El presente Plan de Procedimiento Administrativo tiene como finalidad establecer lineamientos claros para organizar, coordinar y controlar las actividades administrativas dentro de la empresa AIA Consultores & Constructores. En una empresa del sector de consultoría y construcción es fundamental contar con procedimientos definidos que permitan desarrollar las actividades de manera ordenada y eficiente.', 1),
(204, 241, '', '', 1),
(205, 243, 'SE ORGANIZO LOS RECIBOS DE LA SUNAT Y LSO NOR,ALEES', 'ORGANIZACION DE TODO LOS DOCUMENTO DENTRO DE SUS RESPECTIVOS', 1),
(206, 244, 'SE REALIZOO EL ORDENADO DE LAS FACTURA Y SE SEPARO POR CADA MES DEL 2026 ', 'ORDENAMIENTO Y CLASIFICACIÓN DE FACTURAS DEL AÑO 2026\r\n\r\nSe realizó el ordenamiento de las facturas correspondientes al año 2026, con la finalidad de mantener una adecuada organización y control de la documentación contable y tributaria de la empresa. Durante esta actividad se revisaron y clasificaron las facturas de manera ordenada, separándolas según cada mes para facilitar su identificación y acceso. \r\nAsimismo, se verificó que los comprobantes se encuentren completos y correctamente organizados, permitiendo mejorar el manejo de la información financiera y administrativa. Esta actividad contribuye a evitar pérdidas de documentos, facilitar futuras consultas y optimizar los procesos relacionados con registros contables y tributarios. \r\nLa clasificación mensual de las facturas fortalece la gestión documental de AIA Consultores y Constructores, permitiendo contar con información más ordenada y disponible para revisiones, reportes y trámites relacionados con SUNAT y otras actividades administrativas de la empresa.', 1),
(207, 247, 'Análisis de inconsistencia visual entre index.php e inicio.php', 'Descripción de la actividad:\r\n\r\nSe identificó que la página index.php mostraba correctamente el diseño completo (colores, imágenes, estilos CSS).\r\n\r\nLa página inicio.php (ubicada en la subcarpeta Pages/) se mostraba como texto plano, sin estilos ni imágenes.\r\n\r\nSe verificaron las rutas de los archivos CSS, JS e imágenes en ambos archivos.\r\n\r\nSe inspeccionó la consola del navegador (F12) y se identificaron errores 404 (archivos no encontrados).\r\n\r\nCausa raíz: Las rutas relativas funcionaban desde la raíz pero fallaban desde la subcarpeta Pages/.', 1),
(208, 98, 'Sección Nosotros', 'Modificar la seccion de Nosotros.php y sus partes. Añadir contenido de cada parte de Quienes somos y sobre AIA.', 1),
(209, 254, 'Corrección de rutas de CSS y favicon en el encabezado', 'Se modificaron todas las etiquetas <link> del <head> en inicio.php.\r\n\r\nSe agregó la ruta absoluta /aiaweb/ al inicio de cada recurso.\r\n\r\nCambios realizados:', 1),
(210, 255, 'Actualización de rutas de imágenes y archivos JavaScript', 'Se localizaron todas las etiquetas <img> en el cuerpo del documento.\r\n\r\nSe corrigieron las rutas de las imágenes del carrusel de proyectos.\r\n\r\nSe corrigieron las rutas de las imágenes de la sección de contacto.\r\n\r\nSe actualizaron las rutas de los scripts al final del <body>.', 1),
(211, 256, 'Corrección de rutas de includes de layouts (header, footer, etc.)', 'Se identificó que los include() de PHP también fallaban porque buscaban en la carpeta equivocada.\r\n\r\nSe modificaron todas las rutas de include() para que subieran un nivel usando ../.\r\n\r\nCambios realizados:', 1),
(212, 257, 'Corrección de estructura HTML del botón WhatsApp y pruebas de funcionalidad', 'Se detectó que el botón de WhatsApp tenía una estructura HTML incorrecta (<button> conteniendo un <a>).\r\n\r\nSe reemplazó por un enlace <a> directo con la clase CSS correspondiente.\r\n\r\nCambio realizado:', 1),
(213, 258, 'Avance del Proyecto - Semana 1', '1. Reunión de planificación\r\nReunión con el equipo para definir objetivos de la semana y asignar tareas\r\n2. Desarrollo de módulo de usuarios\r\nImplementación de funcionalidades CRUD para el sistema de cursos\r\n3. Revisión de requerimientos\r\nAnálisis y validación de nuevos requerimientos del cliente\r\n4. Documentación técnica\r\nActualización de documentación del proyecto\r\n5. Capacitación en PHP\r\nCurso de actualización en PHP 8 y buenas prácticas', 1),
(214, 259, 'Avance del Proyecto - Semana 1', '1. Implementación de APIs\r\nDesarrollo de endpoints REST para el sistema\r\n2. Pruebas de integración\r\nTesting de los módulos desarrollados\r\n3. Optimización de base de datos\r\nMejora de consultas SQL y rendimiento\r\n4. Reunión con stakeholders\r\nPresentación de avances del proyecto\r\n5. Corrección de errores\r\nSolución de bugs reportados en producción', 1),
(215, 260, 'Avance del Proyecto - Semana 1', '1. Desarrollo de frontend\r\nImplementación de interfaces de usuario con Bootstrap\r\n2. Seguridad y autenticación\r\nMejora del sistema de login y permisos\r\n3. Pruebas de usuario\r\nTesting con usuarios finales y feedback\r\n4. Refactorización de código\r\nMejora de calidad y mantenibilidad del código\r\n5. Planificación de sprints\r\nDefinición de tareas para el siguiente sprint', 1),
(216, 261, 'Avance del Proyecto - Semana 1', '1. Despliegue en producción\r\nPublicación de nuevas funcionalidades\r\n2. Monitoreo del sistema\r\nSupervisión del rendimiento y logs\r\n3. Capacitación en seguridad\r\nCurso de buenas prácticas de seguridad\r\n4. Revisión de código\r\nCode review con el equipo\r\n5. Reporte de avances\r\nElaboración de reporte de progreso', 1),
(217, 262, 'Avance del Proyecto - Semana 1', '1. Revisión de avances semanales\r\nEvaluación del progreso de la semana\r\n2. Cierre de tareas\r\nFinalización de tareas pendientes\r\n3. Documentación final\r\nPreparación de documentación entregable\r\n4. Planificación próxima semana\r\nDefinición de objetivos para la semana 2\r\n5. Reunión de equipo\r\nRetrospectiva de la semana', 1),
(218, 263, 'Reporte Fin de Semana - Semana 1', '1. Reporte de avances\r\nElaboración de reporte semanal detallado\r\n2. Mantenimiento del sistema\r\nVerificación y mantenimiento preventivo\r\n3. Backup de datos\r\nRespaldo de la base de datos\r\n4. Análisis de métricas\r\nRevisión de indicadores de desempeño\r\n5. Planificación de mejoras\r\nPropuesta de mejoras para el sistema', 1),
(219, 265, 'Instalación y configuración inicial del sistema en localhost', 'Se instaló y configuró el sistema Academy LMS en el entorno local XAMPP.\r\n\r\nSe importó la base de datos academy_lms desde el archivo Instal.lsq.\r\n\r\nSe solucionaron errores de compatibilidad con PHP 8.2 modificando los archivos core de CodeIgniter.\r\n\r\nSe configuró el archivo database.php para conectar con la base de datos local.\r\n\r\nSe creó el usuario administrador: admin@academy.com / password.', 1),
(220, 266, 'Creación del primer curso y gestión de contenido', 'Se creó el curso \"PHP desde Cero\" con 3 módulos y 7 lecciones.\r\n\r\nSe organizaron las secciones y lecciones con contenido educativo.\r\n\r\nSe realizaron pruebas de visualización en el frontend (vista de estudiantes).\r\n\r\nSe gestionaron las categorías y subcategorías del sistema.', 1),
(221, 267, 'Migración de archivos al hosting', 'Se subió el archivo Academy-LMS.zip al hosting mediante el administrador de archivos de cPanel.\r\n\r\nSe extrajo el archivo ZIP en la carpeta cursos.aiaingenieros.com.\r\n\r\nSe movieron los archivos a la raíz del sitio para su correcto funcionamiento.\r\n\r\nSe eliminaron los archivos temporales y la carpeta vacía.', 1),
(222, 269, 'Pruebas de funcionalidad y solución de errores', 'Se realizaron pruebas de acceso a la plataforma desde el dominio cursos.aiaingenieros.com.\r\n\r\nSe detectó un error \"Access denied for user \'aiaingen\'@\'localhost\'\" al intentar conectar con la base de datos.\r\n\r\nSe intentó resolver el error mediante la reasignación de permisos desde phpMyAdmin y MySQL Databases.\r\n\r\nEl error persiste debido a problemas de permisos en el hosting. Se requiere intervención del proveedor o gestión avanzada.\r\n\r\nSe intentaron múltiples métodos: SQL directo, Database Wizard y asignación manual desde cPanel.', 1),
(223, 268, 'Pruebas de funcionalidad y solución de errores Descripción:', 'Se realizaron pruebas de acceso a la plataforma desde el dominio cursos.aiaingenieros.com.\r\n\r\nSe detectó un error \"Access denied for user \'aiaingen\'@\'localhost\'\" al intentar conectar con la base de datos.\r\n\r\nSe intentó resolver el error mediante la reasignación de permisos desde phpMyAdmin y MySQL Databases.\r\n\r\nEl error persiste debido a problemas de permisos en el hosting. Se requiere intervención del proveedor o gestión avanzada.\r\n\r\nSe intentaron múltiples métodos: SQL directo, Database Wizard y asignación manual desde cPanel.', 1),
(224, 272, 'Entrega de usuarios', 'Se realizó la entrega y asignación de usuarios correspondientes, verificando el acceso y la información necesaria para su utilización', 1),
(225, 274, 'LIBERACION Y MEJORAMIENTO DEL CAFETIN ', 'se  desocupo el espacio destinado para los alimentos y   comedor (cafetin) con ayuda de algunos compañeros se le dio su respectiva limpieza  barrimos y trapeamos para dejar  el espacio a disposicion de una remodelacion', 1),
(226, 277, 'Aplicación de metodología 5S: orden y limpieza', 'Se realizó la aplicación de la metodología 5S en las instalaciones de la empresa, efectuando actividades de orden y limpieza en las áreas de trabajo. Se organizaron los materiales y elementos existentes, procurando mantener los espacios despejados, limpios y adecuados para el desarrollo de las actividades laborales. Esta actividad tuvo como finalidad contribuir a mejorar las condiciones de trabajo y prevenir posibles riesgos asociados al desorden y la falta de limpieza.', 1),
(227, 278, 'post de publicidad', '', 1),
(228, 272, 'Capacitación para el llenado de informes', 'Se brindó capacitación y orientación sobre el correcto llenado de los informes, explicando el procedimiento, los datos requeridos y las consideraciones necesarias para su adecuada presentación', 2),
(229, 279, 'Prueba ', '', 1),
(230, 272, 'Limpieza y reorganización del cafetín', 'Se realizó la limpieza general del cafetín, incluyendo el ordenamiento y reorganización del ambiente, con la finalidad de mantener un espacio limpio, ordenado y adecuado para su uso', 3),
(231, 272, 'Colocación de terminales en cables RJ45', 'Se realizó el ponchado y colocación de terminales RJ45 en los cables de red, verificando el correcto orden de los conductores, asegurando su adecuada conexión y funcionamiento para la transmisión de datos', 4),
(232, 276, 'Mantenimiento del cafetín ', 'Orden y limpieza para poner operativo el cafetín de la empresa donde limpiamos los residuos ', 1),
(234, 276, 'Instalación de luz ', 'Instalación de canaletas para el cable de luz como también mantenimiento de la puerta del cafetín de la empresa ', 3),
(235, 281, 'CREDENCIALES Y ACSESO AL SERVIDOR', 'Me dieron acceso al servidor aunqie al principio hubo algunos incovenientes para que mi laptop reconozca al servidor, se me dio el ingreso al sistema y la web de la empresa.', 1),
(236, 281, 'FIJAR UN CONECTOR RJ-45', 'Se empezo a crimpar los rj-45, realizando el proceso correctamente se ordeno los pequeños hilos internos siguiendo un codigo de colores estandarizado segun el estandar T568B que es el mas comun para redes de oficina.', 2),
(237, 282, 'post de topografia', 'un post del tema de topografia para hacer publicidad a la empresa ', 1),
(238, 287, 'Limpieza de cafetín', 'Se realizó segunda jornada de limpieza del cafetín, limpieza de ambiente, plan de reestructuración de ambiente y color.', 1),
(240, 277, 'Complementación de documentación técnica de servicios de instalación', 'Realicé el llenado y complementación de documentación técnica relacionada con un servicio de instalación, solicitado por el ingeniero responsable. Las actividades consistieron en completar las partes pendientes del documento, principalmente la incorporación de imágenes referenciales y la elaboración de información correspondiente a la descripción técnica de los servicios y elementos considerados. El trabajo se efectuó siguiendo las indicaciones proporcionadas, con el objetivo de completar y presentar adecuadamente la documentación requerida.', 2),
(241, 286, 'Pintado del cafetín ', 'Lijado y pintado del cafetín de la empresa ', 1),
(242, 283, 'Complementación de documentación técnica para servicios de instalación', 'Se continuó con el llenado y complementación de la documentación técnica correspondiente a los servicios de instalación solicitados por el ingeniero responsable. Durante la jornada se trabajó principalmente en la elaboración de la Finalidad Pública y el apartado I. Características del Servicio, desarrollando y organizando la información técnica necesaria de acuerdo con los requerimientos establecidos. Asimismo, se revisó la redacción y presentación de la información para completar adecuadamente la documentación solicitada.', 1),
(243, 286, 'Colocación de mesa en el cafetín ', 'Colabore con la tarea de poner la mesa en el cafetín para el consumo de alimentos ', 2),
(244, 286, 'Pintado del techo ', 'Pintado y lijado en zonas afectadas por manchas amarillas ', 3),
(245, 273, 'Tarea asignadas durante la semana', 'se me asignaron ver los bug de la pagina web de la empresa.', 1),
(246, 295, 'g', '', 1),
(247, 297, 'correcion de tabla equipos', 'se corribgio la base de datos ', 1),
(248, 293, 'Lavado de cocina ', 'Lavado de la cocina para el cafetín ', 1),
(249, 296, 'Limpieza de cafetín', 'Se realizó la limpieza y acondicionamiento del área del cafetín, efectuando labores de orden e higiene general del ambiente para establecer condiciones adecuadas de uso a futuro.', 1),
(250, 299, 'Reinstalación y reconexión de cables eléctricos', 'Se realizaron trabajos de reinstalación y reconexión de cables eléctricos, verificando la correcta disposición y conexión de los conductores para garantizar el adecuado funcionamiento de las instalaciones.', 1),
(253, 303, 'Whgwehehhrhr', '', 1),
(254, 275, 'MEJORAMIENTO DEL CAFETIN  DE LA EMPREZA', 'EL DIA LUNES, COMO OBJETIVO PRINCIPAL ERA HABILITAR EL AREA DONDE EATRIA EL CAFETIN POR LO QUE ISIMOS O ORDENAMOS LAS COSAS BIEN, SACAMOS Y LIMPIAMOS LA BASURA\r\nCASI TODO EL DIA ESTUBIMOS AHI, LIMPIANDO Y ORDENANDO LAS COSAS PARA QUE AL DIA SIGUIENDE QUE ES ENTE CASO SERIA EL DIA MARTES LO PINTEMOS Y PONGAMOS TODO PROFECIONAL \r\nPARA QUE ESTA AREA SEA MAS COMODO, ASI TAMBEIN IMPLEMENDAMOS ALGUNAS COSAS.', 1),
(255, 284, 'PINTADO DE LA CEFETERIA D ELA EMPREZA', 'EL DÍA MARTES REALICÉ UNA TAREA ASIGNADA POR MI MONITOR ENCARGADO, LA CUAL CONSISTÍA EN ACCEDER AL SERVIDOR DE MANERA REMOTA. PARA LOGRARLO, FUE NECESARIO REALIZAR LA CONFIGURACIÓN CORRESPONDIENTE EN EL SERVIDOR DE LA EMPRESA.\r\nME PUSE MANOS A LA OBRA Y CONFIGURÉ EL SERVIDOR DE LA EMPRESA PARA QUE RESPONDIERA DE FORMA REMOTA, LOGRANDO ASÍ DESDE MI COMPUTADORA MODIFICAR, REVISAR Y REALIZAR TODAS LAS OPERACIONES DE MANERA REMOTA. EL ÚNICO INCONVENIENTE QUE TUVE ESE DÍA FUE QUE NO CONTABA CON LOS PERMISOS SUFICIENTES, POR LO QUE TUVE QUE SOLICITARLOS AL ADMINISTRADOR, EN ESTE CASO AL INGENIERO.\r\nLA META DE ESE DÍA SE LOGRÓ CON ÉXITO. POSTERIORMENTE, NOS DEDICAMOS A ACONDICIONAR EL ÁREA DE LA CAFETERÍA PARA QUE SE ENCUENTRE EN MEJORES CONDICIONES. ', 1),
(256, 305, 'PONER CONTROL REMOTO Y PINTADO DE LA CEFETERIA D ELA EMPREZA', 'EL DIMA MARTES POR LA MAÑANA MI PERSONA ETUBO METIDO EN LA COMPUTADORA PARA CULMINAR EL CONTROL REMOTO AL SERVIDOR DE LA EMPREZA, AL PRINSIPIO FUE COMPLICADO YA QUE NO TENIA LOS PERMISOS NESESARIO  DEL SERVIDOR DE LA EMPRESA ASI QUE LO MAS PRUDENGE FUE QU RFEARME LA PC BUNO LO S COMPONENDES DEL SERVIDOR PARA EMNTRAR A SUS AJUSTES Y CONFIGURARLO MANUALMENTE, PARA QEU ESTA ME PERMITA CONTROLARMO DESDE MI PC, Y ASI NO USAR LA PC DEL SERVIDOR, CULMINADO EL PROYECTO, O BUENO ESA TAREA PUES EN LA TARDE NOS PUSIMOS A PINTAR EL CAFETIN.', 1),
(257, 291, 'VEREFICAR Y ANALIZAR LA PAGINA WEB DE LA EMPRESA', 'EL DÍA MIÉRCOLES DESCARGUÉ LA PÁGINA WEB DE LA EMPRESA Y LA ABRÍ EN EL SERVIDOR LOCAL PARA VERIFICAR QUE TODO ESTUVIERA EN ORDEN, YA QUE NUESTRO LÍDER INDICÓ QUE PRESENTABA FALLAS Y ERRORES. ESTOS DEBÍAN SER CORREGIDOS PARA QUE LA PÁGINA WEB FUNCIONARA CORRECTAMENTE Y NO TUVIERA FALLOS.\r\nEL ÚNICO INCONVENIENTE QUE TUVE FUE QUE LA BASE DE DATOS NO SE ABRÍÓ COMPLETAMENTE, POR LO QUE TUVE QUE INSTALAR ALGUNOS PAQUETES ADICIONALES PARA QUE FUNCIONARA EN SU TOTALIDAD. ESE DÍA SOLO PROCEDÍ A ANALIZAR EL SISTEMA Y A IDENTIFICAR LOS ERRORES, PARA CORREGIRLOS EN UN DÍA POSTERIOR. MIS COMPAÑEROS DEL ÁREA DE INFORMÁTICA TAMBIÉN ESTABAN REALIZANDO LA MISMA LABOR.', 1),
(258, 301, 'whaticket-master', 'EL DÍA JUEVES REALICÉ UNA ACTIVIDAD MUY ESPECIAL: ABRÍ EL PROYECTO WHATICKET-MASTER EN EL SERVIDOR LOCAL PARA ANALIZAR SU CONTENIDO. INICIALMENTE SUPUSE QUE ESTABA DESARROLLADO CON LOS LENGUAJES QUE YA CONOZCO, TALES COMO PHP, PERO DESCUBRÍ QUE SE UTILIZÓ DOCKER COMO SERVIDOR, DONDE SE GESTIONA TODO EL CÓDIGO DE PROGRAMACIÓN.\r\nLA ÚNICA FORMA QUE ENCONTRÉ PARA EJECUTARLO ADECUADAMENTE FUE MEDIANTE LA INSTALACIÓN DE UNA MÁQUINA VIRTUAL, DONDE PUEDE FUNCIONAR DE MANERA SEGURA. ASIMISMO, ENCONTRÉ ARCHIVOS CON VIRUS, UN INCONVENIENTE QUE NO ESPERABA. ACTUALMENTE SIGO EN PROCESO DE ANÁLISIS Y AVANZO APROXIMADAMENTE AL 50%.', 1),
(259, 288, '', '', 1),
(260, 307, 'Elaboración del informe semanal', 'Se realizó el llenado y elaboración del informe semanal de las actividades desarrolladas durante la semana de prácticas en la empresa. Se recopilaron y organizaron las actividades realizadas, considerando las labores de orden, limpieza y apoyo en la elaboración de documentación técnica, con la finalidad de presentar de manera ordenada las actividades ejecutadas durante la semana.', 1),
(261, 294, 'Limpieza y acondicionamiento del área del cafetín', 'Se realizó la limpieza y acondicionamiento del área del cafetín de la empresa, incluyendo la limpieza de la cocina y de las superficies de trabajo. Se efectuó el retiro de residuos y la organización de los espacios, con la finalidad de mantener condiciones adecuadas de orden, limpieza e higiene para el desarrollo de las actividades.', 1),
(262, 302, 'Limpieza y acondicionamiento general de las instalaciones', 'Se continuó con las actividades de limpieza general de las instalaciones de la empresa, realizando labores de limpieza y acondicionamiento en los diferentes espacios de trabajo. Se contribuyó a mantener las áreas libres de residuos, ordenadas y en condiciones adecuadas para el desarrollo de las actividades laborales, promoviendo un ambiente de trabajo limpio y seguro.', 1),
(263, 307, 'Reunión general de coordinación', 'Se participó en una reunión general de la empresa, en la cual se trataron aspectos relacionados con las actividades y trabajos que se vienen desarrollando. Asimismo, se brindaron indicaciones y coordinaciones para la continuidad de las actividades, permitiendo conocer las tareas y responsabilidades programadas.', 2),
(264, 287, 'Conexión de cables de internet:', 'Se realizó la conexión e instalación de cables de red, efectuando el tendido y conexionado correspondiente para habilitar los puntos de acceso a la red.', 2),
(265, 287, 'Prueba de cables crimpeados:', 'Se realizaron pruebas de continuidad y funcionamiento de los cables de red previamente crimpeados, verificando la correcta transmisión de datos y el estado de las conexiones.', 3),
(266, 299, 'Asignación de labores', 'Se realizó la asignación y distribución de labores al personal, estableciendo las actividades correspondientes y coordinando las responsabilidades de acuerdo con las necesidades de trabajo.', 2),
(267, 310, 'Reunión con fines de objetivos', 'Se llevó a cabo una reunión de coordinación orientada a establecer y revisar objetivos de trabajo, definiendo actividades, responsabilidades y lineamientos para el cumplimiento de las metas establecidas.', 1),
(268, 310, 'Jornada de juegos de mesa Punder', 'Se desarrolló una jornada de integración mediante juegos de mesa Punder, promoviendo la participación, comunicación y compañerismo entre los colaboradores, en un ambiente de recreación y sana convivencia.', 2),
(269, 319, 'Continuación de la limpieza del cafetín y elaboración del informe diario', 'Se continuó con las actividades de limpieza y orden del cafetín, realizando el acondicionamiento de los espacios y procurando mantener las áreas limpias y despejadas para contribuir a adecuadas condiciones de higiene y seguridad.\r\n\r\nPosteriormente, se realizó el llenado y actualización del informe diario, registrando las actividades desarrolladas durante la jornada y organizando la información correspondiente para mantener un adecuado control y seguimiento de las labores realizadas.', 1),
(270, 320, 'INSTALACION DE LAMINA DE PARED ', 'Realice la instalación de lámina para la pared en la cafetín, para evitar que las paredes se manchen de grasas y aguas ', 1),
(271, 314, 'Revisión de avance de tareas y responsabilidades entregadas', 'Se realizó la revisión y avance de las principales tareas y responsabilidades relacionadas con el área de innovación, estableciendo los encargados y alcances de cada actividad. Se revisaron las prioridades y próximos pasos para facilitar la coordinación y seguimiento de los trabajos.', 1),
(272, 314, 'Poner en funcionamiento la plataforma de cursos.', 'Se realizaron actividades orientadas a poner en funcionamiento la plataforma de cursos, revisando su configuración, estructura y componentes principales. Se verificaron los elementos necesarios para asegurar su disponibilidad y correcto funcionamiento antes de su utilización.', 2),
(274, 326, 'Testear la pagina gestion web', 'La pagina  como tal se encarga de las asistencias informes  basicamente es un control de personal ,implemente el preyecto a un estorno  local para su facil  entendimiento  ,se tuvo que hacer cambios en algunos documentos como  la conexion a la database por que  todo estaba listo para ser desplegado en la web ', 2),
(275, 315, 'implemenatocion de  sitios web a entorno  local para su entendimiento ', 'mediate  la conexion de la red se optivo acceso  a la documentacion de la empresa pude dar con  los modulos que se usaron  para la pagina web de la empresa y  la pagina de gastion web y con ella venian  datos de gran importancia para la empresa  se encontraron carpertas con sus respectivas fechas y  nombres de las personas quienes las desarrollaron ', 1),
(276, 328, 'Cambio de idioma a la base de datos', 'Se realizó la actualización del idioma de la base de datos del sistema de cursos, adaptando la información del inglés al español. Esta modificación permitirá una mejor comprensión y experiencia para los usuarios, considerando que la plataforma originalmente fue desarrollada en inglés.', 1),
(277, 328, 'Reunión con el gerente para trazar planes del área de sistemas', 'Se llevó a cabo una reunión con el gerente para revisar y analizar los principales objetivos, necesidades y próximos planes del área de Sistemas TI. Asimismo, se establecieron lineamientos y prioridades para orientar las futuras actividades y proyectos del área.', 2),
(278, 322, 'Arreglo del almacén ', 'Clasificación de materiales y ordenar los materiales', 1),
(279, 322, 'Visita a obra ', 'Medir el establecimiento y realizar un borrador del plano con medidas ', 2),
(280, 335, 'análisis de estructura de web de cursos', 'se comenzó al análisis de la estructura de datos de la estructura del sistema de curso.\r\nEl sistema usa una arquitectura antigua que requiere una actualización en distintos puntos.\r\nLa plataforma tiene diferentes idiomas pero no contiene los datos de ninguno.', 1),
(281, 323, 'Revisión de matriz IPERC, organización de materiales y medición de las instalaciones de un restaurante', 'Al iniciar la jornada, se realizó la búsqueda y revisión de un modelo de matriz IPERC, con la finalidad de contar con una referencia para su posterior elaboración y aplicación en las actividades de seguridad y salud en el trabajo.\r\n\r\nPosteriormente, se realizaron actividades de orden y clasificación de cables, agrupándolos y organizándolos adecuadamente para facilitar su identificación, almacenamiento y uso, contribuyendo a mantener un espacio de trabajo más ordenado y seguro.\r\n\r\nFinalmente, nos trasladamos al centro de la ciudad para visitar un restaurante próximo a iniciar sus actividades, donde se realizaron mediciones de las dimensiones de sus instalaciones. Esta información permitirá contar con datos necesarios para la evaluación y elaboración de documentación relacionada con la seguridad del establecimiento.', 1),
(282, 337, 'Análisis de la estructura de web de cursos segunda parte', 'Se continuo con le análisis del sistema de cursos con la revisión de los componentes relacionados con la estructura de datos, identificando dependencias, posibles inconsistencias y puntos que puedan representar riesgos durante el proceso de actualización.', 1),
(283, 289, '1. DIAGNOSTICO, HALLAZGO DE BUGS Y CORRECIONES', 'En el marco del aseguramiento de calidad de software (QA) para la plataforma web de AIA Consultores y Constructores, se procedió a realizar una auditoría exhaustiva sobre el sistema en producción (https://aiaingenieros.com/) con el objetivo de identificar vulnerabilidades, enlaces rotos y fallas de persistencia de datos que afecten la experiencia del usuario y la conversión comercial. Las incidencias detectadas en la web oficial fueron replicadas, diagnosticadas y corregidas en el entorno de desarrollo local antes de su despliegue final.', 1),
(284, 289, '2. BUG-01: Auditoría, Diagnóstico y Corrección del Formulario de Contacto y Captación de Clientes en la Web Institucional', 'Fallo Detectado: En la página principal en producción, el formulario de captación rápida presentaba un comportamiento simulado (efecto placebo): al presionar el botón \"ENVIAR\", este cambiaba visualmente a color verde con el texto \"? ENVIADO\", pero en ningún momento guardaba los datos en la base de datos de la empresa ni los enviaba a ningún servidor.\r\nCausa Raíz:\r\nEl formulario intentaba comunicarse con el archivo\r\nApi/contactoApi.php\r\n, el cual no existía en el servidor en producción (retornando error de red HTTP 404 Not Found).\r\nLos campos de entrada (input) no contaban con validaciones de tipo ni longitud, permitiendo ingresar números incompletos o letras en el campo de teléfono.\r\n2. Proceso Técnico de Corrección y Desarrollo:\r\nCreación del Controlador Backend (\r\nApi/contactoApi.php\r\n):\r\nSe programó un endpoint en PHP que recibe solicitudes asíncronas en formato JSON (php://input).\r\nSe implementó la validación estricta del número telefónico asegurando que tenga exactamente 9 dígitos numéricos con strlen() === 9 y ctype_digit().\r\nSe diseñó el auto-aprovisionamiento de la tabla contactos_web en MySQL con CREATE TABLE IF NOT EXISTS para registrar nombre, teléfono, fecha y dirección IP del cliente.\r\nSe generó la redirección automatizada hacia el WhatsApp corporativo oficial de AIA (+51 926 534 167) con el mensaje codificado mediante urlencode().\r\nRefactorización del Frontend (\r\nAssets/js/contacto.js\r\n):\r\nSe aplicó una máscara en tiempo real que bloquea la escritura de caracteres no numéricos en el campo de teléfono.\r\nSe integró la API fetch() con manejo de estados visuales (\"Enviando...\", alertas de error y confirmación de éxito).', 2),
(287, 298, 'BUG 02: DETALLE DE SERVICIOS (HIPERVINCULO ROTO servicios.php)', 'Al auditar la navegación interna y la experiencia de usuario (User Experience -UX) en la ficha de detalle de un servicio en el servidor web oficial, de detectaron tres incidencias criticas:\r\nHipervínculo Roto (Error HTTP 404 de Apache):\r\nCuando un usuario ingresa a ver el detalle de un servicio (por ejemplo: Diseño Estructural, Topografía, Saneamiento) e intenta regresar al catálogo general haciendo clic en el botón \"Volver a Servicios\" o en la barra de migas de pan (breadcrumb), el servidor web Apache responde con una pantalla blanca de error:\r\nHTTP 404 Not Found - El objeto /Pages/serviciosAIA.php no fue encontrado en este servidor.\r\nEsto ocurría porque el enlace apuntaba al archivo inexistente serviciosAIA.php en lugar de servicios.php, dejando al usuario atrapado en un callejón sin salida dentro de la web.\r\nNúmero de WhatsApp Ficticio en el Botón de Cotización:\r\nEn la ficha del servicio existe el botón de llamada a la acción (Call to Action - CTA) \"Escribir por WhatsApp\". Al hacer clic, el script abría una conversación con el número de prueba ficticio +51 999 999 999. Cualquier cliente real en internet que deseaba contratar el servicio intentaba comunicarse con un número inexistente.\r\nVulnerabilidad de Excepciones en PHP 8 (Pantalla Blanca de la Muerte):\r\nEl bloque PHP de captura de datos utilizaba la cláusula catch (Exception $e). En la jerarquía de PHP 8, si la variable $_GET[\'id\'] era manipulada o si el objeto $pdo era nulo, el intérprete lanzaba un error de tipo TypeError (que hereda de Error y no de Exception), provocando una detención fatal del script sin mostrar interfaz gráfica.\r\nExplicación de las Mejoras Técnicas en PHP:\r\n(int)$_GET[\'id\']: Hace un casteo forzado (type casting) a número entero, neutralizando cualquier intento de inyección de código alfanumérico por URL.\r\ncatch (\\Throwable $e): En PHP 8, \\Throwable es la interfaz base que atrapa tanto excepciones de base de datos (PDOException) como errores fatales del intérprete (TypeError, Error), evitando pantallas blancas.\r\nurlencode($servicio[\'sub_titulo\']): Codifica el nombre del servicio para enviarlo como parámetro URL hacia contacto.php?servicio=..., permitiendo que la página de contacto reconozca automáticamente qué servicio desea cotizar el cliente.\r\nSe corrigió la construcción del enlace hacia WhatsApp con la línea comercial oficial:\r\n\r\nencodeURIComponent(...): Codifica caracteres especiales en español (espacios, tildes y dos puntos) para garantizar que la URL de WhatsApp sea 100% válida en cualquier navegador móvil o de escritorio.\r\n51926534167: Asigna el número telefónico real del área comercial de AIA Consultores.\r\nrel = \'noopener noreferrer\': Directiva de seguridad web que previene ataques de suplantación de ventana (Tabnabbing) cuando se abren enlaces externos en nuevas pestañas (target=\"_blank\").\r\nPrueba de Retorno al Catálogo: Se hizo clic en \"Volver a Servicios\"; la página navegó instantáneamente y de forma fluida hacia servicios.php sin ningún error 404.\r\nPrueba del Botón de WhatsApp: Se hizo clic en \"Escribir por WhatsApp\"; se abrió la pestaña oficial de WhatsApp con el número +51 926 534 167 y el texto pre-cargado:\r\n\"Hola AIA Consultores, me interesa obtener información y cotización sobre: Diseño Estructural\".\r\nPrueba de Integración con Formulario de Contacto: Se hizo clic en \"Solicitar Cotización Formal\"; el sistema redirigió a contacto.php?servicio=Dise%C3%B1o+Estructural, reconociendo automáticamente el servicio en el formulario de cotizaciones\r\n\r\n', 3),
(288, 298, 'BUG 03: ASISTENTE VIRTUAL IA (FALLO DE RENDERIZADO DEL ICONO FONTAWESONE Y RUTAS RELATIVAS)', 'El Asistente Virtual Inteligente (Chatbot IA) es el canal interactivo 24/7 de la plataforma web de AIA Consultores y Constructores S.A.C. (https://aiaingenieros.com/), diseñado para responder consultas técnicas de clientes sobre diseño estructural, saneamiento, obras civiles y topografía.\r\nDurante la auditoría sobre la web oficial en producción, se detectó que el botón flotante del asistente aparecía como un círculo naranja completamente vacío sin ícono visible, lo que impedía que los usuarios supieran que existía un chat. Además, al navegar en subdirectorios internos (/Pages/), el asistente dejaba de funcionar arrojando errores HTTP 404 por una ruta fija en JavaScript, y errores HTTP 500 por falta de tablas relacionales en MySQL.\r\nObjetivos Técnicos Planteados:\r\nCorregir el renderizado de la iconografía vectorial en la barra de navegación (\r\nPages/layouts/navbar.php\r\n) garantizando compatibilidad con la librería FontAwesome Free.\r\nImplementar un algoritmo de resolución dinámica de rutas en JavaScript para que el cliente web consuma el backend sin importar el nivel de profundidad de directorios (/ o /Pages/).\r\nDiseñar un mecanismo de auto-aprovisionamiento DDL en MySQL para las tablas chatbot_sessions y chatbot_history, asegurando la persistencia de conversaciones.\r\nBlindar el controlador backend en PHP 8 (Chatbot/process.php) con manejo polimórfico de excepciones (\\Throwable) y timeouts de conexión hacia la API de Google Gemini.\r\nLa solución del Asistente Virtual se organizó bajo una arquitectura modular de tres capas:\r\nCapa Frontend (Pages/layouts/navbar.php): \r\nRenderiza el botón flotante con el glifo vectorial estándar <i class=\"fas fa-comments\"> en color blanco sobre fondo naranja (#FE7F00) y ejecuta un algoritmo en JavaScript que detecta la profundidad de la URL para consumir el backend sin fallos de ruta.\r\nCapa de Control Backend (Chatbot/process.php): \r\nEndpoint REST en PHP 8 que recibe el mensaje JSON (php://input), gestiona la sesión con session_id, auto-aprovisiona las tablas en MySQL si no existen y delega el razonamiento a la IA.\r\nCapa de Inteligencia y Persistencia (Chatbot/ChatAgent.php & MySQL): \r\nConecta de forma segura con la API de Google Gemini vía cURL con timeout de 12 segundos y almacena el historial completo de la conversación (chatbot_history) mediante consultas preparadas PDO.\r\nPROCESO DETALLADO PASO A PASO:\r\nFASE 1: DIAGNÓSTICO DEL FALLO EN PRODUCCIÓN (https://aiaingenieros.com/)\r\nSe ingresó a la página web en producción https://aiaingenieros.com/.\r\nDetección Visual: En la esquina inferior derecha, el botón flotante del asistente se mostraba como un círculo naranja totalmente vacío sin ícono adentro.\r\nInspección de Red (F12): Al navegar hacia https://aiaingenieros.com/Pages/inicio.php e intentar interactuar con el chat, la pestaña Network registró una petición fallida:\r\nPOST https://aiaingenieros.com/Pages/Chatbot/process.php 404 (Not Found)\r\nEl navegador buscaba la carpeta /Chatbot/ dentro de /Pages/, provocando un fallo de ruta relativa que dejaba al asistente inoperativo.\r\nFASE 2: INSPECCIÓN DEL CÓDIGO DEFECTUOSO EN VSC (Pages/layouts/navbar.php)\r\n\r\nSe abrió el archivo Pages/layouts/navbar.php en Visual Studio Code, examinando las líneas originales 106 a 108:\r\nAnálisis Técnico de las Fallas del Código Original:\r\nClase Inexistente: fa-comment-alt-dots pertenece a la versión de pago (FontAwesome Pro). Al estar enlazada en el proyecto la versión gratuita (FontAwesome 6 Free), el navegador no encontraba el glifo vectorial y le asignaba tamaño 0px × 0px, dejando el botón naranja vacío.\r\nRuta Fija: La constante const API_ENDPOINT = \'/Chatbot/process.php\' causaba error 404 al ejecutarse desde subdirectorios como /Pages/.\r\nFalta de Tablas en MySQL: Si la base de datos no tenía creadas previamente las tablas del chatbot, la consulta backend lanzaba una excepción fatal no controlada (error HTTP 500).\r\n\r\nFASE 3: CORRECCIÓN DE INTERFAZ Y ENRUTAMIENTO DINÁMICO (Pages/layouts/navbar.php)\r\nSe modificó Pages/layouts/navbar.php aplicando las siguientes correcciones de diseño y programación:(imagenes de captutra de  pantalla)\r\n<i class=\"fas fa-comments\"> garantiza que el navegador cargue el glifo oficial de dos burbujas de texto incluido en FontAwesome 6 Free.\r\nstyle=\"color: #ffffff !important;\" asegura un contraste cromático óptimo entre el fondo naranja corporativo (#FE7F00) y el ícono blanco, cumpliendo la pauta de accesibilidad WCAG AA.\r\nwindow.location.pathname.includes(\'/Pages/\') evalúa la URL activa del usuario. Si el usuario está dentro de /Pages/, antepone ../ para retroceder un nivel y localizar la carpeta /Chatbot/; si está en la raíz, consume directamente Chatbot/process.php.\r\nFASE 4: REFACTORIZACIÓN Y RESILIENCIA EN EL BACKEND PHP (Chatbot/process.php)\r\nSe refactorizó el script backend Chatbot/process.php implementando auto-aprovisionamiento DDL y captura con \\Throwable:\r\nFASE 5: VALIDACIÓN FUNCIONAL EN LOCALHOST Y PERSISTENCIA EN MYSQL\r\nSe ingresó a http://localhost/pagina_AIA/public_html/Pages/inicio.php.\r\nSe comprobó la visualización del botón naranja con su ícono blanco nítido de mensajes.\r\nSe abrió el chat, se digitó: \"¿Qué servicios de ingeniería ofrece AIA?\", y el asistente respondió con la información corporativa en tiempo real.\r\nEn phpMyAdmin, se verificó que la tabla chatbot_history registró la sesión, la pregunta del usuario y la respuesta de la IA con codificación UTF-8.', 4),
(289, 337, 'Generación de documento de propuesta', 'Se elaboró un documento detallado con la propuesta de actualización y mejora de la plataforma, considerando los principales hallazgos identificados durante el análisis de la estructura actual. Se incluyeron aspectos relacionados con la arquitectura, gestión de datos, idiomas y posibles puntos de mejora para futuras implementaciones.', 2);
INSERT INTO `informe_detalles` (`id_detalle`, `id_informe`, `titulo_actividad`, `descripcion_actividad`, `orden`) VALUES
(290, 337, 'Reunión para desarrollo de nueva landing page para el sistema de cursos', 'Se realizó una reunión de coordinación para revisar y definir los principales aspectos relacionados con el desarrollo de la nueva landing page. Se conversaron los requerimientos iniciales, la estructura esperada, los contenidos y los criterios a considerar durante el proceso de diseño y desarrollo.', 3),
(291, 313, 'BUG 04: PÁGINA DE ASESORÍA DE TESIS (ESTRUCTURA HTML DESORDENADA Y PIE DE PÁGINA DUPLICADO)', 'Al entrar a la sección de Asesoría de Tesis en la página web oficial e inspeccionar el código con la tecla F12, noté que la barra de navegación de arriba (header.php) estaba colocada en la línea 2 del archivo, es decir, antes de la etiqueta <!DOCTYPE html> y antes del inicio de la página (<html>).\r\n\r\nAdemás, al bajar al final de la página, el pie de página (footer) se estaba mostrando dos veces porque había una etiqueta <footer> metida dentro de otra.\r\nProblema con los navegadores: Cuando un navegador como Chrome o Edge ve código antes del <!DOCTYPE html>, entra automáticamente en un modo antiguo llamado Quirks Mode. Esto hace que la página no use las mejoras modernas de diseño y pueda verse desalineada en algunos celulares.\r\n\r\nProblema con Google (SEO): Google y otros buscadores revisan que las páginas tengan un HTML limpio y bien ordenado. Tener el menú fuera de lugar y etiquetas duplicadas hace que la página pierda posiciones en las búsquedas cuando los estudiantes buscan asesoría de tesis en internet.\r\nAbrí el archivo Pages/asesoriaTesis.php en Visual Studio Code.\r\nPuse las etiquetas principales en su orden correcto: primero <!DOCTYPE html>, luego <html lang=\"es\"> y después la sección <head>.\r\nMetí la inclusión del menú header.php y navbar.php adentro del cuerpo de la página (<body>).\r\nBorré la etiqueta sobrante <footer class=\"main-footer\"> para que el pie de página se muestre una sola vez de forma limpia.\r\nProbé la página en mi servidor local y verifiqué con F12 que la estructura quedó ordenada y sin duplicados.', 1),
(292, 321, 'BUG 05: FORMULARIO DE CONTACTO (SELECTOR SIN PRESELECCIÓN DE SERVICIOS Y FONDO ROTO)', 'Haciendo pruebas de usuario desde la página de servicios hacia la página de contacto (contacto.php), encontré tres detalles que no estaban funcionando bien:\r\n\r\nEl menú de servicios no reconocía de dónde venía el cliente: Si un cliente estaba leyendo la información de Modelado BIM o Diseño Estructural y le daba al botón de \"Solicitar Cotización\", al abrirse el formulario no aparecía ese servicio, sino que siempre se quedaba marcado el primero: \"Topografía y Geodesia\".\r\nSin opción por defecto: El menú desplegable no tenía una opción inicial tipo \"-- Selecciona un servicio --\". Si el cliente no tocaba ese campo, enviaba \"Topografía\" sin querer.\r\nImagen de fondo no cargaba y faltaba cuadro de mensaje: En la consola salía un error rojo 404 porque la imagen de fondo buscaba un archivo que no existía en el servidor (architecture_background_...png), y además el formulario no tenía ningún espacio para que el cliente pudiera escribir detalles sobre su obra o proyecto.\r\nConfusión en las cotizaciones: A los ingenieros de AIA les podían llegar solicitudes de clientes pidiendo cotizaciones de topografía cuando en realidad querían construir una casa o hacer modelado BIM, obligando a llamar al cliente solo para preguntarle qué servicio quería.\r\nFalta de información: Al no haber un cuadro de texto para detalles, el cliente no podía explicar el tamaño de su terreno, los pisos de su edificación o el tipo de asesoría que necesitaba.\r\nEn Pages/contacto.php, agregué un código en PHP para recibir el nombre del servicio que viene en el enlace ($_GET[\'servicio\']).\r\nHice que el menú desplegable compare el servicio recibido y le coloque la propiedad selected de forma automática.\r\nAgregué una primera opción obligatoria y deshabilitada (<option value=\"\" disabled selected>) para que el usuario siempre tenga que elegir un servicio si entra directamente.\r\nAgregué un campo <textarea id=\"message\"> para que el cliente pueda escribir los detalles de su proyecto u observaciones.\r\nCorregí la ruta de la imagen de fondo colocándole un archivo real que sí existe en el proyecto (../Assets/img/fondo/fondo-3-1047x531.png).', 1),
(293, 330, 'BUG 06: INCLUSIÓN DE BASE DE DATOS (RUTAS RELATIVAS INSEGURAS SIN LA CONSTANTE __DIR__)', 'Al revisar cómo las páginas de servicios se conectaban a la base de datos, vi que se usaban rutas relativas simples, por ejemplo:\r\nrequire_once \'../Config/Database.php\';\r\n\r\nEl problema con las rutas relativas (../) en PHP es que dependen de la carpeta desde donde el servidor web o la consola ejecuta el archivo (lo que se conoce como el directorio de trabajo actual). Si el archivo es llamado desde otra ubicación o a través de redirecciones del servidor, PHP se pierde, no encuentra el archivo Database.php y arroja un error fatal de archivo no encontrado (No such file or directory), haciendo que la página no cargue.\r\nCaídas inesperadas de la página: Si en el servidor se hacían tareas de mantenimiento, se ejecutaban scripts automáticos o se cambiaba la configuración de carpetas en el hosting, las páginas de servicios dejaban de cargar de la nada mostrando mensajes de error de PHP en pantalla.\r\nAbrí los archivos Pages/servicios.php y Pages/servicioDetalle.php en Visual Studio Code.\r\nReemplacé las rutas relativas por la constante mágica __DIR__ de PHP.\r\nLa constante __DIR__ le dice al servidor la ruta exacta y fija del archivo en el disco, garantizando que siempre encuentre la carpeta Config/Database.php sin importar desde dónde se abra o ejecute.\r\n', 1),
(294, 336, ' BUG 07: BASE DE DATOS Y CATÁLOGO (CARACTERES DAÑADOS CON SIGNOS ? EN TILDES Y CATÁLOGO INCOMPLETO)', 'l revisar el catálogo de servicios en el servidor local (Pages/servicios.php), encontré dos problemas importantes:\r\n\r\nTextos deformados con signos de interrogación (Mojibake): Todas las palabras que tenían tildes (á, é, í, ó, ú) o la letra \"ñ\" se mostraban mal en las tarjetas, apareciendo con signos de interrogación feos (por ejemplo: \"Dise?o y C?lculo Estructural\", \"Sistemas El?ctricos\", \"Supervisi?n\", \"Tr?mites\").\r\nCatálogo incompleto en local: En la base de datos de desarrollo solo teníamos 15 servicios de muestra, cuando la empresa en realidad cuenta con 88 servicios técnicos organizados en 12 categorías de ingeniería y consultoría.\r\nMala imagen corporativa: Los textos con signos de interrogación ? daban una apariencia descuidada ante clientes importantes, municipalidades o empresas que ingresan a consultar las fichas técnicas.\r\nFalta de información real: Al faltar más de 70 servicios en la base de datos local, no se podían probar ni validar todas las especialidades reales que ofrece AIA Consultores.\r\nConfiguración de UTF-8 en la conexión: Abrí el archivo de conexión Config/Database.php y descubrí que la conexión con PDO no tenía configurado el juego de caracteres en español. Le agregué el parámetro ;charset=utf8mb4 y el comando de inicialización PDO::MYSQL_ATTR_INIT_COMMAND => \"SET NAMES utf8mb4\".\r\nTablas con soporte multilingüe: Definí las tablas svc_categorias y svc_items en MySQL con la regla COLLATE utf8mb4_unicode_ci para soportar tildes, eñes y caracteres especiales sin deformarse.\r\nSincronización del catálogo completo: Sincronicé la base de datos local importando los 88 servicios oficiales en sus 12 categorías completas (Viviendas, Ingeniería y Construcción, Topografía, Saneamiento Legal, etc.) con sus fotos y descripciones técnicas impecables.', 1),
(295, 347, 'COMVERTIR EL CODIGO  DE INGLE A ESPAÑOL ', 'HOY TUVE UNA ACTIVIDAD MUY INTERESANTE, LA CUAL FUE COMVERTIR TODO EL CODIGO, DE INGLES A ESPAÑOL, ME DEMORE MUCHO YA QUE NO SABIA, O NO ENTENDIA TODO EL CODIGO COMPLETO POR LA QUE TUVE QEU INVESIGAR MUCHO PARA SAVER, PERO AL FINAL TUVE QEU RESOLVER, TAMBIEN ME DI CUENTA DE QUE TODO ESTABA JALADO  DESDE LA BASE DE DATOS, EN CONCLUCION, SOLO TENIA QUE DAR  COMBERTIR DESDE LOS PREFIGOS', 1),
(296, 348, 'ANALIZIZ DE BASE DE TADOS', 'EL DIA JUEVES ISIMOS LO QUE ES ANIALISE DE TATOS, PARA VER SI LAS VERSIONES DE PHP ERAN COMPATIBLES CON EL HOSTIN QUE NUESTRO INGINIERO NOS PROPORCIONO, EN EL ANALISE DE TADOS NOS DIMOS CUENTA QUE EL PROYECTO ESTAVA ECHA EN PHP VERSION 3.0.1, PERO ESTA VERSION ES ANTIGUA POR LO QUE EN EL HOSTIN QU EL INGE NOS DIO NO ENTRA, ENTONSES LA VERICON QUE TENEMOS QUE ACTUALISAR ESA UNA VERCION MAS RECIENTE O LA MAS COMPATIBLE COMO LA VERCION 5.0.1.', 1),
(297, 349, 'TERMINO DEL CAFETIN ', 'El día lunes realizamos la conclusión del trabajo del cafetín para evitar que siga ocupando más espacio. Todos aportamos ese día, cumpliendo con la indicación que nos dio el ingeniero. Por lo tanto, fue una actividad de faena en la que participamos todos, ya que todos utilizamos el cafetín. Al finalizar la jornada, la actividad quedó completamente terminada.', 1),
(298, 346, 'CULMINACION DEL CORRECCION DEL PROYECTO', 'El día de hoy corregí los errores y fallas que presentaba el sistema Academy. Asimismo, identifiqué los problemas que estaban afectando su funcionamiento para asegurar que este continúe operando de manera adecuada\r\n\r\n1. Se reemplazaron frases incompletas o repetidas.\r\n2. Se ordenaron las ideas para que el mensaje sea coherente.\r\n3. Se usó un tono formal adecuado para informes o reportes.\r\n4. Se aclaró la acción principal: corregir errores e identificar problemas.', 1),
(299, 332, 'Limpieza y acondicionamiento del cafetín y reunión sobre seguridad', 'Durante la jornada se realizaron actividades de limpieza y acondicionamiento del cafetín, efectuando el lavado de diversos utensilios y elementos utilizados en el área. Posteriormente, se colaboró en el traslado y ubicación de un mueble, el cual fue colocado con la finalidad de organizar y almacenar adecuadamente los servicios del cafetín.\r\n\r\nAsimismo, se participó en una reunión con el ingeniero, en la cual se trataron temas relacionados con la seguridad y salud en el trabajo, así como la revisión de algunos documentos correspondientes al Plan de Contingencia y a la ITSE (Inspección Técnica de Seguridad en Edificaciones). La reunión permitió conocer los aspectos y documentos que se deben considerar para mejorar las condiciones de seguridad del establecimiento.', 1),
(300, 343, 'Desarrollo y elaboración del informe', 'Durante la jornada se realizó el desarrollo y elaboración del informe, organizando la información correspondiente a las actividades realizadas y completando los diferentes apartados requeridos. Asimismo, se revisó y ordenó el contenido para mantener una adecuada presentación y registro de las actividades desarrolladas.', 1),
(301, 356, 'Analiza base de datos del sistema actualizado', 'Se realizó un análisis de la estructura y organización de la base de datos, revisando sus principales componentes, relaciones y funcionamiento, con el objetivo de identificar aspectos relevantes para la integración y continuidad del sistema.', 1),
(302, 358, 'inducción y orientación de actividades', 'Recibí instrucciones y orientación sobre las actividades que se llevaran a cabo en mi periodo de practicas. Se me explico el funcionamiento general del área de trabajo, las indicaciones que debo seguir y las tareas que desarrollare posteriormente. También tuve un primer acercamiento al entorno y a los procedimientos de trabajo se me explico algunos problemas presentes en las paginas web un poco antiguas y como se están actualizando teniendo en cuenta que se deben conservar las partes importantes y los nombres establecidos. También se me presento el funcionamiento general de una de las paginas web y se revisaron algunas del las partes que ya habían sido trabajadas', 1),
(303, 362, 'post', 'hoy hice un post para promosionar la empresa', 1),
(304, 354, 'Revisión y actualización del Plan de Actividades', 'Durante la jornada se realizó la revisión del Plan de Actividades proporcionado por el ingeniero, con la finalidad de verificar las actividades contempladas y analizar los aspectos que aún faltaban incluir. Posteriormente, se identificaron algunos puntos que requerían ser incorporados y se realizaron las modificaciones correspondientes para complementar y mejorar el contenido del plan.', 1),
(305, 361, 'Diseño y estructuración de nueva landing page', 'Se inició el proceso de diseño y estructuración de una nueva landing page, definiendo la organización de las secciones, distribución del contenido, jerarquía visual y estructura general, con el objetivo de establecer una base clara para las siguientes etapas de desarrollo.', 1),
(306, 361, 'Continuar analisis de sistema de cursos', 'Se continuó con el análisis del sistema de cursos, revisando su funcionamiento, estructura, componentes principales y flujo de navegación, con el propósito de identificar problemas para corregir errores y mejorar su estructura y experiencia de usuario.', 2),
(307, 361, 'Organización de tareas', 'Se organizaron las tareas pendientes dentro de Jira, estableciendo un sprint de trabajo que permita a los desarrolladores seleccionar actividades, priorizar sus pendientes y definir sus respectivos planes de desarrollo.', 3),
(308, 361, 'Gestión y asignación de tareas para sprint de desarrollo', 'Se preparó un sprint de desarrollo en Jira con las tareas identificadas, facilitando su selección por parte de cada desarrollador y promoviendo una mejor planificación, distribución y seguimiento de las actividades.', 4),
(309, 356, 'Revisión del sistema de cursos y compatibilidad con hosting', 'Se revisó el funcionamiento y requerimientos técnicos del sistema de cursos, evaluando su compatibilidad con el servicio de hosting disponible y verificando aspectos necesarios para su correcta implementación y operación.', 2),
(310, 356, 'Comparación y evaluación de sistemas', 'Se realizó una comparación entre ambos sistemas, analizando sus características, estructura, requerimientos, con el propósito de identificar ventajas, diferencias y la alternativa más adecuada para el nuevo hosting.', 3),
(311, 353, 'implemenatocion de  funciones de orden en las listas de funciones ', 'se agruparon las activaciones  de las listas para una facil gestios  dejando los importantes  de primera opcion  este se aplico en   equipo,proyectos y eventos especiales   en los que son de acividades unicas se le aplico una funcion para que  el resto se desactive automaticamente ', 1),
(312, 353, 'Testear si las funciones son aplicables ', 'se  reafima la necesidad de estas  mejoras   con  ona complicacion en cada una de esas como los modulos estan separados tuve compicaciones a la hora de ubicarlas pero al final se realizaron los cambios ', 2),
(313, 365, ' optimizacion visual y mejoras  en detalles de visualizacion', 'se  vio un  problema   en  la web principal a la hora de  activar un evento especial   no se mostraba la imagen correspondiente .se trabajo en ello y se logro  mostrar el fondo de los anuncios   editando archivos como inicio.js e inicio.css ', 1),
(314, 365, 'se le cambio las imagenes de  carrucel', 'motivo  ya que las anteriores eran de baja calidad de imagen por lo que al ser  apliadas se veian borrosas y daban mala imagen en mi opinion al resto del sitio web', 2),
(315, 360, 'Revisión de referencias para Header y Footer', 'Se realizó la búsqueda y revisión de diferentes referencias de Header y Footer para tomar ideas y definir una posible estructura para la página web de la empresa. Se revisaron principalmente diseños relacionados con el uso de los colores azul y naranja, buscando mantener una apariencia acorde a la identidad de IAI Constructores y al contenido que se desea implementar para cursos virtuales, capacitaciones y certificaciones.', 1),
(316, 367, 'Asistente Virtual Inteligente 3D (Sonic)', 'Avatar 3D de Sonic: Se reemplazó el botón naranja estático por un render tridimensional de Sonic en alta definición con fondo transparente (sonic.png).\r\nAnimaciones Dinámicas:\r\nFlotación continua: Movimiento vertical suave del botón flotante.\r\nPulso de radar: Aro de luz azul que se expande alrededor de Sonic para llamar la atención del usuario.\r\nEfecto Hover: Al pasar el mouse, Sonic hace un salto 3D con giro interactivo.\r\nBurbuja de Saludo Proactiva: A los 2.2 segundos de entrar a la web, aparece automáticamente un mensaje de Sonic: \"¡Hola! ?? ¿Necesitas cotizar un proyecto o asesoría en ingeniería?\".\r\nBotones Rápidos (Chips): Dentro del chat se añadieron 4 accesos directos (Servicios, Cotizar Proyecto, Asesoría de Tesis y Contacto) para responder al instante con Google Gemini AI.', 1),
(317, 352, 'BUG 08: Rutas rotas de imágenes (Error 404) en el carrusel', 'En la sección \"Nuestra Trayectoria y Cultura\", las imágenes del carrusel tenían rutas relativas sin el prefijo ../ (Assets/img/oficina1.jpg, Assets/img/proyecto1.jpg, Assets/img/equipo.jpg, Assets/img/construccion.jpg). Al ejecutarse desde /Pages/, el navegador buscaba en https://aiaingenieros.com/Pages/Assets/... generando 7 errores HTTP 404 (Not Found) por cada visita.\r\nSolución Aplicada:\r\nSe corrigieron las rutas relativas añadiendo ../Assets/img/ y enlazando los recursos fotográficos reales de alta resolución existentes en el proyecto (proyectos/proyecto1.jpg, fondo-1-694x539.png, iniciogrupo1.jpg, etc.).', 1),
(318, 359, 'BUG 09: Doble importación de script JS', 'En Pages/experiencias.php, el archivo Cliente.js estaba incluido dos veces (en la línea 550 y en la línea 570): <script src=\"../Assets/js/Cliente.js?v=3.0\"></script>. Esto provocaba doble ejecución de eventos, duplicación de listeners en botones y doble petición AJAX a la API (clientesApi.php) en cada carga.\r\nSolución Aplicada:\r\nSe eliminó la etiqueta <script> redundante de la línea 570, dejando una sola importación limpia y optimizada.\r\n', 1),
(319, 371, 'Generación y configuración del repositorio', 'Se realizó la creación del repositorio destinado al almacenamiento, administración y control de versiones de los componentes del proyecto de pagina web de cursos. Asimismo, se efectuó la configuración inicial de la estructura del repositorio, estableciendo una organización adecuada para facilitar el acceso, seguimiento y gestión de los archivos y recursos durante las diferentes etapas del desarrollo.', 1),
(320, 368, 'Revisión de referencias para Header y Footer', 'Se realizó la revisión y adaptación de una página web de prueba para IAI Constructores, tomando como referencia el diseños de paginas web. Se trabajó en la estructura visual de la página, incluyendo el encabezado, menú de navegación, sección principal, cursos, certificaciones y otras secciones informativas. También se realizó la prueba del proyecto utilizando Visual Studio Code y XAMPP para verificar su funcionamiento en el navegador.', 1),
(321, 374, 'Reunion de desarrolladores', 'Se llevó a cabo una reunión con los desarrolladores involucrados en el proyecto con el objetivo de coordinar las actividades relacionadas con el control de versiones y la organización del trabajo colaborativo. Durante la reunión se revisó la estructura definida para el repositorio, el propósito de las ramas y el procedimiento establecido para realizar cambios e integrarlos. Además, se atendieron consultas y se establecieron criterios comunes para el manejo del código y la documentación.', 1),
(322, 374, 'Entrega de repositorio y ramas', 'Finalmente, se realizó la entrega del repositorio previamente configurado, incluyendo las ramas creadas y la estructura definida para el desarrollo del proyecto. La entrega permitió proporcionar al equipo una base de trabajo organizada y preparada para continuar con las actividades de desarrollo. Asimismo, se puso a disposición el manual de Git como material de consulta para facilitar el uso correcto del repositorio y mantener un flujo de trabajo uniforme entre los integrantes del equipo.', 2),
(323, 371, 'Creación y organización de ramas en el repositorio', 'Se procedió con la creación de las diferentes ramas de trabajo requeridas para organizar adecuadamente el proceso de desarrollo. Esta estructura permite separar las funcionalidades y actividades desarrolladas por los integrantes del equipo, facilitando la incorporación de cambios, la revisión del código y la posterior integración de los avances en las ramas correspondientes.', 2),
(324, 374, 'Elaboración del manual de Git', 'Se desarrolló un manual de apoyo para orientar a los integrantes del equipo en el uso de Git y en la gestión del repositorio. El documento incluye instrucciones sobre los principales comandos y procedimientos, tales como la clonación del repositorio, creación y cambio de ramas, registro de modificaciones mediante commits, actualización de información y envío de cambios al repositorio remoto. También se incluyeron recomendaciones y buenas prácticas para mantener un flujo de trabajo organizado.', 3),
(325, 363, 'Inicio de la elaboración del Plan de Contingencia del restaurante', 'Durante la jornada se inició la elaboración del Plan de Contingencia para el restaurante, considerando las condiciones y características del establecimiento, debido a que se encuentra próximo a iniciar sus actividades.\r\n\r\nSe comenzó con la organización de la información necesaria para el desarrollo del documento, tomando en cuenta aspectos relacionados con la Seguridad y Salud en el Trabajo, atención de emergencias, evacuación, organización de brigadas y condiciones de seguridad. Esta actividad permitió avanzar en la preparación de la documentación necesaria para contribuir a una adecuada gestión de la seguridad del establecimiento.', 1),
(326, 369, 'Avance y comparación del Plan de Contingencia e integración con el personal', 'Durante la jornada se continuó con la elaboración del Plan de Contingencia del restaurante, realizando el avance y la comparación de la información desarrollada con el modelo de referencia, con la finalidad de identificar los aspectos que requerían ser complementados y mejorar el contenido del documento de acuerdo con las características del establecimiento.\r\n\r\nPor la tarde, se tuvo un momento de integración con los miembros de la empresa, en el cual se realizaron diferentes juegos de mesa. Esta actividad permitió compartir un momento de recreación y convivencia entre los integrantes de la empresa.', 1),
(327, 378, 'Atención al cliente y elaboración del informe semanal', 'Durante la jornada se realizó la atención de un cliente mediante el chat de WhatsApp, brindándole información y orientación relacionada con los planos solicitados, de acuerdo con la consulta realizada.\r\n\r\nAsimismo, se realizó la elaboración del informe semanal de actividades, recopilando y organizando la información correspondiente a las labores desarrolladas durante la semana para su posterior presentación.', 1),
(328, 380, 'Jornada de juego la isla', 'Se desarrolló una jornada de integración mediante juegos de mesa la isla, promoviendo la participación, comunicación y compañerismo entre los colaboradores, en un ambiente de recreación y sana convivencia.', 1),
(329, 392, 'Seguimiento de tareas – Landing Page', 'Revisión del estado de las tareas relacionadas con la actualización de la landing page y gestion de landing page, verificando avances y haciendo las observaciones correspondientes.', 1),
(330, 392, 'Actualización y publicación de Landing Page', 'Ejecución de los cambios y actualizaciones correspondientes en la landing page alojada en el hosting, verificando su correcta visualización y funcionamiento.', 2),
(331, 390, 'Presentación y revisión del Plan de Contingencia', 'Durante la jornada se realizó la presentación del Plan de Contingencia elaborado para el restaurante al ingeniero encargado, con la finalidad de revisar el contenido desarrollado y recibir sus observaciones.\r\nPosteriormente, se llevó a cabo una reunión de revisión, en la cual se analizaron diferentes aspectos del documento y se recibieron recomendaciones y propuestas de mejora. Estas indicaciones permitirán complementar y mejorar el Plan de Contingencia antes de su presentación final.', 1),
(332, 394, 'FLYER DE PLANOS', 'Comense por crear una hoja de trabajblob:https://web.whatsapp.com/33a0c383-7f89-443f-83b6-8d18dd3dbf5fo en el aplicativo de ABOBE INDESING para luego comenzar a crear un triangulo el cual lo saque de la herramienta forma en donde se encuentra en la parte izquierda de la hoja de trabajo pra luego ingresar otro triangulo el cual le puse un color anaramjado  y lo puse al  lado derecho  de la hoja para luego insertar iconos de los  llamada y ubicacion, inserte los datos importantes de la empresa  a los cuales le puse un tamaño de 100 para que se note bien el titulo le puse un color blanco, luego en el triangulo azul inserte otros textos con mas datos importantes como los servicios dque la empresa ofrece , antes de colocar  los textos inserte otors iconos de la empresa, para finalizar en la parte de arriba de la hoja de trabajo inserte la imagen principal  pra luego insertar en la parte mas arriba de la hoja  colocar el titulo principal a parte de colocarle un color blancco coloque un tamaño de 150 de tamaño al texto para finalizar le puse dos triangulos los cuales les puse un color blanco.\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n', 1),
(333, 398, 'Revisión de avances – Plataforma de cursos', 'Evaluación del progreso de las tareas relacionadas con el desarrollo y mejora de la plataforma de cursos, identificando avances, pendientes y posibles ajustes.', 1),
(334, 398, 'Organización y asignación de tareas – Plataforma de cursos', 'Organización de las actividades pendientes de la plataforma de cursos, priorizando tareas y estableciendo un orden de trabajo para facilitar su seguimiento y ejecución.', 2),
(335, 398, 'Implementación de la plataforma de cursos en entorno de pruebas', 'Configuración y despliegue de la plataforma de cursos en un hosting de prueba, con el objetivo de validar su funcionamiento, accesibilidad y correcta operación de la arquitectura antes del inicio de desarrollo.', 3),
(336, 399, 'post de CONSULTORIA DE HOBRAS', 'comenze mi diseño con un formato vertical de estilo corporativo, utilizando principalmente los colores azul oscuro, naranja y blanco para transmitir profesionalismo, confianza y dinamismo. En la parte superior izquierda se coloca el logotipo de AIA Consultores & Constructores, manteniendo un fondo blanco para que destaque. Luego se construye una composición de grandes formas geométricas diagonales en color azul oscuro, acompañadas de sectores naranjas que generan contraste y movimiento visual. En la zona central se ubica el título principal “CONSULTORÍA DE OBRAS” con una tipografía grande, moderna y de color naranja, convirtiéndose en el elemento de mayor importancia del flyer. En la parte inferior derecha se incorpora una fotografía relacionada con arquitectura y construcción, donde se observan planos y personas trabajando, recortada mediante una forma diagonal para integrarla con las demás figuras del diseño. En la parte inferior izquierda se crea un bloque naranja destinado a mostrar los servicios de la empresa, acompañado de iconos relacionados con cada actividad, como una calculadora para representar los presupuestos de obra, una lupa para la evaluación y revisión de expedientes técnicos y una carpeta para los metrados y análisis de precios unitarios. Finalmente, en la parte inferior derecha se colocan los datos de contacto mediante iconos de WhatsApp y ubicación, junto con el número telefónico y la dirección de la empresa. En conjunto, el diseño utiliza una composición diagonal, fotografías, iconos, colores corporativos y una jerarquía tipográfica clara para presentar de manera atractiva y profesional los servicios de una empresa dedicada a la consultoría y construcción.', 1),
(337, 396, 'Diseño del header web.', 'Se realizó el diseño del encabezado principal de la plataforma utilizando HTML. Se implementó un efecto visual con tres líneas diagonales animadas en movimiento mediante capas superpuestas, mejorando la apariencia y presentación de la página web para los cursos virtuales de AIA Consultores y Constructores', 1),
(338, 402, 'Revisión de observaciones del Plan de Contingencia y elaboración de informes', 'Durante la jornada se realizó la revisión de las correcciones y observaciones indicadas por el ingeniero durante la revisión del Plan de Contingencia, con la finalidad de identificar los aspectos que debían ser modificados y mejorados en el documento.\r\n\r\nAsimismo, se trabajó en la elaboración y organización de informes, registrando las actividades desarrolladas y ordenando la información correspondiente para su presentación.', 1),
(339, 408, 'Revisión del avance de vista de cursos', 'Se realizó la revisión del avance de la interfaz correspondiente a la vista de cursos, verificando la correcta visualización de los elementos, estructura de la información y funcionamiento de los componentes implementados.', 1),
(340, 408, 'Pruebas iniciales del aplicativo en hosting de pruebas', 'Se efectuaron pruebas iniciales del aplicativo desplegado en el servidor de hosting, con el objetivo de validar su funcionamiento general, acceso a las funcionalidades principales y detección de posibles errores derivados del entorno de producción.', 2),
(341, 408, 'Verificación del llamado y funcionamiento de archivos', 'Se verificó el llamado de los archivos utilizados por el aplicativo, comprobando las rutas, referencias y dependencias correspondientes para identificar cuál archivo se ejecuta correctamente y detectar posibles problemas de carga o configuración.', 3),
(342, 407, 'implementacion de actividades a la pagina principal y gestion', 'se implementaron varias funciones  en diversos apartados  luego del designio para su revisión   primero :\r\ntenemos el apartado de usuario  tal cual como en equipo se le  agrego la funcionalidad de poder tener los activos en primer lugar  y luego los demás que no estén activos de últimos  el orden será automático ', 1),
(343, 407, 'Apartado de equipo', 'en este apartado se le dieron  una mejora  en la fila de ', 2),
(344, 407, 'Apartado de  eventos especiales ', '', 3),
(345, 407, 'Mejoramiento de dashboard', '', 4),
(346, 409, 'Publicación de noticia sobre el inicio del desarrollo de la plataforma de cursos', 'Se realizó la publicación de una noticia informativa en la plataforma web de AIA Ingenieros, dando a conocer el inicio del desarrollo de la landing page para la nueva plataforma de cursos de la empresa.', 1),
(347, 409, 'Creación de tareas en Jira', 'Se realizó la creación y organización de tareas en Jira para gestionar, dar seguimiento y coordinar las actividades correspondientes al desarrollo de la plataforma de cursos.', 2),
(348, 409, 'Petición de logo rediseñado', 'Se gestionó la solicitud de un logo rediseñado para la plataforma de cursos, buscando contar con una identidad visual renovada y acorde con la propuesta digital del proyecto.', 3),
(349, 389, '', 'SDSADASSA', 1),
(350, 410, '', 'FFDFSDSD', 1),
(351, 395, '', 'ASDASDSADFC', 1),
(352, 412, 'Desarrollo y mejoras del frontend del sitio AIACADEMI', 'Se trabajó en la mejora de la navegación global del sitio web AIACADEMI. \r\n\r\nActividades realizadas:\r\n- Implementación de menú de navegación funcional (desktop y móvil)\r\n- Corrección del menú hamburguesa (tres rayas) para que muestre las opciones correctamente\r\n- Optimización de la animación del header (velocidad media)\r\n- Reemplazo de iconos de redes sociales por SVG ligeros (Facebook y TikTok)\r\n- Corrección de la estructura del footer\r\n- Añadido de animaciones CSS avanzadas\r\n- Implementación de modo oscuro automático según preferencia del sistema\r\n- Preparación del código para integración en header.php y footer.php', 1),
(353, 406, 'Entrega del Plan de Contingencia finalizado', 'Durante la jornada se realizó la entrega del Plan de Contingencia del restaurante, luego de completar las correcciones y mejoras indicadas por el ingeniero encargado. Se verificó y organizó la información del documento para su presentación final, culminando así las actividades de elaboración y revisión del plan.', 1),
(354, 414, 'Entrega del informe semanal de actividades', 'Durante la jornada se realizó la entrega del informe semanal de actividades, en el cual se registraron y organizaron las labores desarrolladas durante el periodo correspondiente. Se verificó la información contenida en el documento para su presentación y cumplimiento de las actividades de seguimiento de las prácticas.', 1),
(355, 420, 'Diseño y maquetación de la pasarela de pago interactiva (modal checkout)', 'Se desarrolló la ventana modal emergente (lightbox) para el proceso de compra de cursos en AiaAcademy. Se programó el controlador de pestañas en JavaScript Vanilla para alternar limpiamente entre los 4 métodos de pago disponibles (Yape/Plin, Tarjeta de crédito/débito, Transferencia bancaria y PayPal) sin recargar la página. Asimismo, se maquetó el formulario de captura de datos del estudiante (nombres completos, correo electrónico y teléfono de contacto para WhatsApp) con validación de campos obligatorios en el frontend.', 1),
(356, 421, 'Implementación de código QR dinámico estándar EMVCo con monto exacto en soles', 'Se programó en PHP el algoritmo de redundancia cíclica CRC16-CCITT (polinomio 0x1021) para construir la carga útil (payload) de códigos QR bajo el estándar bancario internacional EMVCo. Se inyectó el Tag 54 con el precio exacto del curso (S/ 3.75), asegurando que al escanear el QR desde la app de Yape o Plin en el teléfono, el monto aparezca programado automáticamente sin que el cliente deba escribirlo de forma manual. Se implementó además una caché local de imágenes para optimizar el tiempo de respuesta y un botón conmutador para ver el QR clásico.', 1),
(357, 422, 'Mejora y actualización del Plan de Actividades', 'Durante la jornada se realizó la revisión y mejora del Plan de Actividades proporcionado anteriormente por el ingeniero encargado. Se revisó el contenido del documento y se realizaron modificaciones y ajustes en los puntos que requerían ser mejorados, con la finalidad de complementar el plan y adecuarlo a las actividades que se desarrollarán durante el periodo de prácticas.', 1),
(358, 424, 'Revisión del avance del Plan de Actividades', 'Durante la jornada se realizó la revisión del avance del Plan de Actividades, verificando las actividades desarrolladas y los puntos que se vienen incorporando al documento. Asimismo, se revisó el contenido para identificar los aspectos que aún requerían ser completados o mejorados.', 1),
(359, 427, 'Desarrollo del panel de auditoría de pagos y activación automática de matrículas', 'Se construyó la interfaz administrativa admin_pagos.php para que el personal de la empresa supervise los abonos en tiempo real. El panel cuenta con tarjetas de métricas financieras (monto recaudado, pagos pendientes, aprobados y rechazados), buscador dinámico y botones de acción rápida. Al cotejar el ingreso de dinero en el teléfono celular de la empresa y hacer clic en [Aprobar], el sistema actualiza el registro en la tabla \'pagos\' y genera de forma automática la matrícula en la tabla \'progreso_leccion\' de MySQL mediante llamadas asíncronas AJAX, habilitando el acceso inmediato del alumno al aula virtual.', 1),
(360, 425, 'Desarrollo del backend de pagos anti-fraude y diseño del comprobante digital', 'Se programó en el controlador IndexController.php la lógica de recepción y seguridad de pagos. Se implementó una verificación de unicidad en la base de datos MySQL para rechazar cualquier código de operación que ya haya sido registrado previamente, evitando fraudes por reutilización de constancias. Los pagos manuales se configuran para guardarse en estado \'pendiente\' y se diseñó la pantalla del voucher digital con la insignia \'Pendiente de Verificación\'. Además, se corrigió el espaciado CSS del modal para asegurar que el botón azul de confirmación se aprecie completo y sin recortes en pantallas de laptop.', 1),
(361, 428, 'SALIDA A CAMPO PARA VERIFICAR LA REALIZACIÓN DE CALICATA Y CORRECCIÓN DEL PLAN DE ACTIVIDADES SEMANALES. ', 'Como parte de las actividades de campo asignadas por AIA Consultores y Constructores E.I.R.L., se realizó una visita al lugar de ejecución de obra con la finalidad de verificar el correcto desarrollo de una calicata previamente programada. Esta labor forma parte de los procedimientos de estudio de suelos, indispensables para determinar las características geotécnicas del terreno antes de continuar con las siguientes etapas del proyecto.\r\n\r\nDurante la salida, se supervisó de manera directa el proceso de excavación, constatando que se estuvieran respetando las dimensiones establecidas (largo, ancho y profundidad) según lo indicado en el plan de trabajo. Se verificaron también las condiciones y estratificación del suelo, observando los cambios de coloración, textura y composición conforme se profundizaba en la excavación.\r\n\r\nSe procedió a la extracción de muestras representativas en tres capas o estratos diferenciados del terreno, con el fin de contar con información suficiente para su posterior análisis en laboratorio y así determinar la capacidad portante y demás propiedades relevantes del suelo. Cada muestra fue debidamente identificada según la profundidad de la que fue extraída, para evitar confusiones en etapas posteriores del estudio.\r\n\r\nA lo largo de todo el proceso se registró evidencia fotográfica detallada, documentando tanto el estado de la excavación como la toma de muestras, con el objetivo de contar con un respaldo visual del trabajo realizado que pueda anexarse al informe correspondiente.\r\n\r\nFinalmente, se llevó a cabo la revisión del plan de actividades semanales elaborado inicialmente por el ingeniero a cargo. En esta revisión se identificaron algunos puntos que requerían ajustes, ya sea por incoherencias en los tiempos programados, actividades mal secuenciadas o falta de precisión en las tareas descritas. Se realizaron las correcciones pertinentes en coordinación con el personal responsable, con el propósito de que el cronograma reflejara de manera más realista y ordenada las labores a ejecutar durante la semana.', 1),
(362, 430, 'Integración de header y footer animados en AiaAcademy', 'Se integró el diseño del header animado y el footer completo en el proyecto AiaAcademy sin modificar el archivo main.css.\r\n\r\nTrabajos realizados:\r\n- Creación de header.css con animaciones, menú responsive y botones (Regístrate / Iniciar sesión).\r\n- Creación de footer.css con columnas, redes sociales y newsletter.\r\n- Actualización de nav.php y footer.php con la nueva estructura HTML.\r\n- Carga de los nuevos estilos desde header.php.\r\n- Ajustes responsive para celular (menú hamburguesa y ocultamiento de botón secundario).\r\n- Unificación de colores con la paleta de marca (#030083 y #FC7F00).\r\n- Pruebas de visualización en escritorio y móvil.\r\n\r\nEstado: funcional en desktop y mobile.', 1),
(363, 431, 'Entrega y aprobación del Plan de Actividades', 'Durante la jornada se realizó la entrega del Plan de Actividades desarrollado, luego de completar las modificaciones y mejoras realizadas durante la semana. El documento fue revisado y aceptado por el ingeniero encargado, culminando así el proceso de elaboración y revisión del plan.', 1),
(364, 436, 'Recepción e Integración del Header y Footer Corporativo', 'Durante la jornada de hoy se avanzó en la consolidación del Sprint 1, enfocándose en la integración de los componentes globales de navegación proporcionados por el compañero de equipo asignado a dicha área, y en la verificación y completado de los criterios de aceptación de las historias de usuario de la Página de Inicio (SCRUM-1) y la Página Nosotros (SCRUM-38). e recibió la entrega de los componentes de cabecera y pie de página desarrollados por el compañero de equipo encargado de esa sección.\r\nSe procedió a integrar en el repositorio del proyecto (AiaAcademy-main) los archivos correspondientes:\r\nEstructuras PHP de cabecera, navegación y pie de página (header.php, nav.php, footer.php).\r\nHojas de estilo dedicadas (header.css, footer.css).\r\nLógica JavaScript para el menú desplegable en dispositivos móviles (header.js).\r\nSe verificó que el repositorio del compañero se mantuviera íntegro e inalterado en su estado original, realizando la adopción limpia dentro de nuestro entorno principal de trabajo.', 1),
(365, 437, 'Entrevista al Gerente general de la empresa para realizar la base actualizado ', 'Se realizó la entrevista programada con el Gerente General de AIA Consultores y Constructores, con el propósito principal de recopilar, verificar y actualizar la información institucional, operativa y administrativa que conformará la base de datos vigente de la empresa. Durante la reunión, se abordaron los datos de los proyectos en curso, la estructura organizacional, los registros del personal, los servicios que ofrece la empresa y los datos de contacto de clientes y aliados estratégicos. El Gerente General proporcionó los lineamientos, documentos y precisiones necesarias para asegurar que toda la información sea precisa, completa y refleje la situación actual de la organización. La entrevista se desarrolló en un ambiente cordial y productivo, se resolvieron todas las dudas planteadas y se recibió la autorización y el respaldo requerido para proceder a organizar, depurar y estructurar la base de datos actualizada, garantizando así su fiabilidad para el uso interno y para la toma de decisiones.', 1),
(366, 438, 'Revisión de avances de código', 'Se realizó la revisión de los avances del código desarrollado, verificando el cumplimiento de los requerimientos establecidos y el funcionamiento de las funcionalidades implementadas. Asimismo, se identificaron observaciones, aspectos pendientes y posibles mejoras, dando seguimiento a las correcciones necesarias para garantizar la correcta operatividad del sistema.', 1),
(367, 438, 'Análisis de pasarela de pagos', 'Se efectuó el análisis de las alternativas de pasarela de pagos disponibles, considerando sus funcionalidades, métodos de pago, costos, comisiones y requerimientos técnicos para su integración con el sistema. También se revisaron aspectos relacionados con la seguridad y el procesamiento de las transacciones, con el propósito de identificar una alternativa adecuada para las necesidades del proyecto.', 2),
(368, 438, 'Generación de actividad en gira', 'Se desarrollaron actividades durante la gira, realizando la coordinación y seguimiento de las acciones programadas, así como la recopilación de información y evidencias correspondientes. Se registraron los avances, resultados y aspectos identificados durante las actividades, permitiendo establecer compromisos y acciones de seguimiento.', 3),
(369, 439, 'subir proyectos a   entorno  github   .. revision de documentos   de api  keys que nos impedia el acceso por que inflingia las mormativas  de github  aun esta en proceso', '', 1),
(370, 440, 'Elaboración de la Línea Base y entrevista al gerente de la empresa', 'Durante la jornada se inició la elaboración de la Línea Base de Seguridad y Salud en el Trabajo, tomando como referencia el modelo establecido en la R.M. N.° 050-2013-TR, con la finalidad de realizar un diagnóstico inicial de las condiciones y situación actual de la empresa en materia de SST.\r\n\r\nAsimismo, se realizó una entrevista al gerente de la empresa, mediante la cual se recopiló información relacionada con las actividades, organización y condiciones actuales de la empresa. La información obtenida permitirá complementar el diagnóstico y determinar los aspectos que requieren ser implementados o mejorados dentro de la gestión de Seguridad y Salud en el Trabajo.', 1),
(371, 442, 'Revisión de avance', 'Se realizó la revisión detallada del avance de las actividades planificadas, verificando el cumplimiento de los objetivos establecidos y el estado actual de las tareas desarrolladas. Asimismo, se identificaron aspectos pendientes y posibles puntos de mejora para asegurar la continuidad y el cumplimiento de los plazos previstos.', 1),
(372, 442, 'Reunión con desarrolladores', 'Se llevó a cabo una reunión de coordinación con el equipo de desarrolladores para revisar el progreso de las actividades en ejecución, analizar los avances obtenidos y atender las observaciones identificadas. También se coordinaron las próximas tareas y acciones necesarias para continuar con el desarrollo del proyecto.', 2),
(373, 442, 'Integración del avance', 'Se realizó la consolidación de los avances obtenidos en las diferentes actividades y tareas desarrolladas, integrando la información en un único punto de seguimiento. Esto permitió contar con una visión general del estado del proyecto, facilitando la identificación de logros, pendientes y acciones necesarias para continuar con el desarrollo.', 3),
(374, 444, 'Elaboración de la matriz IPERC de las actividades de la empresa', 'Durante la jornada se inició la elaboración de la matriz IPERC, considerando las principales actividades que se realizan dentro de la empresa. Para ello, se identificaron los peligros asociados a las actividades, los riesgos que podrían presentarse y las medidas de control correspondientes.\r\n\r\nEsta actividad permitió organizar la información necesaria para realizar una adecuada identificación de peligros, evaluación de riesgos y determinación de controles, tomando como referencia las condiciones y actividades que se desarrollan en la empresa.', 1),
(375, 441, 'Integración de Componentes Globales (Header y Footer)', 'Se realizó la recepción e integración de la adaptación de cabecera (header) y pie de página (footer), desarrollada en coordinación colaborativa con el compañero encargado de dicha sección.\r\nVinculación de los parciales globales compartidos dentro del motor de vistas (app/Core/partials/header.php, nav.php y footer.php).\r\nHabilitación de enlaces dinámicos, navegación responsiva para dispositivos móviles y enlace a políticas institucionales.', 1),
(376, 446, 'Modificación de arquitectura para integración de LMS', 'Se realizaron modificaciones en la arquitectura del sistema con el objetivo de preparar la integración de un LMS para la gestión y administración de los cursos. Se revisaron los componentes involucrados, identificando los ajustes necesarios para permitir una adecuada comunicación entre las plataformas y asegurar la correcta incorporación de las funcionalidades relacionadas con los cursos.', 1),
(377, 446, 'Realización de backup de archivos para migración', 'Se realizó el respaldo de los archivos y recursos necesarios para garantizar la disponibilidad de la información durante el proceso de migración hacia una nueva base de datos. Asimismo, se verificó la integridad de los archivos respaldados y se organizaron los recursos para facilitar su posterior transferencia y recuperación.', 2),
(378, 441, 'Módulo de Autenticación y Flujo de Sesión', 'Conexión y pruebas de funcionalidad de los botones de Inicio de Sesión y Registro (modules/auth/Views/login.php y modules/auth/Views/registro.php).\r\nImplementación de retroalimentación visual en la barra de navegación para usuarios autenticados (mensaje de bienvenida y opción de cierre de sesión).', 2),
(379, 441, 'Transición a Tema Oscuro Corporativo (Psicología del Color)', 'Siguiendo las directrices de jefatura para sustituir el fondo claro anterior, se aplicó una paleta basada en psicología del color para entornos de aprendizaje virtual prolongado.\r\nSelección de tonos azul noche y pizarra oscura (#0a1628, #060e1a, #10243e) para disminuir la fatiga visual de los estudiantes, combinados con acentos de marca en naranja vibrante (#FC7F00) y celeste institucional (#51D1F6) para garantizar alto contraste y legibilidad.', 3),
(380, 441, 'Rediseño del Hero y Sección Multimedia en Inicio (Home)', 'Estructuración de la sección Hero en dos columnas de alto impacto.\r\nIntegración de una tarjeta interactiva con modal para el Video Representativo de AiaAcademy, orientada a mostrar la metodología y propuesta de valor de la academia.\r\nRediseño de botones de llamada a la acción (CTA) para evitar que se pierdan con el fondo oscuro, asegurando visibilidad inmediata.', 4),
(381, 445, 'Corrección Estructural del Layout (Solución al Sticky Footer)', 'Problema detectado: En resoluciones altas o vistas con contenido reducido, el pie de página flotaba o dejaba un margen vacío de separación inferior.\r\nSolución implementada: Se reestructuró el modelo de cajas del documento a Flexbox vertical en main.css y footer.css:\r\nhtml y body: Altura mínima del 100% de la ventana (min-height: 100vh; min-height: 100dvh;).\r\nmain: Crecimiento automático (flex: 1 0 auto;).\r\n.site-footer: Anclaje automático al final (margin-top: auto; width: 100%;).\r\nResultado: El footer queda perfectamente fijado al extremo inferior de la pantalla sin franjas residuales ni desfases visuales.', 1);
INSERT INTO `informe_detalles` (`id_detalle`, `id_informe`, `titulo_actividad`, `descripcion_actividad`, `orden`) VALUES
(382, 445, 'Estandarización Total a Variables CSS de Marca (var(--color-*))', 'Problema detectado: Existencia de valores hexadecimales hardcodeados en archivos de módulos individuales, incumpliendo el principio de centralización de estilos.\r\nAcción realizada: Se ejecutó una refactorización integral para reemplazar de manera estricta todos los valores hexadecimales por variables personalizadas declaradas en :root de public/assets/css/main.css.\r\nArchivos normalizados:\r\nmodules/cursos/Assets/css/cursos.css: 84 referencias hexadecimales migradas a variables (var(--color-azul), var(--color-naranja), var(--color-acento), var(--color-texto-suave), etc.).\r\nmodules/cursos/Assets/css/avance.css: 78 referencias migradas a variables corporativas y de estado.\r\nmodules/cursos/Assets/css/ruta.css: 20 referencias migradas (línea temporal, pasos activos e insignias).\r\nmodules/docentes/Assets/css/docentes_detalle.css: 31 referencias migradas (perfil del docente, bio, estadísticas y cursos impartidos).\r\nmodules/docentes/Assets/css/docentes.css: Normalización de comentarios y estilos de listado.\r\nmodules/home/Assets/css/home.css: Migración de indicadores, tarjetas y degradados.\r\nmodules/contactos/Assets/css/contactos.css: Adaptación de formularios, inputs y mensajes de alerta a variables de tema oscuro.\r\napp/Core/partials/footer.php: Reemplazo de colores directos en degradados SVG y scripts de retroalimentación de newsletter.', 2),
(383, 448, 'Entrega de la matriz IPERC para evaluación', 'Durante la jornada se realizó la entrega de la matriz IPERC finalizada, elaborada considerando las principales actividades que se desarrollan en la empresa. El documento fue presentado al gerente para su revisión y evaluación, con la finalidad de recibir las observaciones o recomendaciones que permitan realizar los ajustes necesarios y asegurar que la matriz se encuentre acorde con las condiciones y actividades de la empresa.', 1),
(384, 449, 'Reestructuración de plataforma de cursos', 'Se realizó la reestructuración de la plataforma de cursos con el objetivo de mejorar su organización, funcionamiento y distribución de los diferentes componentes. Asimismo, se revisaron las funcionalidades existentes y se plantearon ajustes orientados a facilitar la gestión de contenidos, cursos y usuarios, considerando las necesidades actuales del proyecto.', 1),
(385, 449, 'Reasignación de tareas', 'Se realizó la revisión y reasignación de las tareas pendientes entre los integrantes del equipo de trabajo, considerando el estado de avance, las prioridades establecidas y las responsabilidades de cada miembro. Esta actividad permitió organizar mejor las actividades y distribuir las labores necesarias para mantener la continuidad del desarrollo.', 2),
(386, 449, 'Reunión con equipo de desarrollo', 'Se llevó a cabo una reunión con el equipo de desarrollo para revisar el estado actual de las actividades, analizar los avances obtenidos y coordinar las acciones pendientes. También se revisaron los aspectos técnicos relacionados con la plataforma y se establecieron acuerdos para continuar con las siguientes etapas del proyecto.', 3),
(387, 452, 'Visita a campo y medición del sistema de puesta a tierra', 'Durante la jornada se realizó una visita a campo al restaurante, con la finalidad de realizar la medición del sistema de puesta a tierra del establecimiento. Esta actividad permitió obtener información sobre las condiciones del sistema eléctrico y verificar los valores obtenidos como parte de la evaluación de las condiciones de seguridad del local.', 1),
(388, 450, 'Preparación de nuevo hosting de AIA Ingenieros', 'Se realizó la preparación y configuración inicial del nuevo servicio de hosting destinado a la plataforma web de AIA Ingenieros. Se verificaron los recursos necesarios para el funcionamiento del sitio, configurando los parámetros principales del servidor y dejando preparado el entorno para realizar posteriormente la migración de los archivos y servicios asociados.', 1),
(389, 450, 'Traslado de hosting de AIA Ingenieros', 'Se realizó el proceso de traslado de la plataforma web de AIA Ingenieros hacia el nuevo servicio de hosting previamente configurado. Se efectuó la transferencia de los archivos y recursos necesarios, verificando su correcta disponibilidad en el nuevo entorno y realizando las comprobaciones correspondientes para asegurar la continuidad del funcionamiento del sitio web.', 2),
(390, 450, 'Configuración de hosting deromancondoriquea y carga de archivos', 'Se realizó la configuración del servicio de hosting correspondiente a Romancondoriquea, estableciendo los parámetros necesarios para el correcto funcionamiento de la plataforma web. Posteriormente, se efectuó la carga y organización de los archivos del sitio, verificando su correcta ubicación y disponibilidad para su posterior puesta en funcionamiento.', 3);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `informe_fotos`
--

CREATE TABLE `informe_fotos` (
  `id_foto` int(11) NOT NULL,
  `id_detalle` int(11) NOT NULL,
  `ruta_archivo` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `comentario` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `fecha_subida` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `informe_fotos`
--

INSERT INTO `informe_fotos` (`id_foto`, `id_detalle`, `ruta_archivo`, `comentario`, `fecha_subida`) VALUES
(1, 1, '8/1776702706_69e654f21312b.jpg', '', '2026-04-20 16:31:46'),
(3, 3, '8/1776790179_69e7aaa33ba62.jpg', '', '2026-04-21 16:49:39'),
(4, 4, '7/1776790483_69e7abd312f91.jpg', '', '2026-04-21 16:54:43'),
(8, 11, '8/1776876635_69e8fc5be8afa.jpg', '', '2026-04-22 16:50:35'),
(9, 12, '7/1776877439_69e8ff7ff36e6.jpg', '', '2026-04-22 17:04:00'),
(11, 14, '5/1776896981_69e94bd50037c.jpg', '', '2026-04-22 22:29:41'),
(12, 17, '5/1776984659_69eaa253bb16e.jpg', '', '2026-04-23 22:50:59'),
(13, 2, '5/1776984801_69eaa2e19e226.jpg', '', '2026-04-23 22:53:21'),
(14, 10, '4/1776995613_69eacd1d454b4.jpg', '', '2026-04-24 01:53:33'),
(15, 21, '4/1776995949_69eace6dabfb9.jpg', '', '2026-04-24 01:59:09'),
(22, 25, '9/1777047543_69eb97f796cbd.jpg', '', '2026-04-24 16:19:03'),
(23, 25, '9/1777047543_69eb97f796f27.jpg', '', '2026-04-24 16:19:03'),
(24, 25, '9/1777047543_69eb97f796fd3.jpg', '', '2026-04-24 16:19:03'),
(25, 26, '8/1777047708_69eb989cae14e.jpg', '', '2026-04-24 16:21:48'),
(26, 26, '8/1777047708_69eb989cb0c50.jpg', '', '2026-04-24 16:21:48'),
(27, 27, '7/1777050822_69eba4c671804.jpg', '', '2026-04-24 17:13:42'),
(28, 28, '5/1777068629_69ebea554afb1.jpg', '', '2026-04-24 22:10:29'),
(30, 30, '9/1777307865_69ef90d95a72a.jpg', '', '2026-04-27 16:37:45'),
(31, 31, '7/1777308003_69ef91633416f.jpg', '', '2026-04-27 16:40:03'),
(32, 32, '8/1777308726_69ef9436276e4.jpg', '', '2026-04-27 16:52:06'),
(33, 32, '8/1777308726_69ef94362a15d.jpg', '', '2026-04-27 16:52:06'),
(34, 32, '8/1777308726_69ef94362c734.jpg', '', '2026-04-27 16:52:06'),
(35, 32, '8/1777308726_69ef943633bf1.jpg', '', '2026-04-27 16:52:06'),
(36, 8, '4/1777314136_69efa9580e0ba.jpg', '', '2026-04-27 18:22:16'),
(37, 7, '4/1777314233_69efa9b97bfde.jpg', '', '2026-04-27 18:23:53'),
(39, 37, '9/1777394143_69f0e1dfa623e.jpg', '', '2026-04-28 16:35:43'),
(40, 38, '8/1777394275_69f0e263ef267.jpg', '', '2026-04-28 16:37:55'),
(41, 38, '8/1777394275_69f0e263f0260.jpg', '', '2026-04-28 16:37:55'),
(42, 39, '7/1777395908_69f0e8c4c5a9a.jpg', '', '2026-04-28 17:05:08'),
(43, 39, '7/1777395908_69f0e8c4ce37a.jpg', '', '2026-04-28 17:05:08'),
(44, 43, '8/1777480891_69f234bbab231.jpg', '', '2026-04-29 16:41:31'),
(45, 43, '8/1777480891_69f234bbac2c4.jpg', '', '2026-04-29 16:41:31'),
(46, 44, '7/1777481456_69f236f0168e6.jpg', '', '2026-04-29 16:50:56'),
(47, 45, '9/1777482014_69f2391e8c536.jpg', '', '2026-04-29 17:00:14'),
(48, 33, '4/1777669091_69f513e32e7bc.jpg', '', '2026-05-01 20:58:11'),
(49, 47, '4/1777669222_69f51466f0728.jpg', '', '2026-05-01 21:00:23'),
(50, 48, '4/1777669332_69f514d419f27.jpg', '', '2026-05-01 21:02:12'),
(51, 46, '4/1777669539_69f515a34bb8f.jpg', '', '2026-05-01 21:05:39'),
(52, 46, '4/1777669539_69f515a3507f7.jpg', '', '2026-05-01 21:05:39'),
(53, 50, '4/1777670369_69f518e1319a4.jpg', '', '2026-05-01 21:19:29'),
(54, 51, '4/1777695681_69f57bc1f12bd.jpg', '', '2026-05-02 04:21:22'),
(55, 52, '9/1777907940_69f8b8e46d379.jpg', '', '2026-05-04 15:19:00'),
(56, 53, '7/1777910937_69f8c4999d13e.docx', '', '2026-05-04 16:08:57'),
(57, 55, '3/1777932471_69f918b7c0421.jpg', '', '2026-05-04 22:07:51'),
(58, 59, '9/1777996507_69fa12dbb48c3.jpg', '', '2026-05-05 15:55:07'),
(59, 60, '7/1777998128_69fa1930acb0e.docx', '', '2026-05-05 16:22:08'),
(60, 61, '8/1777999452_69fa1e5c9f5f8.jpg', '', '2026-05-05 16:44:12'),
(61, 61, '8/1777999452_69fa1e5ca518b.jpg', '', '2026-05-05 16:44:12'),
(62, 67, '3/1778019625_69fa6d29d2e12.jpg', '', '2026-05-05 22:20:25'),
(63, 68, '5/1778020921_69fa72392909b.jpg', '', '2026-05-05 22:42:01'),
(64, 69, '9/1778082860_69fb642c82699.jpg', '', '2026-05-06 15:54:20'),
(65, 70, '8/1778083653_69fb6745807ea.jpg', '', '2026-05-06 16:07:33'),
(66, 70, '8/1778083653_69fb6745837cb.jpg', '', '2026-05-06 16:07:33'),
(67, 71, '7/1778087141_69fb74e5cf256.jpg', '', '2026-05-06 17:05:41'),
(68, 72, '3/1778105516_69fbbcac7282d.jpg', '', '2026-05-06 22:11:56'),
(69, 72, '3/1778105516_69fbbcac74731.jpg', '', '2026-05-06 22:11:56'),
(70, 75, '9/1778172777_69fcc36962024.jpg', '', '2026-05-07 16:52:57'),
(71, 76, '8/1778173076_69fcc4943a2fe.jpg', '', '2026-05-07 16:57:56'),
(72, 76, '8/1778173076_69fcc4943d376.jpg', '', '2026-05-07 16:57:56'),
(73, 78, '3/1778192524_69fd108cdc45b.jpg', '', '2026-05-07 22:22:04'),
(74, 78, '3/1778192524_69fd108cde5a2.jpg', '', '2026-05-07 22:22:04'),
(75, 79, '5/1778200797_69fd30ddac1be.jpg', '', '2026-05-08 00:39:57'),
(76, 80, '9/1778254913_69fe044156e7e.jpg', '', '2026-05-08 15:41:53'),
(77, 64, '4/1778303335_69fec167d83cf.jpg', '', '2026-05-09 05:08:55'),
(78, 83, '4/1778303335_69fec167d99f9.jpg', '', '2026-05-09 05:08:55'),
(79, 62, '4/1778303485_69fec1fd192ec.jpg', '', '2026-05-09 05:11:25'),
(80, 74, '4/1778303570_69fec252503d4.jpg', '', '2026-05-09 05:12:50'),
(81, 77, '4/1778303784_69fec328a8538.jpg', '', '2026-05-09 05:16:24'),
(82, 85, '9/1778515778_6a01ff42f0124.jpg', '', '2026-05-11 16:09:38'),
(83, 86, '8/1778518514_6a0209f2238c7.jpg', '', '2026-05-11 16:55:14'),
(84, 86, '8/1778518514_6a0209f2244d4.jpg', '', '2026-05-11 16:55:14'),
(85, 90, '9/1778599987_6a0348334d044.jpg', '', '2026-05-12 15:33:07'),
(86, 91, '8/1778605147_6a035c5bd43ba.jpg', '', '2026-05-12 16:59:07'),
(87, 92, '7/1778605416_6a035d68d9ed1.docx', '', '2026-05-12 17:03:36'),
(88, 93, '3/1778612607_6a03797f4b397.jpg', '', '2026-05-12 19:03:27'),
(89, 96, '10/1778615349_6a038435b881e.jpg', '', '2026-05-12 19:49:09'),
(90, 94, '3/1778624184_6a03a6b8d2aaf.jpg', '', '2026-05-12 22:16:24'),
(91, 88, '4/1778624379_6a03a77b64a3c.jpg', '', '2026-05-12 22:19:39'),
(92, 97, '4/1778624379_6a03a77b6d23c.jpg', '', '2026-05-12 22:19:39'),
(93, 98, '4/1778624629_6a03a875640be.jpg', '', '2026-05-12 22:23:49'),
(94, 99, '9/1778689641_6a04a669bc7ed.jpg', '', '2026-05-13 16:27:21'),
(95, 99, '9/1778689641_6a04a669bf174.jpg', '', '2026-05-13 16:27:21'),
(96, 100, '7/1778691147_6a04ac4bdf251.docx', '', '2026-05-13 16:52:27'),
(97, 101, '8/1778691277_6a04accdabcbf.jpg', '', '2026-05-13 16:54:37'),
(98, 107, '9/1778776294_6a05f8e677df8.jpg', '', '2026-05-14 16:31:34'),
(99, 108, '8/1778777943_6a05ff571774a.jpg', '', '2026-05-14 16:59:03'),
(100, 108, '8/1778777943_6a05ff5719bac.jpg', '', '2026-05-14 16:59:03'),
(101, 108, '8/1778777943_6a05ff571b87f.jpg', '', '2026-05-14 16:59:03'),
(102, 109, '7/1778782381_6a0610aded3fb.php', '', '2026-05-14 18:13:01'),
(103, 110, '7/1778782381_6a0610aded6b9.php', '', '2026-05-14 18:13:01'),
(104, 87, '10/1778792152_6a0636d8b058d.jpg', '', '2026-05-14 20:55:52'),
(105, 87, '10/1778792170_6a0636eaf0253.jpg', '', '2026-05-14 20:56:10'),
(106, 111, '4/1778794213_6a063ee50166d.jpg', '', '2026-05-14 21:30:13'),
(107, 103, '4/1778794726_6a0640e626977.jpg', '', '2026-05-14 21:38:46'),
(108, 112, '3/1778795361_6a064361d2511.jpg', '', '2026-05-14 21:49:21'),
(109, 113, '9/1778857799_6a0737476d0a6.jpg', '', '2026-05-15 15:09:59'),
(110, 114, '8/1778860401_6a074171bc6c0.jpg', '', '2026-05-15 15:53:21'),
(111, 114, '8/1778860401_6a074171bf28b.jpg', '', '2026-05-15 15:53:21'),
(112, 115, '7/1778863057_6a074bd12c826.docx', '', '2026-05-15 16:37:37'),
(114, 117, '5/1778874814_6a0779bee52b4.jpg', '', '2026-05-15 19:53:35'),
(115, 116, '5/1778876896_6a0781e03af96.jpg', '', '2026-05-15 20:28:16'),
(116, 118, '3/1778882825_6a079909dcc6b.jpg', '', '2026-05-15 22:07:05'),
(117, 102, '10/1779069717_6a0a7315de984.jpg', '', '2026-05-18 02:01:57'),
(118, 119, '9/1779117128_6a0b2c48da0c7.jpg', '', '2026-05-18 15:12:08'),
(119, 120, '8/1779123210_6a0b440a54fef.jpg', '', '2026-05-18 16:53:30'),
(120, 120, '8/1779123210_6a0b440a57941.jpg', '', '2026-05-18 16:53:30'),
(121, 121, '7/1779123720_6a0b4608a73a7.docx', '', '2026-05-18 17:02:00'),
(122, 122, '7/1779123720_6a0b4608a7588.jpg', '', '2026-05-18 17:02:00'),
(123, 126, '6/1779138009_6a0b7dd99bfe4.jpg', '', '2026-05-18 21:00:09'),
(124, 127, '3/1779141654_6a0b8c16d2f4b.jpg', '', '2026-05-18 22:00:54'),
(125, 127, '3/1779141654_6a0b8c16d351c.jpg', '', '2026-05-18 22:00:54'),
(126, 123, '10/1779141996_6a0b8d6c04909.jpg', '', '2026-05-18 22:06:36'),
(127, 128, '7/1779209246_6a0c941ee13d1.jpg', '', '2026-05-19 16:47:26'),
(128, 129, '3/1779228757_6a0ce0554105b.jpg', '', '2026-05-19 22:12:37'),
(129, 129, '3/1779228847_6a0ce0afd3881.jpg', '', '2026-05-19 22:14:07'),
(130, 124, '4/1779252423_6a0d3cc722d47.jpg', '', '2026-05-20 04:47:03'),
(131, 134, '4/1779252423_6a0d3cc72a872.jpg', '', '2026-05-20 04:47:03'),
(132, 130, '4/1779252612_6a0d3d84d9801.jpg', '', '2026-05-20 04:50:12'),
(133, 135, '4/1779252916_6a0d3eb4e0425.jpg', '', '2026-05-20 04:55:16'),
(134, 136, '8/1779295248_6a0de410ecbaf.jpg', '', '2026-05-20 16:40:48'),
(135, 136, '8/1779295248_6a0de410ef4fc.jpg', '', '2026-05-20 16:40:48'),
(136, 137, '9/1779295392_6a0de4a0382a1.jpg', '', '2026-05-20 16:43:12'),
(137, 137, '9/1779295392_6a0de4a03ae36.jpg', '', '2026-05-20 16:43:12'),
(138, 139, '4/1779317305_6a0e3a3971f1d.jpg', '', '2026-05-20 22:48:25'),
(139, 142, '9/1779380025_6a0f2f39a8167.jpg', '', '2026-05-21 16:13:45'),
(140, 142, '9/1779380025_6a0f2f39aafc5.jpg', '', '2026-05-21 16:13:45'),
(141, 143, '8/1779381922_6a0f36a21b8c6.jpg', '', '2026-05-21 16:45:22'),
(142, 143, '8/1779381922_6a0f36a21e581.jpg', '', '2026-05-21 16:45:22'),
(143, 143, '8/1779381922_6a0f36a220ac6.jpg', '', '2026-05-21 16:45:22'),
(144, 144, '3/1779400197_6a0f7e056a416.jpg', '', '2026-05-21 21:49:57'),
(145, 145, '3/1779401008_6a0f81304cbbc.jpg', '', '2026-05-21 22:03:28'),
(146, 146, '3/1779401222_6a0f8206a881b.jpg', '', '2026-05-21 22:07:02'),
(147, 141, '4/1779401715_6a0f83f3a7d70.jpg', '', '2026-05-21 22:15:15'),
(148, 150, '9/1779464875_6a107aab54a15.jpg', '', '2026-05-22 15:47:55'),
(149, 151, '8/1779466154_6a107faa30fac.jpg', '', '2026-05-22 16:09:14'),
(150, 152, '7/1779467224_6a1083d81c9aa.docx', '', '2026-05-22 16:27:04'),
(151, 153, '3/1779488911_6a10d88fb1beb.jpg', '', '2026-05-22 22:28:31'),
(152, 156, '9/1779723296_6a146c2084962.jpg', '', '2026-05-25 15:34:56'),
(153, 157, '8/1779727488_6a147c80e4f13.jpg', '', '2026-05-25 16:44:48'),
(154, 157, '8/1779727488_6a147c80e6ec8.jpg', '', '2026-05-25 16:44:48'),
(155, 158, '7/1779730237_6a14873df2453.docx', '', '2026-05-25 17:30:37'),
(156, 131, '10/1779737024_6a14a1c080d57.jpg', '', '2026-05-25 19:23:44'),
(157, 138, '10/1779737473_6a14a3818442b.jpg', '', '2026-05-25 19:31:13'),
(158, 147, '10/1779737796_6a14a4c44f7ca.jpg', '', '2026-05-25 19:36:36'),
(159, 160, '3/1779748053_6a14ccd5cd2a9.jpg', '', '2026-05-25 22:27:33'),
(160, 162, '7/1779811510_6a15c4b68e58b.jpg', '', '2026-05-26 16:05:10'),
(161, 162, '7/1779811510_6a15c4b6968d2.jpg', '', '2026-05-26 16:05:10'),
(162, 162, '7/1779811510_6a15c4b69e2e9.jpg', '', '2026-05-26 16:05:10'),
(163, 163, '9/1779811931_6a15c65b4eaf6.jpg', '', '2026-05-26 16:12:11'),
(164, 164, '8/1779814153_6a15cf0923df4.jpg', '', '2026-05-26 16:49:13'),
(165, 164, '8/1779814153_6a15cf0925e67.jpg', '', '2026-05-26 16:49:13'),
(166, 168, '3/1779832777_6a1617c966b8f.jpg', '', '2026-05-26 21:59:37'),
(167, 166, '4/1779833349_6a161a05bcc2d.jpg', '', '2026-05-26 22:09:09'),
(168, 169, '4/1779833349_6a161a05c4040.jpg', '', '2026-05-26 22:09:09'),
(169, 170, '4/1779833472_6a161a80712ae.jpg', '', '2026-05-26 22:11:12'),
(170, 172, '9/1779893632_6a17058011ee6.jpg', '', '2026-05-27 14:53:52'),
(171, 173, '8/1779899016_6a171a8812409.jpg', '', '2026-05-27 16:23:36'),
(172, 173, '8/1779899016_6a171a88148b6.jpg', '', '2026-05-27 16:23:36'),
(173, 173, '8/1779899016_6a171a8816809.jpg', '', '2026-05-27 16:23:36'),
(174, 174, '7/1779899073_6a171ac1641c6.jpg', '', '2026-05-27 16:24:33'),
(175, 175, '10/1779917667_6a176363b9748.jpg', '', '2026-05-27 21:34:27'),
(176, 165, '10/1779918924_6a17684c4f32b.jpg', '', '2026-05-27 21:55:24'),
(177, 159, '10/1779919300_6a1769c435c9b.jpg', '', '2026-05-27 22:01:40'),
(179, 167, '5/1779920355_6a176de35f2fc.jpg', '', '2026-05-27 22:19:15'),
(180, 161, '5/1779920488_6a176e68c13b9.jpg', '', '2026-05-27 22:21:28'),
(181, 178, '3/1779920649_6a176f0944325.jpg', '', '2026-05-27 22:24:09'),
(182, 180, '9/1779983057_6a1862d1af240.jpg', '', '2026-05-28 15:44:17'),
(183, 179, '10/1779984973_6a186a4d020f5.jpg', '', '2026-05-28 16:16:13'),
(184, 179, '10/1779984973_6a186a4d034b7.jpg', '', '2026-05-28 16:16:13'),
(185, 181, '8/1779986222_6a186f2e5e115.jpg', '', '2026-05-28 16:37:02'),
(186, 183, '4/1779997341_6a189a9d91819.jpg', '', '2026-05-28 19:42:21'),
(187, 185, '4/1779997556_6a189b74cd755.jpg', '', '2026-05-28 19:45:56'),
(188, 186, '3/1780006977_6a18c041db987.jpg', '', '2026-05-28 22:22:57'),
(189, 187, '9/1780071455_6a19bc1fa2d67.jpg', '', '2026-05-29 16:17:35'),
(190, 188, '8/1780071801_6a19bd79a0940.jpg', '', '2026-05-29 16:23:21'),
(191, 188, '8/1780071801_6a19bd79a36ed.jpg', '', '2026-05-29 16:23:21'),
(192, 188, '8/1780071801_6a19bd79a53b9.jpg', '', '2026-05-29 16:23:21'),
(193, 189, '5/1780086674_6a19f7926a5ce.jpg', '', '2026-05-29 20:31:14'),
(194, 191, '9/1780329869_6a1dad8da5fe1.jpg', '', '2026-06-01 16:04:29'),
(195, 192, '8/1780332851_6a1db93307dc0.jpg', '', '2026-06-01 16:54:11'),
(196, 195, '8/1780418762_6a1f08ca4e4cd.jpg', '', '2026-06-02 16:46:02'),
(197, 196, '9/1780419631_6a1f0c2facbdf.jpg', '', '2026-06-02 17:00:31'),
(198, 199, '9/1780499773_6a20453da4af1.jpg', '', '2026-06-03 15:16:13'),
(199, 200, '8/1780505067_6a2059eb53777.jpg', '', '2026-06-03 16:44:27'),
(200, 203, '9/1780591963_6a21ad5ba36d5.jpg', '', '2026-06-04 16:52:43'),
(201, 206, '8/1780676880_6a22f91075648.jpg', '', '2026-06-05 16:28:00'),
(202, 206, '8/1780676880_6a22f910776cc.jpg', '', '2026-06-05 16:28:00'),
(205, 208, '7/1780930243_6a26d6c3397d4.jpg', '', '2026-06-08 14:50:43'),
(206, 207, '7/1781286425_6a2c461916d75.jpg', '', '2026-06-12 17:47:05'),
(207, 209, '7/1781286572_6a2c46ac9a385.jpg', '', '2026-06-12 17:49:32'),
(208, 210, '7/1781286728_6a2c47485cc67.jpg', '', '2026-06-12 17:52:08'),
(209, 211, '7/1781286891_6a2c47ebe4463.jpg', '', '2026-06-12 17:54:51'),
(210, 212, '7/1781287154_6a2c48f252d2b.jpg', '', '2026-06-12 17:59:14'),
(211, 213, '7/1781967298_6a36a9c2ee02a.jpg', '', '2026-06-20 14:54:58'),
(212, 214, '7/1781967515_6a36aa9bac5c6.jpg', '', '2026-06-20 14:58:35'),
(213, 215, '7/1781967992_6a36ac7854761.jpg', '', '2026-06-20 15:06:32'),
(214, 216, '7/1781969600_6a36b2c06732f.jpg', '', '2026-06-20 15:33:20'),
(215, 217, '7/1781970271_6a36b55f3d154.jpg', '', '2026-06-20 15:44:31'),
(216, 218, '7/1781970773_6a36b75540556.jpg', '', '2026-06-20 15:52:53'),
(217, 219, '7/1782577556_6a3ff994cbcf7.jpg', '', '2026-06-27 16:25:56'),
(218, 220, '7/1782577594_6a3ff9ba5a941.jpg', '', '2026-06-27 16:26:34'),
(219, 221, '7/1782577642_6a3ff9ea96989.jpg', '', '2026-06-27 16:27:22'),
(220, 223, '7/1782578237_6a3ffc3d55c68.jpg', '', '2026-06-27 16:37:17'),
(221, 222, '7/1782578708_6a3ffe14a0c46.jpg', '', '2026-06-27 16:45:08'),
(224, 224, '4/1787621840_6a8cf1d009e4e.jpg', '', '2026-08-25 01:37:20'),
(225, 235, '13/1787668758_6a8da91691252.jpg', '', '2026-08-25 14:39:18'),
(226, 235, '13/1787668758_6a8da9169415d.jpg', '', '2026-08-25 14:39:18'),
(227, 235, '13/1787668758_6a8da91696803.jpg', '', '2026-08-25 14:39:18'),
(228, 235, '13/1787668758_6a8da91698f0c.jpg', '', '2026-08-25 14:39:18'),
(229, 235, '13/1787668758_6a8da916a75d1.jpg', '', '2026-08-25 14:39:18'),
(230, 236, '13/1787668758_6a8da916a9e12.jpg', '', '2026-08-25 14:39:18'),
(231, 236, '13/1787668758_6a8da916ac5d8.jpg', '', '2026-08-25 14:39:18'),
(232, 236, '13/1787668758_6a8da916aebaa.jpg', '', '2026-08-25 14:39:18'),
(233, 236, '13/1787668758_6a8da916b234d.jpg', '', '2026-08-25 14:39:18'),
(234, 236, '13/1787668758_6a8da916b55e1.jpg', '', '2026-08-25 14:39:18'),
(236, 240, '16/1787697952_6a8e1b20ec837.jpg', '', '2026-08-25 22:45:52'),
(237, 241, '15/1787698388_6a8e1cd4a8600.jpg', '', '2026-08-25 22:53:08'),
(238, 243, '15/1787699412_6a8e20d44f2e1.jpg', '', '2026-08-25 23:10:12'),
(239, 244, '15/1787704858_6a8e361a199f6.jpg', '', '2026-08-26 00:40:58'),
(240, 247, '3/1787777925_6a8f538593810.jpg', '', '2026-08-26 20:58:45'),
(241, 248, '15/1787781325_6a8f60cd55d12.jpg', '', '2026-08-26 21:55:25'),
(243, 254, '12/1787928784_6a91a0d0ebdc9.jpg', '', '2026-08-28 14:53:04'),
(244, 256, '12/1787929424_6a91a3507cc61.jpg', '', '2026-08-28 15:03:44'),
(245, 255, '12/1787930184_6a91a64844927.jpg', '', '2026-08-28 15:16:24'),
(246, 225, '14/1787930263_6a91a69702f9a.jpg', '', '2026-08-28 15:17:43'),
(247, 257, '12/1787930723_6a91a86367888.jpg', '', '2026-08-28 15:25:23'),
(248, 258, '12/1787931187_6a91aa33a8e3c.jpg', '', '2026-08-28 15:33:07'),
(249, 264, '4/1788142461_6a94e37d83352.jpg', '', '2026-08-31 02:14:21'),
(250, 265, '4/1788142461_6a94e37d8ff96.jpg', '', '2026-08-31 02:14:21'),
(252, 249, '4/1788142738_6a94e49200423.jpg', '', '2026-08-31 02:18:58'),
(253, 268, '4/1788142988_6a94e58cac705.jpg', '', '2026-08-31 02:23:08'),
(254, 270, '18/1788212678_6a95f5c64e4d8.jpg', '', '2026-08-31 21:44:38'),
(255, 269, '16/1788287737_6a971af903262.jpg', '', '2026-09-01 18:35:37'),
(258, 274, '14/1788294173_6a97341d5eb57.jpg', '', '2026-09-01 20:22:53'),
(259, 274, '14/1788294173_6a97341d68f3b.jpg', '', '2026-09-01 20:22:53'),
(260, 274, '14/1788294173_6a97341d6b69a.jpg', '', '2026-09-01 20:22:53'),
(261, 275, '14/1788294295_6a9734972dde3.jpg', '', '2026-09-01 20:24:55'),
(263, 280, '4/1788382674_6a988dd2bd1a7.jpg', '', '2026-09-02 20:57:54'),
(264, 281, '16/1788383539_6a98913315cdb.jpg', '', '2026-09-02 21:12:19'),
(265, 283, '13/1788456817_6a99af71c111d.jpg', '', '2026-09-03 17:33:37'),
(266, 284, '13/1788456817_6a99af71ccf30.jpg', '', '2026-09-03 17:33:37'),
(267, 284, '13/1788456817_6a99af71d7e1c.jpg', '', '2026-09-03 17:33:37'),
(281, 287, '13/1788458723_6a99b6e34e5ed.jpg', '', '2026-09-03 18:05:23'),
(282, 287, '13/1788458723_6a99b6e35a49e.jpg', '', '2026-09-03 18:05:23'),
(283, 287, '13/1788458723_6a99b6e36581f.jpg', '', '2026-09-03 18:05:23'),
(284, 287, '13/1788458723_6a99b6e370abf.jpg', '', '2026-09-03 18:05:23'),
(285, 287, '13/1788458723_6a99b6e37bde4.jpg', '', '2026-09-03 18:05:23'),
(286, 288, '13/1788458723_6a99b6e3871b3.jpg', '', '2026-09-03 18:05:23'),
(287, 288, '13/1788458723_6a99b6e39249e.jpg', '', '2026-09-03 18:05:23'),
(288, 288, '13/1788458723_6a99b6e39d7b4.jpg', '', '2026-09-03 18:05:23'),
(289, 288, '13/1788458723_6a99b6e3a8a74.jpg', '', '2026-09-03 18:05:23'),
(290, 282, '4/1788464214_6a99cc56469a7.jpg', '', '2026-09-03 19:36:54'),
(291, 272, '4/1788464608_6a99cde084bf7.jpg', '', '2026-09-03 19:43:28'),
(292, 291, '13/1788534807_6a9ae0174d6e4.jpg', '', '2026-09-04 15:13:27'),
(293, 291, '13/1788534807_6a9ae017597aa.jpg', '', '2026-09-04 15:13:27'),
(294, 291, '13/1788534807_6a9ae01764570.jpg', '', '2026-09-04 15:13:27'),
(295, 291, '13/1788534807_6a9ae0176f504.jpg', '', '2026-09-04 15:13:27'),
(296, 292, '13/1788541466_6a9afa1a3c9b6.jpg', '', '2026-09-04 17:04:26'),
(297, 292, '13/1788541466_6a9afa1a48faa.jpg', '', '2026-09-04 17:04:26'),
(298, 292, '13/1788541466_6a9afa1a54259.jpg', '', '2026-09-04 17:04:26'),
(299, 292, '13/1788541466_6a9afa1a5f4f1.jpg', '', '2026-09-04 17:04:26'),
(300, 293, '13/1788543764_6a9b031437a70.jpg', '', '2026-09-04 17:42:44'),
(301, 293, '13/1788543764_6a9b031444a00.jpg', '', '2026-09-04 17:42:44'),
(302, 294, '13/1788548147_6a9b1433a0325.jpg', '', '2026-09-04 18:55:47'),
(303, 294, '13/1788548147_6a9b1433ac019.jpg', '', '2026-09-04 18:55:47'),
(304, 294, '13/1788548147_6a9b1433b72c8.jpg', '', '2026-09-04 18:55:47'),
(305, 294, '13/1788548147_6a9b1433c2833.jpg', '', '2026-09-04 18:55:47'),
(306, 294, '13/1788548147_6a9b1433cdb8c.jpg', '', '2026-09-04 18:55:47'),
(307, 311, '14/1788907571_6aa09033221de.jpg', '', '2026-09-08 22:46:11'),
(308, 312, '14/1788907571_6aa090332a5fc.jpg', '', '2026-09-08 22:46:11'),
(309, 313, '14/1788908107_6aa0924b602b2.jpg', '', '2026-09-08 22:55:07'),
(310, 314, '14/1788908107_6aa0924b675ad.jpg', '', '2026-09-08 22:55:07'),
(311, 316, '13/1788965251_6aa17183f1803.jpg', '', '2026-09-09 14:47:32'),
(312, 316, '13/1788965252_6aa1718406b0b.jpg', '', '2026-09-09 14:47:32'),
(313, 317, '13/1788967397_6aa179e5d4379.jpg', '', '2026-09-09 15:23:17'),
(314, 317, '13/1788967397_6aa179e5dcf10.jpg', '', '2026-09-09 15:23:17'),
(315, 318, '13/1788967983_6aa17c2f92803.jpg', '', '2026-09-09 15:33:03'),
(316, 318, '13/1788967983_6aa17c2f9b595.jpg', '', '2026-09-09 15:33:03'),
(317, 323, '4/1789072920_6aa3161833ec2.jpg', '', '2026-09-10 20:42:00'),
(318, 301, '4/1789073618_6aa318d23d564.jpg', '', '2026-09-10 20:53:38'),
(319, 305, '4/1789073695_6aa3191f55ae7.jpg', '', '2026-09-10 20:54:55'),
(320, 326, '16/1789160711_6aa46d07b3980.jpg', '', '2026-09-11 21:05:11'),
(321, 332, '17/1789431438_6aa88e8eb0999.jpg', '', '2026-09-15 00:17:18'),
(322, 330, '4/1789487306_6aa968caadfb4.jpg', '', '2026-09-15 15:48:26'),
(323, 334, '4/1789487795_6aa96ab3db820.jpg', '', '2026-09-15 15:56:35'),
(324, 336, '17/1789503141_6aa9a6a538da1.jpg', '', '2026-09-15 20:12:21'),
(325, 331, '16/1789589198_6aaaf6ce4cf2a.jpg', '', '2026-09-16 20:06:38'),
(326, 341, '4/1789597853_6aab189dde509.jpg', '', '2026-09-16 22:30:53'),
(327, 342, '14/1789598852_6aab1c848bfa0.jpg', '', '2026-09-16 22:47:32'),
(328, 343, '14/1789598852_6aab1c84932f4.jpg', '', '2026-09-16 22:47:32'),
(329, 343, '14/1789598852_6aab1c8493bee.jpg', '', '2026-09-16 22:47:32'),
(330, 343, '14/1789598852_6aab1c849552a.jpg', '', '2026-09-16 22:47:32'),
(331, 343, '14/1789598852_6aab1c849cda0.jpg', '', '2026-09-16 22:47:32'),
(332, 344, '14/1789598852_6aab1c849df90.jpg', '', '2026-09-16 22:47:32'),
(333, 345, '14/1789598852_6aab1c84a4e24.jpg', '', '2026-09-16 22:47:32'),
(334, 346, '4/1789657813_6aac02d552c48.jpg', '', '2026-09-17 15:10:13'),
(335, 361, '18/1790393073_6ab73af1dac2c.jpg', '', '2026-09-26 03:24:33'),
(336, 355, '13/1790455182_6ab82d8e7290f.jpg', '', '2026-09-26 20:39:42'),
(337, 356, '13/1790455274_6ab82dea79a2d.jpg', '', '2026-09-26 20:41:14'),
(338, 360, '13/1790455347_6ab82e334ccb0.jpg', '', '2026-09-26 20:42:27'),
(339, 359, '13/1790455437_6ab82e8d2fa10.jpg', '', '2026-09-26 20:43:57'),
(340, 364, '13/1790611273_6aba8f496324b.jpg', '', '2026-09-28 16:01:13'),
(341, 375, '13/1790862079_6abe62ff92ed5.jpg', '', '2026-10-01 13:41:19'),
(342, 378, '13/1790862079_6abe62ff9bbb4.jpg', '', '2026-10-01 13:41:19'),
(343, 379, '13/1790862079_6abe62ffa4111.jpg', '', '2026-10-01 13:41:19'),
(344, 380, '13/1790862079_6abe62ffac7a2.jpg', '', '2026-10-01 13:41:19'),
(345, 381, '13/1790862252_6abe63ac6f095.jpg', '', '2026-10-01 13:44:12'),
(346, 382, '13/1790862252_6abe63ac784c9.jpg', '', '2026-10-01 13:44:12'),
(347, 374, '16/1790868399_6abe7bafb0c39.jpg', '', '2026-10-01 15:26:39'),
(348, 387, '16/1791079426_6ac1b40238dc0.jpg', '', '2026-10-04 02:03:46');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `informe_objetivos`
--

CREATE TABLE `informe_objetivos` (
  `id_objetivo` int(11) NOT NULL,
  `id_texto` int(11) NOT NULL,
  `descripcion_objetivo` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tipo_objetivo` enum('General','Especifico') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Especifico'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `informe_objetivos`
--

INSERT INTO `informe_objetivos` (`id_objetivo`, `id_texto`, `descripcion_objetivo`, `tipo_objetivo`) VALUES
(7, 9, 'Diseñar y estructurar bases de datos eficientes para la administración de noticias, equipos y proyectos.', 'Especifico'),
(8, 9, 'Implementar páginas dinámicas conectadas mediante APIs para la visualización y gestión de contenido informativo.', 'Especifico'),
(9, 9, 'Desarrollar módulos de detalle de noticias que permitan mostrar información completa y organizada.', 'Especifico'),
(10, 13, 'Integrar los distintos módulos y desarrollos implementados en el sistema.', 'Especifico'),
(11, 13, 'Verificar la compatibilidad y funcionamiento correcto de todos los componentes de la página web.', 'Especifico'),
(12, 13, 'Ejecutar pruebas funcionales y de usuario para identificar posibles errores o mejoras.', 'Especifico'),
(13, 44, 'Realizar actividades de limpieza y acondicionamiento de los ambientes laborales.', 'General'),
(14, 44, 'Ejecutar trabajos de crimpeado, conexión y prueba de cables de red, verificando el correcto funcionamiento.', 'General'),
(15, 44, 'Participar en reuniones de coordinación orientadas a establecer objetivos.', 'General'),
(16, 51, 'Analizar la estructura y organización de la base de datos del sistema actualizado, identificando sus principales componentes, relaciones y características relevantes para su funcionamiento.', 'Especifico'),
(17, 51, 'Revisar el sistema de cursos para conocer su estructura, funcionamiento, requerimientos técnicos y compatibilidad con el servicio de hosting disponible', 'Especifico'),
(18, 51, 'Comparar las características y requerimientos de los sistemas evaluados para identificar diferencias, ventajas y posibles alternativas de implementación.', 'Especifico'),
(19, 51, 'Diseñar y estructurar una nueva landing page, definiendo la distribución de sus secciones, contenido y organización visual como base para su posterior desarrollo.', 'Especifico'),
(20, 51, 'Facilitar la planificación y distribución de actividades entre los desarrolladores, permitiendo un mejor seguimiento y control del avance de cada tarea.', 'Especifico'),
(21, 56, 'Realizar el seguimiento de las tareas relacionadas con la actualización y gestión de la landing page', 'Especifico'),
(22, 56, 'Registrar y organizar las actividades de desarrollo mediante la herramienta Jira.', 'Especifico'),
(23, 56, 'Apoyar la comunicación y presentación del proyecto mediante la publicación de una noticia informativa y la gestión de la identidad visual de la plataforma', 'Especifico'),
(27, 62, 'Reestructurar la plataforma de cursos y realizar las modificaciones necesarias en su arquitectura para facilitar la integración de un LMS y mejorar la gestión de sus funcionalidades.', 'Especifico'),
(28, 62, 'Coordinar y organizar las actividades del equipo de desarrollo mediante la revisión de avances, reasignación de tareas y seguimiento de los trabajos pendientes para asegurar el cumplimiento de las actividades planificadas.', 'Especifico'),
(29, 62, 'Reestructurar la plataforma de cursos y realizar las modificaciones necesarias en su arquitectura para facilitar la integración de un LMS y mejorar la gestión de sus funcionalidades.', 'Especifico');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `informe_textos`
--

CREATE TABLE `informe_textos` (
  `id_texto` int(11) NOT NULL,
  `id_informe` int(11) NOT NULL,
  `introduccion` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `objetivos_generales` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `objetivos_especificos` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `incluir_objetivos_especificos` tinyint(1) NOT NULL DEFAULT 0,
  `conclusiones` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `incluir_conclusiones` tinyint(1) NOT NULL DEFAULT 0,
  `recomendaciones` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `incluir_recomendaciones` tinyint(1) NOT NULL DEFAULT 0,
  `lecciones_aprendidas` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `incluir_lecciones_aprendidas` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `informe_textos`
--

INSERT INTO `informe_textos` (`id_texto`, `id_informe`, `introduccion`, `objetivos_generales`, `objetivos_especificos`, `conclusiones`, `recomendaciones`, `lecciones_aprendidas`) VALUES
(1, 26, 'El presente describe el inicio del uso del aplicativo web de informes y correcciones atendidas, así como las actividades realizadas durante su corrección. Terminado ese punto se paso al proceso de estructuración del sistema para la web principal, la asignación de tareas dentro del equipo de trabajo, el desarrollo de la página principal y la integración de los distintos módulos elaborados por los integrantes. El uso del aplicativo permitió organizar la información de manera eficiente, facilitar el acceso a los datos y mejorar la gestión de los informes, contribuyendo al cumplimiento de los objetivos planteados en el proyecto.', '', '', 'Considerando los objetivos inicialmente planteados y los resultados obtenidos durante el desarrollo del aplicativo web. Si bien se lograron implementar las funcionalidades principales y consolidar el trabajo en equipo, se presentaron algunos atrasos en el cumplimiento de los plazos establecidos debido a dificultades de coordinación. No obstante, estos inconvenientes fueron superados progresivamente, permitiendo alcanzar los objetivos esenciales y obtener una asignación de tareas básicas, definidos al inicio del proyecto.', '', ''),
(2, 31, 'En esta sección se presenta de manera general el trabajo realizado durante la semana, enfocado en la planificación e inicio de la elaboración del manual de marca de la empresa.', 'Desarrollar el manual de marca de la empresa, estableciendo lineamientos claros que permitan mantener una identidad visual coherente.', '1. Planificar la estructura del manual de marca.\r\n2. Desarrollar la portada e índice del documento.\r\n3. Elaborar la historia y definir los valores de la marca.\r\n4. Establecer los logotipos, sus versiones y la paleta de colores.\r\n5. Definir las tipografías y analizar el sistema gráfico.', 'Durante la semana se logró un avance progresivo en la elaboración del manual de marca de la empresa AIA Consultores & Constructores, iniciando con la planificación y el desarrollo de algunos elementos clave de la identidad visual. Las actividades realizadas permitieron organizar la estructura del documento y definir aspectos importantes como la historia, valores y elementos gráficos.\r\n\r\nEstos avances representan un primer paso en el desarrollo del manual, dejando una base establecida para continuar con las siguientes etapas de elaboración.', '', ''),
(3, 52, 'Durante la presente semana se desarrollaron diversas actividades orientadas al avance del proyecto de desarrollo web, específicamente en la construcción y mejora de la página de inicio. Estas labores incluyeron la integración de componentes visuales, consolidación de código en equipo y validación de avances con la gerencia. Paralelamente, se participó en una actividad de integración por el Día del Trabajador, fortaleciendo el clima laboral y el trabajo colaborativo dentro del equipo.', '', '', 'Las actividades realizadas durante la semana reflejan un avance constante y organizado en el desarrollo del proyecto web, destacando la mejora progresiva de la página de inicio tanto en aspectos técnicos como visuales. La integración efectiva del trabajo en equipo permitió consolidar un producto más estable y alineado con los objetivos planteados.\r\n\r\nAsimismo, la presentación a gerencia resultó clave para validar el enfoque del proyecto y recibir retroalimentación estratégica que contribuirá a optimizar las siguientes etapas de desarrollo. Por otro lado, la participación en actividades de integración fortaleció el clima laboral, promoviendo una mayor cohesión del equipo.\r\n\r\nEn conjunto, se evidencia un balance positivo entre el cumplimiento de objetivos técnicos y el fortalecimiento de habilidades colaborativas, lo que permitirá continuar avanzando de manera eficiente en el desarrollo del proyecto.', '', ''),
(4, 60, '', '', '', '', '', ''),
(5, 67, '', '', '', '', '', ''),
(6, 69, '', '', '', '', '', ''),
(7, 90, 'Durante la semana se creo y mas que todo se realizo informe para los compañeros por un gran dia festivo lo cual seria dia de la madre y recordando y conmemorando ese dia tan especial. Lo otro es que se comenzó a registrar en partida doble las cuentas del mes de abril ', '-Informe \r\n-plantillas \r\n-creacion para declarar a la sunat', '', 'fue una semana de grandes logros como tambien de los informes a los compañeros y lo cual creo que nos podria ayudar mucho ayuda en lo que seria la empressa como en otros aspecto llamar la atencion', '', ''),
(8, 93, 'El presente informe tiene como finalidad describir las actividades desarrolladas durante la semana en relación con la elaboración, revisión y mejora del Manual de Marca Corporativa de la empresa, así como el diseño de piezas gráficas institucionales y publicitarias. Las labores realizadas estuvieron orientadas a fortalecer la identidad visual de la empresa mediante la organización adecuada de los elementos gráficos, aplicación correcta de colores corporativos y desarrollo de materiales visuales alineados con los lineamientos institucionales.\r\n\r\nDurante la semana se efectuaron modificaciones, correcciones y complementación de contenidos del manual de marca, considerando las observaciones brindadas por el equipo de trabajo y los responsables de revisión. Asimismo, se desarrollaron piezas gráficas como flyers publicitarios y el calendario institucional de cumpleaños, utilizando herramientas de diseño gráfico y criterios de composición visual para garantizar una adecuada presentación corporativa.\r\n\r\nEstas actividades permitieron mejorar la calidad visual y estructural de los documentos elaborados, contribuyendo al fortalecimiento de la imagen institucional y asegurando una correcta aplicación de la identidad corporativa de la empresa.', 'Desarrollar y fortalecer la identidad visual corporativa de la empresa mediante la elaboración, corrección y validación del Manual de Marca, así como el diseño de piezas gráficas institucionales y publicitarias alineadas con los lineamientos corporativos establecidos.', 'Realizar modificaciones, correcciones y complementación de los contenidos del Manual de Marca Corporativa.\r\nOrganizar y mejorar la estructura visual y presentación gráfica del manual para su entrega final.\r\nAplicar correctamente los colores corporativos y complementarios en los elementos gráficos institucionales.\r\nDiseñar piezas publicitarias considerando criterios de jerarquía visual, composición e identidad corporativa.\r\nElaborar materiales gráficos institucionales como flyers publicitarios y calendario corporativo.\r\nPresentar y validar el Manual de Marca ante los responsables de la empresa para recibir observaciones y recomendaciones de mejora.\r\nFortalecer la identidad visual de la empresa mediante el correcto uso de sus elementos gráficos y lineamientos corporativos.', 'Se logró avanzar satisfactoriamente en la elaboración y mejora del Manual de Marca Corporativa mediante la realización de correcciones, ajustes y complementación de contenidos faltantes.\r\nLas observaciones y recomendaciones brindadas por el equipo de trabajo contribuyeron significativamente a optimizar la organización visual, coherencia gráfica y presentación general del documento.\r\nSe desarrollaron piezas gráficas institucionales y publicitarias alineadas con la identidad visual de la empresa, fortaleciendo la imagen corporativa.\r\nEl diseño y culminación del flyer publicitario permitió aplicar conocimientos de composición gráfica, jerarquía visual y uso adecuado de elementos corporativos.\r\nLa elaboración del calendario institucional y demás materiales gráficos complementó el trabajo de fortalecimiento de la identidad visual de la empresa.\r\nLas actividades desarrolladas durante la semana permitieron consolidar una propuesta gráfica más organizada, funcional y adecuada para la presentación final del manual corporativo.', '', ''),
(9, 96, 'Durante el desarrollo del proyecto se llevaron a cabo diversas actividades orientadas a la implementación y fortalecimiento de una plataforma digital enfocada en la gestión de noticias, proyectos y eventos especiales. Las labores realizadas abarcaron desde el diseño y estructuración de bases de datos hasta el desarrollo de interfaces dinámicas conectadas mediante APIs, permitiendo una administración eficiente y una mejor experiencia para los usuarios.\r\n\r\nAsimismo, se trabajó en la integración de los distintos módulos desarrollados por el equipo, garantizando compatibilidad, estabilidad y uniformidad en el sistema. Como parte del seguimiento del proyecto, se presentó un avance del 60% a la gerencia, evidenciando el progreso alcanzado, las funcionalidades implementadas y los próximos pasos para la culminación del desarrollo.', 'Desarrollar e integrar una plataforma digital funcional y escalable para la gestión de noticias, proyectos y eventos, optimizando la administración de la información y mejorando la experiencia de los usuarios mediante herramientas dinámicas y organizadas.', '', 'Las actividades desarrolladas permitieron avanzar significativamente en la construcción de la plataforma, consolidando tanto la estructura de datos como las funcionalidades principales del sistema. La implementación de bases de datos organizadas y escalables facilitó una adecuada administración de la información, mientras que el desarrollo de páginas dinámicas e integración de APIs contribuyó a mejorar la interacción y experiencia del usuario.\r\n\r\nDe igual manera, la integración de los distintos componentes desarrollados por el equipo permitió mantener coherencia técnica y funcional en el proyecto. La presentación del avance a gerencia evidenció el cumplimiento de los objetivos planteados hasta la fecha, alcanzando un progreso aproximado del 60% y estableciendo una base sólida para continuar con las siguientes etapas del desarrollo del sistema.', '', ''),
(10, 105, 'Durante la presente semana se realizaron diversas actividades relacionadas con la mejora y desarrollo de la página web de la empresa AIA Consultores y Constructores. Las labores estuvieron enfocadas principalmente en la corrección de la base de datos, optimización de tablas, mejoras visuales en las vistas de “Equipo” y “Proyectos”, así como en la reorganización de estructuras en HTML y PHP.\r\n\r\nAsimismo, se realizaron pruebas y correcciones de errores que permitieron mejorar el funcionamiento general del sistema. Estas actividades ayudaron a fortalecer mis conocimientos en desarrollo web, manejo de bases de datos y organización de proyectos dentro de un entorno laboral real.', '- Mejorar el funcionamiento y la estructura de la página web de la empresa.\r\n\r\n- Optimizar la organización de la información dentro de la base de datos.\r\n\r\n- Corregir errores visuales y funcionales en las secciones del sistema.\r\n\r\n- Fortalecer conocimientos prácticos en programación y desarrollo web.', '- Agregar nuevas funcionalidades y campos en la base de datos.\r\n- Mejorar la visualización de proyectos y equipos dentro de la página web.\r\n- Corregir errores relacionados con el diseño y funcionamiento del sistema.\r\n- Reorganizar estructuras en HTML y PHP para una mejor funcionalidad.\r\n- Implementar información real de la empresa dentro del sistema web.', 'Durante la presente semana se lograron realizar importantes mejoras en la página web y en la base de datos del sistema. Las correcciones y modificaciones realizadas permitieron optimizar el funcionamiento de las secciones “Equipo” y “Proyectos”, mejorando tanto la parte visual como la organización de la información.\r\n\r\nAsimismo, las actividades desarrolladas ayudaron a fortalecer mis conocimientos en programación web, manejo de bases de datos y solución de errores dentro de un proyecto real. También se logró trabajar de manera más organizada y eficiente en el desarrollo del sistema.', '- Continuar realizando revisiones constantes al sistema para detectar posibles errores futuros.\r\n\r\n- Mantener organizada la estructura del código en HTML, PHP y CSS para facilitar futuras modificaciones.\r\n\r\n- Seguir implementando mejoras visuales y funcionales en la página web.\r\n\r\n- Realizar pruebas continuas después de cada actualización para asegurar el correcto funcionamiento del sistema.', ''),
(11, 110, 'se va realizar actividades por el dia del trabajadores', '', '', 'se termino de hacer todas la actividades, se tubo buenos resultados ', '', ''),
(12, 111, 'Durante la presente semana se realizaron diversas actividades relacionadas con el desarrollo y finalización de la página web de la empresa AIA Consultores y Constructores. Las labores estuvieron enfocadas principalmente en la corrección y mejora de la sección “Equipo”, integración de archivos de trabajo, optimización de recursos multimedia y revisión final del sistema web.\r\n\r\nAsimismo, se llevaron a cabo actividades de apoyo en campo junto al ingeniero, participando en la toma de medidas y elaboración de croquis de un hospedaje. También se trabajó en la organización de archivos y revisión de informes, permitiendo mantener un mejor control del avance del proyecto.\r\n\r\nFinalmente, durante esta semana se logró culminar la página web, realizando pruebas finales y corrigiendo errores para dejar el sistema listo para su presentación y funcionamiento.', '- Finalizar el desarrollo y corrección de la página web de la empresa.\r\n- Mejorar la presentación visual y organización de la información dentro del sistema.\r\n- Integrar correctamente los avances realizados por el equipo de trabajo.\r\n- Optimizar el funcionamiento general de la página web antes de su entrega final.', '- Completar la información y fotografías de la sección “Equipo”.\r\n-Corregir errores visuales y funcionales encontrados en la página web.\r\n- Optimizar recursos multimedia para mejorar el rendimiento del sitio web.', 'Durante la presente semana se logró culminar la página web de la empresa, realizando correcciones y mejoras tanto en el diseño como en el funcionamiento del sistema. Además, se integraron correctamente los avances realizados por el equipo de trabajo.\r\n\r\nLas actividades desarrolladas permitieron fortalecer mis conocimientos en programación web, organización de proyectos y trabajo en equipo. Finalmente, gracias a las pruebas realizadas, se corrigieron los principales errores del sistema, dejando la página web lista para su presentación.', '- Continuar revisando la página web para detectar posibles errores.\r\n- Mantener actualizada la información del sistema.\r\n- Realizar pruebas constantes después de cada modificación.\r\n- Mantener organizado el proyecto para facilitar futuras mejoras.', ''),
(13, 115, 'El presente informe describe las actividades realizadas durante la etapa final del desarrollo de la página web, como parte de un proceso previamente ejecutado que incluyó análisis, planificación, diseño y programación de los distintos componentes del sistema. En esta fase se llevaron a cabo tareas orientadas a consolidar el proyecto, integrando los diferentes desarrollos realizados y preparando la plataforma para su publicación y validación en un entorno real de funcionamiento.', 'Completar la etapa final del desarrollo de la página web mediante la integración de componentes, despliegue en hosting y ejecución de pruebas funcionales y de usuario.', '', 'Las actividades desarrolladas en esta etapa permitieron consolidar el proceso final de implementación de la página web, asegurando la integración adecuada de todos los componentes y verificando su correcto funcionamiento en un entorno real. Asimismo, las pruebas realizadas contribuyeron a detectar y corregir observaciones antes de la publicación definitiva, garantizando una plataforma más estable, funcional y preparada para su utilización por parte de los usuarios.', 'Monitorear el rendimiento del hosting y la velocidad de carga de la página para garantizar una experiencia óptima para los usuarios.', ''),
(14, 132, 'Esta semana fue mas de hacer documento que faltaba completar en la empresa como con casi semanas finales quiero concluir toda la información que no pude concluir en su tiempo respectivo y lo cual tengo ese trabajo ', '', '', 'fue una semana de actividades productivas que me ayudaron a incorporarme mas en mis actividades.', '', ''),
(15, 133, 'Durante la presente semana se desarrollaron diversas actividades administrativas y organizacionales en la empresa AIA Consultores y Constructores, orientadas a fortalecer la gestión interna, mejorar la atención al cliente y optimizar los procesos documentarios. Asimismo, se realizaron trabajos relacionados con registros administrativos, elaboración de documentos corporativos, actualización de información y apoyo en actividades de comunicación y publicidad institucional, contribuyendo al cumplimiento de los objetivos establecidos por la empresa.', '', '', 'En conclusión, las actividades realizadas durante la semana permitieron fortalecer los procesos administrativos y organizacionales de AIA Consultores y Constructores, contribuyendo a una mejor gestión de la información, atención al cliente y desarrollo de documentos institucionales. Asimismo, estas labores ayudaron a mejorar la organización interna, fortalecer la imagen corporativa y adquirir mayores conocimientos y experiencia en el ámbito administrativo y empresarial.', '', ''),
(16, 134, 'Durante la presente semana se desarrollaron diversas actividades administrativas y organizacionales en la empresa AIA Consultores y Constructores, orientadas a fortalecer la gestión interna, mejorar la atención al cliente y optimizar los procesos documentarios. Asimismo, se realizaron trabajos relacionados con registros administrativos, elaboración de documentos corporativos, actualización de información y apoyo en actividades de comunicación y publicidad institucional, contribuyendo al cumplimiento de los objetivos establecidos por la empresa.', '', '', 'En conclusión, las actividades realizadas durante la semana permitieron fortalecer los procesos administrativos y organizacionales de AIA Consultores y Constructores, contribuyendo a una mejor gestión de la información, atención al cliente y desarrollo de documentos institucionales. Asimismo, estas labores ayudaron a mejorar la organización interna, fortalecer la imagen corporativa y adquirir mayores conocimientos y experiencia en el ámbito administrativo y empresarial.', '', ''),
(17, 135, 'Decimocuarta semana de prácticas. Me enfoqué en la modificación de la sección Nosotros.php, creación de una línea de tiempo en Experiencia, corrección de fechas de creación de la empresa y mejora de misión y visión.', 'Mejorar las secciones Nosotros y Experiencia.\r\n\r\nImplementar una línea de tiempo histórica.\r\n\r\nPerfeccionar misión, visión y propósito.', 'Crear la sección de Experiencia.\r\n\r\nParticipar en reunión de informe de avance y mejoras.\r\n\r\nAgregar nueva parte en Misión y Visión y arreglar el diseño.', 'La línea de tiempo en Experiencias añade valor histórico a la página.\r\n\r\nAjustar las fechas hasta 2026 mantiene la información actualizada.\r\n\r\nLa reunión de avance permitió recibir retroalimentación valiosa.', 'Verificar que las fechas de la línea de tiempo sean precisas.\r\n\r\nMantener actualizada la sección de Experiencias con nuevos logros.', 'Una línea de tiempo bien diseñada comunica eficazmente la trayectoria de la empresa.\r\n\r\nLas reuniones periódicas de avance ayudan a alinear expectativas.'),
(18, 138, 'Durante la presente semana se realizaron diversas actividades relacionadas con el área de diseño gráfico y publicidad digital, orientadas al fortalecimiento de la imagen visual de la empresa mediante la creación y edición de material corporativo y publicitario. Entre las principales actividades desarrolladas se encuentran las correcciones finales del Manual Corporativo, la elaboración de presentaciones en diapositivas y el diseño de publicaciones para Facebook relacionadas con los servicios de topografía y asesoría de tesis.\r\n\r\nAsimismo, se emplearon herramientas de diseño como Adobe Illustrator y Microsoft PowerPoint para desarrollar piezas gráficas modernas y profesionales, aplicando principios de composición visual, tipografía y organización de elementos gráficos. Estas actividades permitieron fortalecer conocimientos en diseño digital, manejo de identidad corporativa y creación de contenido visual para redes sociales.', 'Desarrollar material gráfico y publicitario utilizando herramientas de diseño digital para fortalecer la imagen visual de la empresa.\r\nAplicar conocimientos de diseño gráfico en la creación de publicaciones y presentaciones profesionales para redes sociales y exposiciones.', 'Realizar correcciones y mejoras en el Manual Corporativo de la empresa.\r\nDiseñar publicaciones publicitarias para Facebook relacionadas con los servicios ofrecidos.\r\nUtilizar tipografías, colores y elementos gráficos adecuados para lograr diseños atractivos y profesionales.\r\nElaborar presentaciones en diapositivas para apoyar exposiciones corporativas.\r\nOrganizar correctamente la información visual para mejorar la comunicación con el público objetivo.', 'Durante la semana se lograron desarrollar diferentes actividades relacionadas con el diseño gráfico y la publicidad digital, permitiendo mejorar habilidades en el manejo de programas de diseño y edición. Asimismo, se fortalecieron conocimientos sobre composición visual, uso de tipografías y creación de contenido publicitario para redes sociales.\r\n\r\nFinalmente, los trabajos realizados contribuyeron al fortalecimiento de la identidad visual de la empresa mediante la elaboración de material gráfico profesional, creativo y adecuado para la difusión de los servicios ofrecidos.', '', ''),
(19, 148, 'La presente página web desarrollada para la empresa AIA Consultores y Constructores representa la culminación de un proceso orientado a fortalecer su presencia digital y mejorar la interacción con sus clientes. Durante el desarrollo del proyecto se implementaron diferentes módulos y vistas informativas que permiten mostrar de manera organizada los servicios, proyectos y actividades que realiza la empresa.', '', '', 'En conclusión, la finalización de la página web de AIA Consultores y Constructores permitió consolidar una plataforma digital moderna y funcional que mejora la presentación de los servicios y fortalece la comunicación con los clientes. El desarrollo e implementación de las diferentes funcionalidades contribuyeron a optimizar la experiencia de navegación y a brindar una imagen más profesional de la empresa en el entorno digital.', '', ''),
(20, 151, 'Durante la presente semana se realizaron diversas actividades relacionadas con el desarrollo y mejora del sistema web “AIA Gestión Web”. Las labores estuvieron enfocadas principalmente en la creación y desarrollo de los módulos CRUD de “Equipo” y “Proyecto”, así como en la organización de la estructura del sistema y corrección de errores en la base de datos y vistas de la plataforma.\r\n\r\nAsimismo, se realizaron pruebas y revisiones generales del sistema para verificar el correcto funcionamiento de las operaciones CRUD y detectar posibles errores dentro de la página web. Estas actividades permitieron fortalecer mis conocimientos en programación web, organización de proyectos y manejo de bases de datos.', '- Desarrollar y mejorar los módulos CRUD del sistema web.\r\n- Optimizar la organización y funcionamiento de la plataforma.\r\n- Corregir errores encontrados en la base de datos y visualización del sistema.\r\n- Fortalecer conocimientos prácticos en desarrollo web y gestión de proyectos.', '- Crear la estructura base de los módulos “Equipo” y “Proyecto”.\r\n- Implementar funciones CRUD para registrar, editar, visualizar y eliminar información.\r\n- Mejorar la organización de datos dentro de la base de datos.\r\n- Realizar pruebas para verificar el correcto funcionamiento del sistema.\r\n- Detectar y corregir errores relacionados con la visualización y funcionamiento de la página web.', 'Durante la presente semana se logró desarrollar y mejorar los módulos CRUD de “Equipo” y “Proyecto” dentro del sistema web, permitiendo una mejor gestión de la información en la plataforma. Asimismo, se realizaron correcciones en la base de datos y revisiones generales para optimizar el funcionamiento del sistema.\r\n\r\nLas actividades desarrolladas permitieron fortalecer mis conocimientos en programación web, manejo de bases de datos y organización de proyectos. Finalmente, mediante las pruebas realizadas, se identificaron algunos errores pendientes relacionados con la visualización de imágenes en el servidor, los cuales quedaron en proceso de corrección.', '- Continuar realizando pruebas constantes al sistema para detectar posibles errores.\r\n- Mantener organizada la estructura de los módulos y archivos del proyecto.\r\n- Verificar correctamente las rutas y configuración de imágenes al desplegar el sistema en el servidor.\r\n- Realizar mantenimientos periódicos a la base de datos y a la plataforma web para mejorar su funcionamiento.', ''),
(21, 159, 'Durante la semana de trabajo se realizaron diversas actividades orientadas al desarrollo y fortalecimiento del sistema de gestión web. Las tareas ejecutadas estuvieron enfocadas en la implementación de módulos administrativos, desarrollo de funcionalidades CRUD, creación de estructuras iniciales del sistema y respaldo de información, con el objetivo de optimizar la administración de contenidos y garantizar la estabilidad y seguridad de la plataforma.', '', '', 'Las actividades desarrolladas permitieron avanzar en la implementación de herramientas administrativas fundamentales para el sistema de gestión web. Asimismo, la realización de respaldos y la construcción de nuevas funcionalidades contribuyen a mejorar la organización, seguridad y escalabilidad de la plataforma, dejando una base sólida para futuras mejoras y procesos de implementación.', '', ''),
(22, 163, 'Durante la presente semana se desarrollaron diversas actividades administrativas y de apoyo a la gestión empresarial en AIA Consultores y Constructores. Las labores realizadas estuvieron orientadas al fortalecimiento de los procesos documentarios, tributarios y de comunicación institucional, contribuyendo al adecuado funcionamiento de la empresa. Entre las principales actividades se encuentran la culminación del registro en SUNAT, la redacción de documentos administrativos y otras tareas relacionadas con la organización y actualización de información empresarial. Estas acciones permitieron adquirir mayores conocimientos prácticos y reforzar habilidades en el ámbito administrativo.\r\n', '', '', 'En conclusión, las actividades desarrolladas durante la semana permitieron fortalecer la gestión administrativa y documental de la empresa, contribuyendo al cumplimiento eficiente de los procedimientos internos. La culminación del registro en SUNAT y la elaboración de documentos administrativos favorecieron una mejor organización de la información y el cumplimiento de las obligaciones correspondientes. Asimismo, estas experiencias permitieron afianzar conocimientos, mejorar habilidades profesionales y comprender la importancia de mantener procesos administrativos ordenados y eficientes dentro de AIA Consultores y Constructores.', '', ''),
(23, 178, 'Esta semana fue mas de hacer documentacion que me faltaba y como tambien creacion de nuevos archivos como tambien tuvimos capacitacion  de parte de area de contabilidad y se empezo poco a poco registrar los recibos ', '', '', '', '', ''),
(24, 179, '', '', '', '', '', ''),
(25, 183, 'Durante la presente semana se realizaron diversas actividades relacionadas al diseño de material publicitario y promoción de servicios profesionales. Entre las principales actividades desarrolladas se encuentran la elaboración de flyers y posts publicitarios sobre topografía, asesoría de tesis y levantamiento topográfico, utilizando herramientas de diseño gráfico para lograr presentaciones visuales atractivas y profesionales.', 'Desarrollar material publicitario digital para promocionar los servicios de la empresa mediante diseños creativos, informativos y visualmente atractivo', 'Elaborar flyers y posts publicitarios relacionados a topografía y asesoría de tesis.\r\nAplicar herramientas de diseño gráfico para mejorar la presentación visual de los servicios.\r\nOrganizar información clara y precisa para una mejor difusión al público.\r\nFortalecer la imagen profesional mediante contenido publicitario digital.', 'Se logró avanzar con la elaboración de diferentes diseños publicitarios orientados a la promoción de servicios profesionales, aplicando creatividad y organización en cada trabajo realizado. Asimismo, las actividades desarrolladas permitieron fortalecer conocimientos en diseño y presentación visual de contenido digital.', '', ''),
(26, 189, 'El presente informe semanal detalla las actividades realizadas y los avances alcanzados en el desarrollo del panel de control de la plataforma web AIA Gestión. Durante este período, el esfuerzo se centró principalmente en el diseño, maquetación e implementación de la interfaz para el Módulo de Gestión de Catálogo de Servicios. El objetivo principal de esta jornada fue estructurar una vista administrativa eficiente que permita gestionar, filtrar y organizar los servicios de la organización de manera centralizada, optimizando la experiencia de usuario y sentando las bases para la posterior integración de las funciones de persistencia de datos.', '', '', 'Durante esta jornada se concluyó exitosamente el desarrollo del dashboard principal dentro del panel de control. Con esta interfaz implementada, se garantizó la administración y actualización del contenido de la página web en tiempo real. Esto se concretó formalmente mediante la realización y despliegue de los respectivos módulos CRUD. De este modo, el sistema queda completamente operativo para gestionar de manera ágil toda la información de la plataforma.', '', ''),
(27, 192, 'Durante la presente semana se realizaron diversas actividades orientadas a la corrección y mejora del módulo de proyectos dentro del sistema web “AIA Gestión Web”. Las labores estuvieron enfocadas principalmente en la solución de problemas relacionados con la carga de imágenes, corrección de rutas en los controladores, incorporación de nuevos campos en la base de datos y optimización de las funcionalidades del CRUD de proyectos.\r\nAsimismo, se implementaron mejoras que permitieron una mejor gestión y visualización de la información, como la integración de un mapa para registrar ubicaciones y la vista previa de imágenes antes de su registro. Estas actividades contribuyeron al fortalecimiento de mis conocimientos en desarrollo web, bases de datos y resolución de problemas dentro de un proyecto real.', '- Mejorar el funcionamiento del módulo de proyectos dentro del sistema web.\r\n- Corregir errores relacionados con imágenes, rutas y visualización de datos.\r\n- Optimizar la gestión de información mediante nuevas funcionalidades.\r\n- Fortalecer conocimientos en desarrollo web y administración de bases de datos.', '- Corregir las rutas de acceso a imágenes en los módulos del sistema.\r\n- Implementar una nueva columna de ubicación en la base de datos.\r\n- Mejorar el CRUD de proyectos mediante nuevas funcionalidades.\r\n- Incorporar un mapa para el registro y visualización de ubicaciones.\r\n- Realizar pruebas y correcciones para garantizar el correcto funcionamiento de la plataforma.', 'Durante la semana se lograron corregir diversos errores relacionados con la visualización de imágenes y la gestión de proyectos dentro del sistema web. Asimismo, se implementaron nuevas funcionalidades que mejoraron la organización y presentación de la información.\r\nLas actividades realizadas permitieron fortalecer mis conocimientos en programación web, manejo de bases de datos y solución de problemas técnicos. Además, las mejoras implementadas contribuyeron a optimizar el funcionamiento general de la plataforma.', '- Continuar realizando pruebas periódicas para detectar posibles errores en el sistema.\r\n- Verificar constantemente las rutas de archivos e imágenes al realizar actualizaciones.\r\n- Mantener actualizada la base de datos y la documentación de los cambios realizados.\r\n- Seguir implementando mejoras que optimicen la experiencia de los usuarios dentro de la plataforma.', ''),
(28, 211, 'En la presente jornada laboral se llevaron a cabo actividades de mantenimiento y corrección dentro del sistema web, con el objetivo de mejorar la funcionalidad y la correcta visualización de los distintos módulos de la plataforma. Asimismo, se realizaron ajustes en la interfaz del sistema para garantizar una mejor experiencia de usuario y el adecuado funcionamiento de la página web.\r\n', '', '', 'En conclusión, las correcciones realizadas durante la jornada permitieron optimizar el funcionamiento y la presentación visual del sistema web. Los ajustes efectuados contribuyeron a mejorar la estabilidad de la plataforma y garantizar una experiencia más adecuada para los usuarios.\r\n', '1.- Realizar pruebas periódicas en cada módulo del sistema para detectar posibles errores de funcionamiento.\r\n2.- Verificar constantemente la correcta aplicación de estilos y recursos visuales en la interfaz web.\r\n3.- Mantener organizado y actualizado el código fuente para facilitar futuras correcciones y mejoras.\r\n4.- Implementar revisiones antes de publicar cambios en la página principal del sistema.\r\n5.- Continuar con el mantenimiento preventivo de la plataforma para garantizar su estabilidad y rendimiento.', ''),
(29, 215, 'Las tareas realizadas abarcaron desde el desarrollo de módulos para la gestión de noticias y eventos especiales, hasta la integración de contenido audiovisual y la consolidación de código proveniente de distintos colaboradores del proyecto.\r\n\r\nAsimismo, se trabajó en el diseño e implementación de un chatbot orientado a mejorar la interacción con los usuarios y optimizar la atención en línea. Para ello, se desarrollaron estructuras de base de datos destinadas al almacenamiento de conversaciones, funciones de procesamiento de mensajes y la integración de la API Gemini para incorporar capacidades de inteligencia artificial. Finalmente, se realizaron las configuraciones necesarias para el despliegue del chatbot dentro de la página web, garantizando su correcto funcionamiento y accesibilidad.', '', '', 'Las actividades desarrolladas durante la semana permitieron fortalecer la plataforma web mediante la implementación de módulos de noticias, eventos y contenido audiovisual para la gestión web, además de la integración de un chatbot inteligente con la API Gemini. Asimismo, se logró mejorar la interacción con los usuarios, optimizar el funcionamiento del sistema y garantizar la correcta integración y estabilidad de todos los componentes desarrollados.', '', ''),
(30, 219, '', '', '', '', '', ''),
(31, 220, 'Durante la presente semana se desarrollaron diversas actividades administrativas, contables y organizacionales en la empresa AIA Consultores y Constructores, orientadas al fortalecimiento de los procesos internos y al adecuado manejo de la documentación empresarial. Entre las principales labores realizadas se encuentran el registro de facturas en SUNAT correspondientes a los meses de enero, febrero, marzo y abril, la elaboración de cuadros de seguimiento y cumplimiento, la preparación de documentos administrativos y el apoyo en actividades relacionadas con la gestión empresarial.\r\nAsimismo, se llevaron a cabo tareas enfocadas en la organización de información, control documentario y mejora de los procesos administrativos, permitiendo adquirir mayores conocimientos prácticos y reforzar habilidades relacionadas con el área administrativa, contable y de atención al cliente. Todas estas actividades contribuyeron al desarrollo eficiente de las funciones dentro de la empresa y al fortalecimiento de la experiencia profesional.', '', '', 'En conclusión, las actividades desarrolladas durante la semana permitieron fortalecer la organización administrativa y contable de AIA Consultores y Constructores, contribuyendo al adecuado control de la información y al cumplimiento de los procesos internos de la empresa. El registro de facturas en SUNAT, la elaboración de cuadros administrativos y la preparación de distintos documentos permitieron mejorar la gestión documental y optimizar el manejo de la información empresarial.\r\nAsimismo, las labores realizadas favorecieron el aprendizaje y la aplicación práctica de conocimientos relacionados con el ámbito administrativo, tributario y organizacional, fortaleciendo habilidades profesionales y la capacidad de trabajo en equipo. Estas experiencias contribuyen al crecimiento profesional y al mejor entendimiento de los procesos que se desarrollan dentro de una empresa.', '', ''),
(32, 223, 'Durante la presente semana se realizaron diversas actividades relacionadas con el diseño gráfico y la elaboración de material publicitario para diferentes servicios ofrecidos por la empresa AIA Consultores & Constructores. Los trabajos desarrollados estuvieron orientados a fortalecer la imagen institucional de la empresa mediante la creación de publicaciones digitales atractivas, profesionales y adaptadas a las necesidades del público objetivo. Para ello, se aplicaron principios de diseño gráfico, composición visual, selección de tipografías, colores corporativos y organización estratégica de la información.', 'Diseñar material publicitario digital que contribuya a la promoción de los servicios ofrecidos por la empresa.\r\nFortalecer la presencia visual e institucional de la empresa mediante contenidos gráficos atractivos y profesionales.', 'Elaborar diseños publicitarios para servicios de ingeniería, arquitectura y asesoría académica.\r\nAplicar principios de diseño gráfico para mejorar la comunicación visual de los servicios.\r\nOrganizar y presentar información relevante de manera clara, precisa y atractiva.\r\nUtilizar herramientas de diseño digital para la creación de contenido publicitario profesional.\r\nContribuir a la difusión de los servicios de la empresa mediante publicaciones orientadas al público objetivo.', 'Se logró desarrollar material publicitario para diversos servicios de la empresa, aplicando criterios de diseño gráfico y comunicación visual.\r\nLos diseños elaborados permitieron presentar de manera clara y atractiva la información relacionada con los servicios ofrecidos.\r\nSe fortalecieron habilidades en el uso de herramientas digitales de diseño, así como en la organización y presentación de contenido publicitario.\r\nLas actividades realizadas contribuyeron al fortalecimiento de la imagen institucional de la empresa y al posicionamiento de sus servicios ante potenciales clientes.\r\nLa experiencia adquirida durante la semana permitió mejorar la creatividad, el manejo de recursos gráficos y la capacidad de elaborar piezas publicitarias orientadas a objetivos específicos.', '', ''),
(33, 229, 'hoola', '', '', 'chauu', '', ''),
(34, 245, '', '', '', '', '', ''),
(35, 246, 'Durante la presente semana se desarrollaron diversas actividades administrativas y contables en la empresa AIA Consultores y Constructores, orientadas al fortalecimiento de la organización documental y el adecuado manejo de la información empresarial. Entre las principales labores realizadas se encuentran el registro de facturas en SUNAT, el ordenamiento y clasificación de comprobantes por cada mes del año 2026, así como el seguimiento de trámites administrativos y elaboración de documentos.\r\nAsimismo, las actividades ejecutadas permitieron mejorar el control de la documentación financiera y tributaria, contribuyendo a una gestión más eficiente y organizada dentro de la empresa. Estas experiencias también favorecieron el fortalecimiento de conocimientos prácticos relacionados con procesos administrativos, contables y documentarios.', '', '', 'En conclusión, las actividades desarrolladas durante la semana permitieron fortalecer la organización administrativa y contable de AIA Consultores y Constructores, contribuyendo al adecuado control y manejo de la documentación empresarial. El registro y ordenamiento de facturas, así como la clasificación mensual de los comprobantes, facilitaron una mejor gestión de la información tributaria y financiera de la empresa.\r\nAsimismo, estas labores permitieron adquirir y reforzar conocimientos relacionados con procedimientos administrativos y contables, destacando la importancia de mantener la documentación organizada y actualizada para el correcto funcionamiento de la empresa. Las actividades realizadas contribuyeron al desarrollo profesional y al fortalecimiento de las habilidades en el ámbito administrativo.', '', ''),
(36, 248, 'El presente informe tiene como objetivo describir y analizar las actividades realizadas durante el período de formación práctica en la empresa AIA Consultores y Constructores, correspondiente a la carrera de Ingeniería de Software con Inteligencia Artificial del 4to semestre de SENATI.\r\n\r\nDurante 16 semanas, comprendidas entre el 09 de febrero y el 29 de mayo de 2026, participé activamente en el desarrollo, mantenimiento y mejora continua de la página web corporativa de la empresa. Las actividades abarcaron desde tareas iniciales de inducción y actualización de contenido, hasta la implementación de funcionalidades avanzadas como chatbot, sistema de registro de usuarios, panel de clientes, modo oscuro, integración con GitHub y diseño responsivo.\r\n\r\nEl presente informe consolida los aprendizajes, logros, dificultades y recomendaciones surgidas a lo largo de todo el proceso formativo, demostrando el cumplimiento del Plan Específico de Aprendizaje (PEA) establecido por SENATI.', 'Integrarse al entorno laboral de AIA Consultores y Constructores, comprendiendo su cultura organizacional, estructura y dinámica de trabajo.\r\n\r\nDesarrollar y mantener la página web corporativa de la empresa, implementando mejoras funcionales y estéticas durante todo el período de prácticas.\r\n\r\nAplicar conocimientos técnicos en desarrollo web (HTML, CSS, JavaScript, PHP, MySQL), control de versiones (Git/GitHub) y herramientas de inteligencia artificial.\r\n\r\nCumplir con el Plan Específico de Aprendizaje (PEA) establecido por SENATI, ejecutando todas las operaciones/tareas asignadas.\r\n\r\nDocumentar semanalmente las actividades realizadas, evidenciando el avance y los aprendizajes obtenidos.\r\n\r\nDesarrollar habilidades blandas como trabajo en equipo, comunicación efectiva, puntualidad, responsabilidad y proactividad.', 'Área de Desarrollo Web (Frontend)\r\nImplementar diseño responsivo para visualización en dispositivos móviles.\r\n\r\nMejorar la interfaz visual con CSS personalizado y paleta de colores institucional.\r\n\r\nAñadir secciones como Misión, Visión, Valores, Testimonios, Línea de tiempo.\r\n\r\nImplementar modo oscuro como alternativa de visualización.\r\n\r\nÁrea de Desarrollo Web (Backend)\r\nDesarrollar sistema de registro y autenticación de usuarios.\r\n\r\nImplementar panel de clientes registrados.\r\n\r\nCrear tablas de leads para gestión de clientes potenciales.\r\n\r\nDesarrollar funciones CRUD (Crear, Leer, Actualizar, Borrar).\r\n\r\nImplementar botón de descarga de reportes en Excel.\r\n\r\nÁrea de Integración de Herramientas\r\nImplementar chatbot en la página web y extensión en WhatsApp Web.\r\n\r\nIntegrar encuesta de satisfacción y formulario de contactos.\r\n\r\nUtilizar inteligencia artificial para corrección y optimización de código.\r\n\r\nImplementar control de versiones con Git y GitHub.\r\n\r\nÁrea de Infraestructura y Soporte\r\nConfigurar servidor local con XAMPP (Apache y MySQL).\r\n\r\nRealizar mantenimiento de hardware (armado de PC, cableado de internet).\r\n\r\nGestionar backups y recuperación de archivos.\r\n\r\nResolver caídas de servidor por actualizaciones.\r\n\r\nÁrea de Formación Profesional Dual\r\nRegistrar diariamente las actividades realizadas.\r\n\r\nPresentar informes semanales y quincenales al monitor e instructor.\r\n\r\nParticipar en reuniones de empresa y actividades de integración.', 'Cumplimiento total del PEA: Se ejecutaron el 100% de las 16 operaciones/tareas establecidas en el Plan Específico de Aprendizaje.\r\n\r\nDesarrollo técnico significativo: Adquirí y fortalecí habilidades en HTML, CSS, JavaScript, PHP, MySQL, Git/GitHub, XAMPP y uso de inteligencia artificial para optimización de código.\r\n\r\nAporte tangible a la empresa: La página web de AIA Consultores y Constructores fue transformada completamente, pasando de una versión básica a un sitio profesional con chatbot, registro de usuarios, panel de clientes, diseño responsivo y secciones completas (Misión, Visión, Valores, Experiencias, Testimonios).\r\n\r\nAdaptación al entorno laboral: Logré integrarme exitosamente al equipo de trabajo, cumpliendo con horarios, responsabilidades y participando en reuniones y actividades de la empresa.\r\n\r\nDesarrollo de habilidades blandas: Mejoré mi comunicación, trabajo en equipo, proactividad, manejo de presión ante caídas de servidor y capacidad de resolver problemas de forma autónoma.\r\n\r\nDocumentación constante: Aprendí la importancia de registrar diariamente las actividades y elaborar informes periódicos como evidencia del aprendizaje.\r\n\r\nSuperación de dificultades: Enfrenté y resolví desafíos como caídas de servidor, fusión de código conflictiva, configuración de XAMPP e implementación de nuevas funcionalidades.', 'Continuar documentando diariamente las actividades para facilitar la elaboración de informes.\r\n\r\nMantener comunicación constante con el supervisor para recibir retroalimentación.', 'Para la empresa (AIA Consultores y Constructores)\r\nCapacitar a un encargado interno en el mantenimiento básico de la página web para que pueda realizar actualizaciones menores sin depender de externos.\r\n\r\nImplementar copias de seguridad automáticas semanales del sitio web y la base de datos.\r\n\r\nContinuar con el programa de prácticas profesionales, ya que aporta valor tangible y formación a los estudiantes.\r\n\r\nMejorar la planificación de actualizaciones del servidor (cPanel) para evitar caídas inesperadas.\r\n\r\nPara futuros practicantes\r\nRegistrar las actividades DIARIAMENTE, no dejar acumular para el final de la semana.\r\n\r\nRealizar respaldos constantes del código antes de hacer cambios grandes.\r\n\r\nComunicar tempranamente las dificultades al supervisor o monitor.\r\n\r\nAprovechar la inteligencia artificial como apoyo, pero validando siempre el código generado.'),
(37, 249, 'Undécima semana de prácticas. Trabajé en la renovación de la página web en el servidor privado, fusión de index.php, solución de errores y uso de GitHub para el control de versiones.', 'Renovar el diseño de la página web.\r\n\r\nFusionar versiones del index.php sin errores.\r\n\r\nImplementar GitHub para control de versiones.', 'Limpieza del cuarto de prácticas.\r\n\r\nRenovar la página web del servidor privado.\r\n\r\nNuevo diseño de la página web.\r\n\r\nUnión de index.php e index(4).php.\r\n\r\nSolucionar errores al fusionar (parte 1 y 2).\r\n\r\nAñadir miembros que había antes en la página.\r\n\r\nNuevo contenido de la página en GitHub.\r\n\r\nInstalar de nuevo para trabajar en otro.\r\n\r\nSolucionar errores y trabajar en Nosotros.php.\r\n\r\nTraer la página al servidor local.\r\n\r\nTrabajar en segmentos Nosotros y Servicios desde GitHub y subirlos.', 'GitHub es una herramienta esencial para el trabajo colaborativo.\r\n\r\nFusionar código requiere atención meticulosa a los detalles.\r\n\r\nLa limpieza del área de trabajo es parte de la disciplina profesional.', 'Hacer commits frecuentes en GitHub para tener puntos de restauración.\r\n\r\nDocumentar los conflictos de fusión y cómo se resolvieron.', 'El control de versiones con GitHub previene la pérdida de código.\r\n\r\nLa comunicación con el equipo es clave al fusionar cambios.'),
(38, 250, 'Duodécima semana de prácticas. Me enfoqué en la actualización de contenido, creación de panel de clientes, uso de Git Bash y preparación de actividades por el Día del Trabajador.', 'Actualizar y completar el contenido de la página web.\r\n\r\nImplementar panel de clientes registrados.\r\n\r\nUtilizar Git Bash para gestión de cambios.', 'Limpieza del área de prácticas.\r\n\r\nActualizar lo avanzado e informar la estructura de la página.\r\n\r\nAgregar contenido faltante.\r\n\r\nCrear sección de contactanos.\r\n\r\nCrear panel de clientes registrados.\r\n\r\nLimpieza del segundo piso y baños.\r\n\r\nInstalar Git Bash y traer cambios del origen.\r\n\r\nGuardar temporalmente en privado.\r\n\r\nHacer sección Sobre AIA.\r\n\r\nTraer cambios del origen.\r\n\r\nIr a comprar para parrillada y preparación por el Día del Trabajador.\r\n\r\nRevisar cambios de todo el equipo.\r\n\r\nActualizar pequeños errores de nosotros y servicios.', 'El panel de clientes registrados mejora la gestión de usuarios.\r\n\r\nGit Bash es una herramienta poderosa para la línea de comandos.\r\n\r\nLa empresa celebra fechas importantes fomentando la integración.', 'Mantener actualizada la sección de contactanos.\r\n\r\nSeguir practicando el uso de Git en línea de comandos.', 'La integración laboral a través de actividades sociales mejora el ambiente.\r\n\r\nGit Bash ofrece más control que las interfaces gráficas.');
INSERT INTO `informe_textos` (`id_texto`, `id_informe`, `introduccion`, `objetivos_generales`, `objetivos_especificos`, `conclusiones`, `recomendaciones`, `lecciones_aprendidas`) VALUES
(39, 251, 'Decimotercera semana de prácticas. Trabajé en la sincronización de cambios con el origen, corrección de errores, ajustes por el Día del Trabajador y por el Día de la Madre.', 'Mantener sincronizado el código con el repositorio remoto.\r\n\r\nCorregir errores de código.\r\n\r\nRealizar ajustes temáticos en el diseño.', 'Traer cambios del origen y agregar pequeños retoques.\r\n\r\nCorregir código y subir cambios al origen.\r\n\r\nLimpieza del área de prácticas.\r\n\r\nAgregar retoques.\r\n\r\nHacer la sección de Servicios y Nosotros.\r\n\r\nCambiar el diseño de la página por el Día de la Madre.\r\n\r\nRegistrar el informe de la página principal.', 'La sincronización constante con el origen evita conflictos.\r\n\r\nLos diseños temáticos (Día de la Madre) humanizan la página web.\r\n\r\nRegistrar informes es parte fundamental de la documentación.', 'Automatizar la sincronización con Git cuando sea posible.\r\n\r\nPlanificar con anticipación los diseños temáticos.', 'Los pequeños retoques constantes mejoran progresivamente la calidad.\r\n\r\nLa documentación debe ser parte del flujo de trabajo diario.'),
(40, 252, 'Decimoquinta semana de prácticas. Me enfoqué en la creación de nuevas secciones (Origen, Contexto, Evolución), optimización de recursos, cumplimiento técnico, estándares y normativas, así como la adición de una sección de logros y control de inversión.', 'Ampliar el contenido institucional de la página web.\r\n\r\nAsegurar el cumplimiento de estándares técnicos y normativas.\r\n\r\nImplementar nuevas secciones que aporten valor a la empresa.', 'Modificar el diseño de AIA Consultores y Constructores.\r\n\r\nCrear la parte de Misión, Visión y Propósito.\r\n\r\nCrear nueva sección llamada \"Origen\".\r\n\r\nCrear nueva sección llamada \"Contexto\".\r\n\r\nCrear nueva sección llamada \"Evolución\".\r\n\r\nOptimización de recursos.\r\n\r\nCumplimiento técnico y estándares y normativas.\r\n\r\nActualizar el diseño de la sección Nosotros.php y Experiencias.php.\r\n\r\nAñadir nueva sección de \"Logros\".\r\n\r\nCrear sección \"Nuestra experiencia por área\".\r\n\r\nReunión de la semana y añadir control de inversión.', 'Las secciones Origen, Contexto y Evolución dan profundidad a la historia de la empresa.\r\n\r\nLa optimización de recursos es clave para el rendimiento de la página web.\r\n\r\nEl cumplimiento de estándares y normativas garantiza calidad y seguridad.\r\n\r\nLa sección de logros y control de inversión aporta transparencia y credibilidad.', 'Realizar auditorías periódicas de cumplimiento de estándares web.\r\n\r\nMantener actualizada la sección de logros con nuevos hitos de la empresa.', 'La transparencia en la información financiera (control de inversión) genera confianza.\r\n\r\nLa experiencia por área permite a los clientes conocer mejor las capacidades de la empresa.'),
(41, 253, 'Decimosexta y última semana de prácticas. Me enfoqué en los ajustes finales del diseño responsable y profesional, rediseño de secciones, mejora de la organización del contenido visual y corrección de bugs. Esta semana representa la culminación del período de formación práctica en AIA Consultores y Constructores.', 'Realizar ajustes finales de diseño y funcionalidad.\r\n\r\nAsegurar que la página web esté completamente profesional y responsiva.\r\n\r\nDocumentar los cambios realizados durante todo el período.', 'Ajustar el diseño responsable y profesional.\r\n\r\nRediseñar las secciones Misión, Visión y Propósito.\r\n\r\nHabilitar el diseño visual del Footer.php y modificar.\r\n\r\nModificar la sección Nosotros.php y corrección de bugs.\r\n\r\nMejorar la organización del contenido visual.\r\n\r\nMejorar el diseño visual de la sección Experiencias.\r\n\r\nReportar la actualización y mejorar el diseño visual de la sección Visión, Misión y Propósitos.\r\n\r\nMejorar la sección Nosotros.php.\r\n\r\nArreglar sección de Experiencias y Nosotros.', 'Se completó exitosamente el período de 16 semanas de formación práctica.\r\n\r\nLa página web de AIA Consultores y Constructores quedó completamente profesional, responsiva y alineada a la identidad corporativa.\r\n\r\nSe corrigieron todos los bugs identificados durante el proceso.\r\n\r\nEl diseño visual final es coherente en todas las secciones.\r\n\r\nSe entregó una página web funcional, moderna y fácil de mantener.', 'Realizar mantenimiento preventivo mensual de la página web.\r\n\r\nCapacitar al menos a un miembro de la empresa en actualizaciones básicas.\r\n\r\nConservar los backups generados durante las 16 semanas.\r\n\r\nSeguir utilizando GitHub para el control de versiones.', 'Un proyecto de desarrollo web requiere constancia y atención al detalle.\r\n\r\nLa fase final de ajustes es tan importante como el desarrollo inicial.\r\n\r\nLa documentación adecuada permite que otros puedan dar mantenimiento al sistema.\r\n\r\nLa satisfacción de ver el proyecto terminado compensa todo el esfuerzo invertido.'),
(42, 264, 'Durante esta primera semana del proyecto, se ha trabajado en el desarrollo del Sistema de Cursos, una aplicación web para la gestión de cursos educativos. El equipo ha logrado avances significativos en las diferentes áreas del proyecto, cumpliendo con los objetivos establecidos en la planificación inicial.', '1. Implementar un sistema funcional de gestión de cursos\r\n2. Establecer una arquitectura robusta y escalable\r\n3. Asegurar la calidad del código y las buenas prácticas\r\n4. Cumplir con el cronograma establecido\r\n5. Entregar un producto con alto valor para el cliente', '1. ? Desarrollo completo del CRUD de cursos\r\n2. ? Implementación de sistema de autenticación\r\n3. ? Configuración de base de datos SQLite\r\n4. ? Diseño de interfaz profesional con Bootstrap\r\n5. ? Implementación de informes diarios y semanales\r\n6. ? Pruebas de funcionalidad del sistema', '1. El equipo ha logrado cumplir con todos los objetivos planteados para la primera semana.\r\n\r\n2. El Sistema de Cursos está en desarrollo avanzado y cumple con las especificaciones.\r\n\r\n3. La arquitectura implementada es robusta y permitirá un crecimiento escalable.\r\n\r\n4. El trabajo en equipo ha sido efectivo y la comunicación ha sido fluida.\r\n\r\n5. Se han identificado áreas de mejora que se trabajarán en la próxima semana.', '1. Continuar con la capacitación en nuevas tecnologías\r\n2. Incrementar la cobertura de pruebas automatizadas\r\n3. Implementar un sistema de seguimiento de tareas\r\n4. Mejorar la documentación para futuros desarrolladores\r\n5. Establecer reuniones diarias de seguimiento', '1. La planificación anticipada facilita el desarrollo\r\n2. Las pruebas tempranas previenen errores mayores\r\n3. La comunicación regular mejora la coordinación\r\n4. La documentación es clave para la mantenibilidad\r\n5. La iteración rápida permite mejorar el producto'),
(43, 270, 'Durante la semana del 22 al 28 de junio de 2026, se llevó a cabo el proceso de migración del sistema de gestión de aprendizaje (Academy LMS) desde el entorno local (XAMPP) hacia el servidor de hosting de la empresa, con el objetivo de poner en producción la plataforma de cursos en línea para AIA Ingenieros.\r\n\r\nLa semana estuvo marcada por la instalación y configuración del sistema, la migración de archivos, la configuración de la base de datos, y la solución de múltiples errores técnicos relacionados con la compatibilidad de versiones y permisos en el servidor de hosting.\r\n\r\nSe lograron avances significativos, aunque persisten algunos desafíos técnicos que están siendo atendidos para garantizar el funcionamiento óptimo de la plataforma.', 'Migrar exitosamente el sistema Academy LMS desde el entorno local al servidor de hosting de producción.\r\n\r\nConfigurar la base de datos en el hosting con todos los datos del sistema local.\r\n\r\nAsegurar la correcta conexión entre la aplicación y la base de datos en el entorno de producción.\r\n\r\nVerificar el correcto funcionamiento del sitio web en el dominio cursos.aiaingenieros.com.\r\n\r\nDejar la plataforma lista para ser utilizada por los estudiantes e instructores.', 'Subir y extraer todos los archivos del sistema al servidor de hosting.\r\n\r\nExportar e importar la base de datos desde el entorno local al hosting.\r\n\r\nConfigurar los archivos database.php y config.php con los datos del hosting.\r\n\r\nCrear el usuario administrador en la base de datos del hosting.\r\n\r\nProbar la funcionalidad completa del sistema en el entorno de producción.\r\n\r\nCorregir errores de PHP y compatibilidad (especialmente con PHP 8.x).\r\n\r\nConfigurar los permisos de carpetas (uploads, ci_sessions, cache, logs).\r\n\r\nRealizar pruebas de acceso y navegación en el sitio web.', 'A lo largo de la semana, se lograron avances significativos en el proceso de migración e implementación del sistema Academy LMS:\r\n\r\nSistema en producción: Los archivos del sistema fueron migrados exitosamente al hosting y se encuentran en la raíz del dominio cursos.aiaingenieros.com.\r\n\r\nBase de datos configurada: La base de datos aiaingen_cursos_db fue creada en el hosting y los datos fueron importados correctamente desde el entorno local.\r\n\r\nContenido educativo creado: Se generó el curso \"PHP desde Cero\" con 7 lecciones organizadas en 3 módulos, listo para ser consumido por los estudiantes.\r\n\r\nPendiente de resolver: Se presenta un error de conexión a la base de datos debido a un problema de permisos del usuario aiaingen sobre la base de datos aiaingen_cursos_db. Este es el único obstáculo que impide el funcionamiento completo de la plataforma en producción.', 'Contactar con el soporte técnico del hosting: Para resolver el error de permisos (#1044 - Access denied), se recomienda abrir un ticket de soporte con el equipo de hosting para que verifiquen y asignen los permisos correctamente desde el servidor.\r\n\r\nCrear un nuevo usuario y base de datos: Como alternativa, se recomienda crear un nuevo usuario y base de datos desde el \"MySQL Database Wizard\" de cPanel, siguiendo los pasos del asistente, que garantiza la correcta asignación de permisos.\r\n\r\nProbar la conexión con un script de prueba: Para verificar que la conexión a la base de datos funciona, se recomienda ejecutar un archivo test_db.php que intente conectar con los mismos parámetros de database.php.\r\n\r\nVerificar la contraseña del usuario: Asegurarse de que la contraseña del usuario de la base de datos no contenga caracteres especiales que puedan estar causando el error.\r\n\r\nDocumentar todo el proceso: Se recomienda mantener un registro detallado de todos los pasos realizados y errores encontrados para futuras referencias.\r\n\r\nRealizar pruebas en un entorno de pruebas (staging): En futuras migraciones, se sugiere utilizar un subdominio de pruebas antes de poner el sitio en producción.', 'La migración de sistemas requiere una planificación detallada: Es fundamental tener claros todos los pasos y posibles obstáculos antes de comenzar el proceso.\r\n\r\nLa asignación de permisos en hosting es crítica: Los permisos de base de datos deben configurarse correctamente desde las herramientas de cPanel (Database Wizard), no desde phpMyAdmin directamente.\r\n\r\nLa compatibilidad de PHP es clave: Los sistemas antiguos pueden no funcionar correctamente con versiones modernas de PHP (como PHP 8.x). Es necesario verificar la compatibilidad antes de migrar.\r\n\r\nLa gestión de archivos en el hosting debe ser precisa: Los archivos deben estar en la raíz del sitio y las carpetas deben tener los permisos adecuados para el funcionamiento del sistema.\r\n\r\nRealizar pruebas continuas: Cada paso debe ser probado en el entorno de hosting para asegurar que todo funcione correctamente antes de continuar.\r\n\r\nDocumentación constante: Mantener un registro detallado de todos los pasos, errores y soluciones facilita el proceso y ayuda a resolver problemas futuros.\r\n\r\nEl soporte del hosting es un aliado: Cuando los errores persisten más allá de lo que podemos resolver, el soporte técnico del hosting es el mejor recurso para obtener asistencia avanzada.'),
(44, 312, 'Durante el periodo correspondiente, se desarrollaron diversas actividades orientadas al mantenimiento, acondicionamiento y mejora de los espacios de trabajo, así como al fortalecimiento de las condiciones operativas y de integración dentro del entorno laboral. Las labores ejecutadas comprendieron actividades de limpieza y mantenimiento de instalaciones eléctricas, trabajos relacionados con la infraestructura de red y conectividad, acondicionamiento de áreas, organización de labores y actividades de coordinación entre los colaboradores.', 'Contribuir al adecuado funcionamiento, mantenimiento y acondicionamiento de las instalaciones y áreas de trabajo mediante la ejecución organizada de actividades de limpieza, mantenimiento técnico, instalación y verificación de conexiones, distribución de labores y coordinación del personal, promoviendo a su vez un ambiente laboral ordenado, seguro, funcional y orientado al cumplimiento de los objetivos institucionales.', '', 'Como resultado de las actividades desarrolladas, se logró avanzar en el mantenimiento y acondicionamiento de los diferentes espacios de trabajo, contribuyendo a generar un entorno más ordenado, funcional y adecuado para el desarrollo de las labores diarias. Las actividades de limpieza, pintado y organización de ambientes permitirán mejorar las condiciones generales de las áreas que serán utilizadas por el personal, favoreciendo tanto la presentación como la conservación de las instalaciones.\r\nFinalmente, las actividades de integración, como la jornada de juegos de mesa Punder, permitieron generar un espacio de recreación y convivencia, fortaleciendo aspectos como el compañerismo, la comunicación y la participación del personal. En términos generales, las labores ejecutadas contribuyeron de manera positiva al mantenimiento de las instalaciones, la continuidad de las actividades operativas, la mejora del ambiente laboral y el fortalecimiento del trabajo en equipo, dejando una base favorable para continuar con las actividades y objetivos establecidos.', 'Mantener una programación periódica de las actividades de limpieza, mantenimiento y acondicionamiento de los ambientes laborales para prevenir el deterioro de las instalaciones.\r\nContinuar promoviendo actividades de integración entre los colaboradores, procurando generar espacios que favorezcan la comunicación, el compañerismo y el trabajo en equipo.', 'Las actividades de limpieza, pintado y acondicionamiento permitieron comprender que el mantenimiento de los espacios laborales no solo contribuye a mejorar su apariencia, sino también a generar condiciones más adecuadas para el desarrollo de las actividades y favorecer un ambiente de trabajo organizado.\r\nFinalmente, las actividades de integración permitieron reconocer la importancia de mantener un equilibrio entre las responsabilidades laborales y los espacios de convivencia. La interacción entre los colaboradores favorece la construcción de relaciones de confianza y puede contribuir positivamente a la comunicación, colaboración y clima laboral.'),
(45, 318, 'La implementación de estándares continuos de orden y limpieza en los ambientes de trabajo constituye la piedra angular de cualquier sistema de gestión de Seguridad y Salud en el Trabajo (SST) y control de calidad. Lejos de considerarse una labor accesoria o estética, la organización sistemática de las áreas operativas representa un control operacional de ingeniería y administrativo fundamental, orientado a la mitigación de riesgos en la fuente, la preservación de la integridad psicofísica del personal y la continuidad del negocio.\r\n\r\nLa presencia de condiciones subestándar relativas a la falta de orden e higiene incrementa la probabilidad de ocurrencia de incidentes y accidentes de trabajo. La acumulación descontrolada de insumos, el bloqueo de vías de circulación y la deficiente señalización ocultan peligros latentes e inducen a actos subestándar. Asimismo, comprometen la respuesta ante emergencias al obstaculizar las rutas de evacuación y los equipos de lucha contra incendios. En contraste, un entorno laboral bajo condiciones controladas facilita la identificación de peligros y evaluación de riesgos (IPERC), prolonga la vida útil de los activos y optimiza el rendimiento global de los procesos.', 'Establecer e implementar estándares técnicos de orden, limpieza y control operacional en los ambientes de trabajo, a fin de prevenir la ocurrencia de incidentes, accidentes y enfermedades ocupacionales, optimizando los flujos de proceso y garantizando un entorno laboral seguro y eficiente.', 'Mitigar los riesgos locativos: Minimizar la presencia de condiciones subestándar en las áreas operativas mediante la eliminación de obstáculos en vías de tránsito, zonas de maniobra y rutas de evacuación.\r\n\r\nOptimizar la respuesta ante emergencias: Garantizar el acceso inmediato y sin obstrucciones a los equipos de lucha contra incendios, sistemas de alarma, lavaojos y estaciones de primeros auxilios.\r\n\r\nControlar los factores de riesgo de higiene y ergonomía: Reducir la exposición del personal a agentes contaminantes (polvo, residuos, sustancias químicas) y despejar las áreas de trabajo para favorecer posturas ergonómicamente adecuadas.\r\n\r\nIncrementar la eficiencia operacional: Reducir los tiempos muertos en los procesos productivos organizando y señalizando adecuadamente las herramientas, materiales e insumos de trabajo.\r\n\r\nFomentar la disciplina y la cultura preventiva: Promover la adopción de hábitos de orden y limpieza como un estándar operativo permanente e integrado en los Procedimientos Escritos de Trabajo Seguro (PETS).', 'Reducción de la siniestralidad: La eliminación continua de condiciones subestándar en vías de tránsito y áreas de maniobra constituye un control operacional directo que minimiza la probabilidad de accidentes locativos, garantizando un entorno de trabajo seguro.\r\n\r\nGarantía de respuesta ante contingencias: Mantener los equipos de respuesta y las rutas de evacuación libres de obstrucciones asegura la inmediatez en la actuación ante emergencias, reduciendo el impacto potencial sobre la integridad del personal y las instalaciones.\r\n\r\nProtección de la salud y confort ocupacional: La gestión del orden e higiene disminuye la exposición a agentes contaminantes y optimiza los espacios operativos, favoreciendo condiciones biomecánicas y ambientales acordes con la prevención de enfermedades ocupacionales.\r\n\r\nOptimización de la productividad: La correcta clasificación, almacenamiento y señalización de herramientas e insumos elimina tiempos muertos por búsqueda o manipulación innecesaria, impactando positivamente en la eficiencia de los procesos operativos.\r\n\r\nConsolidación de la cultura preventiva: La integración del orden y la limpieza dentro de los Procedimientos Escritos de Trabajo Seguro (PETS) transforma estas actividades en un estándar operativo permanente, fortaleciendo la disciplina laboral y el compromiso con la seguridad y salud en el trabajo.', 'Estandarizar mediante la metodología 5S: Formalizar un programa de orden y limpieza basado en Seiri (Clasificar), Seiton (Ordenar), Seiso (Limpiar), Seiketsu (Estandarizar) y Shitsuke (Disciplina), definiendo responsables y frecuencias en cada área operativa.\r\n\r\nEstablecer un programa de inspecciones planeadas: Realizar inspecciones de seguridad periódicas (semanales o mensuales) para verificar el estado de las vías de tránsito, la señalización y el libre acceso a los equipos de emergencia, utilizando listas de chequeo estandarizadas.\r\n\r\nCapacitar y sensibilizar continuamente al personal: Dictar charlas operativas de 5 minutos e inducciones enfocadas en la identificación de condiciones subestándar y el impacto del desorden en la ocurrencia de accidentes.\r\n\r\nActualizar e integrar los estándares en los PETS: Incluir los criterios de orden y limpieza al inicio, durante y al finalizar cada tarea dentro de los Procedimientos Escritos de Trabajo Seguro (PETS) y guías de inspección.\r\n\r\nImplementar un sistema de gestión de residuos: Colocar puntos limpios con recipientes codificados por colores según la normativa vigente para la correcta segregación de residuos peligrosos y no peligrosos en la fuente.\r\n\r\nIncentivar la participación activa: Reconocer periódicamente a las áreas o equipos de trabajo que mantengan los más altos estándares de orden y seguridad, promoviendo el compromiso colectivo.', 'El orden no es un acto puntual, sino un hábito continuo: Se evidenció que las jornadas aisladas de limpieza solo generan mejoras temporales. La sostenibilidad de un ambiente seguro depende de integrar el orden y la limpieza como una rutina diaria antes, durante y después de cada jornada operativa.\r\n\r\nLas condiciones locativas determinan la conducta operacional: Un entorno desordenado facilita la omisión de reglas de seguridad e induce a actos subestándar. Por el contrario, un área limpia, delimitada y correctamente señalizada condiciona positivamente el comportamiento del trabajador hacia el autocuidado y la disciplina.\r\n\r\nLa visibilidad de los equipos de emergencia salva vidas: La obstrucción de extintores, botiquines o rutas de evacuación —incluso por periodos breves— representa un riesgo crítico e inaceptable. La disponibilidad inmediata de estos elementos depende 100% de la rigurosidad en el control locativo diario.\r\n\r\nLa falta de estandarización genera pérdidas de tiempo operativas: La ausencia de lugares asignados para herramientas, equipos y materiales incrementa los tiempos muertos por búsqueda y manipulación innecesaria, afectando de forma directa la eficiencia y el ritmo de trabajo.\r\n\r\nEl compromiso de la línea de mando es indispensable: Las políticas de orden y limpieza pierden efectividad si los supervisores y jefes de área no lideran con el ejemplo ni realizan el seguimiento continuo de los estándares establecidos en los PETS.'),
(46, 327, 'Dureante el periodo correspondiente, se desarrollaron diversas actividades  orinetasa al la supervion y  acceso a los datos del los principales getionadores de datos de la empresa  ', '', '', '', '', ''),
(47, 338, 'El presente informe de formación práctica en empresa documenta las actividades técnicas, procedimientos de conectividad de infraestructura y labores de aseguramiento de la calidad de software (QA) desarrolladas en AIA Consultores y Constructores S.A.C.\r\n\r\nDurante este período se ejecutó un trabajo integral que abarcó desde la capa de conectividad física e infraestructura de redes mediante el crimpado y ponchado de cables de par trenzado UTP bajo la norma estándar TIA/EIA-568-B, hasta la gestión segura de credenciales y acceso a servidores web, culminando con la auditoría técnica, diagnóstico de causa raíz (RCA) y refactorización de código en la plataforma institucional (https://aiaingenieros.com/).\r\n\r\nLas incidencias detectadas en la web en producción (formularios simulados sin persistencia, enlaces rotos hacia páginas inexistentes y fallas de renderizado en el Asistente Virtual con Inteligencia Artificial) fueron replicadas, diagnosticadas y corregidas en el entorno de desarrollo local (XAMPP / PHP 8 / MySQL / JavaScript), garantizando la integridad de datos, la seguridad contra inyecciones SQL y una experiencia de usuario óptima y accesible.', '', '', 'Eficiencia en la Captación de Clientes (BUG 01): Se eliminó el comportamiento simulado (efecto placebo) del formulario de inicio, transformándolo en un endpoint REST asíncrono en PHP 8 que valida 9 dígitos numéricos peruanos y almacena los prospectos en MySQL, derivándolos inmediatamente a WhatsApp.\r\nNavegabilidad y Enlaces Canónicos (BUG 02): Se erradicaron los errores HTTP 404 de Apache en la ficha de detalle de servicios al normalizar los enlaces hacia servicios.php y se corrigió el número ficticio de prueba (51999999999) por la línea comercial corporativa (+51 926 534 167).\r\nDisponibilidad y Accesibilidad de la IA (BUG 03): Se restauró el botón flotante del Asistente Virtual utilizando la clase compatible <i class=\"fas fa-comments\"> de FontAwesome Free en color blanco sobre naranja corporativo, e implementando un algoritmo en JavaScript para resolver rutas relativas en cualquier nivel de subdirectorios (/Pages/).\r\nInfraestructura y Redes Físicas: El correcto ensamblaje y crimpado de cables de par trenzado bajo la norma T-568B garantizó una conexión física de alta velocidad (Gigabit Ethernet) y baja atenuación para el servidor local de pruebas y las estaciones de desarrollo.\r\nSeguridad y Persistencia Relacional: El uso de consultas preparadas PDO (Prepared Statements) y codificación utf8mb4 blindó el sistema contra ataques de Inyección SQL y resolvió la deformación de caracteres especiales (tildes y eñes).', 'Implementación de Notificaciones Asíncronas por Correo (SMTP): Se recomienda integrar la librería PHPMailer en el backend Api/contactoApi.php para enviar un correo de respaldo automático al equipo comercial cada vez que un cliente registre una cotización.\r\nMonitoreo de Logs en el Servidor de Producción: Configurar un archivo de registro centralizado (error.log) en Apache/Nginx para detectar tempranamente intentos de acceso a rutas inexistentes (404) o excepciones no capturadas.\r\nMantenimiento y Certificación Periódica del Cableado: Utilizar capuchones protectores en los conectores RJ-45 para evitar que la pestaña de sujeción se quiebre, y verificar anualmente el cableado estructurado con tester para prevenir pérdidas de paquetes.\r\nControl de Tasa (Rate Limiting) en el Chatbot IA: Establecer un límite de 5 peticiones por minuto por dirección IP en Chatbot/process.php para prevenir abusos de consumo en la API de Google Gemini.', 'Importancia del Diagnóstico en Redes y Consola (DevTools): Se aprendió que una interfaz visual aparentemente correcta puede ocultar fallas críticas de red (como el efecto placebo del botón verde con error 404 oculto), haciendo indispensable el uso de herramientas de auditoría como la pestaña Network de Google Chrome.\r\nBuenas Prácticas en el Manejo de Glifos y Librerías Externas: Se comprendió la diferencia técnica entre versiones comerciales (Pro) y comunitarias (Free) en librerías como FontAwesome, aprendiendo a verificar la disponibilidad de clases CSS antes de su implementación en producción.\r\nProgramación Defensiva y Enrutamiento Relativo: Se asimiló la necesidad de programar scripts independientes del entorno de despliegue, utilizando window.location.pathname en el cliente y la constante mágica __DIR__ en PHP para evitar fallos de inclusión por rutas relativas frágiles.\r\nRigor en la Confección de Infraestructura de Red: El proceso de crimpado bajo la norma T-568B demostró que el orden estricto de los códigos de colores no es una convención estética, sino un requerimiento físico para cancelar la interferencia electromagnética (crosstalk) en la transmisión de datos.\r\nAlineación con Estándares W3C y Accesibilidad: Se consolidó el valor de maquetar código HTML5 limpio (con <!DOCTYPE html> en la cúspide y jerarquía semántica válida), lo cual previene que el navegador degrade su rendimiento en Quirks Mode.'),
(48, 340, 'Durante el periodo de trabajo se desarrollaron diversas actividades orientadas a la mejora y optimización de los sistemas y plataformas tecnológicas de la organización. Entre las principales acciones realizadas se encuentra la actualización del idioma de la base de datos del sistema de cursos, con el objetivo de facilitar su comprensión y uso por parte de los usuarios. Asimismo, se llevó a cabo una reunión con la gerencia para revisar los objetivos, necesidades y planes del área de Sistemas TI, permitiendo establecer prioridades y definir futuras líneas de trabajo.', '', '', 'Las actividades realizadas permitieron avanzar en la mejora de las herramientas tecnológicas y en la organización de las próximas acciones del área de Sistemas TI. La adaptación del sistema de cursos al idioma español contribuirá a una mejor experiencia de los usuarios, mientras que la coordinación con la gerencia permitió establecer objetivos y prioridades para continuar fortaleciendo los procesos tecnológicos de la organización.', 'Continuar con la revisión y actualización de la plataforma de cursos, verificando que la información y funcionalidades se encuentren correctamente adaptadas al idioma español.\r\nRealizar pruebas periódicas de la plataforma para identificar posibles errores y garantizar una experiencia adecuada para los usuarios.\r\nMantener reuniones de seguimiento con la gerencia para evaluar el avance de los objetivos y proyectos establecidos para el área de Sistemas TI.', ''),
(49, 344, 'El presente informe de prácticas preprofesionales documenta las actividades de desarrollo, soporte y mantenimiento de software realizadas en el Área de Sistemas TI de AIA Ingenieros S.A.C. durante el periodo del 31/08/2026 al 03/09/2026.  A lo largo de este periodo, las labores se enfocaron en resolver incidencias técnicas críticas identificadas en el portal web institucional. Los esfuerzos se orientaron a corregir fallos estructurales de maquetación HTML que provocaban la duplicidad de elementos y afectaban el SEO y compatibilidad entre navegadores; implementar dinamismo y validación en el flujo de solicitud de cotizaciones dentro del formulario de contacto; robustecer la arquitectura del código fuente mediante rutas absolutas para garantizar la estabilidad de la conexión a la base de datos; y corregir problemas de codificación de caracteres (mojibake) en conjunto con la sincronización y actualización del catálogo oficial de servicios corporativos. Todas estas acciones tuvieron como objetivo garantizar una plataforma web robusta, profesional y técnicamente óptima para clientes y usuarios.', 'Optimizar la estabilidad técnica, la consistencia de datos y la usabilidad del portal web corporativo de AIA Ingenieros S.A.C. mediante la corrección de errores estructurales de frontend, la refactorización de scripts de conexión y la normalización de la base de datos MySQL.', 'Estandarizar la jerarquía del marcado HTML eliminando duplicidades para asegurar el cumplimiento normativo W3C, evitar el Quirks Mode y favorecer el posicionamiento SEO.  Mejorar el flujo de cotizaciones en el formulario de contacto mediante la captura dinámica de parámetros GET para la preselección de servicios y habilitar la recepción de especificaciones técnicas.  Asegurar la portabilidad del código PHP implementando rutas absolutas con __DIR__ para evitar fallos críticos al incluir la base de datos.  Corregir los problemas de codificación de caracteres (mojibake) implementando utf8mb4 e integrar los 88 servicios del catálogo corporativo en el entorno local. ', 'Estandarización y cumplimiento de buenas prácticas frontend:Se corrigió con éxito la jerarquía de etiquetas HTML y se eliminó la duplicidad del pie de página (footer) en el módulo de asesoría de tesis. Con ello, se evitó la activación del modo retrocompatible (Quirks Mode) en los navegadores, garantizando una correcta adaptabilidad en dispositivos móviles y previniendo penalizaciones de indexación y posicionamiento SEO por parte de los motores de búsqueda.  Optimización del canal de conversión y captura de requerimientos:La implementación de lectura dinámica de parámetros por URL ($_GET[\'servicio\']), junto con la inclusión de una opción por defecto deshabilitada y un área de texto para observaciones, resolvió la ambigüedad en la recepción de solicitudes comerciales. Esto agiliza la comunicación técnica entre los clientes y los ingenieros de la empresa, evitando cotizaciones erróneas o llamadas innecesarias para confirmar el servicio deseado.  Garantía de portabilidad y estabilidad en la conexión a datos:La sustitución de rutas relativas por la constante nativa __DIR__ en los scripts de consulta (servicios.php y servicioDetalle.php) blindó al sistema frente a fallos fatales de archivo no encontrado (No such file or directory). Esta práctica asegura la persistencia de la conexión a la base de datos con independencia del directorio de trabajo actual o de futuras migraciones en el hosting.  Consistencia de la información corporativa y eliminación del mojibake:Mediante la estandarización del juego de caracteres utf8mb4 en la conexión PDO y en el esquema MySQL (utf8mb4_unicode_ci), se erradicaron definitivamente los caracteres dañados (signos ?) en tildes y eñes. Asimismo, la sincronización íntegra de los 88 servicios técnicos organizados en 12 categorías dotó al entorno de desarrollo de datos reales y fidedignos, proyectando una imagen profesional y alineada a los estándares de AIA Consultores & Constructores.', 'Centralizar la configuración del sistema: Implementar un archivo maestro de entorno o configuración global (config.php) que defina la raíz física y constantes de conexión para prescindir de rutas manuales en cada vista.Seguridad y sanitización en backend: Aplicar filtros estrictos de validación (filter_input(), htmlspecialchars()) a todos los campos recibidos por POST/GET en el formulario de contacto para mitigar riesgos como inyecciones o XSS.Automatizar respaldos de la base de datos: Configurar rutinas periódicas de copias de seguridad de las tablas del catálogo (svc_categorias y svc_items) en formato UTF-8 para proteger los datos técnicos consolidados.  Monitoreo de compatibilidad cross-browser: Establecer como protocolo de desarrollo la verificación mediante herramientas de auditoría (como Lighthouse) antes de liberar cambios en el entorno de pruebas o producción.', 'Cumplimiento de estándares de renderizado: Se constató que alterar el orden de <!DOCTYPE html> hace que los navegadores pasen a Quirks Mode, lo que rompe la consistencia visual móvil y afecta el rastreo de motores de búsqueda.  Impacto de la UX en la gestión comercial: La falta de sincronización entre catálogos y formularios genera pérdida de tiempo operativo y solicitudes incompletas; la persistencia de datos facilita la atención a clientes potenciales.  Determinismo en rutas de servidor: El empleo de rutas relativas (../) vuelve frágil la aplicación ante cambios de entorno; el uso de constantes del sistema como __DIR__ garantiza ejecuciones limpias y predecibles.  Manejo integral de codificación (Encoding): Para eliminar signos de interrogación o caracteres dañados, la configuración UTF-8 debe aplicarse en toda la cadena: tablas MySQL, conexión PDO y vistas PHP.'),
(50, 350, 'Durante el periodo comprendido entre el 31 de agosto y el 06 de septiembre de 2026, se desarrollaron diversas actividades relacionadas con el apoyo a la gestión de Seguridad y Salud en el Trabajo en la empresa. Las actividades realizadas incluyeron labores de orden y limpieza, organización de materiales, revisión de documentación de seguridad y elaboración de informes.\r\n\r\nAsimismo, se realizó la revisión de un modelo de matriz IPERC y se efectuaron mediciones de las dimensiones de las instalaciones de un restaurante próximo a iniciar sus actividades. También se participó en una reunión con el ingeniero para tratar aspectos relacionados con el Plan de Contingencia y la ITSE. Finalmente, se realizó la recopilación, organización y desarrollo de la información correspondiente al informe semanal.', 'Fortalecer los conocimientos y habilidades relacionados con la Seguridad y Salud en el Trabajo mediante la participación en actividades prácticas de organización, evaluación, documentación y acondicionamiento de las instalaciones de la empresa.', '.Participar en actividades de orden, limpieza y acondicionamiento de las áreas de trabajo.\r\n.Revisar modelos de documentación relacionada con la Seguridad y Salud en el Trabajo, como la matriz IPERC.\r\n.Apoyar en la organización y clasificación de materiales y equipos.\r\n.Realizar mediciones de las dimensiones de las instalaciones de un establecimiento para obtener información útil para su evaluación.\r\n.Conocer aspectos relacionados con el Plan de Contingencia y la ITSE.\r\n.Registrar y organizar las actividades desarrolladas mediante la elaboración del informe semanal.', 'Durante la semana se logró participar en diferentes actividades prácticas relacionadas con la Seguridad y Salud en el Trabajo, así como en labores de orden, limpieza y acondicionamiento de las instalaciones.\r\n\r\nLa revisión de un modelo de matriz IPERC permitió conocer mejor la estructura y finalidad de este documento para la identificación de peligros y evaluación de riesgos. Asimismo, la visita al establecimiento permitió obtener información mediante la medición de sus dimensiones, la cual puede ser utilizada como parte de la documentación de seguridad.\r\n\r\nFinalmente, la reunión con el ingeniero permitió ampliar los conocimientos sobre la importancia del Plan de Contingencia y la ITSE, comprendiendo que la documentación y las condiciones de seguridad son aspectos importantes para el funcionamiento adecuado de un establecimiento.', 'Mantener las áreas de trabajo limpias, ordenadas y libres de obstáculos.\r\nContinuar con la organización y clasificación adecuada de los materiales y equipos.\r\nMantener actualizada la documentación relacionada con Seguridad y Salud en el Trabajo.\r\nRevisar periódicamente la matriz IPERC para identificar y controlar los peligros presentes en las actividades.\r\nVerificar que las instalaciones cuenten con las condiciones de seguridad necesarias y con la documentación correspondiente.\r\nContinuar fortaleciendo los conocimientos sobre el Plan de Contingencia y la ITSE mediante la revisión de la documentación y orientación del personal responsable.', 'Durante esta semana aprendí la importancia de mantener el orden y la limpieza en las áreas de trabajo, ya que estas condiciones contribuyen a prevenir riesgos y mejorar el desarrollo de las actividades.\r\n\r\nTambién reforcé mis conocimientos sobre la matriz IPERC y comprendí la importancia de contar con una adecuada identificación de peligros y evaluación de riesgos. Asimismo, aprendí que las mediciones de las instalaciones son importantes para recopilar información que puede ser utilizada en la elaboración de documentos relacionados con la seguridad.\r\n\r\nFinalmente, la participación en la reunión sobre el Plan de Contingencia y la ITSE me permitió conocer nuevos aspectos relacionados con la seguridad de los establecimientos y la importancia de mantener una adecuada documentación.'),
(51, 357, 'Durante las jornadas de trabajo se realizaron diversas actividades orientadas al análisis, evaluación y mejora de los sistemas tecnológicos existentes, así como a la planificación de nuevas soluciones para el proyecto. Las actividades estuvieron enfocadas principalmente en la revisión de la estructura de la base de datos del sistema actualizado, el análisis del sistema de cursos y la evaluación de su compatibilidad con el servicio de hosting disponible.\r\nFinalmente, se realizaron actividades de organización y planificación del trabajo mediante Jira, donde se registraron las tareas pendientes y se estableció un sprint de desarrollo. Esta planificación permitió distribuir las actividades entre los desarrolladores, establecer prioridades y facilitar el seguimiento de los avances, contribuyendo a un proceso de desarrollo más ordenado y eficiente.', 'Analizar y evaluar los sistemas tecnológicos existentes, definir mejoras para su funcionamiento y establecer una planificación organizada de las actividades de desarrollo, con el propósito de contribuir a la continuidad, optimización y correcta implementación de las soluciones en el entorno tecnológico disponible.', '', 'El análisis realizado sobre la base de datos permitió conocer de manera más detallada su estructura, organización y relaciones principales, proporcionando información importante para comprender el funcionamiento del sistema y facilitar futuras actividades de integración o mantenimiento.\r\n\r\nLa revisión del sistema de cursos permitió identificar aspectos relacionados con su funcionamiento, estructura y requerimientos técnicos que deben ser considerados antes de realizar una implementación definitiva en el nuevo servicio de hosting.\r\n\r\nLa comparación entre los sistemas permitió reconocer diferencias y características relevantes de cada alternativa, proporcionando una base para evaluar cuál de ellas se adapta mejor a las condiciones y necesidades del proyecto.\r\n\r\nEl inicio del diseño de la nueva landing page permitió establecer una estructura visual y organizativa para el contenido, generando una base inicial que podrá ser utilizada durante las siguientes etapas de diseño, desarrollo y validación.', NULL, ''),
(52, 379, 'Durante el periodo comprendido entre el 07 y el 11 de septiembre de 2026, se desarrollaron diversas actividades de apoyo relacionadas con la gestión de Seguridad y Salud en el Trabajo y con las actividades administrativas de la empresa.\r\n\r\nDurante la semana se realizó la revisión y actualización del Plan de Actividades proporcionado por el ingeniero, así como el inicio y avance de la elaboración del Plan de Contingencia para un restaurante próximo a iniciar sus actividades. Para ello, se revisó y comparó la información desarrollada con un modelo de referencia, considerando aspectos relacionados con la atención de emergencias, evacuación, brigadas y condiciones de seguridad.\r\n\r\nAsimismo, se participó en actividades de integración con los miembros de la empresa y se brindó atención a un cliente mediante WhatsApp, proporcionando información relacionada con planos. Finalmente, se realizó la elaboración y organización del informe semanal correspondiente a las actividades desarrolladas.', 'Fortalecer los conocimientos y habilidades adquiridos en Seguridad Industrial y Prevención de Riesgos mediante la participación en actividades prácticas relacionadas con la elaboración de documentación de seguridad, revisión de planes y apoyo en las actividades desarrolladas por la empresa.', 'Revisar y actualizar el Plan de Actividades de acuerdo con las necesidades identificadas.\r\nParticipar en la elaboración del Plan de Contingencia para un restaurante próximo a iniciar sus actividades.\r\nIdentificar los aspectos que deben ser considerados dentro de la documentación relacionada con la atención de emergencias y evacuación.\r\nComparar la información desarrollada con modelos de referencia para mejorar y complementar el Plan de Contingencia.\r\nParticipar en actividades de integración con los miembros de la empresa.\r\nBrindar información a los clientes mediante los canales de comunicación establecidos por la empresa.\r\nRegistrar y organizar adecuadamente las actividades realizadas durante la semana mediante la elaboración del informe correspondiente.', 'Durante la semana se logró avanzar en diferentes actividades relacionadas con la gestión de Seguridad y Salud en el Trabajo, principalmente en la revisión del Plan de Actividades y en la elaboración del Plan de Contingencia para el restaurante.\r\n\r\nLa elaboración y comparación del Plan de Contingencia permitió reforzar los conocimientos sobre la importancia de considerar las características y condiciones del establecimiento al momento de desarrollar documentación relacionada con la seguridad y atención de emergencias.\r\n\r\nAsimismo, las actividades realizadas permitieron adquirir mayor experiencia en la organización de información, revisión de documentos y comunicación con clientes. Finalmente, se logró recopilar y organizar las actividades desarrolladas para elaborar el informe semanal correspondiente.', 'Continuar revisando y actualizando el Plan de Actividades de acuerdo con las necesidades que se identifiquen durante su desarrollo.\r\nMantener una revisión constante de la documentación relacionada con Seguridad y Salud en el Trabajo.\r\nVerificar que el Plan de Contingencia considere las características y condiciones reales del establecimiento.\r\nComplementar la documentación de seguridad con la información obtenida durante las visitas y evaluaciones realizadas.\r\nMantener una adecuada organización de la información y documentos elaborados.\r\nContinuar fortaleciendo la comunicación y coordinación entre los integrantes de la empresa para mejorar el desarrollo de las actividades.', 'Durante esta semana aprendí que la elaboración de un documento de seguridad requiere revisar, comparar y complementar la información antes de considerarlo terminado.\r\n\r\nTambién reforcé mis conocimientos sobre la estructura y contenido de un Plan de Contingencia, comprendiendo la importancia de adaptarlo a las características reales del establecimiento y considerar los diferentes aspectos relacionados con la atención de emergencias y evacuación.\r\n\r\nAsimismo, aprendí que la organización de la información y la revisión de los documentos son importantes para obtener trabajos más completos y ordenados. Finalmente, la atención mediante WhatsApp me permitió adquirir mayor experiencia en la comunicación y orientación al cliente de manera clara y adecuada.'),
(53, 383, 'esta semana se prepararon  espacios necesario. ya sea del entorno fisico como el virtual ', '', 'tambien se prepararon los sercidores donde estan los docuementos compartidos  y registro de toda la documentacion  de la empresa y proyectos  ya realizados ', '', '', ''),
(54, 384, '', '', '', 'los ejercicios que se realizron son mas que todo de soporte  apoyo  y mejoras  no se  realizaron proyectos o asuntos  relevantes ya que aun estamos en el proceso de adaptabilidad en la empresa .previo a capacitaciones  y actividades de designo', 'tras una primera vista  se vieron muchos puntos importante a tomar en cuenta las cuales se mencionaron el el plan presentado  .para su visto bueno y a la espera de  su inclusion en nuestro plan general', 'coneciones de redes  y preparacion de un entorno virtual  instalacion de extenciones del mismo'),
(55, 397, '', '', '', '', '', ''),
(56, 411, 'Durante este periodo se llevaron a cabo actividades orientadas al seguimiento de tareas, revisión de avances de la plataforma de cursos, organización y asignación de actividades, implementación del aplicativo en un entorno de pruebas y ejecución de verificaciones iniciales de funcionamiento. Asimismo, se realizaron actividades de gestión y coordinación, como la creación de tareas en Jira, la publicación de una noticia informativa y la solicitud de un rediseño del logotipo de la plataforma.\r\n\r\nEstas acciones permitieron organizar el proceso de desarrollo, validar progresivamente el funcionamiento del aplicativo en un entorno controlado y establecer una base de trabajo para las siguientes etapas de implementación de la plataforma de cursos.', 'Realizar el seguimiento, gestión, implementación y validación inicial de los proyectos web de AIA Ingenieros, con especial énfasis en el desarrollo de la landing page y en la preparación de la nueva plataforma de cursos, asegurando una adecuada organización de las actividades y el correcto funcionamiento de los componentes implementados.', '', 'Respecto a la plataforma de cursos, se logró establecer un entorno de pruebas para su implementación y validación inicial. Las pruebas realizadas permitieron revisar la vista de cursos.\r\n\r\nPor otro lado, la organización de tareas mediante Jira permitió establecer un mejor control y seguimiento de las actividades relacionadas con el desarrollo de la plataforma. La publicación de la noticia informativa y la gestión del rediseño del logotipo también contribuyeron a fortalecer la presentación y planificación del nuevo proyecto.\r\n\r\nEn conjunto, las actividades desarrolladas permitieron establecer una base organizada para continuar con las siguientes etapas del desarrollo de la plataforma de cursos, facilitando tanto la gestión de las tareas como la validación progresiva de los aspectos técnicos y visuales del proyecto.', '', '');
INSERT INTO `informe_textos` (`id_texto`, `id_informe`, `introduccion`, `objetivos_generales`, `objetivos_especificos`, `conclusiones`, `recomendaciones`, `lecciones_aprendidas`) VALUES
(57, 416, 'Durante el periodo comprendido entre el 14 y el 20 de septiembre de 2026, se desarrollaron actividades relacionadas con la elaboración y revisión de documentación de Seguridad y Salud en el Trabajo, así como labores administrativas en la empresa AIA Consultores & Constructores E.I.R.L.\r\n\r\nDurante la semana se realizó la presentación del Plan de Contingencia del restaurante al ingeniero encargado, quien brindó observaciones y recomendaciones para mejorar su contenido. Posteriormente, se revisaron las correcciones indicadas y se completaron los ajustes necesarios para realizar la entrega del documento finalizado.\r\n\r\nAsimismo, se desarrollaron actividades relacionadas con la elaboración y organización de informes, culminando la semana con la entrega del informe correspondiente a las labores realizadas.', 'Fortalecer los conocimientos y habilidades en Seguridad Industrial y Prevención de Riesgos mediante la participación en la revisión, mejora y entrega de documentación de seguridad, así como en el desarrollo de actividades administrativas relacionadas con las prácticas profesionales.', '.Presentar el Plan de Contingencia elaborado para el restaurante al ingeniero encargado.\r\n.Identificar y revisar las observaciones y recomendaciones brindadas durante la evaluación del documento.\r\n.Realizar las correcciones necesarias para mejorar el contenido del Plan de Contingencia.\r\n.Culminar y entregar el Plan de Contingencia con las modificaciones correspondientes.\r\n.Organizar y elaborar los informes de las actividades desarrolladas durante la semana.\r\n.Cumplir con la entrega del informe semanal de actividades.', 'Durante la semana se logró culminar la elaboración del Plan de Contingencia del restaurante, incorporando las correcciones y recomendaciones brindadas por el ingeniero encargado. Este proceso permitió comprender la importancia de revisar y mejorar la documentación antes de su entrega final.\r\n\r\nAsimismo, la presentación y revisión del documento permitieron reforzar los conocimientos relacionados con la elaboración de planes de contingencia y la importancia de considerar las observaciones del personal responsable para mejorar la calidad del trabajo.\r\n\r\nFinalmente, se cumplió con la entrega del informe semanal, registrando y organizando las actividades desarrolladas durante el periodo de prácticas.', '.Considerar las observaciones y recomendaciones del ingeniero encargado para mejorar la calidad de los documentos elaborados.\r\n.Revisar cuidadosamente la información antes de presentar o entregar cualquier documento.\r\n.Mantener una adecuada organización y actualización de los informes y documentos de trabajo.\r\n.Continuar fortaleciendo los conocimientos relacionados con la elaboración de documentación de Seguridad y Salud en el Trabajo.\r\n.Cumplir con los plazos establecidos para la presentación y entrega de los trabajos asignados.', 'Durante esta semana aprendí que la revisión y corrección de un documento son etapas importantes para asegurar que la información presentada sea clara, ordenada y acorde con las observaciones recibidas.\r\n\r\nTambién comprendí la importancia de escuchar y aplicar las recomendaciones del ingeniero encargado, ya que estas permiten identificar aspectos que pueden mejorarse y fortalecer la calidad del trabajo realizado.\r\n\r\nFinalmente, reforcé mis habilidades en la organización de información y elaboración de informes, comprendiendo la importancia de mantener un registro ordenado de las actividades desarrolladas durante las prácticas.'),
(58, 419, '', '', '', '', '', ''),
(59, 429, 'El presente informe tiene como finalidad dar a conocer las actividades desarrolladas durante la semana correspondiente al periodo de prácticas realizadas en AIA Consultores y Constructores E.I.R.L., empresa dedicada a brindar servicios de consultoría y ejecución en el área de Seguridad y Salud en el Trabajo (SST). Durante esta semana se llevó a cabo una salida a campo orientada a la verificación de trabajos de exploración geotécnica (calicata) y a la revisión y corrección del plan de actividades semanales elaborado por el ingeniero responsable, con el propósito de asegurar el correcto desarrollo de las labores programadas dentro del proyecto.', 'Contribuir al fortalecimiento de las competencias profesionales del practicante mediante la participación activa en actividades de campo relacionadas con la seguridad y salud en el trabajo, aplicando los conocimientos adquiridos durante la formación académica en situaciones reales del entorno laboral.', 'Verificar en campo el correcto desarrollo del proceso de excavación de la calicata, constatando dimensiones, condiciones y estratificación del suelo.\r\nParticipar en la extracción y registro de muestras de suelo en distintas capas, aplicando criterios técnicos adecuados.\r\nDocumentar mediante evidencia fotográfica las actividades realizadas durante la salida a campo.\r\nRevisar y corregir, en coordinación con el personal responsable, el plan de actividades semanales del proyecto.', 'Se logró verificar de manera satisfactoria el proceso de excavación de la calicata, comprobando que las dimensiones y características del suelo se ajustaran a lo requerido para el estudio geotécnico correspondiente. Asimismo, la revisión del plan de actividades semanales permitió identificar y corregir inconsistencias que, de no haberse detectado, podrían haber afectado la organización y cumplimiento de las tareas programadas. Esta experiencia contribuyó a reforzar la capacidad de supervisión en campo y la comprensión de los procesos previos a la ejecución de obras.', 'Se recomienda establecer un formato estandarizado para el registro fotográfico de las calicatas, que incluya datos como fecha, hora, ubicación y profundidad de cada muestra extraída, con el fin de facilitar su análisis posterior. De igual manera, se sugiere que los planes de actividades semanales sean revisados de forma conjunta con el equipo de trabajo antes de su implementación, a fin de reducir la necesidad de correcciones posteriores.', 'La actividad permitió comprender la importancia de una verificación minuciosa durante los trabajos de campo, especialmente en procesos técnicos como la extracción de muestras de suelo, donde cualquier error en el registro o la identificación de las capas puede afectar los resultados del análisis posterior. Además, se evidenció la relevancia de una planificación clara y bien estructurada como base para el correcto desarrollo de las actividades semanales dentro de un proyecto.'),
(60, 433, 'Durante la presente semana de prácticas en el área de Sistemas e Informática, se asumió la responsabilidad de desarrollar los componentes clave para la plataforma educativa AiaAcademy. Los esfuerzos se concentraron en diseñar e implementar el cuerpo interactivo de la página de cursos, integrar una pasarela de pagos multimodal con generación dinámica de códigos QR Yape/Plin bajo el estándar bancario internacional EMVCo (con el monto exacto precargado), programar la seguridad anti-fraude en el backend para evitar accesos con comprobantes falsos o reutilizados, y construir un panel de administración web que permite al personal de la empresa auditar las transferencias y activar la matrícula de los estudiantes en tiempo real.', 'Implementar una solución tecnológica integral y segura para la comercialización de cursos virtuales en la plataforma AiaAcademy, mejorando la experiencia visual del usuario (UI/UX), facilitando el proceso de pago con billeteras digitales sin margen de error en los montos, y garantizando la protección financiera de la empresa mediante la auditoría y control de transacciones en la base de datos MySQL.', 'Desarrollar y articular los componentes de frontend y backend necesarios para la venta de cursos en AiaAcademy, implementando un modal de checkout interactivo, automatizando el cobro con montos exactos mediante QR EMVCo y estableciendo mecanismos de control administrativo en MySQL para evitar fraudes en la plataforma.', 'Se completó con éxito la implementación del flujo comercial y administrativo de cursos para AiaAcademy. Se eliminó la brecha de seguridad que permitía ingresos con códigos falsos gracias a la validación de unicidad en backend y el modelo de retención en estado \'pendiente\'. Además, la adopción del estándar bancario EMVCo facilita el pago inmediato a los alumnos mediante Yape/Plin sin errores en los montos, mientras que el nuevo panel administrativo reduce el tiempo de validación y activación de matrículas a un solo clic para el personal de la empresa.', 'Se recomienda instalar un certificado de seguridad SSL en el servidor web de producción para cifrar la información de las transferencias bajo el protocolo HTTPS, así como integrar alertas o notificaciones por correo institucional al estudiante en el instante en que el administrador pulse el botón de aprobación de pago.', 'Comprensión e implementación práctica del estándar bancario internacional EMVCo y cálculo de sumas de verificación polinómica CRC16 en PHP, desarrollo de arquitecturas web defensivas contra fraudes financieros mediante estados de aprobación, y optimización del rendimiento en frontend utilizando JavaScript Vanilla y vectores SVG inline sin librerías externas.'),
(61, 435, 'Durante el periodo comprendido entre el 21 y el 25 de septiembre de 2026, se desarrollaron actividades relacionadas con la revisión, mejora y seguimiento del Plan de Actividades proporcionado por el ingeniero encargado.\r\nDurante la semana se revisó el contenido del plan, realizando modificaciones y ajustes en los puntos que requerían ser complementados. Posteriormente, se verificó el avance del documento para identificar los aspectos pendientes y realizar las mejoras necesarias. Finalmente, se realizó la entrega del Plan de Actividades desarrollado, el cual fue revisado y aceptado por el ingeniero encargado.', 'Mejorar y completar el Plan de Actividades de Seguridad y Salud en el Trabajo mediante su revisión, actualización y seguimiento, con la finalidad de contar con un documento adecuado para orientar las actividades durante el periodo de prácticas.', '.Revisar el contenido del Plan de Actividades proporcionado por el ingeniero encargado.\r\n.Identificar los puntos que requerían modificaciones o mejoras.\r\n.Incorporar y ajustar las actividades necesarias dentro del plan.\r\n.Verificar el avance y contenido actualizado del documento.\r\n.Completar el Plan de Actividades de acuerdo con las indicaciones recibidas.\r\n.Presentar el documento final para su revisión y aprobación.', 'Durante la semana se logró mejorar y completar el Plan de Actividades mediante la revisión y modificación de los puntos que requerían ser ajustados.\r\nLa revisión del avance permitió verificar que las actividades incorporadas fueran adecuadas y que el documento se encontrara correctamente organizado antes de su entrega.\r\nFinalmente, el Plan de Actividades fue presentado al ingeniero encargado y aceptado, culminando satisfactoriamente el proceso de elaboración y revisión del documento.', '.Mantener actualizado el Plan de Actividades de acuerdo con las actividades que se desarrollen durante el periodo de prácticas.\r\n.Realizar revisiones periódicas para verificar el cumplimiento de las actividades programadas.\r\n.Considerar las observaciones y recomendaciones del ingeniero encargado durante el desarrollo de las actividades.\r\n.Mantener una adecuada organización y registro de las actividades realizadas para facilitar el seguimiento del plan.', 'Durante esta semana aprendí que un Plan de Actividades puede requerir varias revisiones y modificaciones antes de ser aprobado. También comprendí la importancia de verificar cada punto del documento y realizar los ajustes necesarios de acuerdo con las indicaciones del responsable.\r\nAsimismo, reforcé mis conocimientos sobre la planificación de actividades de Seguridad y Salud en el Trabajo y comprendí que contar con un plan organizado permite tener una mejor orientación y seguimiento de las actividades que se desarrollarán durante las prácticas.'),
(62, 455, 'Durante el desarrollo de las actividades se realizaron diversos trabajos orientados a la gestión, mantenimiento y mejora de plataformas web y entornos tecnológicos. Entre las principales labores se efectuó la revisión y consolidación de avances de la plataforma de cursos, coordinación con el equipo de desarrollo, reasignación de tareas y seguimiento de las actividades pendientes.\r\n\r\nAsimismo, se realizaron trabajos técnicos relacionados con la preparación y configuración de nuevos servicios de hosting, incluyendo el respaldo de archivos y recursos necesarios para procesos de migración. Se efectuó el traslado del hosting correspondiente a AIA Ingenieros hacia un nuevo entorno, verificando la correcta transferencia y disponibilidad de los archivos y servicios asociados.', 'Gestionar y optimizar los recursos tecnológicos y plataformas web mediante la configuración, migración y mantenimiento de servicios de hosting, así como la reestructuración de plataformas de cursos y coordinación de actividades de desarrollo, garantizando la continuidad, disponibilidad y adecuado funcionamiento de los sistemas.', 'Realizar el respaldo, migración y configuración de archivos y servicios web en nuevos entornos de hosting, verificando su correcta disponibilidad y funcionamiento.', 'Las actividades realizadas permitieron avanzar en la administración y mejora de los diferentes entornos tecnológicos y plataformas web. La preparación de los nuevos servicios de hosting y el traslado de AIA Ingenieros permitieron establecer una infraestructura adecuada para continuar con el funcionamiento de los sitios y servicios asociados.\r\n\r\nAsimismo, la realización de respaldos previos a los procesos de migración permitió reducir riesgos relacionados con la pérdida de información y facilitar la recuperación de los archivos en caso de presentarse inconvenientes durante las modificaciones.\r\n\r\nPor otro lado, la reestructuración de la plataforma de cursos y los cambios realizados en su arquitectura permitieron establecer una base más adecuada para la integración de un LMS. Finalmente, la coordinación con el equipo de desarrollo y la reasignación de tareas contribuyeron a mejorar la organización del trabajo, permitiendo dar continuidad a las actividades y atender los requerimientos técnicos identificados durante el proceso.', '', ''),
(63, 456, 'Durante el periodo comprendido entre el 28 de septiembre y el 02 de octubre de 2026, se desarrollaron actividades relacionadas con el diagnóstico y la gestión de Seguridad y Salud en el Trabajo en la empresa.\r\n\r\nDurante la semana se inició la elaboración de la Línea Base de SST, tomando como referencia el modelo establecido en la R.M. N.° 050-2013-TR, y se realizó una entrevista al gerente para recopilar información sobre las condiciones y actividades de la empresa. Asimismo, se elaboró la matriz IPERC considerando las principales actividades desarrolladas dentro de la empresa, la cual posteriormente fue entregada al gerente para su revisión y evaluación.\r\n\r\nFinalmente, se realizó una visita a campo a un restaurante para efectuar la medición del sistema de puesta a tierra, como parte de la verificación de las condiciones de seguridad eléctrica del establecimiento.', 'Fortalecer los conocimientos y habilidades en Seguridad Industrial y Prevención de Riesgos mediante la participación en actividades de diagnóstico, identificación de peligros, evaluación de riesgos y verificación de condiciones de seguridad en los establecimientos evaluados.', '-Iniciar la elaboración de la Línea Base de Seguridad y Salud en el Trabajo de la empresa.\r\n-Recopilar información mediante una entrevista al gerente para conocer las condiciones actuales de la empresa.\r\n-Identificar los peligros y riesgos asociados a las principales actividades desarrolladas en la empresa.\r\n-Elaborar la matriz IPERC considerando las actividades propias de la empresa.\r\n-Presentar la matriz IPERC al gerente para su revisión y evaluación.\r\n-Realizar la medición del sistema de puesta a tierra en el restaurante visitado.\r\n-Fortalecer los conocimientos relacionados con la identificación de peligros y la verificación de condiciones de seguridad.', 'Durante la semana se logró avanzar en el diagnóstico inicial de la empresa mediante la elaboración de la Línea Base de Seguridad y Salud en el Trabajo y la recopilación de información proporcionada por el gerente.\r\n\r\nAsimismo, se elaboró y presentó la matriz IPERC, considerando las principales actividades que se desarrollan en la empresa. Esta actividad permitió aplicar los conocimientos adquiridos sobre identificación de peligros, evaluación de riesgos y determinación de controles.\r\n\r\nFinalmente, la visita a campo permitió participar en la medición del sistema de puesta a tierra de un restaurante, reforzando la importancia de verificar las condiciones de seguridad de las instalaciones eléctricas.', '-Continuar con la revisión y actualización de la Línea Base de SST de acuerdo con las condiciones reales de la empresa.\r\n-Considerar las observaciones y recomendaciones del gerente durante la evaluación de la matriz IPERC.\r\n-Mantener actualizada la matriz IPERC cuando se incorporen nuevas actividades, equipos o condiciones de trabajo.\r\n-Realizar verificaciones periódicas de las condiciones de seguridad de las instalaciones.\r\n-Mantener registros de las mediciones y evaluaciones realizadas como parte del seguimiento de las condiciones de seguridad.', 'Durante esta semana aprendí que el diagnóstico inicial es importante para conocer la situación real de una empresa en materia de Seguridad y Salud en el Trabajo y poder determinar los aspectos que necesitan ser implementados o mejorados.\r\n\r\nTambién reforcé mis conocimientos sobre la elaboración de una matriz IPERC, comprendiendo que los peligros y riesgos deben ser identificados considerando las actividades que realmente se realizan en la empresa.\r\n\r\nAsimismo, aprendí la importancia de realizar verificaciones en campo, como la medición del sistema de puesta a tierra, ya que permiten obtener información directa sobre las condiciones de seguridad de las instalaciones.');

-- --------------------------------------------------------

--
-- Visibilidad inicial de las secciones opcionales del informe semanal
--

UPDATE `informe_textos`
SET
  `incluir_objetivos_especificos` = IF(`objetivos_especificos` IS NOT NULL AND TRIM(`objetivos_especificos`) <> '', 1, 0),
  `incluir_conclusiones` = IF(`conclusiones` IS NOT NULL AND TRIM(`conclusiones`) <> '', 1, 0),
  `incluir_recomendaciones` = IF(`recomendaciones` IS NOT NULL AND TRIM(`recomendaciones`) <> '', 1, 0),
  `incluir_lecciones_aprendidas` = IF(`lecciones_aprendidas` IS NOT NULL AND TRIM(`lecciones_aprendidas`) <> '', 1, 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `justificaciones_asistencia`
--

CREATE TABLE `justificaciones_asistencia` (
  `id_justificacion` int(11) NOT NULL,
  `id_asistencia` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `motivo` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `evidencia_ruta` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `estado_aprobacion` enum('Pendiente','Aprobado','Rechazado') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Pendiente',
  `fecha_solicitud` timestamp NULL DEFAULT current_timestamp(),
  `revisado_por` int(11) DEFAULT NULL,
  `comentario_admin` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `justificaciones_informes`
--

CREATE TABLE `justificaciones_informes` (
  `id_justificacion` int(11) NOT NULL,
  `id_informe` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `motivo` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `evidencia_ruta` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `estado_aprobacion` enum('Pendiente','Aprobado','Rechazado') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Pendiente',
  `fecha_solicitud` timestamp NULL DEFAULT current_timestamp(),
  `revisado_por` int(11) DEFAULT NULL,
  `comentario_admin` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `justificaciones_informes`
--

INSERT INTO `justificaciones_informes` (`id_justificacion`, `id_informe`, `id_usuario`, `motivo`, `evidencia_ruta`, `estado_aprobacion`, `fecha_solicitud`, `revisado_por`, `comentario_admin`) VALUES
(1, 10, 4, 'Las fotos no se guardaron correctamente', NULL, 'Aprobado', '2026-04-27 18:19:32', 4, ''),
(2, 102, 3, 'me olvide registrar mi informe ', NULL, 'Aprobado', '2026-05-12 18:48:54', 1, 'yaaaa, esta para la siguiente no te olvides'),
(3, 114, 5, 'se me olvidó de presentar el informe por factor de tiempo ... ', NULL, 'Aprobado', '2026-05-15 19:48:54', 1, 'esta bien no teolvides para la siguiente '),
(4, 143, 10, 'Incompleto', NULL, 'Aprobado', '2026-05-25 19:14:03', 1, ''),
(5, 156, 10, 'INCOMPLETO', NULL, 'Aprobado', '2026-05-25 19:17:17', 1, ''),
(6, 164, 10, 'INCOMPLETO', NULL, 'Aprobado', '2026-05-25 19:17:33', 1, ''),
(7, 167, 10, 'INCOMPLETO', NULL, 'Aprobado', '2026-05-25 19:17:50', 1, ''),
(8, 151, 3, 'me olvide de terminar mi informe \r\n', NULL, 'Aprobado', '2026-05-25 19:35:56', 1, ''),
(9, 289, 13, 'c', NULL, 'Aprobado', '2026-09-01 13:47:54', 4, 'Entendido'),
(10, 298, 13, 'justifi', NULL, 'Aprobado', '2026-09-01 13:48:40', 4, 'Entendido'),
(11, 281, 13, 'hsh', NULL, 'Aprobado', '2026-09-01 14:00:28', 4, 'Entendido'),
(12, 419, 13, 'falta llenar datos', NULL, 'Pendiente', '2026-09-22 14:07:15', NULL, NULL),
(13, 397, 13, 'falta llenar datos', NULL, 'Pendiente', '2026-09-22 14:07:21', NULL, NULL),
(14, 389, 13, 'falta llenar datos', NULL, 'Pendiente', '2026-09-22 14:07:34', NULL, NULL),
(15, 395, 13, 'falta llenar datos', NULL, 'Pendiente', '2026-09-22 14:07:42', NULL, NULL),
(16, 410, 13, 'falta llenar datos', NULL, 'Pendiente', '2026-09-22 14:07:49', NULL, NULL),
(17, 418, 13, 'falta llenar datos', NULL, 'Pendiente', '2026-09-22 14:07:55', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proyectos`
--

CREATE TABLE `proyectos` (
  `id_proyecto` int(11) NOT NULL,
  `nombre_proyecto` varchar(150) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ubicacion_nombre` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `latitud_centro` decimal(10,8) NOT NULL,
  `longitud_centro` decimal(11,8) NOT NULL,
  `radio_permitido_metros` int(11) DEFAULT 100,
  `tipo_lugar` enum('Obra','Oficina','Remoto') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Obra',
  `estado_proyecto` enum('Activo','Finalizado','Pausado') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Activo',
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin_estimada` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `proyectos`
--

INSERT INTO `proyectos` (`id_proyecto`, `nombre_proyecto`, `ubicacion_nombre`, `latitud_centro`, `longitud_centro`, `radio_permitido_metros`, `tipo_lugar`, `estado_proyecto`, `fecha_inicio`, `fecha_fin_estimada`) VALUES
(1, 'Sede Administrativa Principal', 'Av. Simón Bolívar 2108', -15.85311000, -70.01428000, 50, 'Oficina', 'Activo', NULL, NULL),
(2, 'Proyecto Vial Puno', 'Av. Simón Bolívar 2108', -15.84020000, -70.02190000, 200, 'Obra', 'Activo', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id_rol` int(11) NOT NULL,
  `nombre_rol` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `descripcion_rol` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id_rol`, `nombre_rol`, `descripcion_rol`) VALUES
(1, 'Admin', 'Control total del sistema, gestión de usuarios, respaldos y configuración global'),
(2, 'Gerente_General', 'Visión ejecutiva de todos los proyectos, reportes estratégicos y dashboard corporativo'),
(3, 'Jefe_Proyectos', 'Supervisa múltiples obras, aprueba informes y justificaciones, asigna recursos y personal'),
(4, 'Residente_Obra', 'Responsable técnico de una obra específica, valida informes de campo y supervisa avance físico'),
(5, 'Supervisor_Campo', 'Control de asistencia en campo, valida geolocalización y reporta incidencias'),
(6, 'Administrador_Oficina', 'Gestión de personal de area, horarios, permisos y documentación administrativa'),
(7, 'Empleado', 'Personal operativo de campo, registra asistencia diaria y genera informes básicos'),
(8, 'Practicante', 'Personal en formación, registra asistencia diaria y genera informes básicos con validación de empleado o superior');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sessiones`
--

CREATE TABLE `sessiones` (
  `id_sesion` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `token_sesion` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ip_acceso` varchar(45) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dispositivo_info` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ultima_actividad` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `fecha_expiracion` timestamp NULL DEFAULT (current_timestamp() + interval 3 month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `sessiones`
--

INSERT INTO `sessiones` (`id_sesion`, `id_usuario`, `token_sesion`, `ip_acceso`, `dispositivo_info`, `ultima_actividad`, `fecha_expiracion`) VALUES
(380, 6, 'cacad4723bac0601c36266cc3fb64532c11c6c7dbd96996bcde37444d0c55900', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-22 23:33:24', '2026-08-22 23:33:24'),
(424, 10, 'bb26a26d6df5cacf1f67388157ac946f7335c78c932c55b9face407ab16474d8', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-27 20:36:24', '2026-08-27 20:36:24'),
(431, 10, '9199576e279ab3d1b731e61d29fc6d342596de52c0e61f850b3206b1154d4bc2', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-28 14:40:28', '2026-08-28 14:40:28'),
(433, 10, '97b339f3fc607c5055927a2c076f525d469fe2705bea31c00ea1190d6133e379', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-28 16:15:35', '2026-08-28 16:15:35'),
(457, 3, '496d8bfe8102c875882a78c0676a6f69bd164f66bc5ae331c71ff034426414ec', '45.191.96.163', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Mobile Safari/537.36', '2026-06-01 21:22:35', '2026-09-01 21:22:35'),
(458, 3, '433a7d916fab342995c08eb7a8fde246f67beeacb2c27370536ebab28d3ab32f', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-06-01 22:10:37', '2026-09-01 22:10:37'),
(460, 8, '8b68745d21ff4b4c28b6be5cbe69f3553dca6aa802d9a71c9966a225f7cc0859', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-06-02 16:35:09', '2026-09-02 16:35:09'),
(466, 9, '5e6854c1dbb3c37f2d640075a706c1412562f20dee79a7bf9c72715afef25c2d', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-06-03 15:14:32', '2026-09-03 15:14:32'),
(467, 8, '4316c2d88221b3af57d3fe63d748a06e2b603acecc4f00059262bb95e24c7606', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-06-03 16:30:41', '2026-09-03 16:30:41'),
(470, 5, 'ac6cc594bd119cf69d4e13e637f8527bb67198da24f07b8d69d1b90692135ad9', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-06-03 22:22:26', '2026-09-03 22:22:26'),
(471, 9, 'de33276b05e38486d6ada0d9756fce79aabb66c6cc3569f3cc0a020d842e5e6e', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-06-04 16:50:29', '2026-09-04 16:50:29'),
(474, 5, 'f35e3964327d90f49edaa7fb52a45a1d01addcc736b5ab90a6c483de3f20fec2', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-06-04 20:12:21', '2026-09-04 20:12:21'),
(476, 2, 'e9acbacda6a6c28a084711985766d1bed4432329c5c7c2a0e120cba32020b803', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-06-04 21:27:09', '2026-09-04 21:27:09'),
(477, 5, '178ab2f0b3434abf990ce0a0fd36d391160e748c7553ec93cff30717b5de70a5', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-06-04 22:04:28', '2026-09-04 22:04:28'),
(480, 9, '76c66f37f53728cdbb41d715807ae1b266462d270405373989a635174aecf87f', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-06-05 16:22:36', '2026-09-05 16:22:36'),
(481, 8, '64dd4060bf794bbb3313a43f010d9f69de9092ff22b41dad458f7db131cfbb30', '45.191.96.163', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-06-05 16:24:00', '2026-09-05 16:24:00'),
(507, 7, '4719bb374affaf82140b247b5c243f72998075c600e1eea379fcb0b8043f83de', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2026-06-27 13:23:02', '2026-09-27 13:23:02'),
(508, 7, 'ef4d851b2078b53218475d8459012c40717c817e801f6d20013695652b019ece', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2026-06-27 14:44:41', '2026-09-27 14:44:41'),
(509, 7, '91940514e77f14ef2c3a8cce672a77104e9fcb17042779ebb542eb795dc2a0ac', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2026-06-29 14:04:23', '2026-09-29 14:04:23'),
(512, 1, 'd999e615e51ca850ef0c34a0afcebcb94c93381bcae65697856699469347bfcd', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0', '2026-08-21 21:34:45', '2026-11-21 21:34:45'),
(513, 1, 'b2f4dd31526aa4435fbc15c761328c4b87c85cdcf0d8e275aa828ae495acc1aa', '187.86.166.79', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-22 00:54:20', '2026-11-22 00:54:20'),
(544, 6, '658b7d8a8768e901c75459fac4f527fc1d7ea252319c3dba799417be0cf34fc3', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-25 14:41:42', '2026-11-25 14:41:42'),
(563, 19, '0c753a3aac34a839ee9e17775d34945dd281ce25164068ca06eca36e10cdf205', '181.176.85.25', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Mobile Safari/537.36', '2026-08-26 13:02:01', '2026-11-26 13:02:01'),
(565, 19, 'c40798855ceb19db740e87e90c0c384025db5a14b4b2f3b346601b9cf71b13e4', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-26 14:25:12', '2026-11-26 14:25:12'),
(569, 19, 'e4db7a4b796be48d1df7e4043e42d0092db4f6df9dc404edee11207f8a4fdc2e', '45.191.97.203', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Mobile Safari/537.36', '2026-08-26 18:01:30', '2026-11-26 18:01:30'),
(576, 3, '3c856d27a4123e77b56cde15d079ccf1ada9a069b10b0acdf516ed159bd7dd30', '64.76.204.8', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-26 20:57:15', '2026-11-26 20:57:15'),
(597, 12, 'ac0f62f40948797ef63481985d8fd2de3bb2025827dd98391390ffc16832ebbd', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0', '2026-08-28 14:39:43', '2026-11-28 14:39:43'),
(626, 15, 'e4bf13b5f62b160acb519893e2df109fc44535bb4609da572df6401266242ef9', '179.7.114.2', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Mobile Safari/537.36', '2026-09-01 17:44:36', '2026-12-01 17:44:36'),
(635, 15, '59ae2e40a733a0e4aead9e2fef5985751a6a04b44cc2960fc1fbe840a0714ce9', '190.236.82.164', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Mobile Safari/537.36', '2026-09-02 02:30:51', '2026-12-02 02:30:51'),
(640, 15, '23a908ab81324169f2ef6f2ace679a969f305bd962e0a16fac9db49cfa8b5494', '45.191.97.203', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Mobile Safari/537.36', '2026-09-02 19:14:42', '2026-12-02 19:14:42'),
(660, 12, 'cf75d5db8ac27ee3ffe4d489835bae466b88163675f789bf8b4b8325c17a16dc', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0', '2026-09-04 19:24:48', '2026-12-04 19:24:48'),
(677, 6, 'bf99795f649c631d4d57e47ff0eb8de2c33d0748a39dcbe11fd7a2e894e77eaa', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-08 14:26:19', '2026-12-08 14:26:19'),
(721, 2, 'a8b45b38163ec9d49bc8104eaf6f2db62ede7b38462cdd86781962b229590e9b', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-14 22:27:46', '2026-12-14 22:27:46'),
(731, 17, 'b359fb7c3bebd8824899eea9ed5ea6469b79addf377a3403415108043e49a07f', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-15 19:02:49', '2026-12-15 19:02:49'),
(732, 17, 'e2e05a30ebcadad2a33f7c248d6ab8aca7ccf96d2d828b5b144b309d8667d153', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-15 19:31:46', '2026-12-15 19:31:46'),
(735, 17, '66b1f26b7a287ded9f449991801fff9fcd5b448a59ec510572761467a2a6544f', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-15 20:03:45', '2026-12-15 20:03:45'),
(740, 20, '4b05f7ac8ceb87122ff456442fc2f4248a656b8e0821fe3e609ee697f2f448fe', '45.191.97.203', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Mobile Safari/537.36', '2026-09-16 15:04:19', '2026-12-16 15:04:19'),
(741, 12, '32af1086088ddb72caaed80a45d40ea32a4588e9b5df23ae11053e8b3621e40e', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 Edg/153.0.0.0', '2026-09-16 17:50:51', '2026-12-16 17:50:51'),
(753, 20, '894e9e7eadc360b42992261dcf541f41c70da0ca2132d2340585c3bd360995c0', '179.7.180.132', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Mobile Safari/537.36', '2026-09-18 03:06:58', '2026-12-18 03:06:58'),
(771, 20, 'a6b2f95da91815d45d8aefab51d4e786abdc8f115ca247dd8d5cad67eededabe', '181.176.115.52', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Mobile Safari/537.36', '2026-09-26 00:11:40', '2026-12-26 00:11:40'),
(773, 18, '792ab0aed58ce6cdcc54f548dd20b3b697ee868b0f482736454bdb994493bbb8', '179.7.114.202', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-26 03:18:34', '2026-12-26 03:18:34'),
(781, 18, '3538d8aa77d35d5fd2388e242a32eb48df1fbef3743660cde88cf8bf5560d492', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-28 21:29:26', '2026-12-28 21:29:26'),
(784, 14, 'b806f8aa713f452391d997f75f4f3f72210b6ceda65f2f3e029a0bd5f403e515', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-28 22:57:28', '2026-12-28 22:57:28'),
(786, 13, '53ff1f6b1bc78a8a2271abcb6da39fdbc0174983231851d4827d2be4f5d2541a', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-29 14:58:03', '2026-12-29 14:58:03'),
(788, 14, 'd878fe619b8b04deb704a08c3ec180250bbcb5357ae031097fcb5aead0a73944', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-29 21:33:25', '2026-12-29 21:33:25'),
(789, 14, '34885aff92fc62ed4d3cfce1156275d81a4cddb071b1789a0a5dbe2f83710ca4', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-29 21:43:11', '2026-12-29 21:43:11'),
(791, 13, 'f7f660216dbe0c55fa27199cd3b27a6155cc368980dfd4bd1c350e535a50dda5', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-30 13:42:51', '2026-12-30 13:42:51'),
(793, 13, 'aa580d12dcf872a1f2a5bc93d2caf80a0eb3b0d735e08bfb093271ac602c8980', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-01 13:30:54', '2027-01-01 13:30:54'),
(794, 16, '557b8117002c0795fd5be29f12d29d4c82ff62dd2e36b7986fb4ab40cfd1a3ac', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-01 15:21:20', '2027-01-01 15:21:20'),
(796, 4, '146b00139d4394fb1e7422fa0c8a46010fc7e75bcb6b6e9861cb43b7449fcb27', '187.86.166.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-02 02:45:14', '2027-01-02 02:45:14'),
(797, 4, '89f866d4715df8ab4979cbfac5a29e2a013711ae2022aa3249c581a3521c5809', '181.176.210.178', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-02 15:49:55', '2027-01-02 15:49:55'),
(798, 18, '28341f6bbc70ac1d867b7268a493a5fd0dd929b874dbd74bb29b11b6848ceb5b', '45.191.97.203', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-10-02 18:41:29', '2027-01-02 18:41:29'),
(799, 16, '81e215b4b5548572ee955d6b41cb2736e3bff039a6374c04bda2250a1ad2e7bf', '179.7.114.117', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Mobile Safari/537.36', '2026-10-03 03:35:35', '2027-01-03 03:35:35'),
(800, 16, 'a933c45ff42ae10e55d74f844fe4cab02e5b5e9c5e39789628a0f2410bf2a340', '181.176.84.30', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-04 01:41:07', '2027-01-04 01:41:07'),
(801, 4, 'b2c3f07e0f6fccec106a277bd9a280dc8858613ef278ed0c4835618894d2c958', '187.86.166.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-04 01:43:07', '2027-01-04 01:43:07');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_horario`
--

CREATE TABLE `tipos_horario` (
  `id_tipo_horario` int(11) NOT NULL,
  `nombre` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `descripcion` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `hora_entrada_esperada` time DEFAULT NULL,
  `hora_salida_esperada` time DEFAULT NULL,
  `tolerancia_minutos` int(11) DEFAULT 15
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipos_horario`
--

INSERT INTO `tipos_horario` (`id_tipo_horario`, `nombre`, `descripcion`, `hora_entrada_esperada`, `hora_salida_esperada`, `tolerancia_minutos`) VALUES
(1, 'Mañana', 'Turno matutino', '08:00:00', '12:00:00', 15),
(2, 'Tarde', 'Turno vespertino', '14:00:00', '18:00:00', 15),
(3, 'Completo', 'Jornada integral', '08:00:00', '17:00:00', 15),
(4, 'Especial', 'Jornada especial', NULL, NULL, 15);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `id_rol` int(11) NOT NULL,
  `nombres` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `apellidos` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `genero` enum('Masculino','Femenino','Sin asignar','Otro') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Sin asignar',
  `dni` char(8) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `password_hash` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `telefono` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `direccion` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `correo` varchar(150) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `profesion` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `foto_perfil` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'default_user.png',
  `firma_digital` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo','Suspendido','Archivado') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Activo',
  `fecha_registro` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `id_rol`, `nombres`, `apellidos`, `genero`, `dni`, `password_hash`, `telefono`, `direccion`, `correo`, `profesion`, `foto_perfil`, `firma_digital`, `estado`, `fecha_registro`) VALUES
(1, 1, 'Admin', 'General', 'Sin asignar', '00000000', '$2y$10$aOdxndIOQtYxHs25R36JmO3Xg/IYZ1iIqfdm9LC0yJloGMCTXO5K6', NULL, NULL, 'admin@aiaingenieros.com', NULL, 'user_1_1776715502.jpg', NULL, 'Activo', '2026-04-16 03:36:40'),
(2, 2, 'Alex Raul', 'Vargas Coaquira', 'Sin asignar', '01342961', '$2y$12$4dhJPvSmLM4Wkz7DN2zT2eDQz7/u9F7e.MMCeLo9nnMJyjZRs8P3G', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Activo', '2026-04-16 21:43:33'),
(3, 8, 'Josue', 'Huarsaya Choquehuayta', 'Sin asignar', '60246608', '$2y$12$UVJOu7ztPki7kPEVSwB0P.LHeuujWbYyqD8uMXF1mUcG0D/0iK5gu', NULL, NULL, NULL, NULL, 'user_3_1776887339.jpeg', NULL, 'Inactivo', '2026-04-16 21:45:25'),
(4, 2, 'Demetrio', 'Quispe Chavez', 'Sin asignar', '01598589', '$2y$12$zlehk6RI1onMNJAq0X88nu.qcefic.KPmlu2IzckVD9pLK1eRHBuq', NULL, NULL, NULL, NULL, 'user_4_1787587743.jpeg', 'firma_4_1788145192.png', 'Activo', '2026-04-16 22:30:05'),
(5, 8, 'Rosa Herminia', 'Cauna Mamani', 'Sin asignar', '77385632', '$2y$12$rmKLKVVKoSEQ6Fr1m/pJUeJQE8yVcRh3bPNzx2BeqjaQA7Ulz.H66', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Inactivo', '2026-04-16 22:42:32'),
(6, 8, 'Claudia', 'Huayta Pari', 'Sin asignar', '01632561', '$2y$12$1NZJFzpWszhpFiKy2qJhNu3CmviyURb3dC.3GHnZCM13SyI7pMcBy', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Activo', '2026-04-16 22:43:29'),
(7, 8, 'Enrique Gabriel', 'Q', 'Sin asignar', '01633893', '$2y$12$rxvy0UT/gx6DhQIz9qLH/Oxf/M.2WUY0UKQclUB7oNCg9jB5df5SG', NULL, NULL, NULL, NULL, 'user_7_1777041772.jpeg', NULL, 'Inactivo', '2026-04-16 22:44:40'),
(8, 8, 'Carmen Yuli', 'M', 'Sin asignar', '01619265', '$2y$12$lzpAxASQx4qN/ZO7Fhz9O..463HaCUDfNzUNgxepuvtRt281HWQ7K', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Inactivo', '2026-04-16 22:45:26'),
(9, 8, 'Miler Yossep', 'A', 'Sin asignar', '01526346', '$2y$12$Yh.Yxd.e9YL4QbF89UddVe4db38y0utfzUMGZVkup3vqhyMhmmuxK', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Inactivo', '2026-04-16 22:46:16'),
(10, 8, 'Jose Luis', 'Tacca Soto', 'Sin asignar', '01621083', '$2y$12$SVOulml3wLXStW.Oloo9fOnlxC5p6xp7q/zxq.RMtnzmv1lkUfX/a', NULL, NULL, NULL, NULL, 'user_10_1776885665.jpg', NULL, 'Inactivo', '2026-04-20 19:48:27'),
(11, 7, 'aaaa', 'aaaa', 'Sin asignar', '55555555', '$2y$12$zxprVfWa/WjIkI5kjeFpguymoloZxMLhvLbSbIb72QpyixIWMJwxu', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Inactivo', '2026-04-20 22:41:38'),
(12, 8, 'Arandio Jhon Franklin', 'Mamani Tito', 'Sin asignar', '01692343', '$2y$12$k3nta/m/uKR54p.zQ8ZVv.YAczjO/bqBI9aXXsh.d1L8lA5vkPqUq', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Activo', '2026-08-24 16:46:53'),
(13, 8, 'Karolay Alice', 'Ramirez Centurion', 'Femenino', '01692719', '$2y$12$oFRaM64snXOhW..QwoZ2o.dXFT/vMPUDEmcI6rNY/JbHBnhB2wjK.', '', '', '', 'INGENIERIA DE SOFTWARE CON INTELIGENCIA ARTIFICIAL', 'user_13_1787763445.jpeg', NULL, 'Activo', '2026-08-24 16:48:39'),
(14, 8, 'Paul', 'Alcos Escobar', 'Sin asignar', '01547909', '$2y$12$r9QDqUxjJ88eBJ7Vg2eZQuqjqGvQo6/pjk.nxotDQ9HxlOKJgmyVS', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Activo', '2026-08-24 18:09:50'),
(15, 8, 'Alex Kendal', 'Gamarra Garcia', 'Sin asignar', '60067978', '$2y$12$h79flOD95ctWIyLPNl6nx.oHR.wBvkhVdQAXGk6uJH.dkOCI970XW', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Activo', '2026-08-24 18:38:45'),
(16, 8, 'Sulema Karen', 'Ruelas Iquise', 'Sin asignar', '60066914', '$2y$12$A0/dAPJpoZIcGAgd/BjuS.gIkOxedLFSP4FBhpDGgynfbGC7TJZbq', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Activo', '2026-08-24 19:35:03'),
(17, 8, 'Galia', 'Santaya Velasquez', 'Sin asignar', '01690334', '$2y$12$sCFN4C9jtXN4Cl2ysSFmIOiaOI2A51ngKAcwcX1fKpGtQN9aq.gce', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Activo', '2026-08-24 21:23:07'),
(18, 8, 'Job Enoc', 'Toledo Mamani', 'Sin asignar', '75253417', '$2y$12$TRsSE7fqWocQBWiQ/JzKsuKs8I2ObpHYB7P8.6oVEzVQ4307bnHtC', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Activo', '2026-08-24 21:31:59'),
(19, 8, 'Juan Andree', 'Uriarte Aduviri', 'Sin asignar', '01701961', '$2y$12$IJylL8udd6p0Q7esKhDUPOzthhXid32ywqCrKaFGwceQKbngWSoBq', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Activo', '2026-08-24 23:03:17'),
(20, 8, 'Alejandro', 'Flores Castilla', 'Sin asignar', '75153738', '$2y$12$qKPRaLL/b7zx4TgbRLX8We/uVjEf/kZnbCjftadeTHosjsB.ejmCy', NULL, NULL, NULL, NULL, 'default_user.png', NULL, 'Activo', '2026-09-07 19:54:41');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios_areas`
--

CREATE TABLE `usuarios_areas` (
  `id_usuario_area` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_area` int(11) NOT NULL,
  `es_principal` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios_areas`
--

INSERT INTO `usuarios_areas` (`id_usuario_area`, `id_usuario`, `id_area`, `es_principal`) VALUES
(1, 3, 5, 1),
(2, 2, 1, 1),
(3, 4, 5, 1),
(4, 10, 5, 1),
(5, 8, 6, 1),
(6, 7, 5, 1),
(7, 6, 9, 1),
(8, 9, 6, 1),
(9, 5, 9, 1),
(10, 11, 7, 1),
(11, 12, 5, 1),
(12, 13, 5, 1),
(13, 14, 5, 1),
(14, 15, 10, 1),
(15, 16, 10, 1),
(16, 17, 9, 1),
(17, 18, 10, 1),
(18, 19, 5, 1),
(19, 20, 5, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios_cargos`
--

CREATE TABLE `usuarios_cargos` (
  `id_usuario_cargo` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_cargo` int(11) NOT NULL,
  `estado_cargo` enum('Activo','Inactivo') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios_cargos`
--

INSERT INTO `usuarios_cargos` (`id_usuario_cargo`, `id_usuario`, `id_cargo`, `estado_cargo`) VALUES
(1, 3, 16, 'Activo'),
(2, 2, 17, 'Activo'),
(3, 4, 18, 'Activo'),
(4, 12, 4, 'Activo'),
(5, 16, 4, 'Activo'),
(6, 14, 6, 'Activo'),
(7, 13, 6, 'Activo'),
(8, 19, 6, 'Activo'),
(9, 6, 19, 'Activo'),
(10, 17, 19, 'Activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios_horarios`
--

CREATE TABLE `usuarios_horarios` (
  `id_usuario_horario` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_tipo_horario` int(11) NOT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios_horarios`
--

INSERT INTO `usuarios_horarios` (`id_usuario_horario`, `id_usuario`, `id_tipo_horario`, `fecha_inicio`, `fecha_fin`, `activo`) VALUES
(1, 5, 2, '2026-04-17', NULL, 1),
(2, 6, 2, '2026-04-17', NULL, 1),
(3, 9, 1, '2026-04-17', NULL, 1),
(4, 1, 4, '2026-04-17', '2026-04-17', 0),
(5, 3, 2, '2026-04-17', NULL, 1),
(6, 8, 1, '2026-04-17', NULL, 1),
(7, 7, 1, '2026-04-17', NULL, 1),
(8, 4, 2, '2026-04-17', '2026-04-20', 0),
(9, 2, 4, '2026-04-17', NULL, 1),
(10, 1, 3, '2026-04-17', '2026-04-17', 0),
(11, 1, 4, '2026-04-17', NULL, 1),
(12, 10, 4, '2026-04-20', NULL, 1),
(13, 4, 4, '2026-04-20', NULL, 1),
(14, 11, 4, '2026-04-20', NULL, 1),
(15, 12, 1, '2026-08-24', NULL, 1),
(16, 13, 1, '2026-08-24', NULL, 1),
(17, 14, 2, '2026-08-24', NULL, 1),
(18, 15, 2, '2026-08-24', NULL, 1),
(19, 16, 2, '2026-08-24', NULL, 1),
(20, 17, 2, '2026-08-24', NULL, 1),
(21, 18, 2, '2026-08-24', NULL, 1),
(22, 19, 1, '2026-08-24', NULL, 1),
(23, 20, 1, '2026-09-07', NULL, 1);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `areas_empresa`
--
ALTER TABLE `areas_empresa`
  ADD PRIMARY KEY (`id_area`),
  ADD UNIQUE KEY `nombre_area` (`nombre_area`);

--
-- Indices de la tabla `asignaciones_proyecto`
--
ALTER TABLE `asignaciones_proyecto`
  ADD PRIMARY KEY (`id_asignacion`),
  ADD UNIQUE KEY `id_proyecto` (`id_proyecto`,`id_usuario`),
  ADD KEY `idx_asignaciones_usuario` (`id_usuario`),
  ADD KEY `idx_asignaciones_proyecto` (`id_proyecto`);

--
-- Indices de la tabla `asistencias`
--
ALTER TABLE `asistencias`
  ADD PRIMARY KEY (`id_asistencia`),
  ADD KEY `id_tipo_horario` (`id_tipo_horario`),
  ADD KEY `idx_asistencias_usuario_fecha` (`id_usuario`,`fecha`),
  ADD KEY `idx_asistencias_proyecto` (`id_proyecto`);

--
-- Indices de la tabla `cargos`
--
ALTER TABLE `cargos`
  ADD PRIMARY KEY (`id_cargo`),
  ADD UNIQUE KEY `nombre_cargo` (`nombre_cargo`);

--
-- Indices de la tabla `informes`
--
ALTER TABLE `informes`
  ADD PRIMARY KEY (`id_informe`),
  ADD KEY `id_asistencia` (`id_asistencia`),
  ADD KEY `idx_informes_usuario_fecha` (`id_usuario`,`fecha_informe`),
  ADD KEY `idx_informes_proyecto` (`id_proyecto`);

--
-- Indices de la tabla `informe_detalles`
--
ALTER TABLE `informe_detalles`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `id_informe` (`id_informe`);

--
-- Indices de la tabla `informe_fotos`
--
ALTER TABLE `informe_fotos`
  ADD PRIMARY KEY (`id_foto`),
  ADD KEY `id_detalle` (`id_detalle`);

--
-- Indices de la tabla `informe_objetivos`
--
ALTER TABLE `informe_objetivos`
  ADD PRIMARY KEY (`id_objetivo`),
  ADD KEY `id_texto` (`id_texto`);

--
-- Indices de la tabla `informe_textos`
--
ALTER TABLE `informe_textos`
  ADD PRIMARY KEY (`id_texto`),
  ADD KEY `id_informe` (`id_informe`);

--
-- Indices de la tabla `justificaciones_asistencia`
--
ALTER TABLE `justificaciones_asistencia`
  ADD PRIMARY KEY (`id_justificacion`),
  ADD UNIQUE KEY `id_asistencia` (`id_asistencia`,`id_usuario`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `revisado_por` (`revisado_por`),
  ADD KEY `idx_just_asistencia` (`id_asistencia`);

--
-- Indices de la tabla `justificaciones_informes`
--
ALTER TABLE `justificaciones_informes`
  ADD PRIMARY KEY (`id_justificacion`),
  ADD UNIQUE KEY `id_informe` (`id_informe`,`id_usuario`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `revisado_por` (`revisado_por`),
  ADD KEY `idx_just_informe` (`id_informe`);

--
-- Indices de la tabla `proyectos`
--
ALTER TABLE `proyectos`
  ADD PRIMARY KEY (`id_proyecto`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `nombre_rol` (`nombre_rol`);

--
-- Indices de la tabla `sessiones`
--
ALTER TABLE `sessiones`
  ADD PRIMARY KEY (`id_sesion`),
  ADD UNIQUE KEY `token_sesion` (`token_sesion`),
  ADD KEY `idx_sessiones_usuario` (`id_usuario`);

--
-- Indices de la tabla `tipos_horario`
--
ALTER TABLE `tipos_horario`
  ADD PRIMARY KEY (`id_tipo_horario`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `dni` (`dni`),
  ADD UNIQUE KEY `correo` (`correo`),
  ADD KEY `idx_usuarios_rol` (`id_rol`);

--
-- Indices de la tabla `usuarios_areas`
--
ALTER TABLE `usuarios_areas`
  ADD PRIMARY KEY (`id_usuario_area`),
  ADD UNIQUE KEY `id_usuario` (`id_usuario`,`id_area`),
  ADD KEY `id_area` (`id_area`);

--
-- Indices de la tabla `usuarios_cargos`
--
ALTER TABLE `usuarios_cargos`
  ADD PRIMARY KEY (`id_usuario_cargo`),
  ADD UNIQUE KEY `id_usuario` (`id_usuario`,`id_cargo`),
  ADD KEY `id_cargo` (`id_cargo`);

--
-- Indices de la tabla `usuarios_horarios`
--
ALTER TABLE `usuarios_horarios`
  ADD PRIMARY KEY (`id_usuario_horario`),
  ADD KEY `id_tipo_horario` (`id_tipo_horario`),
  ADD KEY `id_usuario` (`id_usuario`,`fecha_inicio`,`fecha_fin`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `areas_empresa`
--
ALTER TABLE `areas_empresa`
  MODIFY `id_area` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `asignaciones_proyecto`
--
ALTER TABLE `asignaciones_proyecto`
  MODIFY `id_asignacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT de la tabla `asistencias`
--
ALTER TABLE `asistencias`
  MODIFY `id_asistencia` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=411;

--
-- AUTO_INCREMENT de la tabla `cargos`
--
ALTER TABLE `cargos`
  MODIFY `id_cargo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de la tabla `informes`
--
ALTER TABLE `informes`
  MODIFY `id_informe` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=457;

--
-- AUTO_INCREMENT de la tabla `informe_detalles`
--
ALTER TABLE `informe_detalles`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=391;

--
-- AUTO_INCREMENT de la tabla `informe_fotos`
--
ALTER TABLE `informe_fotos`
  MODIFY `id_foto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=349;

--
-- AUTO_INCREMENT de la tabla `informe_objetivos`
--
ALTER TABLE `informe_objetivos`
  MODIFY `id_objetivo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT de la tabla `informe_textos`
--
ALTER TABLE `informe_textos`
  MODIFY `id_texto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT de la tabla `justificaciones_asistencia`
--
ALTER TABLE `justificaciones_asistencia`
  MODIFY `id_justificacion` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `justificaciones_informes`
--
ALTER TABLE `justificaciones_informes`
  MODIFY `id_justificacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT de la tabla `proyectos`
--
ALTER TABLE `proyectos`
  MODIFY `id_proyecto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `sessiones`
--
ALTER TABLE `sessiones`
  MODIFY `id_sesion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=802;

--
-- AUTO_INCREMENT de la tabla `tipos_horario`
--
ALTER TABLE `tipos_horario`
  MODIFY `id_tipo_horario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de la tabla `usuarios_areas`
--
ALTER TABLE `usuarios_areas`
  MODIFY `id_usuario_area` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de la tabla `usuarios_cargos`
--
ALTER TABLE `usuarios_cargos`
  MODIFY `id_usuario_cargo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `usuarios_horarios`
--
ALTER TABLE `usuarios_horarios`
  MODIFY `id_usuario_horario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `asignaciones_proyecto`
--
ALTER TABLE `asignaciones_proyecto`
  ADD CONSTRAINT `asignaciones_proyecto_ibfk_1` FOREIGN KEY (`id_proyecto`) REFERENCES `proyectos` (`id_proyecto`) ON DELETE CASCADE,
  ADD CONSTRAINT `asignaciones_proyecto_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `asistencias`
--
ALTER TABLE `asistencias`
  ADD CONSTRAINT `asistencias_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `asistencias_ibfk_2` FOREIGN KEY (`id_proyecto`) REFERENCES `proyectos` (`id_proyecto`),
  ADD CONSTRAINT `asistencias_ibfk_3` FOREIGN KEY (`id_tipo_horario`) REFERENCES `tipos_horario` (`id_tipo_horario`);

--
-- Filtros para la tabla `informes`
--
ALTER TABLE `informes`
  ADD CONSTRAINT `informes_ibfk_1` FOREIGN KEY (`id_asistencia`) REFERENCES `asistencias` (`id_asistencia`) ON DELETE SET NULL,
  ADD CONSTRAINT `informes_ibfk_2` FOREIGN KEY (`id_proyecto`) REFERENCES `proyectos` (`id_proyecto`),
  ADD CONSTRAINT `informes_ibfk_3` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `informe_detalles`
--
ALTER TABLE `informe_detalles`
  ADD CONSTRAINT `informe_detalles_ibfk_1` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON DELETE CASCADE;

--
-- Filtros para la tabla `informe_fotos`
--
ALTER TABLE `informe_fotos`
  ADD CONSTRAINT `informe_fotos_ibfk_1` FOREIGN KEY (`id_detalle`) REFERENCES `informe_detalles` (`id_detalle`) ON DELETE CASCADE;

--
-- Filtros para la tabla `informe_objetivos`
--
ALTER TABLE `informe_objetivos`
  ADD CONSTRAINT `informe_objetivos_ibfk_1` FOREIGN KEY (`id_texto`) REFERENCES `informe_textos` (`id_texto`) ON DELETE CASCADE;

--
-- Filtros para la tabla `informe_textos`
--
ALTER TABLE `informe_textos`
  ADD CONSTRAINT `informe_textos_ibfk_1` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON DELETE CASCADE;

--
-- Filtros para la tabla `justificaciones_asistencia`
--
ALTER TABLE `justificaciones_asistencia`
  ADD CONSTRAINT `justificaciones_asistencia_ibfk_1` FOREIGN KEY (`id_asistencia`) REFERENCES `asistencias` (`id_asistencia`) ON DELETE CASCADE,
  ADD CONSTRAINT `justificaciones_asistencia_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `justificaciones_asistencia_ibfk_3` FOREIGN KEY (`revisado_por`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `justificaciones_informes`
--
ALTER TABLE `justificaciones_informes`
  ADD CONSTRAINT `justificaciones_informes_ibfk_1` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON DELETE CASCADE,
  ADD CONSTRAINT `justificaciones_informes_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `justificaciones_informes_ibfk_3` FOREIGN KEY (`revisado_por`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `sessiones`
--
ALTER TABLE `sessiones`
  ADD CONSTRAINT `sessiones_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`);

--
-- Filtros para la tabla `usuarios_areas`
--
ALTER TABLE `usuarios_areas`
  ADD CONSTRAINT `usuarios_areas_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `usuarios_areas_ibfk_2` FOREIGN KEY (`id_area`) REFERENCES `areas_empresa` (`id_area`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuarios_cargos`
--
ALTER TABLE `usuarios_cargos`
  ADD CONSTRAINT `usuarios_cargos_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `usuarios_cargos_ibfk_2` FOREIGN KEY (`id_cargo`) REFERENCES `cargos` (`id_cargo`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuarios_horarios`
--
ALTER TABLE `usuarios_horarios`
  ADD CONSTRAINT `usuarios_horarios_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `usuarios_horarios_ibfk_2` FOREIGN KEY (`id_tipo_horario`) REFERENCES `tipos_horario` (`id_tipo_horario`);

-- ============================================================
-- AiaReportes P4 - Esquema de informes, versiones y observaciones
-- Generado el 2026-11-17 para reinstalacion.
-- Incluye columnas, indices, FKs, tablas y vistas de las migraciones 001-015.
-- El control de migraciones permite que migration.php no las repita.
-- ============================================================

-- >>> 001_alter_informes_estado_y_columnas.sql >>>
-- Migración 001
-- Objetivo: ampliar el estado del informe y agregar columnas de versión,
--           revisión, área, hash y trazabilidad de origen.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

ALTER TABLE informes
  MODIFY COLUMN estado_informe ENUM(
    'Borrador','Enviado','En Revision','Observado',
    'En Correccion','Aprobado','Archivado'
  ) DEFAULT 'Borrador';

ALTER TABLE informes
  ADD COLUMN IF NOT EXISTS contenido_html LONGTEXT NULL AFTER titulo_informe,
  ADD COLUMN IF NOT EXISTS version_actual INT NOT NULL DEFAULT 1 AFTER contenido_html,
  ADD COLUMN IF NOT EXISTS id_revisor_actual INT NULL AFTER version_actual,
  ADD COLUMN IF NOT EXISTS id_area INT NULL AFTER id_revisor_actual,
  ADD COLUMN IF NOT EXISTS fecha_envio DATETIME NULL AFTER id_area,
  ADD COLUMN IF NOT EXISTS fecha_ultima_revision DATETIME NULL AFTER fecha_envio,
  ADD COLUMN IF NOT EXISTS fecha_aprobacion DATETIME NULL AFTER fecha_ultima_revision,
  ADD COLUMN IF NOT EXISTS observaciones_abiertas INT NOT NULL DEFAULT 0 AFTER fecha_aprobacion,
  ADD COLUMN IF NOT EXISTS hash_contenido CHAR(64) NULL AFTER observaciones_abiertas,
  ADD COLUMN IF NOT EXISTS origen_informe ENUM('Normal','Retroactivo','Sin Asistencia')
    NOT NULL DEFAULT 'Normal' AFTER hash_contenido,
  ADD COLUMN IF NOT EXISTS generado_sin_asistencia TINYINT(1) NOT NULL DEFAULT 0
    AFTER origen_informe,
  ADD COLUMN IF NOT EXISTS motivo_generacion TEXT NULL AFTER generado_sin_asistencia;

-- >>> 002_add_indices_informes.sql >>>
-- Migración 002
-- Objetivo: agregar índices de consulta para estado, proyecto y usuario.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

ALTER TABLE informes
  ADD KEY IF NOT EXISTS idx_informes_estado (estado_informe),
  ADD KEY IF NOT EXISTS idx_informes_proyecto_fecha (id_proyecto, fecha_informe),
  ADD KEY IF NOT EXISTS idx_informes_usuario_fecha (id_usuario, fecha_informe);

-- >>> 003_add_fk_informes_revisor_area.sql >>>
-- Migración 003
-- Objetivo: vincular el informe con su revisor actual y con el área de origen.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

ALTER TABLE informes
  ADD CONSTRAINT fk_informes_revisor
    FOREIGN KEY (id_revisor_actual) REFERENCES usuarios(id_usuario)
    ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT fk_informes_area
    FOREIGN KEY (id_area) REFERENCES areas_empresa(id_area)
    ON DELETE SET NULL ON UPDATE CASCADE;

-- >>> 004_create_informe_versiones.sql >>>
-- Migración 004
-- Objetivo: crear el historial inmutable de versiones con snapshot completo.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_versiones (
  id_version INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  numero_version INT NOT NULL,
  id_autor INT NOT NULL,
  tipo_version ENUM('Manual','Revision','Correccion','Aprobacion','Sistema')
    NOT NULL DEFAULT 'Manual',
  origen ENUM('Autor','Revisor','Sistema') NOT NULL DEFAULT 'Autor',
  estado_version ENUM('Borrador','Enviado','En Revision','Observado','En Correccion','Aprobado')
    NOT NULL,
  contenido_json LONGTEXT NOT NULL,
  hash_contenido CHAR(64) NOT NULL,
  comentario_cambio TEXT NULL,
  id_version_origen INT NULL,
  fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_informe_version (id_informe, numero_version),
  KEY idx_version_informe_fecha (id_informe, fecha_creacion),
  CONSTRAINT fk_version_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_version_autor
    FOREIGN KEY (id_autor) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_version_origen
    FOREIGN KEY (id_version_origen) REFERENCES informe_versiones(id_version)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- >>> 005_create_informe_observaciones.sql >>>
-- Migración 005
-- Objetivo: crear observaciones formales del revisor ligadas a una versión y sección.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_observaciones (
  id_observacion INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  id_version INT NOT NULL,
  id_revisor INT NOT NULL,
  seccion ENUM(
    'General','Titulo','Introduccion','Objetivos','Actividades',
    'Conclusiones','Recomendaciones','Lecciones','Fotos','Otro'
  ) NOT NULL DEFAULT 'General',
  id_detalle INT NULL,
  observacion TEXT NOT NULL,
  prioridad ENUM('Baja','Media','Alta') NOT NULL DEFAULT 'Media',
  estado_observacion ENUM(
    'Pendiente','En Proceso','Subsanado','Cerrada','Rechazada'
  ) NOT NULL DEFAULT 'Pendiente',
  id_version_subsanacion INT NULL,
  id_usuario_subsana INT NULL,
  comentario_subsanacion TEXT NULL,
  fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  fecha_subsanacion DATETIME NULL,
  KEY idx_obs_informe_estado (id_informe, estado_observacion),
  KEY idx_obs_version (id_version),
  CONSTRAINT fk_obs_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_obs_version
    FOREIGN KEY (id_version) REFERENCES informe_versiones(id_version)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_obs_revisor
    FOREIGN KEY (id_revisor) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_obs_detalle
    FOREIGN KEY (id_detalle) REFERENCES informe_detalles(id_detalle)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_obs_version_subsana
    FOREIGN KEY (id_version_subsanacion) REFERENCES informe_versiones(id_version)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_obs_usuario_subsana
    FOREIGN KEY (id_usuario_subsana) REFERENCES usuarios(id_usuario)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- >>> 006_create_informe_observacion_eventos.sql >>>
-- Migración 006
-- Objetivo: auditar cada acción realizada sobre una observación.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_observacion_eventos (
  id_evento INT AUTO_INCREMENT PRIMARY KEY,
  id_observacion INT NOT NULL,
  id_usuario INT NOT NULL,
  accion ENUM(
    'Creada','Actualizada','Marcada_Subsanada',
    'Reabierta','Cerrada','Comentario'
  ) NOT NULL,
  detalle TEXT NULL,
  fecha_evento TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_evento_observacion (id_observacion, fecha_evento),
  CONSTRAINT fk_evento_observacion
    FOREIGN KEY (id_observacion) REFERENCES informe_observaciones(id_observacion)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_evento_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- >>> 007_create_informe_historial_estados.sql >>>
-- Migración 007
-- Objetivo: auditar los cambios de estado del informe y sus responsables.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_historial_estados (
  id_historial INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  estado_anterior VARCHAR(30) NULL,
  estado_nuevo VARCHAR(30) NOT NULL,
  id_usuario INT NOT NULL,
  motivo TEXT NULL,
  fecha_cambio TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_historial_informe_fecha (id_informe, fecha_cambio),
  CONSTRAINT fk_historial_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_historial_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- >>> 008_create_informe_cambios.sql >>>
-- Migración 008
-- Objetivo: registrar la evidencia de cambios entre dos versiones.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_cambios (
  id_cambio INT AUTO_INCREMENT PRIMARY KEY,
  id_observacion INT NULL,
  id_version_anterior INT NOT NULL,
  id_version_nueva INT NOT NULL,
  seccion VARCHAR(50) NOT NULL,
  campo VARCHAR(100) NOT NULL,
  valor_anterior MEDIUMTEXT NULL,
  valor_nuevo MEDIUMTEXT NULL,
  fecha_cambio TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cambio_observacion (id_observacion),
  KEY idx_cambio_versiones (id_version_anterior, id_version_nueva),
  CONSTRAINT fk_cambio_observacion
    FOREIGN KEY (id_observacion) REFERENCES informe_observaciones(id_observacion)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_cambio_version_anterior
    FOREIGN KEY (id_version_anterior) REFERENCES informe_versiones(id_version)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_cambio_version_nueva
    FOREIGN KEY (id_version_nueva) REFERENCES informe_versiones(id_version)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- >>> 009_create_informe_adjuntos.sql >>>
-- Migración 009
-- Objetivo: adjuntos del editor que no pertenecen a una actividad específica.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_adjuntos (
  id_adjunto INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  id_version INT NULL,
  tipo ENUM('Imagen','Documento') NOT NULL,
  ruta_archivo VARCHAR(255) NOT NULL,
  nombre_original VARCHAR(255) NULL,
  mime_type VARCHAR(100) NULL,
  tamanio_bytes INT NULL,
  id_usuario INT NOT NULL,
  fecha_subida TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_adjunto_informe (id_informe),
  CONSTRAINT fk_adjunto_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_adjunto_version
    FOREIGN KEY (id_version) REFERENCES informe_versiones(id_version)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_adjunto_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- >>> 010_create_vistas_seguimiento.sql >>>
-- Migración 010
-- Objetivo: crear vistas de seguimiento de revisión, observaciones, cumplimiento
--           y línea de tiempo de versiones.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE OR REPLACE VIEW vw_informes_revision AS
SELECT
  i.id_informe,
  i.titulo_informe,
  i.tipo_informe,
  i.fecha_informe,
  i.estado_informe,
  i.id_usuario,
  CONCAT_WS(' ', u.nombres, u.apellidos) AS autor,
  i.id_proyecto,
  p.nombre_proyecto,
  i.id_area,
  a.nombre_area,
  i.id_revisor_actual,
  CONCAT_WS(' ', r.nombres, r.apellidos) AS revisor,
  i.version_actual,
  i.observaciones_abiertas,
  v.tipo_version AS tipo_ultima_version,
  v.fecha_creacion AS fecha_ultima_version,
  i.fecha_envio,
  i.fecha_ultima_revision,
  i.fecha_aprobacion
FROM informes i
JOIN usuarios u ON u.id_usuario = i.id_usuario
LEFT JOIN usuarios r ON r.id_usuario = i.id_revisor_actual
LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto
LEFT JOIN areas_empresa a ON a.id_area = i.id_area
LEFT JOIN informe_versiones v
  ON v.id_informe = i.id_informe
 AND v.numero_version = i.version_actual
WHERE i.estado_informe IN ('Enviado', 'En Revision', 'Observado', 'En Correccion');

CREATE OR REPLACE VIEW vw_observaciones_seguimiento AS
SELECT
  o.id_observacion,
  o.id_informe,
  i.fecha_informe,
  i.estado_informe,
  i.id_proyecto,
  p.nombre_proyecto,
  o.id_version,
  v.numero_version,
  v.tipo_version,
  v.origen,
  o.id_revisor,
  CONCAT_WS(' ', u.nombres, u.apellidos) AS revisor,
  o.seccion,
  o.id_detalle,
  o.observacion,
  o.prioridad,
  o.estado_observacion,
  o.id_version_subsanacion,
  o.id_usuario_subsana,
  o.comentario_subsanacion,
  o.fecha_registro,
  o.fecha_actualizacion,
  o.fecha_subsanacion,
  CASE
    WHEN o.estado_observacion IN ('Pendiente', 'En Proceso')
      THEN DATEDIFF(CURDATE(), DATE(o.fecha_registro))
    ELSE 0
  END AS dias_abiertos
FROM informe_observaciones o
JOIN informes i ON i.id_informe = o.id_informe
JOIN usuarios u ON u.id_usuario = o.id_revisor
JOIN informe_versiones v ON v.id_version = o.id_version
LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto;

CREATE OR REPLACE VIEW vw_cumplimiento_observaciones AS
SELECT
  i.id_informe,
  i.fecha_informe,
  i.id_proyecto,
  i.estado_informe,
  COUNT(o.id_observacion) AS total_observaciones,
  COALESCE(SUM(o.estado_observacion = 'Subsanado'), 0) AS subsanadas,
  COALESCE(SUM(o.estado_observacion = 'Cerrada'), 0) AS cerradas,
  COALESCE(SUM(o.estado_observacion IN ('Pendiente', 'En Proceso')), 0) AS pendientes,
  CASE
    WHEN COUNT(o.id_observacion) = 0 THEN 0
    ELSE ROUND(
      SUM(o.estado_observacion IN ('Subsanado', 'Cerrada'))
      / COUNT(o.id_observacion) * 100,
      2
    )
  END AS porcentaje_cumplimiento
FROM informes i
LEFT JOIN informe_observaciones o ON o.id_informe = i.id_informe
GROUP BY i.id_informe, i.fecha_informe, i.id_proyecto, i.estado_informe;

CREATE OR REPLACE VIEW vw_versiones_informe AS
SELECT
  v.id_version,
  v.id_informe,
  i.fecha_informe,
  i.titulo_informe,
  i.id_proyecto,
  p.nombre_proyecto,
  v.numero_version,
  v.id_autor,
  CONCAT_WS(' ', u.nombres, u.apellidos) AS autor,
  v.tipo_version,
  v.origen,
  v.estado_version,
  v.hash_contenido,
  v.comentario_cambio,
  v.id_version_origen,
  v.fecha_creacion,
  (
    SELECT COUNT(*)
    FROM informe_cambios c
    WHERE c.id_version_nueva = v.id_version
  ) AS cambios_registrados
FROM informe_versiones v
JOIN informes i ON i.id_informe = v.id_informe
JOIN usuarios u ON u.id_usuario = v.id_autor
LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto;

-- >>> 013_add_auditoria_generacion.sql >>>
-- Migración 013
-- Objetivo: auditar quién generó un informe sin asistencia y cuándo, además de
--           acelerar las consultas por origen y fecha.
-- Fecha: 2026-11-15
-- Autor: Implementación P7 AiaReportes

ALTER TABLE informes
  ADD COLUMN IF NOT EXISTS id_usuario_generador INT NULL AFTER motivo_generacion,
  ADD COLUMN IF NOT EXISTS fecha_generacion DATETIME NULL AFTER id_usuario_generador;

ALTER TABLE informes
  ADD CONSTRAINT fk_informes_generador
    FOREIGN KEY (id_usuario_generador) REFERENCES usuarios(id_usuario)
    ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE informes
  ADD INDEX idx_informes_origen_fecha (origen_informe, fecha_informe);

-- >>> 014_add_contenido_actualizado.sql >>>
-- Migración 014
-- Objetivo: registrar cuándo se editó por última vez el documento del informe.
--           El editor unificado del informe diario usa `contenido_html` como
--           fuente principal; esta marca permite auditar la última edición sin
--           crear una versión nueva.
-- Fecha: 2026-11-15
-- Autor: Implementación P5 (revisión) AiaReportes

ALTER TABLE informes
  ADD COLUMN IF NOT EXISTS contenido_actualizado_en DATETIME NULL AFTER contenido_html;

-- >>> 015_create_notificacion_informe.sql >>>
-- Migración 015
-- Objetivo: registrar las notificaciones dirigidas a cada usuario, con origen,
--           informe y proyecto relacionados, enlace opcional y estado de lectura.
--           La tabla está pensada para crecer con muchos usuarios: el destinatario
--           y la fecha forman el índice principal de consulta.
-- Fecha: 2026-11-17
-- Autor: Implementación de notificaciones AiaReportes

CREATE TABLE IF NOT EXISTS `notificacion_informe` (
  `id_notificacion` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_destinatario` int(11) NOT NULL,
  `id_origen` int(11) DEFAULT NULL,
  `id_informe` int(11) DEFAULT NULL,
  `id_proyecto` int(11) DEFAULT NULL,
  `tipo` varchar(40) NOT NULL DEFAULT 'sistema',
  `categoria` varchar(20) NOT NULL DEFAULT 'Sistema',
  `asunto` varchar(160) DEFAULT NULL,
  `mensaje` text NOT NULL,
  `enlace` varchar(500) DEFAULT NULL,
  `abrir_nueva_pestana` tinyint(1) NOT NULL DEFAULT 0,
  `leida` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_lectura` datetime DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_notificacion`),
  KEY `idx_notif_destinatario_fecha` (`id_destinatario`,`fecha_creacion`),
  KEY `idx_notif_destinatario_leida` (`id_destinatario`,`leida`),
  KEY `idx_notif_informe` (`id_informe`),
  KEY `idx_notif_proyecto` (`id_proyecto`),
  KEY `idx_notif_origen` (`id_origen`),
  KEY `idx_notif_tipo_fecha` (`tipo`,`fecha_creacion`),
  CONSTRAINT `fk_notif_destinatario` FOREIGN KEY (`id_destinatario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notif_origen` FOREIGN KEY (`id_origen`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notif_informe` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notif_proyecto` FOREIGN KEY (`id_proyecto`) REFERENCES `proyectos` (`id_proyecto`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- >>> Control de migraciones aplicadas >>>
CREATE TABLE IF NOT EXISTS `schema_migrations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `migracion` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `checksum` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_aplicacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_schema_migrations_migracion` (`migracion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
('001_alter_informes_estado_y_columnas.sql', 'ccda120e5f8722f57d5bf0529b7675f35d812b22a79deeba4a78ec57db408fec'),
('002_add_indices_informes.sql', '20080f6731382981757a96855c36d41427978cd26b4ad8b5c701016e9855ab59'),
('003_add_fk_informes_revisor_area.sql', '78f8841fa87c8de70e93d857f7235e1dc1c087ec82a193847e2c963787e2178f'),
('004_create_informe_versiones.sql', '577ddcc53370c14435548c3c6848c6c9fa4422bc30a93bd5da716384cc230b9a'),
('005_create_informe_observaciones.sql', 'ce3e3674434f4e11a22b1aa99cfa565d0e95c311f52dc30370f986e294e54fe9'),
('006_create_informe_observacion_eventos.sql', '1ef4f5c04ca839682b5ee30ada19dc638065c0cba685aecffcf7791f9bbec5cc'),
('007_create_informe_historial_estados.sql', '63618e10926103cca209527df9f886bb4d7705f0489c623c41a08c2b60f6e3a1'),
('008_create_informe_cambios.sql', 'aeb380732ad1bfa3f6e3337ad2487cfe231fffe09317387ed7bc75333a1524ff'),
('009_create_informe_adjuntos.sql', 'c8399c333a8a3208830f3ed660c522e1c2f1babe35a8bcf5b1047232e2f913dd'),
('010_create_vistas_seguimiento.sql', 'd07b4a0055e05137c9c7583954d76a8a5a06ef84cb21242ba622ea71411c0b0e'),
('011_add_campos_editor_secciones.sql', '7f1834a778d4394e657b23e91b5df5beb6385587023e3f2b905b70b04a1d2732'),
('012_extend_observaciones_secciones.sql', 'd93d5389c4f39c365b2db470e551fcce7c4d0a0c9b887a9866a3f82c8c3f0c11'),
('013_add_auditoria_generacion.sql', '149a7e0f7c488c8b682ced7e650c95be38e6df3256f56371170ce7c3b1172134'),
('014_add_contenido_actualizado.sql', '98643905ac9e8a62d711af4263776f9dcab7707271e24cecc26040c654ec76f8'),
('015_create_notificacion_informe.sql', '780866c607af84103837671a116c9ff1690f615a7bf1be5716ddf718103d1aa6');

DELIMITER $$
--
-- Eventos
--
CREATE DEFINER=`aiaingen`@`localhost` EVENT `ev_enviar_informes_vencidos` ON SCHEDULE EVERY 1 DAY STARTS '2026-05-05 10:44:45' ON COMPLETION NOT PRESERVE ENABLE DO UPDATE informes
SET estado_informe = 'Enviado'
WHERE tipo_informe IN ('Diario', 'Semanal')
AND estado_informe IN ('Borrador', 'En Correccion', 'Observado')
AND fecha_informe <= DATE_SUB(CURDATE(), INTERVAL 15 DAY)$$

CREATE DEFINER=`aiaingen`@`localhost` EVENT `ev_enviar_informes_lunes` ON SCHEDULE EVERY 1 WEEK STARTS '2026-05-11 00:01:00' ON COMPLETION NOT PRESERVE ENABLE DO UPDATE informes
SET estado_informe = 'Enviado'
WHERE tipo_informe IN ('Diario', 'Semanal')
AND estado_informe = 'Borrador'$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
