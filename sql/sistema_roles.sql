-- =========================================================
-- sistema_roles.sql (corregido)
-- Sistema de Recursos Humanos
-- =========================================================
-- Cambios respecto al original:
--   1. Se agrega la tabla `usuarios` para manejar sesiones
--      (rol Administrador / Usuario). El admin es independiente,
--      los usuarios normales se ligan opcionalmente a un empleado.
--   2. `nomina` y `vacaciones` ahora usan ENGINE=InnoDB y
--      CHARSET=utf8mb4, igual que el resto de las tablas
--      (antes quedaban con el motor por default del servidor,
--      lo que puede romper silenciosamente las FOREIGN KEY si
--      el default no es InnoDB).
--   3. Se agrega FK de usuarios -> empleados (ON DELETE CASCADE:
--      si se borra el empleado, se borra su cuenta de acceso).
-- =========================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- Tabla `departamentos`
-- --------------------------------------------------------
CREATE TABLE `departamentos` (
  `departamento_id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `departamentos` (`departamento_id`, `nombre`, `descripcion`) VALUES
(1, 'Tecnología y Desarrollo', 'Responsables del software, infraestructura y soporte técnico.'),
(2, 'Recursos Humanos', 'Gestión de talento, nóminas y bienestar laboral.'),
(3, 'Diseño y Creatividad', 'Desarrollo de interfaces, identidad visual y arte conceptual.');

-- --------------------------------------------------------
-- Tabla `puestos`
-- --------------------------------------------------------
CREATE TABLE `puestos` (
  `puesto_id` int(11) NOT NULL,
  `titulo` varchar(100) NOT NULL,
  `salario_base` decimal(10,2) NOT NULL CHECK (`salario_base` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `puestos` (`puesto_id`, `titulo`, `salario_base`) VALUES
(1, 'Desarrollador Junior', 18000.00),
(2, 'Especialista de RRHH', 22000.00),
(3, 'Diseñador de Interfaces', 20000.00);

-- --------------------------------------------------------
-- Tabla `empleados`
-- --------------------------------------------------------
CREATE TABLE `empleados` (
  `empleado_id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `apellido` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `fecha_contratacion` date NOT NULL,
  `estatus` enum('Activo','Inactivo','Licencia') DEFAULT 'Activo',
  `departamento_id` int(11) DEFAULT NULL,
  `puesto_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `empleados` (`empleado_id`, `nombre`, `apellido`, `email`, `telefono`, `fecha_contratacion`, `estatus`, `departamento_id`, `puesto_id`) VALUES
(1, 'Carlos', 'Mendoza', 'carlos.mendoza@empresa.com', '555-0192', '2025-01-15', 'Activo', 1, 1),
(2, 'Ana', 'Gómez', 'ana.gomez@empresa.com', '555-0143', '2024-06-01', 'Activo', 2, 2),
(3, 'Sofía', 'Pérez', 'sofia.perez@empresa.com', '555-0177', '2025-03-10', 'Activo', 3, 3);

-- --------------------------------------------------------
-- Tabla `usuarios` (NUEVA)
-- Maneja el login y las sesiones (Administrador y Usuario).
--   - rol = 'Administrador': cuenta independiente, empleado_id
--           puede quedar en NULL (no todo admin es empleado).
--   - rol = 'Usuario': normalmente ligado a un empleado_id,
--           representa el acceso de ese empleado al sistema.
-- --------------------------------------------------------
CREATE TABLE `usuarios` (
  `usuario_id` int(11) NOT NULL,
  `nombre_usuario` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('Administrador','Usuario') NOT NULL DEFAULT 'Usuario',
  `empleado_id` int(11) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- IMPORTANTE: los password_hash de abajo son PLACEHOLDERS, no funcionan.
-- Genera los hashes reales corriendo php/generar_hash.php (incluido aparte)
-- y reemplaza estos dos valores antes de usar el sistema. Contraseñas sugeridas:
--   admin    -> admin123
--   cmendoza -> empleado123
INSERT INTO `usuarios` (`usuario_id`, `nombre_usuario`, `password_hash`, `rol`, `empleado_id`, `activo`) VALUES
(1, 'admin', 'REEMPLAZAR_CON_HASH_DE_admin123', 'Administrador', NULL, 1),
(2, 'cmendoza', 'REEMPLAZAR_CON_HASH_DE_empleado123', 'Usuario', 1, 1);

-- --------------------------------------------------------
-- Tabla `asistencia`
-- --------------------------------------------------------
CREATE TABLE `asistencia` (
  `asistencia_id` int(11) NOT NULL,
  `empleado_id` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora_entrada` time NOT NULL,
  `hora_salida` time DEFAULT NULL,
  `estado` enum('Presente','Retardo','Falta','Justificado') DEFAULT 'Presente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `asistencia` (`asistencia_id`, `empleado_id`, `fecha`, `hora_entrada`, `hora_salida`, `estado`) VALUES
(1, 1, '2026-07-15', '08:55:00', '18:00:00', 'Presente'),
(2, 2, '2026-07-15', '09:15:00', '18:02:00', 'Retardo'),
(3, 3, '2026-07-15', '08:45:00', '14:30:00', 'Justificado');

-- --------------------------------------------------------
-- Tabla `nomina` (ahora con ENGINE/CHARSET explícitos)
-- --------------------------------------------------------
CREATE TABLE `nomina` (
  `nomina_id` int(11) NOT NULL,
  `empleado_id` int(11) NOT NULL,
  `fecha_pago` date NOT NULL,
  `periodo_inicio` date NOT NULL,
  `periodo_fin` date NOT NULL,
  `salario_bruto` decimal(10,2) NOT NULL CHECK (`salario_bruto` >= 0),
  `deducciones` decimal(10,2) DEFAULT 0.00 CHECK (`deducciones` >= 0),
  `bonos` decimal(10,2) DEFAULT 0.00 CHECK (`bonos` >= 0),
  `salario_neto` decimal(10,2) GENERATED ALWAYS AS (`salario_bruto` - `deducciones` + `bonos`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `nomina` (`nomina_id`, `empleado_id`, `fecha_pago`, `periodo_inicio`, `periodo_fin`, `salario_bruto`, `deducciones`, `bonos`) VALUES
(1, 1, '2026-06-30', '2026-06-16', '2026-06-30', 9000.00, 450.00, 500.00),
(2, 2, '2026-06-30', '2026-06-16', '2026-06-30', 11000.00, 850.00, 0.00),
(3, 3, '2026-06-30', '2026-06-16', '2026-06-30', 10000.00, 500.00, 1200.00);

-- --------------------------------------------------------
-- Tabla `vacaciones` (ahora con ENGINE/CHARSET explícitos)
-- --------------------------------------------------------
CREATE TABLE `vacaciones` (
  `vacacion_id` int(11) NOT NULL,
  `empleado_id` int(11) NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `estado` enum('Pendiente','Aprobado','Rechazado') DEFAULT 'Pendiente',
  `dias_solicitados` int(11) GENERATED ALWAYS AS (to_days(`fecha_fin`) - to_days(`fecha_inicio`) + 1) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `vacaciones` (`vacacion_id`, `empleado_id`, `fecha_inicio`, `fecha_fin`, `estado`) VALUES
(1, 1, '2026-08-01', '2026-08-05', 'Aprobado'),
(2, 2, '2026-12-20', '2027-01-03', 'Pendiente'),
(3, 3, '2026-05-10', '2026-05-12', 'Aprobado');

-- =========================================================
-- Índices
-- =========================================================

ALTER TABLE `departamentos`
  ADD PRIMARY KEY (`departamento_id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

ALTER TABLE `puestos`
  ADD PRIMARY KEY (`puesto_id`),
  ADD UNIQUE KEY `titulo` (`titulo`);

ALTER TABLE `empleados`
  ADD PRIMARY KEY (`empleado_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `departamento_id` (`departamento_id`),
  ADD KEY `puesto_id` (`puesto_id`);

ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`usuario_id`),
  ADD UNIQUE KEY `nombre_usuario` (`nombre_usuario`),
  ADD KEY `empleado_id` (`empleado_id`);

ALTER TABLE `asistencia`
  ADD PRIMARY KEY (`asistencia_id`),
  ADD UNIQUE KEY `asistencia_diaria` (`empleado_id`,`fecha`);

ALTER TABLE `nomina`
  ADD PRIMARY KEY (`nomina_id`),
  ADD KEY `empleado_id` (`empleado_id`);

ALTER TABLE `vacaciones`
  ADD PRIMARY KEY (`vacacion_id`),
  ADD KEY `empleado_id` (`empleado_id`);

-- =========================================================
-- AUTO_INCREMENT
-- =========================================================

ALTER TABLE `departamentos`
  MODIFY `departamento_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `puestos`
  MODIFY `puesto_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `empleados`
  MODIFY `empleado_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `usuarios`
  MODIFY `usuario_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `asistencia`
  MODIFY `asistencia_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `nomina`
  MODIFY `nomina_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `vacaciones`
  MODIFY `vacacion_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

-- =========================================================
-- Llaves foráneas (FOREIGN KEY)
-- =========================================================

ALTER TABLE `empleados`
  ADD CONSTRAINT `empleados_ibfk_1` FOREIGN KEY (`departamento_id`) REFERENCES `departamentos` (`departamento_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `empleados_ibfk_2` FOREIGN KEY (`puesto_id`) REFERENCES `puestos` (`puesto_id`) ON DELETE SET NULL;

-- Si se borra el empleado, se borra la cuenta de acceso ligada a él.
-- (No afecta al admin, que tiene empleado_id = NULL)
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`empleado_id`) ON DELETE CASCADE;

ALTER TABLE `asistencia`
  ADD CONSTRAINT `asistencia_ibfk_1` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`empleado_id`) ON DELETE CASCADE;

ALTER TABLE `nomina`
  ADD CONSTRAINT `nomina_ibfk_1` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`empleado_id`) ON DELETE CASCADE;

ALTER TABLE `vacaciones`
  ADD CONSTRAINT `vacaciones_ibfk_1` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`empleado_id`) ON DELETE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
