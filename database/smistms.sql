-- =====================================================================
--  SISTEMA DE INSCRIPCIÓN Y MATRICULACIÓN - ISTMS
--  Instituto Superior Tecnológico Mariano Samaniego
--  Base de datos: smistms (MariaDB 10.4 o superior)
--
--  Este script se puede ejecutar:
--   * sobre una base smistms existente (agrega solo lo que falta), o
--   * en un servidor sin la base (la crea con sus catálogos).
--  Se puede ejecutar varias veces sin duplicar datos.
--
--  También lo ejecuta automáticamente config/conexion.php la primera vez.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '-05:00';

CREATE DATABASE IF NOT EXISTS `smistms` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `smistms`;

-- ---------------------------------------------------------------------
-- 1. TABLAS ORIGINALES DE smistms (solo se crean si no existen)
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `pais` (
  `id_pais` int(11) NOT NULL,
  `nombre_pais` varchar(50) NOT NULL,
  PRIMARY KEY (`id_pais`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `provincia` (
  `id_provincia` int(10) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  PRIMARY KEY (`id_provincia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `cantones` (
  `id_canton` int(11) NOT NULL,
  `canton` varchar(50) NOT NULL,
  `id_provincia` int(10) NOT NULL,
  PRIMARY KEY (`id_canton`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `periodo` (
  `id_periodo` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_periodo` varchar(50) NOT NULL,
  PRIMARY KEY (`id_periodo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `periodo_academico` (
  `id_periodoac` int(10) NOT NULL AUTO_INCREMENT,
  `nombre_periac` varchar(255) NOT NULL,
  `orden` int(2) NOT NULL DEFAULT 0,
  `fl_primero` date DEFAULT NULL,
  `fl_segundo` date DEFAULT NULL,
  `fl_supletorio` date DEFAULT NULL,
  `activo` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'INACTIVO',
  `activo_eval` varchar(10) NOT NULL DEFAULT 'INACTIVO',
  `listarficheros` int(1) NOT NULL DEFAULT 1,
  `f_inicio` date DEFAULT NULL,
  `f_fin` date DEFAULT NULL,
  PRIMARY KEY (`id_periodoac`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `especialidad` (
  `id_especialidad` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(250) NOT NULL,
  `coordinador` varchar(50) NOT NULL,
  `costo` decimal(10,2) NOT NULL,
  `dt` timestamp NOT NULL DEFAULT current_timestamp(),
  `vigente` varchar(2) NOT NULL DEFAULT 'SI',
  `id_docente` int(11) NOT NULL DEFAULT 0,
  `titulo_otorga` varchar(100) NOT NULL,
  PRIMARY KEY (`id_especialidad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `asignatura` (
  `id_asignatura` int(11) NOT NULL AUTO_INCREMENT,
  `prerequisito` int(11) NOT NULL DEFAULT 0,
  `id_periodo` int(11) NOT NULL,
  `id_especialidad` int(11) NOT NULL,
  `nombre_asig` varchar(150) NOT NULL,
  `horas_semanales` int(50) NOT NULL,
  `horas_total` varchar(50) DEFAULT NULL,
  `creditos` varchar(50) DEFAULT NULL,
  `costo_asignatura` float(10,2) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `dt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_asignatura`),
  KEY `R_periodo` (`id_periodo`),
  KEY `R_especialidad` (`id_especialidad`),
  CONSTRAINT `R_especialidad` FOREIGN KEY (`id_especialidad`) REFERENCES `especialidad` (`id_especialidad`),
  CONSTRAINT `R_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodo` (`id_periodo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `estudiante` (
  `id_estudiante` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_1` varchar(50) NOT NULL,
  `nombre_2` varchar(50) NOT NULL,
  `apellido_1` varchar(50) NOT NULL,
  `apellido_2` varchar(50) NOT NULL,
  `genero` varchar(50) NOT NULL,
  `tipo_documento` varchar(50) NOT NULL,
  `numero_documento` varchar(50) NOT NULL,
  `clave` varchar(200) NOT NULL,
  `fecha_nacimento` date NOT NULL,
  `id_pais` int(11) NOT NULL,
  `id_provincia` int(11) NOT NULL,
  `id_canton` int(10) NOT NULL,
  `direccion` varchar(250) NOT NULL,
  `telefono_fijo` varchar(20) NOT NULL,
  `telefono_celular` varchar(30) NOT NULL,
  `correo` varchar(64) NOT NULL,
  `correo_institucional` varchar(250) NOT NULL,
  `telefono_referencia` varchar(20) NOT NULL,
  `nombre_referencia` varchar(50) NOT NULL,
  `parentesco` varchar(50) NOT NULL,
  `referencia_direccion` varchar(64) NOT NULL,
  `celular_referencia` varchar(20) NOT NULL,
  `dt` timestamp NOT NULL DEFAULT current_timestamp(),
  `imagen` varchar(255) DEFAULT 'assets/fotos_perfil/user.png',
  `codigo_estudiante` bigint(11) NOT NULL,
  PRIMARY KEY (`id_estudiante`),
  UNIQUE KEY `INDICES` (`numero_documento`),
  UNIQUE KEY `codigo_estudiante` (`codigo_estudiante`),
  KEY `R_canton` (`id_canton`),
  KEY `R_pais` (`id_pais`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `inscripciones` (
  `id_inscipcion` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_1` varchar(50) NOT NULL,
  `nombre_2` varchar(50) NOT NULL,
  `apellido_1` varchar(50) NOT NULL,
  `apellido_2` varchar(50) NOT NULL,
  `genero` varchar(50) NOT NULL,
  `tipo_documento` varchar(50) NOT NULL,
  `numero_documento` varchar(50) NOT NULL,
  `clave` varchar(200) NOT NULL,
  `fecha_nacimento` date NOT NULL,
  `id_pais` int(11) NOT NULL,
  `id_provincia` int(11) NOT NULL,
  `id_canton` int(10) NOT NULL,
  `direccion` varchar(250) NOT NULL,
  `telefono_fijo` varchar(20) NOT NULL,
  `telefono_celular` varchar(30) NOT NULL,
  `correo` varchar(64) NOT NULL,
  `correo_institucional` varchar(250) NOT NULL,
  `telefono_referencia` varchar(20) NOT NULL,
  `nombre_referencia` varchar(50) NOT NULL,
  `parentesco` varchar(50) NOT NULL,
  `referencia_direccion` varchar(64) NOT NULL,
  `celular_referencia` varchar(20) NOT NULL,
  `dt` timestamp NOT NULL DEFAULT current_timestamp(),
  `imagen` varchar(255) DEFAULT 'assets/fotos_perfil/user.png',
  PRIMARY KEY (`id_inscipcion`),
  UNIQUE KEY `INDICES` (`numero_documento`),
  KEY `R_canton` (`id_canton`),
  KEY `R_pais` (`id_pais`),
  KEY `id_provincia` (`id_provincia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `matricula` (
  `id_matricula` int(10) NOT NULL AUTO_INCREMENT,
  `id_estudiante` int(10) NOT NULL,
  `id_especialidad` int(10) NOT NULL,
  `id_periodoac` int(10) NOT NULL,
  `beca` float(10,2) NOT NULL DEFAULT 0.00,
  `fecha_matricula` date NOT NULL,
  `total_pagar` float(10,2) DEFAULT NULL,
  `retirado` varchar(2) NOT NULL DEFAULT 'NO',
  `f_retiro` varchar(10) DEFAULT NULL,
  `observacion` varchar(500) DEFAULT ' ',
  `FA` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_matricula`),
  KEY `R_estudiante` (`id_estudiante`),
  KEY `R_especialidad` (`id_especialidad`),
  KEY `R_periodo_academico` (`id_periodoac`),
  CONSTRAINT `R_estudiante` FOREIGN KEY (`id_estudiante`) REFERENCES `estudiante` (`id_estudiante`),
  CONSTRAINT `R_periodo_academico` FOREIGN KEY (`id_periodoac`) REFERENCES `periodo_academico` (`id_periodoac`),
  CONSTRAINT `fk_matricula_id_especialidad` FOREIGN KEY (`id_especialidad`) REFERENCES `especialidad` (`id_especialidad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `detalle_matricula` (
  `id_detalle_matricula` int(50) NOT NULL AUTO_INCREMENT,
  `id_estudiante` int(10) NOT NULL,
  `id_matricula` int(10) NOT NULL,
  `id_especialidad` int(10) NOT NULL,
  `id_periodoac` int(10) NOT NULL,
  `id_asignatura` int(10) NOT NULL,
  `id_periodo` int(10) NOT NULL,
  `fecha_matricula` date NOT NULL,
  `costo_asignatura` float(10,2) NOT NULL,
  `homologado` varchar(2) NOT NULL DEFAULT 'NO',
  `descrip_homologado` varchar(100) NOT NULL DEFAULT ' ',
  `FA` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `primer_bimestre` float(4,2) DEFAULT 0.00,
  `segundo_bimestre` float(4,2) DEFAULT 0.00,
  `promedio` float(4,2) DEFAULT NULL,
  `equivalencia` varchar(50) DEFAULT NULL,
  `observacion` varchar(50) DEFAULT NULL,
  `supletorio_1` float(4,2) DEFAULT 0.00,
  `supletorio_2` float(4,2) DEFAULT 0.00,
  `equivalencia_supletorio` varchar(50) DEFAULT NULL,
  `promedio_supletorio` float(4,2) DEFAULT NULL,
  `observacion_supletorio` varchar(50) DEFAULT NULL,
  `nota_remedial` float(4,2) DEFAULT 0.00,
  `observacion_remedial` varchar(50) DEFAULT NULL,
  `aprovado` varchar(2) DEFAULT NULL,
  `paralelo` varchar(2) NOT NULL DEFAULT 'A',
  PRIMARY KEY (`id_detalle_matricula`),
  KEY `R_matricula` (`id_matricula`),
  KEY `R_asignatura` (`id_asignatura`),
  CONSTRAINT `R_asignatura` FOREIGN KEY (`id_asignatura`) REFERENCES `asignatura` (`id_asignatura`),
  CONSTRAINT `R_matricula` FOREIGN KEY (`id_matricula`) REFERENCES `matricula` (`id_matricula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 2. CATÁLOGOS
-- ---------------------------------------------------------------------

INSERT IGNORE INTO `provincia` (`id_provincia`, `nombre`) VALUES
(1, 'Loja'), (2, 'Galápagos'), (3, 'Esmeraldas'), (4, 'Manabí'), (5, 'Los Rios'), (6, 'Santa Elena'),
(7, 'Guayas'), (8, 'Santo Domingo de los Tsachilas'), (9, 'El Oro'), (10, 'Azuay'), (11, 'Bolivar'),
(12, 'Cañar'), (13, 'Carchi'), (14, 'Cotopaxi'), (15, 'Chimborazo'), (16, 'Imbabura'), (17, 'Pichincha'),
(18, 'Tungurahua'), (19, 'Morona Santiago'), (20, 'Napo'), (21, 'Orellana'), (22, 'Pastaza'),
(23, 'Sucumbios'), (24, 'Zamora Chinchipe');

-- Cantones: lista oficial de los 221 cantones, respetando el id de cada provincia.
-- Reemplaza la lista parcial anterior (en smistms ningún estudiante tenía cantón asignado).
INSERT INTO `cantones` (`id_canton`, `canton`, `id_provincia`) VALUES
(1, 'CALVAS', 1),
(2, 'CATAMAYO', 1),
(3, 'CELICA', 1),
(4, 'CHAGUARPAMBA', 1),
(5, 'ESPÍNDOLA', 1),
(6, 'GONZANAMÁ', 1),
(7, 'LOJA', 1),
(8, 'MACARÁ', 1),
(9, 'OLMEDO', 1),
(10, 'PALTAS', 1),
(11, 'PINDAL', 1),
(12, 'PUYANGO', 1),
(13, 'QUILANGA', 1),
(14, 'SARAGURO', 1),
(15, 'SOZORANGA', 1),
(16, 'ZAPOTILLO', 1),
(17, 'SAN CRISTÓBAL', 2),
(18, 'ISABELA', 2),
(19, 'SANTA CRUZ', 2),
(20, 'ESMERALDAS', 3),
(21, 'ELOY ALFARO', 3),
(22, 'MUISNE', 3),
(23, 'QUININDÉ', 3),
(24, 'SAN LORENZO', 3),
(25, 'ATACAMES', 3),
(26, 'RIOVERDE', 3),
(27, 'PORTOVIEJO', 4),
(28, 'BOLÍVAR', 4),
(29, 'CHONE', 4),
(30, 'EL CARMEN', 4),
(31, 'FLAVIO ALFARO', 4),
(32, 'JIPIJAPA', 4),
(33, 'JUNÍN', 4),
(34, 'MANTA', 4),
(35, 'MONTECRISTI', 4),
(36, 'PAJÁN', 4),
(37, 'PICHINCHA', 4),
(38, 'ROCAFUERTE', 4),
(39, 'SANTA ANA', 4),
(40, 'SUCRE', 4),
(41, 'TOSAGUA', 4),
(42, '24 DE MAYO', 4),
(43, 'PEDERNALES', 4),
(44, 'OLMEDO', 4),
(45, 'PUERTO LÓPEZ', 4),
(46, 'JAMA', 4),
(47, 'JARAMIJÓ', 4),
(48, 'SAN VICENTE', 4),
(49, 'BABAHOYO', 5),
(50, 'BABA', 5),
(51, 'MONTALVO', 5),
(52, 'PUEBLOVIEJO', 5),
(53, 'QUEVEDO', 5),
(54, 'URDANETA', 5),
(55, 'VENTANAS', 5),
(56, 'VINCES', 5),
(57, 'PALENQUE', 5),
(58, 'BUENA FE', 5),
(59, 'VALENCIA', 5),
(60, 'MOCACHE', 5),
(61, 'QUINSALOMA', 5),
(62, 'SANTA ELENA', 6),
(63, 'LA LIBERTAD', 6),
(64, 'SALINAS', 6),
(65, 'GUAYAQUIL', 7),
(66, 'ALFREDO BAQUERIZO MORENO', 7),
(67, 'BALAO', 7),
(68, 'BALZAR', 7),
(69, 'COLIMES', 7),
(70, 'DAULE', 7),
(71, 'DURÁN', 7),
(72, 'EL EMPALME', 7),
(73, 'EL TRIUNFO', 7),
(74, 'MILAGRO', 7),
(75, 'NARANJAL', 7),
(76, 'NARANJITO', 7),
(77, 'PALESTINA', 7),
(78, 'PEDRO CARBO', 7),
(79, 'SAMBORONDÓN', 7),
(80, 'SANTA LUCÍA', 7),
(81, 'SALITRE', 7),
(82, 'SAN JACINTO DE YAGUACHI', 7),
(83, 'PLAYAS', 7),
(84, 'SIMÓN BOLÍVAR', 7),
(85, 'CORONEL MARCELINO MARIDUEÑA', 7),
(86, 'LOMAS DE SARGENTILLO', 7),
(87, 'NOBOL', 7),
(88, 'GENERAL ANTONIO ELIZALDE', 7),
(89, 'ISIDRO AYORA', 7),
(90, 'SANTO DOMINGO', 8),
(91, 'LA CONCORDIA', 8),
(92, 'MACHALA', 9),
(93, 'ARENILLAS', 9),
(94, 'ATAHUALPA', 9),
(95, 'BALSAS', 9),
(96, 'CHILLA', 9),
(97, 'EL GUABO', 9),
(98, 'HUAQUILLAS', 9),
(99, 'MARCABELÍ', 9),
(100, 'PASAJE', 9),
(101, 'PIÑAS', 9),
(102, 'PORTOVELO', 9),
(103, 'SANTA ROSA', 9),
(104, 'ZARUMA', 9),
(105, 'LAS LAJAS', 9),
(106, 'CUENCA', 10),
(107, 'GIRÓN', 10),
(108, 'GUALACEO', 10),
(109, 'NABÓN', 10),
(110, 'PAUTE', 10),
(111, 'PUCARÁ', 10),
(112, 'SAN FERNANDO', 10),
(113, 'SANTA ISABEL', 10),
(114, 'SIGSIG', 10),
(115, 'OÑA', 10),
(116, 'CHORDELEG', 10),
(117, 'EL PAN', 10),
(118, 'SEVILLA DE ORO', 10),
(119, 'GUACHAPALA', 10),
(120, 'CAMILO PONCE ENRÍQUEZ', 10),
(121, 'GUARANDA', 11),
(122, 'CHILLANES', 11),
(123, 'CHIMBO', 11),
(124, 'ECHEANDÍA', 11),
(125, 'SAN MIGUEL', 11),
(126, 'CALUMA', 11),
(127, 'LAS NAVES', 11),
(128, 'AZOGUES', 12),
(129, 'BIBLIÁN', 12),
(130, 'CAÑAR', 12),
(131, 'LA TRONCAL', 12),
(132, 'EL TAMBO', 12),
(133, 'DÉLEG', 12),
(134, 'SUSCAL', 12),
(135, 'TULCÁN', 13),
(136, 'BOLÍVAR', 13),
(137, 'ESPEJO', 13),
(138, 'MIRA', 13),
(139, 'MONTÚFAR', 13),
(140, 'SAN PEDRO DE HUACA', 13),
(141, 'LATACUNGA', 14),
(142, 'LA MANÁ', 14),
(143, 'PANGUA', 14),
(144, 'PUJILÍ', 14),
(145, 'SALCEDO', 14),
(146, 'SAQUISILÍ', 14),
(147, 'SIGCHOS', 14),
(148, 'RIOBAMBA', 15),
(149, 'ALAUSÍ', 15),
(150, 'COLTA', 15),
(151, 'CHAMBO', 15),
(152, 'CHUNCHI', 15),
(153, 'GUAMOTE', 15),
(154, 'GUANO', 15),
(155, 'PALLATANGA', 15),
(156, 'PENIPE', 15),
(157, 'CUMANDÁ', 15),
(158, 'IBARRA', 16),
(159, 'ANTONIO ANTE', 16),
(160, 'COTACACHI', 16),
(161, 'OTAVALO', 16),
(162, 'PIMAMPIRO', 16),
(163, 'SAN MIGUEL DE URCUQUÍ', 16),
(164, 'QUITO', 17),
(165, 'CAYAMBE', 17),
(166, 'MEJÍA', 17),
(167, 'PEDRO MONCAYO', 17),
(168, 'RUMIÑAHUI', 17),
(169, 'SAN MIGUEL DE LOS BANCOS', 17),
(170, 'PEDRO VICENTE MALDONADO', 17),
(171, 'PUERTO QUITO', 17),
(172, 'AMBATO', 18),
(173, 'BAÑOS DE AGUA SANTA', 18),
(174, 'CEVALLOS', 18),
(175, 'MOCHA', 18),
(176, 'PATATE', 18),
(177, 'QUERO', 18),
(178, 'SAN PEDRO DE PELILEO', 18),
(179, 'SANTIAGO DE PÍLLARO', 18),
(180, 'TISALEO', 18),
(181, 'MORONA', 19),
(182, 'GUALAQUIZA', 19),
(183, 'LIMÓN INDANZA', 19),
(184, 'PALORA', 19),
(185, 'SANTIAGO', 19),
(186, 'SUCÚA', 19),
(187, 'HUAMBOYA', 19),
(188, 'SAN JUAN BOSCO', 19),
(189, 'TAISHA', 19),
(190, 'LOGROÑO', 19),
(191, 'PABLO SEXTO', 19),
(192, 'TIWINTZA', 19),
(193, 'TENA', 20),
(194, 'ARCHIDONA', 20),
(195, 'EL CHACO', 20),
(196, 'QUIJOS', 20),
(197, 'CARLOS JULIO AROSEMENA TOLA', 20),
(198, 'FRANCISCO DE ORELLANA', 21),
(199, 'AGUARICO', 21),
(200, 'LA JOYA DE LOS SACHAS', 21),
(201, 'LORETO', 21),
(202, 'PASTAZA', 22),
(203, 'MERA', 22),
(204, 'SANTA CLARA', 22),
(205, 'ARAJUNO', 22),
(206, 'LAGO AGRIO', 23),
(207, 'GONZALO PIZARRO', 23),
(208, 'PUTUMAYO', 23),
(209, 'SHUSHUFINDI', 23),
(210, 'SUCUMBÍOS', 23),
(211, 'CASCALES', 23),
(212, 'CUYABENO', 23),
(213, 'ZAMORA', 24),
(214, 'CHINCHIPE', 24),
(215, 'NANGARITZA', 24),
(216, 'YACUAMBI', 24),
(217, 'YANTZAZA', 24),
(218, 'EL PANGUI', 24),
(219, 'CENTINELA DEL CÓNDOR', 24),
(220, 'PALANDA', 24),
(221, 'PAQUISHA', 24)
ON DUPLICATE KEY UPDATE `canton` = VALUES(`canton`), `id_provincia` = VALUES(`id_provincia`);

-- Ids antiguos que ya no existen en la lista oficial (solo si nadie los usa)
DELETE FROM `cantones`
 WHERE `id_canton` > 221
   AND `id_canton` NOT IN (SELECT `id_canton` FROM `inscripciones` WHERE `id_canton` IS NOT NULL)
   AND `id_canton` NOT IN (SELECT `id_canton` FROM `estudiante` WHERE `id_canton` IS NOT NULL);

ALTER TABLE `cantones` ADD KEY IF NOT EXISTS `idx_canton_provincia` (`id_provincia`);

-- Especialidades, niveles (períodos), países y asignaturas del ISTMS (solo si faltan)
INSERT IGNORE INTO `especialidad` (`id_especialidad`, `nombre`, `coordinador`, `costo`, `dt`, `vigente`, `id_docente`, `titulo_otorga`) VALUES (1,'DESARROLLO DE SOFTWARE','ELÍAS REYES NAVARRO',350.00,'2021-03-25 16:31:39','SI',27,'TECNOLOGÍA SUPERIOR'),
(2,'ADMINISTRACION','DIANA CASTRO SILVA',350.00,'2021-03-25 16:37:54','SI',20,'TECNOLOGÍA SUPERIOR'),
(3,'MECÁNICA AUTOMOTRIZ','ESTEBAN SILVA MOLINA',350.00,'2021-04-27 00:56:26','SI',60,'TECNOLOGÍA SUPERIOR'),
(4,'ELECTRICIDAD','VICTOR MEDINA RIVERA',350.00,'2021-04-29 00:56:07','SI',4,'TECNOLOGÍA SUPERIOR'),
(11,'ENFERMERIA','MARTINA RÍOS DURÁN',550.00,'2022-06-09 00:54:45','SI',33,'TÉCNICO SUPERIOR'),
(12,'DESARROLLO DE SOFTWARE APP WEB Y APP MOVILES','ELÍAS REYES NAVARRO',350.00,'2023-05-08 13:26:51','SI',27,'TECNOLOGÍA SUPERIOR'),
(13,'EDUCACIÓN BÁSICA','JULIETA SILVA ACOSTA',550.00,'2023-05-11 15:57:10','SI',41,'TECNOLOGÍA SUPERIOR'),
(14,'ADMINISTRACION CONTABILIDAD TRIBUTARIA Y EMPRENDIMIENTO','DIANA CASTRO SILVA',350.00,'2023-05-15 22:49:22','SI',20,'TECNOLOGÍA SUPERIOR'),
(15,'ACCION PASTORAL','ÁLVARO MORALES RIVERA',350.00,'2026-03-24 15:27:04','SI',76,'TECNOLOGÍA SUPERIOR');
INSERT IGNORE INTO `periodo` (`id_periodo`, `nombre_periodo`) VALUES (1,'1er PERIODO'),
(2,'2do PERIODO'),
(3,'3er PERIODO'),
(4,'4to PERIODO'),
(5,'5to PERIODO'),
(14,'6to PERIODO');
INSERT IGNORE INTO `pais` (`id_pais`, `nombre_pais`) VALUES (1,'Ecuador'),
(2,'PERÚ'),
(3,'Colombia'),
(4,'Venezuela'),
(5,'ESTADOS UNIDOS DE AMERICA');
INSERT IGNORE INTO `asignatura` (`id_asignatura`, `prerequisito`, `id_periodo`, `id_especialidad`, `nombre_asig`, `horas_semanales`, `horas_total`, `creditos`, `costo_asignatura`, `codigo`, `dt`) VALUES (5,0,1,1,'FUNDAMENTOS INFORMÁTICOS',5,'85','1.9',36.70,'108DWM','2021-04-29 00:57:23'),
(6,0,1,1,'PROGRAMACIÓN ESTRUCTURADA',5,'85','1.9',36.70,'102DS','2021-04-29 00:59:01'),
(7,0,1,1,'INGLÉS I',4,'68','1.5',36.70,'103DS','2021-04-29 01:00:16'),
(8,0,1,1,'MATEMÁTICAS DISCRETAS',4,'68','1.5',36.70,'104DS','2021-04-29 01:01:45'),
(9,0,1,1,'OFIMÁTICA',4,'68','1.5',36.70,'105DS','2021-04-29 01:02:30'),
(10,0,1,1,'COMUNICACIÓN ORAL ESCRITA E INVESTIGATIVA',3,'51','1.2',36.50,'106DS','2021-04-29 01:04:27'),
(11,0,2,1,'REALIDAD SOCIOECONÓMICA CULTURAL Y ECOLÓGICA',3,'57','1.2',36.50,'109DS','2021-05-02 00:26:00'),
(12,6,2,1,'PROGRAMACIÓN ORIENTADA A OBJETOS',5,'85','1.9',36.70,'101-2DS','2021-05-02 00:27:04'),
(13,7,2,1,'INGLÉS II',4,'68','1.5',36.70,'103-2DS','2021-05-02 00:28:06'),
(14,8,2,1,'CÁLCULO',4,'68','1.5',36.70,'104-2DS','2021-05-02 00:28:51'),
(15,0,2,1,'ADMINISTRACIÓN DE EMPRESAS',4,'68','1.5',36.70,'108DS','2021-05-02 00:29:48'),
(16,0,2,1,'ARQUITECTURA DE COMPUTADORES',5,'85','1.2',36.70,'107DS','2021-05-02 00:31:10'),
(23,0,4,1,'FUNDAMENTOS DE BASE DE DATOS',4,'76','2',36.70,'116DS','2021-05-02 00:49:38'),
(24,0,4,1,'REDES DE COMPUTADORES',5,'85','1.9',36.70,'115DS','2021-05-02 00:50:47'),
(29,23,5,1,'BASE DE DATOS AVANZADA',4,'68','1.9',36.70,'116-5DS','2021-05-02 01:02:22'),
(30,24,5,1,'ADMINISTRACIÓN DE REDES TCP/IP',4,'68','1.5',36.70,'115-5DS','2021-05-02 01:03:29'),
(31,0,5,1,'DESARROLLO DE SISTEMAS DE INFORMACIÓN',4,'68','1.5',36.70,'119DS','2021-05-02 01:04:38'),
(32,0,5,1,'DESARROLLO WEB',4,'68','1.5',36.70,'120DS','2021-05-02 01:05:35'),
(33,0,5,1,'GESTIÓN DE PROYECTOS INFORMÁTICOS',5,'85','1.9',36.70,'122DS','2021-05-02 01:08:17'),
(34,0,5,1,'AUDITORIA INFORMÁTICA',4,'68','1.5',36.50,'121DS','2021-05-02 01:09:16'),
(35,0,1,2,'ADMINISTRACIÓN I',5,'90','1.9',36.70,'101A','2021-05-02 01:16:09'),
(36,0,1,2,'CONTABILIDAD I',5,'90','1.9',36.70,'102A','2021-05-02 01:17:04'),
(37,0,1,2,'INGLÉS I',4,'72','1.5',36.70,'103A','2021-05-02 01:18:07'),
(38,0,1,2,'MATEMÁTICAS',4,'72','1.5',36.70,'104A','2021-05-02 01:18:52'),
(39,0,1,2,'OFIMÁTICA',4,'72','1.5',36.70,'105A','2021-05-02 01:19:56'),
(40,0,1,2,'COMUNICACIÓN ORAL ESCRITA E INVESTIGATIVA',3,'54','1.2',36.50,'106A','2021-05-02 01:20:43'),
(41,0,2,2,'REALIDAD SOCIOECONÓMICA CULTURAL Y ECOLÓGICA',3,'51','1.2',36.50,'108A','2021-05-05 01:12:47'),
(42,35,2,2,'ADMINISTRACIÓN II',5,'85','1.9',36.70,'101-2A','2021-05-05 01:13:29'),
(43,37,2,2,'INGLÉS II',4,'68','1.5',36.70,'103-2A','2021-05-05 01:14:04'),
(44,38,2,2,'CÁLCULO',4,'68','1.5',36.70,'104-2A','2021-05-05 01:14:50'),
(45,0,2,2,'GESTIÓN DEL TALENTO HUMANO',4,'68','1.5',36.70,'107A','2021-05-05 01:16:06'),
(46,36,2,2,'CONTABILIDAD II',5,'85','1.9',36.70,'102-2A','2021-05-05 01:16:46'),
(47,0,3,2,'GESTIÓN EMPRESARIAL',5,'85','1.9',36.70,'109A','2021-05-05 01:22:41'),
(48,0,3,2,'MICROECONOMÍA',4,'68','1.5',36.70,'111A','2021-05-05 01:24:14'),
(49,43,3,2,'INGLÉS III',4,'68','1.5',36.70,'103-3A','2021-05-05 01:24:49'),
(50,0,3,2,'DESARROLLO ORGANIZACIONAL',5,'85','1.9',36.70,'110A','2021-05-05 01:25:46'),
(51,0,3,2,'ESTADÍSTICA ADMINISTRATIVA',4,'68','1.5',36.70,'104-3A','2021-05-05 01:27:42'),
(52,46,3,2,'CONTABILIDAD DE COSTOS',3,'51','1.2',36.50,'102-3A','2021-05-05 01:28:20'),
(53,48,4,2,'MACROECONOMÍA',4,'68','1.5',36.70,'111-4A','2021-05-05 01:32:48'),
(54,0,4,2,'LIDERAZGO Y MOTIVACIÓN',4,'68','1.5',36.70,'114A','2021-05-05 01:33:36'),
(55,49,4,2,'INGLÉS IV',4,'68','1.5',36.70,'103-4A','2021-05-05 01:36:29'),
(56,0,4,2,'FINANZAS',5,'85','1.9',36.70,'113A','2021-05-05 01:37:19'),
(57,0,4,2,'DISEÑO Y EVALUACIÓN DE PROYECTOS',4,'68','1.5',36.70,'116A','2021-05-05 01:38:48'),
(58,0,4,2,'PLAN DE TITULACIÓN',4,'68','1.5',36.50,'117A','2021-05-05 01:39:34'),
(59,0,5,2,'LEGISLACIÓN MERCANTIL Y SOCIETARIA',4,'68','1.5',36.70,'118A','2021-05-05 01:46:56'),
(60,0,5,2,'GERENCIA DE SERVICIOS',4,'68','1.5',36.70,'119A','2021-05-05 01:47:50'),
(61,0,5,2,'PRESUPUESTOS',4,'68','1.5',36.70,'120A','2021-05-05 01:49:43'),
(62,0,5,2,'INVESTIGACIÓN DE MERCADOS',4,'68','1.5',36.70,'121A','2021-05-05 01:50:34'),
(63,0,5,2,'GESTIÓN DE CALIDAD',5,'51','1.2',36.50,'122A','2021-05-05 01:51:20'),
(64,0,5,2,'AUDITORÍA',4,'68','1.5',36.70,'123A','2021-05-05 01:52:55'),
(65,0,1,3,'EXPRESIÓN ORAL Y ESCRITA',2,'36','1.2',36.50,'106-MA','2021-05-07 17:42:05'),
(66,0,1,3,'MATEMÁTICAS',3,'54','1.2',36.70,'105-MA','2021-05-07 17:42:41'),
(67,0,1,3,'MANTENIMIENTO DE MOTORES A GASOLINA',5,'90','1.9',36.70,'101-MA','2021-05-07 17:43:46'),
(68,0,1,3,'TRANSMISIONES',5,'90','1.9',36.70,'102-MA','2021-05-07 17:44:33'),
(69,0,1,3,'MECÁNICA DE MATERIALES',5,'90','1.9',36.70,'103-MA','2021-05-07 17:45:31'),
(70,0,1,3,'ELECTRICIDAD DEL AUTOMÓVIL',5,'90','1.9',36.70,'104-MA','2021-05-07 17:46:20'),
(71,65,2,3,'METODOLOGÍA DE LA INVESTIGACIÓN CIENTÍFICA',2,'32','2',36.50,'112-MA','2021-05-07 18:40:40'),
(72,69,2,3,'FÍSICA',3,'51','1.2',36.70,'113-MA','2021-05-07 18:41:16'),
(73,67,2,3,'MANTENIMIENTO DE MOTORES A DIESEL',5,'85','1.9',36.70,'108-MA','2021-05-07 18:42:20'),
(74,68,2,3,'RECTIFICACIÓN',5,'85','1.9',36.70,'109-MA','2021-05-07 18:42:59'),
(75,0,2,3,'ORGANIZACIÓN DE TALLERES',5,'90','3',36.70,'110-MA','2021-05-07 18:43:39'),
(76,70,2,3,'ELECTRÓNICA APLICADA AL AUTOMÓVIL',5,'85','1.9',36.70,'111-MA','2021-05-07 18:44:35'),
(77,71,3,3,'SEGURIDAD Y SALUD OCUPACIONAL',4,'72','1.5',36.70,'117-MA','2021-05-07 18:49:36'),
(78,72,3,3,'DIBUJO ASISTIDO POR COMPUTADOR',3,'54','1.5',36.70,'118-MA','2021-05-07 18:50:23'),
(79,73,3,3,'REPARACIÓN DE CARROCERÍAS Y ACABADOS',5,'90','1.9',36.70,'114-MA','2021-05-07 18:51:10'),
(80,74,3,3,'SERVOSISTEMAS',5,'90','1.9',36.70,'115-MA','2021-05-07 18:51:56'),
(81,75,3,3,'GESTIÓN DE CALIDAD',3,'54','1.2',36.50,'116-MA','2021-05-07 18:52:41'),
(82,0,3,3,'METROLOGÍA AUTOMOTRIZ',5,'90','1.9',36.70,'119-MA','2021-05-07 18:53:36'),
(83,0,4,3,'REALIDAD NACIONAL Y GEOPOLÍTICA',2,'34','0.8',36.50,'123-MA','2021-05-07 18:59:26'),
(84,79,4,3,'NUEVAS TECNOLOGÍAS AUTOMOTRICES',4,'68','1.5',36.70,'120-MA','2021-05-07 19:00:19'),
(85,80,4,3,'CLIMATIZACIÓN',5,'85','1.9',36.70,'121-MA','2021-05-07 19:01:20'),
(86,81,4,3,'ELECTROTECNIA AUTOMOTRIZ',5,'85','1.9',36.70,'122-MA','2021-05-07 19:02:37'),
(87,82,4,3,'MECÁNICA DE PATIO',5,'85','1.9',36.70,'124-MA','2021-05-07 19:03:16'),
(88,84,5,3,'MAQUINARIA Y EQUIPO PESADO',5,'90','1.9',44.00,'125-MA','2021-05-07 19:09:42'),
(89,85,5,3,'LABORATORIO DE AUTOTRÓNICA',5,'90','1.9',44.00,'126-MA','2021-05-07 19:10:27'),
(90,86,5,3,'GESTIÓN DE LA INNOVACIÓN Y EMPRENDIMIENTO',4,'72','1.5',44.00,'127-MA','2021-05-07 19:13:03'),
(91,87,5,3,'ELECTROMECÁNICA AUTOMOTRIZ',5,'90','1.9',44.00,'128-MA','2021-05-07 19:14:15'),
(125,0,5,1,'Practicas Pre Profesionales III',0,'0','0',0.00,'114-5DS','2021-07-20 15:24:19'),
(126,0,3,2,'Practicas Pre Profesionales I',0,NULL,NULL,0.00,'112A','2021-07-20 15:27:23'),
(127,0,4,2,'Practicas Pre Profesionales II',0,NULL,NULL,0.00,'115A','2021-07-20 15:27:24'),
(129,0,5,2,'Practicas Pre Profesionales III',0,NULL,NULL,0.00,'124A','2021-07-20 15:37:34'),
(130,0,1,3,'VINCULACIÓN CON LA SOCIEDAD',0,'0','0',0.00,'107-MA','2021-07-20 15:41:05'),
(131,0,2,3,'Prácticas Pre Profesionales ',0,NULL,NULL,0.00,'107-2MA','2021-07-20 15:43:00'),
(132,0,3,3,'Prácticas Pre Profesionales ',0,NULL,NULL,0.00,'107-3MA','2021-07-20 15:45:26'),
(133,0,4,3,'Prácticas Pre Profesionales ',0,NULL,NULL,0.00,'107-4MA','2021-07-20 15:46:26'),
(134,0,5,3,'Prácticas Pre Profesionales ',0,NULL,NULL,0.00,'107-5MA','2021-07-20 15:49:44'),
(141,0,4,3,'Ingles I',4,'68','1.5',36.70,'130-MA','2021-07-22 16:33:58'),
(142,141,5,3,'Ingles II',4,'72','1.5',44.00,'131-MA','2021-07-22 16:35:38'),
(148,0,1,11,'MEDIO AMBIENTE Y SALUD',3,'54','1',91.70,'101EF','2022-06-09 01:06:03'),
(149,0,1,11,'FARMACOLOGÍA',5,'72','1,8',91.70,'102EF','2022-06-09 01:07:30'),
(150,0,1,11,'SERVICIO DE ENFERMERÍA',4,'72','1.45',91.70,'103EF','2022-06-09 01:08:56'),
(151,0,1,11,'ANATOMÍA',5,'72','1.81',91.60,'104EF','2022-06-09 01:10:12'),
(152,0,1,11,'ENFERMERÍA BÁSICA',5,'90','1.81',91.60,'105EF','2022-06-09 01:16:29'),
(153,0,1,11,'INGLES I',3,'54','1.2',91.70,'001I-EF','2022-06-09 01:17:24'),
(154,0,2,11,'ÉTICA  Y LEGISLACIÓN',2,'36','2',78.50,'106-EF','2022-09-30 16:06:07'),
(155,149,2,11,'FARMACOLOGÍA CLÍNICA',3,'54','2',78.50,'107-EF','2022-09-30 16:11:02'),
(156,150,2,11,'PROCEDIMIENTOS DE ENFERMERÍA',4,'72','2',78.50,'108-EF','2022-09-30 16:13:27'),
(157,0,2,11,'ENFERMERÍA GERIÁTRICA',4,'72','2',78.50,'109-EF','2022-09-30 16:14:43'),
(158,152,2,11,'ENFERMERÍA FAMILIAR Y COMUNITARIA',5,'90','3',78.50,'110-EF','2022-09-30 16:16:44'),
(159,0,2,11,'ENFER. EN SALUD MENTAL Y PSIQUIÁTRICA',4,'72','3',78.50,'111-EF','2022-09-30 16:24:01'),
(160,0,2,11,'P.P: ENFERMERÍA FAMILIAR Y COMUNITARIA',3,'54','1',0.00,'2P-EF','2022-09-30 16:29:25'),
(161,0,3,11,'EPIDEMIOLOGÍA',3,'54','2',91.50,'112-EF','2022-09-30 16:30:56'),
(162,0,3,11,'CUIDADOS CRÍTICOS Y PALIATIVOS',5,'90','2',91.70,'113-EF','2022-09-30 16:31:52'),
(163,0,3,11,'URGENCIAS Y CATÁSTROFES',4,'72','2',91.70,'114-EF','2022-09-30 16:32:36'),
(164,0,3,11,'INSTRUMENTACIÓN QUIRÚRGICA',5,'90','2',91.70,'115-EF','2022-09-30 16:33:38'),
(165,0,3,11,'COMUNICACIÓN TERAPEUTA',3,'54','2',91.70,'116-EF','2022-09-30 16:34:28'),
(166,158,3,11,'ENFERMERÍA PEDIÁTRICA',5,'90','3',91.70,'117-EF','2022-09-30 16:36:24'),
(167,0,3,11,'P.P: INSTRU. QUIRÚRGICA, CUIDADOS CRÍTICOS Y PALEATIVOS',5,'90','2',0.00,'3P-EF','2022-09-30 16:38:39'),
(168,0,4,11,'VIDA PERSONAL Y  PROFESIÓN ENFERMERA',5,'90','2',91.70,'118-EF','2022-09-30 16:43:38'),
(169,164,4,11,'ENFERMERÍA MÉDICO QUIRÚRGICO',5,'90','3',91.70,'119-EF','2022-09-30 16:53:11'),
(170,159,4,11,'ENFERMERÍA GINECO OBSTETRA',5,'90','3',91.70,'120-EF','2022-09-30 16:55:22'),
(171,0,4,11,'GESTIÓN DE ENFERMERÍA',5,'54','3',91.70,'121-EF','2022-09-30 16:59:45'),
(172,0,4,11,'DISEÑO DE PROYECTOS',5,'126','5',91.50,'122-EF','2022-09-30 17:02:48'),
(173,0,4,11,'PRACTICAS PRE PROFESIONALES: GESTIÓN DE ENFERMERÍA',3,'54','1',91.70,'4P-EF','2022-09-30 17:05:08'),
(174,153,2,11,'Ingles II',3,'54','2',79.00,'I2-EF','2022-10-12 14:13:43'),
(175,0,1,11,'PSC: SERVICIOS DE ENFERMERÍA',3,'54','1',0.00,'1P-EF1','2023-05-03 13:13:07'),
(176,0,1,11,'PSC: MEDIO AMBIENTE Y SALUD',3,'54','1',0.00,'1P-EF2','2023-05-03 13:14:02'),
(185,0,1,13,'EXPRESIÓN ORAL Y ESCRITA',3,'54','3',91.60,'101EB','2023-05-12 02:55:38'),
(186,0,1,13,'SOCIOLOGÍA DE LA EDUCACIÓN',3,'54','3',91.60,'102EB','2023-05-12 02:56:20'),
(187,0,1,13,'NEURO EDUCACIÓN',3,'54','3',91.60,'103EB','2023-05-12 02:57:04'),
(188,0,1,13,'PSICOLOGÍA DEL DESARROLLO',3,'54','3',91.60,'104EB','2023-05-12 02:58:11'),
(189,0,1,13,'OFIMÁTICA',3,'54','3',91.60,'105EB','2023-05-12 02:58:41'),
(190,0,1,13,'INGLES I',3,'54','3',92.00,'01I-EB','2023-05-12 02:59:30'),
(213,0,2,12,'FUNDAMENTOS DE BASE DE DATOS',3,'57','3',27.50,'108DWM','2023-09-21 23:30:52'),
(215,0,2,12,'TÉCNICAS DE ANÁLISIS DE DISEÑO DE SISTEMAS DE INFORMACIÓN',3,'57','3',27.50,'110DWM','2023-09-21 23:32:37'),
(216,0,2,12,'PROGRAMACIÓN ORIENTADA A OBJETOS',3,'57','3',27.50,'111DWM','2023-09-21 23:33:26'),
(218,0,2,12,'PROGRAMACIÓN DE APLICACIONES WEB I',3,'57','3',27.50,'113DWM','2023-09-21 23:35:07'),
(222,0,2,13,'MODELOS PEDAGÓGICOS',3,'54','3',91.60,'106-EB','2023-10-05 16:58:52'),
(223,0,2,13,'DISEÑO CURRICULAR',3,'54','3',91.60,'107-EB','2023-10-05 16:59:41'),
(224,0,2,13,'FUNDAMENTOS DE LA INVESTIGACIÓN',3,'54','3',48.00,'108-EB','2023-10-05 17:00:25'),
(225,0,2,13,'DIDÁCTICA Y PEDAGOGÍA GENERAL',3,'54','3',91.60,'109-EB','2023-10-05 17:01:42'),
(226,0,2,13,'USO DE LAS TIC EN LA EDUCACIÓN',3,'54','2',91.60,'110-EB','2023-10-05 17:02:13'),
(227,190,2,13,'INGLÉS II',3,'54','3',92.00,'02I-EB','2023-10-05 17:02:43'),
(228,0,2,13,'VINCULACIÓN CON LA SOCIEDAD ',3,'48','1',0.00,'VS-EB','2023-10-05 17:03:24'),
(237,213,3,12,'BASE DE DATOS AVANZADA',3,'144','3',31.40,'115DWM','2024-03-14 13:19:29'),
(238,0,3,12,'SISTEMAS DIGITALES',2,'96','2',31.40,'116DWM','2024-03-14 13:20:17'),
(239,215,3,12,'DESARROLLO DE SISTEMAS DE INFORMACIÓN',3,'144','3',31.40,'117DWM','2024-03-14 13:20:55'),
(240,0,3,12,'ADMINISTRACIÓN DE REDES TCP/IP',2,'96','2',31.40,'118DWM','2024-03-14 13:21:55'),
(241,216,3,12,'PROGRAMACIÓN AVANZADA',2,'96','2',31.40,'119DWM','2024-03-14 13:22:40'),
(242,0,3,12,'ENTORNO DE DESARROLLO DE APPS',2,'96','2',31.40,'120DWM','2024-03-14 13:23:32'),
(243,218,3,12,'PROGRAMACIÓN DE APLICACIÓN WEB II',3,'96','2',31.40,'121DWM','2024-03-14 13:24:09'),
(244,0,3,12,'PRACTICAS PREPROFESIONALES',0,'0','0',0.00,'PP-DSWNI','2024-03-14 13:29:05'),
(245,0,3,13,'EVALUACIÓN EDUCATIVA',3,'54','2',110.00,'111-EB','2024-03-14 13:30:02'),
(246,0,3,13,'EDUCACIÓN INCLUSIVA Y NEE',3,'54','2',110.00,'112-EB','2024-03-14 13:30:45'),
(247,0,3,13,'EDUCACIÓN EMOCIONAL Y HABILIDADES BLANDAS',3,'54','2',110.00,'113-EB','2024-03-14 13:31:22'),
(248,0,3,13,'DIDÁCTICA DE LAS MATEMÁTICAS',3,'54','3',110.00,'114-EB','2024-03-14 13:32:13'),
(249,0,3,13,'DIDÁCTICA DE LA LENGUA Y LITERATURA',3,'54','3',110.00,'115-EB','2024-03-14 13:32:41'),
(250,0,3,13,'PRÁCTICAS PREPROFESIONALES',0,'144','3',0.00,'PP-EB-I','2024-03-14 13:33:16'),
(251,0,4,13,'LEGISLACIÓN EDUCATIVA',3,'54','2',110.00,'116-EB','2024-09-16 14:05:27'),
(252,0,4,13,'GESTIÓN Y CALIDAD EDUCATIVA',3,'54','2',110.00,'117-EB','2024-09-16 14:06:09'),
(253,0,4,13,'TRABAJO DE TITULACIÓN ',5,'90','5',110.00,'118-EB','2024-09-16 14:08:11'),
(254,0,4,13,'DIDÁCTICA DE LAS CIENCIAS NATURALES',3,'54','2',110.00,'119-EB','2024-09-16 14:08:47'),
(255,0,4,13,'DIDÁCTICA DE LAS CIENCIAS SOCIALES',3,'54','2',110.00,'120-EB','2024-09-16 14:09:27'),
(258,0,4,13,'PRÁCTICAS PREPROFESIONALES',0,'96','2',0.00,'4-PPEB','2024-09-16 14:10:45'),
(259,0,4,12,'DESARROLLO WEB',5,'95','2',44.00,'122DWM','2024-09-16 14:24:17'),
(260,0,4,12,'GESTIÓN DE PROYECTOS INFORMÁTICOS ',5,'95','2',44.00,'123DWM','2024-09-16 14:24:48'),
(261,0,4,12,'EMPRENDIMIENTO Y PLAN DE NEGOCIOS',5,'95','2',44.00,'124DWM','2024-09-16 14:25:21'),
(262,0,4,12,'SEGURIDAD EN WEB Y EN LAS APLICACIONES MÓVILES',5,'95','2',44.00,'125DWM','2024-09-16 14:25:50'),
(263,0,4,12,'TRABAJO DE TITULACIÓN',5,'95','5',44.00,'126DWM','2024-09-16 14:26:34'),
(264,0,4,12,'PRÁCTICAS PREPROFESIONALES',0,'0','0',0.00,'PP4-DWM','2024-09-16 14:27:06'),
(274,0,1,15,'Comunicación Oral y Escrita ',3,'54','3',58.34,'101-AP','2026-03-24 16:02:57'),
(275,0,1,15,'Técnicas y Herramientas Ofimáticas ',3,'54','3',58.34,'102-AP','2026-03-24 16:05:18'),
(276,0,1,15,' Fundamentos de la Investigación Pastoral',3,'54','2',58.34,'103-AP','2026-03-24 16:06:39'),
(277,0,1,15,' Introducción a la Filosofía',3,'54','2',58.34,'104-AP','2026-03-24 16:08:17'),
(278,0,1,15,'Teología Fundamental',3,'54','2',58.34,'105-AP','2026-03-24 16:09:52'),
(279,0,1,15,' Introducción a la biblia',3,'54','3',58.34,'106-AP','2026-03-24 16:10:45'),
(280,0,2,15,'Antiguo y Nuevo Testamento',3,'54','2',58.34,'108-AP','2026-03-24 18:57:40'),
(281,0,2,15,'Historia de la Iglesia y Vida Consagrada',3,'54','2',58.34,'109-AP','2026-03-24 18:58:26'),
(282,0,2,15,'Psicología y Acompañamiento Pastoral',3,'54','2',58.34,'110-AP','2026-03-24 19:00:06'),
(283,0,2,15,'Sociología de la Religión',3,'54','2',58.34,'111-AP','2026-03-24 19:01:09'),
(284,0,2,15,'Antropología Teológica',3,'54','3',58.34,'112-AP','2026-03-24 19:01:49'),
(285,0,2,15,'Pastoral Misionera y Evangelización',3,'54','3',58.34,'113-AP','2026-03-24 19:02:28'),
(286,0,2,15,'PPP Servicio comunitario',3,'48','1',0.00,'107-3AP','2026-03-24 19:04:44');

-- ---------------------------------------------------------------------
-- 3. AMPLIACIÓN DE TABLAS EXISTENTES
-- ---------------------------------------------------------------------

-- Inscripciones: carrera, comprobante de pago, estado del trámite y examen
ALTER TABLE `inscripciones`
  MODIFY `nombre_2` varchar(50) NOT NULL DEFAULT '',
  MODIFY `apellido_2` varchar(50) NOT NULL DEFAULT '',
  MODIFY `clave` varchar(255) NOT NULL,
  MODIFY `id_provincia` int(11) NULL DEFAULT NULL,
  MODIFY `id_canton` int(10) NULL DEFAULT NULL,
  MODIFY `telefono_fijo` varchar(20) NOT NULL DEFAULT '',
  MODIFY `correo_institucional` varchar(250) NOT NULL DEFAULT '',
  MODIFY `telefono_referencia` varchar(20) NOT NULL DEFAULT '',
  MODIFY `referencia_direccion` varchar(64) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `id_especialidad` int(11) NULL DEFAULT NULL AFTER `celular_referencia`,
  ADD COLUMN IF NOT EXISTS `comprobante_pago` varchar(255) NULL DEFAULT NULL AFTER `imagen`,
  ADD COLUMN IF NOT EXISTS `estado` enum('REGISTRADA','OBSERVADA','RECHAZADA','PENDIENTE_EXAMEN','APROBADA','NO_APROBADA') NOT NULL DEFAULT 'REGISTRADA',
  ADD COLUMN IF NOT EXISTS `observacion` varchar(500) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `nota_examen` decimal(6,2) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `fecha_examen` date NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `acepta_datos` tinyint(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `fecha_acepta` datetime NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `id_usuario_revisa` int(11) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `fecha_revision` datetime NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `id_estudiante` int(11) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  ADD KEY IF NOT EXISTS `idx_insc_estado` (`estado`),
  ADD KEY IF NOT EXISTS `idx_insc_especialidad` (`id_especialidad`);

-- Niveles (tabla periodo): habilitado = se ofertan sus asignaturas
ALTER TABLE `periodo`
  ADD COLUMN IF NOT EXISTS `habilitado` enum('SI','NO') NOT NULL DEFAULT 'SI';

-- Asignaturas: vigente = disponible para pre-matrícula y matrícula
ALTER TABLE `asignatura`
  ADD COLUMN IF NOT EXISTS `vigente` enum('SI','NO') NOT NULL DEFAULT 'SI';

-- Matrícula: resultado del ciclo (lo registra Secretaría) y origen de la solicitud
ALTER TABLE `matricula`
  ADD COLUMN IF NOT EXISTS `resultado_ciclo` enum('PENDIENTE','APROBADO','REPROBADO') NOT NULL DEFAULT 'PENDIENTE',
  ADD COLUMN IF NOT EXISTS `fecha_resultado` datetime NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `id_usuario_resultado` int(11) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `id_solicitud` int(11) NULL DEFAULT NULL;

-- ---------------------------------------------------------------------
-- 4. TABLAS NUEVAS
-- ---------------------------------------------------------------------

-- Personal administrativo (ADMIN / SECRETARIA)
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `usuario` varchar(50) NOT NULL,
  `clave` varchar(255) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `correo` varchar(100) NULL DEFAULT NULL,
  `rol` enum('ADMIN','SECRETARIA') NOT NULL DEFAULT 'SECRETARIA',
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  `creado` timestamp NOT NULL DEFAULT current_timestamp(),
  `ultimo_acceso` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uk_usuario` (`usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Asignaturas habilitadas por período académico y especialidad
CREATE TABLE IF NOT EXISTS `oferta_asignatura` (
  `id_oferta` int(11) NOT NULL AUTO_INCREMENT,
  `id_periodoac` int(10) NOT NULL,
  `id_especialidad` int(11) NOT NULL,
  `id_asignatura` int(11) NOT NULL,
  `creado` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_oferta`),
  UNIQUE KEY `uk_oferta` (`id_periodoac`, `id_asignatura`),
  KEY `idx_oferta_esp` (`id_periodoac`, `id_especialidad`),
  CONSTRAINT `fk_oferta_periodoac` FOREIGN KEY (`id_periodoac`) REFERENCES `periodo_academico` (`id_periodoac`) ON DELETE CASCADE,
  CONSTRAINT `fk_oferta_especialidad` FOREIGN KEY (`id_especialidad`) REFERENCES `especialidad` (`id_especialidad`),
  CONSTRAINT `fk_oferta_asignatura` FOREIGN KEY (`id_asignatura`) REFERENCES `asignatura` (`id_asignatura`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Solicitudes: PREMATRICULA (postulantes nuevos) y MATRICULA (estudiantes que continúan)
CREATE TABLE IF NOT EXISTS `solicitud_matricula` (
  `id_solicitud` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('PREMATRICULA','MATRICULA') NOT NULL,
  `id_inscripcion` int(11) NULL DEFAULT NULL,
  `id_estudiante` int(11) NULL DEFAULT NULL,
  `id_periodoac` int(10) NOT NULL,
  `id_especialidad` int(11) NOT NULL,
  `nivel` int(11) NOT NULL DEFAULT 1,
  `estado` enum('BORRADOR','PENDIENTE_REVISION','OBSERVADA','APROBADA','RECHAZADA') NOT NULL DEFAULT 'BORRADOR',
  `observacion` varchar(500) NULL DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_envio` datetime NULL DEFAULT NULL,
  `fecha_revision` datetime NULL DEFAULT NULL,
  `id_usuario_revisa` int(11) NULL DEFAULT NULL,
  `id_matricula` int(10) NULL DEFAULT NULL,
  PRIMARY KEY (`id_solicitud`),
  UNIQUE KEY `uk_sol_inscripcion` (`id_inscripcion`, `id_periodoac`),
  UNIQUE KEY `uk_sol_estudiante` (`id_estudiante`, `id_periodoac`),
  KEY `idx_sol_tipo_estado` (`tipo`, `estado`),
  CONSTRAINT `fk_sol_inscripcion` FOREIGN KEY (`id_inscripcion`) REFERENCES `inscripciones` (`id_inscipcion`) ON DELETE CASCADE,
  CONSTRAINT `fk_sol_estudiante` FOREIGN KEY (`id_estudiante`) REFERENCES `estudiante` (`id_estudiante`),
  CONSTRAINT `fk_sol_periodoac` FOREIGN KEY (`id_periodoac`) REFERENCES `periodo_academico` (`id_periodoac`),
  CONSTRAINT `fk_sol_especialidad` FOREIGN KEY (`id_especialidad`) REFERENCES `especialidad` (`id_especialidad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `solicitud_asignatura` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_solicitud` int(11) NOT NULL,
  `id_asignatura` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_sol_asig` (`id_solicitud`, `id_asignatura`),
  CONSTRAINT `fk_solasig_sol` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitud_matricula` (`id_solicitud`) ON DELETE CASCADE,
  CONSTRAINT `fk_solasig_asig` FOREIGN KEY (`id_asignatura`) REFERENCES `asignatura` (`id_asignatura`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `solicitud_documento` (
  `id_documento` int(11) NOT NULL AUTO_INCREMENT,
  `id_solicitud` int(11) NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `archivo` varchar(255) NOT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `tamano` int(11) NOT NULL DEFAULT 0,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_documento`),
  UNIQUE KEY `uk_sol_doc` (`id_solicitud`, `tipo`),
  CONSTRAINT `fk_soldoc_sol` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitud_matricula` (`id_solicitud`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Ficha socioeconómica (según el formato institucional "Ficha")
CREATE TABLE IF NOT EXISTS `ficha_socioeconomica` (
  `id_ficha` int(11) NOT NULL AUTO_INCREMENT,
  `id_inscripcion` int(11) NULL DEFAULT NULL,
  `id_estudiante` int(11) NULL DEFAULT NULL,
  -- 1. Datos personales
  `lugar_nacimiento` varchar(100) NOT NULL DEFAULT '',
  `estado_civil` varchar(30) NOT NULL DEFAULT '',
  `tipo_sangre` varchar(5) NOT NULL DEFAULT '',
  `operadora` varchar(30) NOT NULL DEFAULT '',
  `emergencia_nombre` varchar(150) NOT NULL DEFAULT '',
  `emergencia_parentesco` varchar(50) NOT NULL DEFAULT '',
  `emergencia_celular` varchar(15) NOT NULL DEFAULT '',
  `emergencia_direccion` varchar(250) NOT NULL DEFAULT '',
  `emergencia_trabajo` varchar(150) NOT NULL DEFAULT '',
  `emergencia_telefono` varchar(15) NOT NULL DEFAULT '',
  -- 2. Datos académicos
  `tipo_colegio` varchar(30) NOT NULL DEFAULT '',
  `nombre_colegio` varchar(200) NOT NULL DEFAULT '',
  `estudia_otra_carrera` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `institucion_otra` varchar(200) NOT NULL DEFAULT '',
  -- 3. Datos de domicilio
  `direccion_vive` varchar(250) NOT NULL DEFAULT '',
  `barrio_sector` varchar(150) NOT NULL DEFAULT '',
  `referencia_ubicacion` varchar(250) NOT NULL DEFAULT '',
  `calle_principal` varchar(150) NOT NULL DEFAULT '',
  `calle_secundaria` varchar(150) NOT NULL DEFAULT '',
  `direccion_otro_formato` varchar(250) NOT NULL DEFAULT '',
  `procede_otra_ciudad` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `origen_id_provincia` int(11) NULL DEFAULT NULL,
  `origen_id_canton` int(11) NULL DEFAULT NULL,
  `origen_parroquia` varchar(100) NOT NULL DEFAULT '',
  `origen_direccion` varchar(250) NOT NULL DEFAULT '',
  `origen_telefono` varchar(15) NOT NULL DEFAULT '',
  -- 4. Grupo familiar
  `cabeza_familia` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `depende_economicamente` enum('SI','NO') NOT NULL DEFAULT 'NO',
  -- 5. Salud
  `problema_salud` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `enfermedad` varchar(250) NOT NULL DEFAULT '',
  `parentesco_enfermo` varchar(100) NOT NULL DEFAULT '',
  `recibe_bono` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `bono_detalle` varchar(150) NOT NULL DEFAULT '',
  `discapacidad` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `tipo_discapacidad` varchar(100) NOT NULL DEFAULT '',
  `porcentaje_discapacidad` tinyint(3) NULL DEFAULT NULL,
  `carnet_conadis` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `numero_conadis` varchar(30) NOT NULL DEFAULT '',
  `archivo_conadis` varchar(255) NULL DEFAULT NULL,
  -- 6. Situación habitacional
  `vivienda_es` varchar(30) NOT NULL DEFAULT '',
  `tipo_vivienda` varchar(30) NOT NULL DEFAULT '',
  `estructura_vivienda` varchar(30) NOT NULL DEFAULT '',
  `num_pisos` tinyint(3) NULL DEFAULT NULL,
  `num_habitaciones` tinyint(3) NULL DEFAULT NULL,
  `zona` varchar(10) NOT NULL DEFAULT '',
  `piso_vivienda` varchar(30) NOT NULL DEFAULT '',
  -- 7. Servicios disponibles
  `serv_agua` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `serv_alcantarillado` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `serv_luz` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `serv_telefono` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `serv_internet` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `serv_cable` enum('SI','NO') NOT NULL DEFAULT 'NO',
  -- 8. Datos económicos
  `cubre_gastos` varchar(40) NOT NULL DEFAULT '',
  `cubre_gastos_detalle` varchar(150) NOT NULL DEFAULT '',
  `posee_propiedades` enum('SI','NO') NOT NULL DEFAULT 'NO',
  `propiedades_detalle` varchar(250) NOT NULL DEFAULT '',
  `vehiculo_anio` varchar(4) NOT NULL DEFAULT '',
  `vehiculo_modelo` varchar(80) NOT NULL DEFAULT '',
  `vehiculo_uso` varchar(80) NOT NULL DEFAULT '',
  -- 9. Gastos mensuales
  `ingresos_familiares` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gasto_vivienda` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gasto_alimentacion` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gasto_educacion` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gasto_movilidad` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gasto_salud` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gasto_vestimenta` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gasto_servicios` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gasto_otros` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_egresos` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id_ficha`),
  UNIQUE KEY `uk_ficha_inscripcion` (`id_inscripcion`),
  UNIQUE KEY `uk_ficha_estudiante` (`id_estudiante`),
  CONSTRAINT `fk_ficha_inscripcion` FOREIGN KEY (`id_inscripcion`) REFERENCES `inscripciones` (`id_inscipcion`) ON DELETE SET NULL,
  CONSTRAINT `fk_ficha_estudiante` FOREIGN KEY (`id_estudiante`) REFERENCES `estudiante` (`id_estudiante`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `ficha_familiar` (
  `id_familiar` int(11) NOT NULL AUTO_INCREMENT,
  `id_ficha` int(11) NOT NULL,
  `nombres` varchar(150) NOT NULL,
  `edad` tinyint(3) NOT NULL DEFAULT 0,
  `estado_civil` varchar(30) NOT NULL DEFAULT '',
  `parentesco` varchar(50) NOT NULL DEFAULT '',
  `nivel_instruccion` varchar(60) NOT NULL DEFAULT '',
  `ocupacion` varchar(30) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_familiar`),
  KEY `idx_fam_ficha` (`id_ficha`),
  CONSTRAINT `fk_fam_ficha` FOREIGN KEY (`id_ficha`) REFERENCES `ficha_socioeconomica` (`id_ficha`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Historial de cada trámite (lo ve el postulante/estudiante y la Secretaría)
CREATE TABLE IF NOT EXISTS `bitacora_tramite` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_inscripcion` int(11) NULL DEFAULT NULL,
  `id_estudiante` int(11) NULL DEFAULT NULL,
  `id_solicitud` int(11) NULL DEFAULT NULL,
  `accion` varchar(100) NOT NULL,
  `detalle` varchar(500) NULL DEFAULT NULL,
  `actor` varchar(150) NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_bit_insc` (`id_inscripcion`),
  KEY `idx_bit_est` (`id_estudiante`),
  KEY `idx_bit_sol` (`id_solicitud`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Ficha socioeconómica: ¿posee vehículo? (SI/NO)
ALTER TABLE `ficha_socioeconomica`
  ADD COLUMN IF NOT EXISTS `tiene_vehiculo` enum('SI','NO') NOT NULL DEFAULT 'NO' AFTER `propiedades_detalle`;
UPDATE `ficha_socioeconomica` SET `tiene_vehiculo` = 'SI'
 WHERE `tiene_vehiculo` = 'NO' AND (`vehiculo_modelo` <> '' OR `vehiculo_anio` <> '');

-- Cuenta del postulante: se crea al «Registrarse» (cédula, nombres y apellidos) antes de llenar la inscripción.
-- Usuario y contraseña inicial = número de documento.
CREATE TABLE IF NOT EXISTS `cuenta_postulante` (
  `id_cuenta` int(11) NOT NULL AUTO_INCREMENT,
  `tipo_documento` varchar(50) NOT NULL DEFAULT 'Cedula',
  `numero_documento` varchar(50) NOT NULL,
  `nombre_1` varchar(50) NOT NULL,
  `nombre_2` varchar(50) NOT NULL DEFAULT '',
  `apellido_1` varchar(50) NOT NULL,
  `apellido_2` varchar(50) NOT NULL DEFAULT '',
  `clave` varchar(255) NOT NULL,
  `id_inscripcion` int(11) NULL DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `ultimo_acceso` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id_cuenta`),
  UNIQUE KEY `uk_cuenta_documento` (`numero_documento`),
  UNIQUE KEY `uk_cuenta_inscripcion` (`id_inscripcion`),
  CONSTRAINT `fk_cuenta_inscripcion` FOREIGN KEY (`id_inscripcion`) REFERENCES `inscripciones` (`id_inscipcion`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Las inscripciones hechas antes de este cambio reciben su cuenta (misma contraseña)
INSERT IGNORE INTO `cuenta_postulante` (`tipo_documento`, `numero_documento`, `nombre_1`, `nombre_2`, `apellido_1`, `apellido_2`, `clave`, `id_inscripcion`, `fecha_registro`)
SELECT `tipo_documento`, `numero_documento`, `nombre_1`, `nombre_2`, `apellido_1`, `apellido_2`, `clave`, `id_inscipcion`, `dt` FROM `inscripciones`;

-- Versión del esquema (la usa la aplicación para saber si ya se instaló)
CREATE TABLE IF NOT EXISTS `configuracion` (
  `clave` varchar(50) NOT NULL,
  `valor` varchar(255) NOT NULL,
  PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Parámetros del examen de admisión (se cambian desde el panel administrativo)
INSERT IGNORE INTO `configuracion` (`clave`, `valor`) VALUES ('nota_minima_admision', '70'), ('nota_maxima_admision', '100');

INSERT INTO `configuracion` (`clave`, `valor`) VALUES ('version_esquema', '5')
ON DUPLICATE KEY UPDATE `valor` = '5';
