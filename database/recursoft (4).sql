-- ============================================================================
-- Base de datos: recursoft
-- Proyecto: RecurSoft - Sistema de Gestión de Recursos Institucionales
-- Motor: MySQL / MariaDB (InnoDB - utf8mb4_general_ci)
-- ============================================================================

DROP DATABASE IF EXISTS `recursoft`;
CREATE DATABASE `recursoft`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `recursoft`;

-- ----------------------------------------------------------------------------
-- 1. Tabla: usuarios
-- ----------------------------------------------------------------------------
CREATE TABLE `usuarios` (
  `id_cuenta` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_usuario` varchar(50) DEFAULT NULL,
  `tipo_usuario` varchar(30) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id_cuenta`),
  UNIQUE KEY `uk_usuarios_nombre_usuario` (`nombre_usuario`),
  UNIQUE KEY `uk_usuarios_correo` (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabla: beneficiarios
-- ----------------------------------------------------------------------------
CREATE TABLE `beneficiarios` (
  `id_beneficiario` int(11) NOT NULL AUTO_INCREMENT,
  `tipo_beneficiario` varchar(50) DEFAULT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id_beneficiario`),
  UNIQUE KEY `uk_beneficiarios_correo` (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabla: categoria_recurso
-- ----------------------------------------------------------------------------
CREATE TABLE `categoria_recurso` (
  `id_categoria` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_categoria` varchar(100) DEFAULT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  `estado` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_categoria`),
  UNIQUE KEY `uk_categoria_nombre` (`nombre_categoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabla: proveedor
-- ----------------------------------------------------------------------------
CREATE TABLE `proveedor` (
  `id_proveedor` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_empresa` varchar(100) DEFAULT NULL,
  `NIT` varchar(30) DEFAULT NULL,
  `contacto` varchar(100) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `direccion` varchar(150) DEFAULT NULL,
  `estado` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_proveedor`),
  UNIQUE KEY `uk_proveedor_nit` (`NIT`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabla: recurso
-- ----------------------------------------------------------------------------
CREATE TABLE `recurso` (
  `id_recurso` int(11) NOT NULL AUTO_INCREMENT,
  `id_categoria` int(11) DEFAULT NULL,
  `codigo_interno` varchar(50) DEFAULT NULL,
  `nombre_recurso` varchar(100) DEFAULT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  `serial` varchar(100) DEFAULT NULL,
  `marca` varchar(50) DEFAULT NULL,
  `modelo` varchar(50) DEFAULT NULL,
  `estado` varchar(30) DEFAULT NULL,
  `stock_total` int(11) NOT NULL DEFAULT 1,
  `stock_disponible` int(11) NOT NULL DEFAULT 0,
  `disponibilidad` varchar(30) DEFAULT NULL,
  `fecha_registro` date DEFAULT NULL,
  `fecha_adquisicion` date DEFAULT NULL,
  PRIMARY KEY (`id_recurso`),
  UNIQUE KEY `uk_recurso_codigo_interno` (`codigo_interno`),
  KEY `idx_recurso_categoria` (`id_categoria`),
  CONSTRAINT `fk_recurso_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categoria_recurso` (`id_categoria`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabla: compra
-- ----------------------------------------------------------------------------
CREATE TABLE `compra` (
  `id_compra` int(11) NOT NULL AUTO_INCREMENT,
  `id_proveedor` int(11) DEFAULT NULL,
  `fecha_compra` date DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `estado` varchar(30) DEFAULT NULL,
  `observaciones` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id_compra`),
  KEY `idx_compra_proveedor` (`id_proveedor`),
  KEY `idx_compra_fecha` (`fecha_compra`),
  CONSTRAINT `fk_compra_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedor` (`id_proveedor`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 7. Tabla: detalle_compra
-- ----------------------------------------------------------------------------
CREATE TABLE `detalle_compra` (
  `id_detalle_compra` int(11) NOT NULL AUTO_INCREMENT,
  `id_compra` int(11) DEFAULT NULL,
  `id_recurso` int(11) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `costo_unitario` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id_detalle_compra`),
  KEY `idx_detalle_compra_compra` (`id_compra`),
  KEY `idx_detalle_compra_recurso` (`id_recurso`),
  CONSTRAINT `fk_detalle_compra_compra` FOREIGN KEY (`id_compra`) REFERENCES `compra` (`id_compra`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detalle_compra_recurso` FOREIGN KEY (`id_recurso`) REFERENCES `recurso` (`id_recurso`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 8. Tabla: prestamo
-- ----------------------------------------------------------------------------
CREATE TABLE `prestamo` (
  `id_prestamo` int(11) NOT NULL AUTO_INCREMENT,
  `id_empleado` int(11) DEFAULT NULL,
  `id_beneficiario` int(11) DEFAULT NULL,
  `id_cuenta_responsable` int(11) DEFAULT NULL,
  `id_recurso` int(11) DEFAULT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `fecha_solicitud` date DEFAULT NULL,
  `fecha_entrega` date DEFAULT NULL,
  `fecha_devolucion_programada` date DEFAULT NULL,
  `fecha_devolucion_real` date DEFAULT NULL,
  `estado` varchar(30) DEFAULT NULL,
  `observaciones` varchar(150) DEFAULT NULL,
  `estado_recurso_entrega` varchar(30) DEFAULT NULL,
  `estado_recurso_devolucion` varchar(30) DEFAULT NULL,
  `observaciones_devolucion` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id_prestamo`),
  KEY `idx_prestamo_empleado` (`id_empleado`),
  KEY `idx_prestamo_beneficiario` (`id_beneficiario`),
  KEY `idx_prestamo_cuenta_responsable` (`id_cuenta_responsable`),
  KEY `idx_prestamo_recurso` (`id_recurso`),
  KEY `idx_prestamo_fecha_devolucion` (`fecha_devolucion_programada`),
  KEY `idx_prestamo_estado` (`estado`),
  CONSTRAINT `fk_prestamo_empleado` FOREIGN KEY (`id_empleado`) REFERENCES `usuarios` (`id_cuenta`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_prestamo_beneficiario` FOREIGN KEY (`id_beneficiario`) REFERENCES `beneficiarios` (`id_beneficiario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_prestamo_cuenta_responsable` FOREIGN KEY (`id_cuenta_responsable`) REFERENCES `usuarios` (`id_cuenta`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_prestamo_recurso` FOREIGN KEY (`id_recurso`) REFERENCES `recurso` (`id_recurso`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 9. Tabla: devolucion
-- ----------------------------------------------------------------------------
CREATE TABLE `devolucion` (
  `id_devolucion` int(11) NOT NULL AUTO_INCREMENT,
  `id_prestamo` int(11) DEFAULT NULL,
  `cantidad_devuelta` int(11) NOT NULL DEFAULT 1,
  `fecha_devolucion` date DEFAULT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp(),
  `id_cuenta_registra` int(11) DEFAULT NULL,
  `estado_recurso` varchar(50) DEFAULT NULL,
  `observaciones` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id_devolucion`),
  KEY `idx_devolucion_prestamo` (`id_prestamo`),
  KEY `idx_devolucion_cuenta_registra` (`id_cuenta_registra`),
  CONSTRAINT `fk_devolucion_prestamo` FOREIGN KEY (`id_prestamo`) REFERENCES `prestamo` (`id_prestamo`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_devolucion_cuenta_registra` FOREIGN KEY (`id_cuenta_registra`) REFERENCES `usuarios` (`id_cuenta`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 10. Tabla: historial_prestamo
-- ----------------------------------------------------------------------------
CREATE TABLE `historial_prestamo` (
  `id_historial` int(11) NOT NULL AUTO_INCREMENT,
  `id_prestamo` int(11) DEFAULT NULL,
  `id_cuenta_accion` int(11) DEFAULT NULL,
  `fecha_accion` date DEFAULT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp(),
  `accion` varchar(50) DEFAULT NULL,
  `detalle` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id_historial`),
  KEY `idx_historial_prestamo` (`id_prestamo`),
  KEY `idx_historial_cuenta_accion` (`id_cuenta_accion`),
  KEY `idx_historial_fecha_hora` (`fecha_hora`),
  CONSTRAINT `fk_historial_prestamo` FOREIGN KEY (`id_prestamo`) REFERENCES `prestamo` (`id_prestamo`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_historial_cuenta_accion` FOREIGN KEY (`id_cuenta_accion`) REFERENCES `usuarios` (`id_cuenta`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 11. Tabla: mantenimiento
-- ----------------------------------------------------------------------------
CREATE TABLE `mantenimiento` (
  `id_mantenimiento` int(11) NOT NULL AUTO_INCREMENT,
  `id_recurso` int(11) DEFAULT NULL,
  `tipo_mantenimiento` varchar(50) DEFAULT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `costo` decimal(10,2) DEFAULT NULL,
  `estado` varchar(30) DEFAULT NULL,
  `observaciones` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id_mantenimiento`),
  KEY `idx_mantenimiento_recurso` (`id_recurso`),
  KEY `idx_mantenimiento_estado` (`estado`),
  CONSTRAINT `fk_mantenimiento_recurso` FOREIGN KEY (`id_recurso`) REFERENCES `recurso` (`id_recurso`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 12. Tabla: reporte
-- ----------------------------------------------------------------------------
CREATE TABLE `reporte` (
  `id_reporte` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) DEFAULT NULL,
  `tipo_reporte` varchar(50) DEFAULT NULL,
  `fecha_generacion` date DEFAULT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  `formato` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_reporte`),
  KEY `idx_reporte_usuario` (`id_usuario`),
  CONSTRAINT `fk_reporte_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_cuenta`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 13. Tabla: reporte_dano
-- ----------------------------------------------------------------------------
CREATE TABLE `reporte_dano` (
  `id_reporte_dano` int(11) NOT NULL AUTO_INCREMENT,
  `id_cuenta_reporta` int(11) NOT NULL,
  `id_recurso` int(11) NOT NULL,
  `tipo_dano` varchar(50) NOT NULL,
  `prioridad` varchar(20) NOT NULL DEFAULT 'Media',
  `descripcion` text NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'Reportado',
  `fecha_reporte` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_reporte_dano`),
  KEY `idx_reporte_dano_cuenta` (`id_cuenta_reporta`),
  KEY `idx_reporte_dano_recurso` (`id_recurso`),
  KEY `idx_reporte_dano_estado` (`estado`),
  KEY `idx_reporte_dano_fecha` (`fecha_reporte`),
  CONSTRAINT `fk_reporte_dano_cuenta` FOREIGN KEY (`id_cuenta_reporta`) REFERENCES `usuarios` (`id_cuenta`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reporte_dano_recurso` FOREIGN KEY (`id_recurso`) REFERENCES `recurso` (`id_recurso`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- INSERTS INICIALES: usuarios
-- ============================================================================
INSERT INTO `usuarios` (`nombre_usuario`, `tipo_usuario`, `correo`, `password`, `estado`) VALUES
('admin', 'Administrador', 'admin@recursoft.com', 'Admin123*', 'Activo'),
('empleado', 'Empleado', 'empleado@recursoft.com', 'Empleado123*', 'Activo');
