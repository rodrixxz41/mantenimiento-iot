-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 14-12-2026 a las 02:40:53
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
-- Base de datos: `mantenimiento_iot_publicacion`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `alertas`
--

CREATE TABLE `alertas` (
  `id` int(11) NOT NULL,
  `equipo_id` int(11) NOT NULL,
  `sensor_id` int(11) NOT NULL,
  `valor_detectado` decimal(10,2) NOT NULL,
  `umbral` decimal(10,2) NOT NULL,
  `nivel` enum('advertencia','critico') NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` enum('abierta','atendida','cerrada') DEFAULT 'abierta',
  `clasificacion` enum('falla_real','falsa_alarma') DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_cierre` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `alertas`
--

INSERT INTO `alertas` (`id`, `equipo_id`, `sensor_id`, `valor_detectado`, `umbral`, `nivel`, `descripcion`, `estado`, `clasificacion`, `fecha_creacion`, `fecha_cierre`) VALUES
(1, 1, 1, 95.00, 80.00, 'critico', 'Alerta de prueba generada por el administrador. Equipo: Motor Industrial 01. Sensor: TEMP-001. Valor registrado: 95 °C.', 'cerrada', 'falsa_alarma', '2026-11-30 04:25:38', '2026-11-29 23:26:10'),
(2, 1, 1, 92.15, 80.00, 'advertencia', 'El sensor TEMP-001 registró 92.15 °C. Umbral permitido: 80 °C.', 'cerrada', 'falla_real', '2026-12-06 20:10:39', '2026-12-06 15:51:12'),
(3, 1, 1, 98.85, 80.00, 'critico', 'El sensor TEMP-001 registró 98.85 °C. Umbral permitido: 80 °C.', 'cerrada', 'falla_real', '2026-12-06 20:29:07', '2026-12-06 16:08:34'),
(4, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'cerrada', 'falla_real', '2026-12-06 22:52:34', '2026-12-06 21:58:06'),
(11310, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:29:21', NULL),
(11311, 1, 2, 11.37, 7.00, 'critico', 'El sensor VIB-001 registró 11.37 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:29:21', NULL),
(11312, 1, 3, 17.57, 15.00, 'advertencia', 'El sensor COR-001 registró 17.57 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:29:21', NULL),
(11313, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:29:26', NULL),
(11314, 1, 2, 11.48, 7.00, 'critico', 'El sensor VIB-001 registró 11.48 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:29:26', NULL),
(11315, 1, 3, 18.03, 15.00, 'critico', 'El sensor COR-001 registró 18.03 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:29:26', NULL),
(11316, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:29:32', NULL),
(11317, 1, 2, 11.94, 7.00, 'critico', 'El sensor VIB-001 registró 11.94 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:29:32', NULL),
(11318, 1, 3, 17.84, 15.00, 'advertencia', 'El sensor COR-001 registró 17.84 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:29:32', NULL),
(11319, 1, 1, 98.56, 80.00, 'critico', 'El sensor TEMP-001 registró 98.56 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:29:37', NULL),
(11320, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:29:37', NULL),
(11321, 1, 3, 17.17, 15.00, 'advertencia', 'El sensor COR-001 registró 17.17 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:29:37', NULL),
(11322, 1, 1, 99.56, 80.00, 'critico', 'El sensor TEMP-001 registró 99.56 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:29:42', NULL),
(11323, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:29:42', NULL),
(11324, 1, 3, 17.17, 15.00, 'advertencia', 'El sensor COR-001 registró 17.17 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:29:42', NULL),
(11325, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:29:47', NULL),
(11326, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:29:47', NULL),
(11327, 1, 3, 16.45, 15.00, 'advertencia', 'El sensor COR-001 registró 16.45 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:29:47', NULL),
(11328, 1, 1, 98.28, 80.00, 'critico', 'El sensor TEMP-001 registró 98.28 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:29:52', NULL),
(11329, 1, 2, 11.72, 7.00, 'critico', 'El sensor VIB-001 registró 11.72 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:29:52', NULL),
(11330, 1, 3, 17.44, 15.00, 'advertencia', 'El sensor COR-001 registró 17.44 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:29:52', NULL),
(11331, 1, 1, 99.30, 80.00, 'critico', 'El sensor TEMP-001 registró 99.3 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:29:57', NULL),
(11332, 1, 2, 11.91, 7.00, 'critico', 'El sensor VIB-001 registró 11.91 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:29:57', NULL),
(11333, 1, 3, 17.21, 15.00, 'advertencia', 'El sensor COR-001 registró 17.21 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:29:57', NULL),
(11334, 1, 1, 98.45, 80.00, 'critico', 'El sensor TEMP-001 registró 98.45 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:30:02', NULL),
(11335, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:30:02', NULL),
(11336, 1, 3, 16.76, 15.00, 'advertencia', 'El sensor COR-001 registró 16.76 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:30:02', NULL),
(11337, 1, 1, 97.50, 80.00, 'critico', 'El sensor TEMP-001 registró 97.5 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:30:07', NULL),
(11338, 1, 2, 11.87, 7.00, 'critico', 'El sensor VIB-001 registró 11.87 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:30:07', NULL),
(11339, 1, 3, 17.68, 15.00, 'advertencia', 'El sensor COR-001 registró 17.68 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:30:07', NULL),
(11340, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:30:12', NULL),
(11341, 1, 2, 11.78, 7.00, 'critico', 'El sensor VIB-001 registró 11.78 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:30:12', NULL),
(11342, 1, 3, 16.90, 15.00, 'advertencia', 'El sensor COR-001 registró 16.9 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:30:12', NULL),
(11343, 1, 1, 98.71, 80.00, 'critico', 'El sensor TEMP-001 registró 98.71 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:30:17', NULL),
(11344, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:30:17', NULL),
(11345, 1, 3, 16.26, 15.00, 'advertencia', 'El sensor COR-001 registró 16.26 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:30:17', NULL),
(11346, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:30:22', NULL),
(11347, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:30:22', NULL),
(11348, 1, 3, 15.94, 15.00, 'advertencia', 'El sensor COR-001 registró 15.94 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:30:22', NULL),
(11349, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:30:27', NULL),
(11350, 1, 2, 11.70, 7.00, 'critico', 'El sensor VIB-001 registró 11.7 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:30:27', NULL),
(11351, 1, 3, 16.67, 15.00, 'advertencia', 'El sensor COR-001 registró 16.67 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:30:27', NULL),
(11352, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:30:32', NULL),
(11353, 1, 2, 11.80, 7.00, 'critico', 'El sensor VIB-001 registró 11.8 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:30:32', NULL),
(11354, 1, 3, 16.27, 15.00, 'advertencia', 'El sensor COR-001 registró 16.27 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:30:32', NULL),
(11355, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:30:37', NULL),
(11356, 1, 2, 11.93, 7.00, 'critico', 'El sensor VIB-001 registró 11.93 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:30:37', NULL),
(11357, 1, 3, 16.90, 15.00, 'advertencia', 'El sensor COR-001 registró 16.9 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:30:37', NULL),
(11358, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:30:42', NULL),
(11359, 1, 2, 11.58, 7.00, 'critico', 'El sensor VIB-001 registró 11.58 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:30:42', NULL),
(11360, 1, 3, 17.60, 15.00, 'advertencia', 'El sensor COR-001 registró 17.6 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:30:42', NULL),
(11361, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:30:47', NULL),
(11362, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:30:47', NULL),
(11363, 1, 3, 17.74, 15.00, 'advertencia', 'El sensor COR-001 registró 17.74 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:30:47', NULL),
(11364, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:30:52', NULL),
(11365, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:30:52', NULL),
(11366, 1, 3, 17.04, 15.00, 'advertencia', 'El sensor COR-001 registró 17.04 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:30:52', NULL),
(11367, 1, 1, 99.76, 80.00, 'critico', 'El sensor TEMP-001 registró 99.76 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:30:57', NULL),
(11368, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:30:57', NULL),
(11369, 1, 3, 17.94, 15.00, 'advertencia', 'El sensor COR-001 registró 17.94 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:30:57', NULL),
(11370, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:31:02', NULL),
(11371, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:31:02', NULL),
(11372, 1, 3, 17.31, 15.00, 'advertencia', 'El sensor COR-001 registró 17.31 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:31:02', NULL),
(11373, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:31:07', NULL),
(11374, 1, 2, 11.91, 7.00, 'critico', 'El sensor VIB-001 registró 11.91 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:31:07', NULL),
(11375, 1, 3, 17.66, 15.00, 'advertencia', 'El sensor COR-001 registró 17.66 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:31:07', NULL),
(11376, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:31:12', NULL),
(11377, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:31:12', NULL),
(11378, 1, 3, 18.42, 15.00, 'critico', 'El sensor COR-001 registró 18.42 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:31:12', NULL),
(11379, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:31:17', NULL),
(11380, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:31:17', NULL),
(11381, 1, 3, 18.54, 15.00, 'critico', 'El sensor COR-001 registró 18.54 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:31:17', NULL),
(11382, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:31:22', NULL),
(11383, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:31:22', NULL),
(11384, 1, 3, 18.74, 15.00, 'critico', 'El sensor COR-001 registró 18.74 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:31:22', NULL),
(11385, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:31:27', NULL),
(11386, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:31:27', NULL),
(11387, 1, 3, 18.76, 15.00, 'critico', 'El sensor COR-001 registró 18.76 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:31:27', NULL),
(11388, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:31:32', NULL),
(11389, 1, 2, 11.98, 7.00, 'critico', 'El sensor VIB-001 registró 11.98 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:31:32', NULL),
(11390, 1, 3, 18.48, 15.00, 'critico', 'El sensor COR-001 registró 18.48 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:31:32', NULL),
(11391, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:31:39', NULL),
(11392, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:31:39', NULL),
(11393, 1, 3, 17.89, 15.00, 'advertencia', 'El sensor COR-001 registró 17.89 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:31:39', NULL),
(11394, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:31:42', NULL),
(11395, 1, 2, 11.83, 7.00, 'critico', 'El sensor VIB-001 registró 11.83 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:31:42', NULL),
(11396, 1, 3, 17.52, 15.00, 'advertencia', 'El sensor COR-001 registró 17.52 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:31:42', NULL),
(11397, 1, 1, 99.06, 80.00, 'critico', 'El sensor TEMP-001 registró 99.06 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:31:47', NULL),
(11398, 1, 2, 12.00, 7.00, 'critico', 'El sensor VIB-001 registró 12 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:31:47', NULL),
(11399, 1, 3, 17.81, 15.00, 'advertencia', 'El sensor COR-001 registró 17.81 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:31:47', NULL),
(11400, 1, 1, 99.84, 80.00, 'critico', 'El sensor TEMP-001 registró 99.84 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:31:52', NULL),
(11401, 1, 2, 11.90, 7.00, 'critico', 'El sensor VIB-001 registró 11.9 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:31:52', NULL),
(11402, 1, 3, 17.93, 15.00, 'advertencia', 'El sensor COR-001 registró 17.93 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:31:52', NULL),
(11403, 1, 1, 100.00, 80.00, 'critico', 'El sensor TEMP-001 registró 100 °C. Umbral permitido: 80 °C.', 'abierta', NULL, '2026-12-12 02:31:57', NULL),
(11404, 1, 2, 11.88, 7.00, 'critico', 'El sensor VIB-001 registró 11.88 mm/s. Umbral permitido: 7 mm/s.', 'abierta', NULL, '2026-12-12 02:31:57', NULL),
(11405, 1, 3, 17.90, 15.00, 'advertencia', 'El sensor COR-001 registró 17.9 A. Umbral permitido: 15 A.', 'abierta', NULL, '2026-12-12 02:31:57', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `disponibilidad`
--

CREATE TABLE `disponibilidad` (
  `id` int(11) NOT NULL,
  `equipo_id` int(11) NOT NULL,
  `estado` enum('funcionando','detenido') NOT NULL,
  `inicio` datetime NOT NULL,
  `fin` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `disponibilidad`
--

INSERT INTO `disponibilidad` (`id`, `equipo_id`, `estado`, `inicio`, `fin`) VALUES
(1, 2, 'funcionando', '2026-12-07 00:01:00', '2026-12-07 00:02:00'),
(2, 1, 'funcionando', '2026-12-07 03:00:00', '2026-12-07 04:01:00'),
(3, 1, 'detenido', '2026-12-07 04:01:00', '2026-12-07 04:07:00'),
(4, 1, 'funcionando', '2026-12-07 04:08:00', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `equipos`
--

CREATE TABLE `equipos` (
  `id` int(11) NOT NULL,
  `codigo` varchar(30) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `ubicacion` varchar(150) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` enum('operativo','advertencia','critico','mantenimiento') DEFAULT 'operativo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `equipos`
--

INSERT INTO `equipos` (`id`, `codigo`, `nombre`, `ubicacion`, `descripcion`, `estado`, `fecha_registro`) VALUES
(1, 'EQ-001', 'Motor Industrial 01', 'Planta A', 'Motor eléctrico principal', 'operativo', '2026-11-30 02:18:57'),
(2, 'EQ-002', 'Compresor Industrial 01', 'Planta B', 'Compresor de aire', 'operativo', '2026-11-30 02:18:57'),
(3, 'EQ-003', 'Bomba Hidráulica 01', 'Planta A', 'Sistema de bombeo industrial', 'operativo', '2026-11-30 02:18:57');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mantenimientos`
--

CREATE TABLE `mantenimientos` (
  `id` int(11) NOT NULL,
  `equipo_id` int(11) NOT NULL,
  `alerta_id` int(11) DEFAULT NULL,
  `tecnico_id` int(11) NOT NULL,
  `tipo` enum('preventivo','correctivo','predictivo') NOT NULL,
  `descripcion` text NOT NULL,
  `solucion` text DEFAULT NULL,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `mantenimientos`
--

INSERT INTO `mantenimientos` (`id`, `equipo_id`, `alerta_id`, `tecnico_id`, `tipo`, `descripcion`, `solucion`, `fecha_inicio`, `fecha_fin`) VALUES
(1, 1, NULL, 3, 'predictivo', 'Inspección predictiva del motor industrial mediante el análisis de temperatura, vibración y corriente para detectar posibles anomalías y prevenir fallas.', 'Se realizó una inspección predictiva del motor industrial. Se verificaron los niveles de temperatura, vibración y corriente. Se comprobó el funcionamiento del equipo y no se identificaron anomalías que requieran una intervención correctiva.', '2026-12-06 21:42:28', '2026-12-06 21:43:38'),
(2, 1, 4, 3, 'predictivo', 'Inspección predictiva por temperatura crítica de 100 °C. Revisar el sistema de refrigeración, las condiciones de operación y los componentes del motor para identificar la causa del sobrecalentamiento.', 'Se realizó una inspección predictiva del motor industrial debido a la temperatura crítica de 100 °C. Se revisó el sistema de refrigeración, las condiciones de operación y los componentes principales. Se efectuaron las verificaciones necesarias para identificar la causa del sobrecalentamiento y prevenir futuras fallas.', '2026-12-06 21:54:16', '2026-12-06 21:55:03');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sensores`
--

CREATE TABLE `sensores` (
  `id` int(11) NOT NULL,
  `equipo_id` int(11) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `tipo` enum('temperatura','vibracion','corriente') NOT NULL,
  `unidad` varchar(20) NOT NULL,
  `umbral` decimal(10,2) NOT NULL,
  `persistencia` int(11) DEFAULT 2,
  `estado` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `sensores`
--

INSERT INTO `sensores` (`id`, `equipo_id`, `codigo`, `tipo`, `unidad`, `umbral`, `persistencia`, `estado`) VALUES
(1, 1, 'TEMP-001', 'temperatura', '°C', 80.00, 2, 1),
(2, 1, 'VIB-001', 'vibracion', 'mm/s', 7.00, 2, 1),
(3, 1, 'COR-001', 'corriente', 'A', 15.00, 2, 1),
(4, 2, 'TEMP-002', 'temperatura', '°C', 80.00, 2, 1),
(5, 3, 'VIB-002', 'vibracion', 'mm/s', 7.00, 2, 1),
(6, 3, 'TEMP-003', 'temperatura', '°C', 80.00, 2, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(120) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('administrador','supervisor','tecnico','operador') NOT NULL DEFAULT 'operador',
  `estado` tinyint(1) DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `correo`, `password`, `rol`, `estado`, `creado_en`) VALUES
(1, 'Rodrigo Camargo', 'rodrigocamargojcx@gmail.com', '$2y$10$tIKoFP6RbdwAKV3YP6spSuEWqc/obmkNCYxLIwJOQr6B5L06S97Fi', 'administrador', 1, '2026-11-30 03:00:54'),
(2, 'Geremi Buquich', 'geremibuquich@gmail.com', '$2y$10$.vBdKPgF4kogKNurTBGNV.6P/3tuA6NDA3cfDTNWNR3bZ8r6SKRt6', 'supervisor', 1, '2026-11-30 03:14:27'),
(3, 'Richard Bravo', 'richardbravo@gmail.com', '$2y$10$kBDx4h61VcKil.wMqgpJXuG4PXtXC72ZXy/BfuqPmhRoaUqotlixq', 'tecnico', 1, '2026-11-30 03:15:57'),
(4, 'Operador', 'operadorcortez@gmail.com', '$2y$10$CZaGazDXqnKlL.cMcmj9aOBhNjPYglstNEccUqjLx7K3579NzLyry', 'operador', 1, '2026-11-30 03:16:45');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `alertas`
--
ALTER TABLE `alertas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `equipo_id` (`equipo_id`),
  ADD KEY `sensor_id` (`sensor_id`);

--
-- Indices de la tabla `disponibilidad`
--
ALTER TABLE `disponibilidad`
  ADD PRIMARY KEY (`id`),
  ADD KEY `equipo_id` (`equipo_id`);

--
-- Indices de la tabla `equipos`
--
ALTER TABLE `equipos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`);

--
-- Indices de la tabla `mantenimientos`
--
ALTER TABLE `mantenimientos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `equipo_id` (`equipo_id`),
  ADD KEY `alerta_id` (`alerta_id`),
  ADD KEY `tecnico_id` (`tecnico_id`);

--
-- Indices de la tabla `sensores`
--
ALTER TABLE `sensores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD KEY `equipo_id` (`equipo_id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `alertas`
--
ALTER TABLE `alertas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11406;

--
-- AUTO_INCREMENT de la tabla `disponibilidad`
--
ALTER TABLE `disponibilidad`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `equipos`
--
ALTER TABLE `equipos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `mantenimientos`
--
ALTER TABLE `mantenimientos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `sensores`
--
ALTER TABLE `sensores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `alertas`
--
ALTER TABLE `alertas`
  ADD CONSTRAINT `alertas_ibfk_1` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`),
  ADD CONSTRAINT `alertas_ibfk_2` FOREIGN KEY (`sensor_id`) REFERENCES `sensores` (`id`);

--
-- Filtros para la tabla `disponibilidad`
--
ALTER TABLE `disponibilidad`
  ADD CONSTRAINT `disponibilidad_ibfk_1` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`);

--
-- Filtros para la tabla `mantenimientos`
--
ALTER TABLE `mantenimientos`
  ADD CONSTRAINT `mantenimientos_ibfk_1` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`),
  ADD CONSTRAINT `mantenimientos_ibfk_2` FOREIGN KEY (`alerta_id`) REFERENCES `alertas` (`id`),
  ADD CONSTRAINT `mantenimientos_ibfk_3` FOREIGN KEY (`tecnico_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `sensores`
--
ALTER TABLE `sensores`
  ADD CONSTRAINT `sensores_ibfk_1` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
