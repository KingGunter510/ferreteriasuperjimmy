-- Modelo lógico / relacional Ferretería Super Jimmy
-- Basado en Logical111.pdf y Relational_juraoqueahorasifinal.pdf

CREATE DATABASE IF NOT EXISTS ferreteria_super_jimmy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ferreteria_super_jimmy;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `Tipo_contacto`;
DROP TABLE IF EXISTS `Contacto`;
DROP TABLE IF EXISTS `Solicitud_empleo`;
DROP TABLE IF EXISTS `producto_oferta`;
DROP TABLE IF EXISTS `Oferta`;
DROP TABLE IF EXISTS `Producto`;
DROP TABLE IF EXISTS `Categoria`;
DROP TABLE IF EXISTS `Vacante`;
DROP TABLE IF EXISTS `Servicio`;
DROP TABLE IF EXISTS `Horario`;
DROP TABLE IF EXISTS `Empresa`;
DROP TABLE IF EXISTS `Direccion`;
DROP TABLE IF EXISTS `Calle`;
DROP TABLE IF EXISTS `Municipio`;
DROP TABLE IF EXISTS `Provincia`;
SET FOREIGN_KEY_CHECKS=1;


CREATE TABLE IF NOT EXISTS `Provincia` (
  `id_provincia` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Municipio` (
  `id_Municipio` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(100) NOT NULL,
  `Provincia_id_provincia` INT NOT NULL,
  CONSTRAINT `Municipio_Provincia_FK`
    FOREIGN KEY (`Provincia_id_provincia`) REFERENCES `Provincia`(`id_provincia`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Calle` (
  `id_calle` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(120) NOT NULL,
  `Municipio_id_Municipio` INT NOT NULL,
  CONSTRAINT `Calle_Municipio_FK`
    FOREIGN KEY (`Municipio_id_Municipio`) REFERENCES `Municipio`(`id_Municipio`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Direccion` (
  `id_direccion` INT AUTO_INCREMENT PRIMARY KEY,
  `sector` VARCHAR(150) NOT NULL,
  `Provincia_id_provincia` INT NOT NULL,
  CONSTRAINT `Direccion_Provincia_FK`
    FOREIGN KEY (`Provincia_id_provincia`) REFERENCES `Provincia`(`id_provincia`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Empresa` (
  `Empresa_ID` INT AUTO_INCREMENT PRIMARY KEY,
  `id_empresa` INT NOT NULL,
  `telefono` VARCHAR(60) NULL,
  `nombre` VARCHAR(120) NOT NULL,
  `Direccion_id_dirrecion` INT NOT NULL,
  `mision` VARCHAR(300) NULL,
  `vision` VARCHAR(300) NULL,
  `valores` VARCHAR(300) NULL,
  CONSTRAINT `Empresa_id_empresa_UN` UNIQUE (`id_empresa`),
  CONSTRAINT `Empresa_Direccion_FK`
    FOREIGN KEY (`Direccion_id_dirrecion`) REFERENCES `Direccion`(`id_direccion`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX `Empresa__IDX` (`Direccion_id_dirrecion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Horario` (
  `id_horario` INT AUTO_INCREMENT PRIMARY KEY,
  `hora_apertura` VARCHAR(20) NOT NULL,
  `hora_cierre` VARCHAR(20) NOT NULL,
  `dia_semana` VARCHAR(30) NOT NULL,
  `Empresa_Empresa_ID` INT NULL,
  `id_empresa` INT NOT NULL,
  CONSTRAINT `Horario_Empresa_FK`
    FOREIGN KEY (`id_empresa`) REFERENCES `Empresa`(`id_empresa`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `Horario_EmpresaID_FK`
    FOREIGN KEY (`Empresa_Empresa_ID`) REFERENCES `Empresa`(`Empresa_ID`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Servicio` (
  `id_servicio` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(100) NOT NULL,
  `precio` DECIMAL(12,2) NULL,
  `descripcion` TEXT NOT NULL,
  `Empresa_Empresa_ID` INT NULL,
  `id_empresa` INT NULL,
  CONSTRAINT `Servicio_Empresa_FK`
    FOREIGN KEY (`id_empresa`) REFERENCES `Empresa`(`id_empresa`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `Servicio_EmpresaID_FK`
    FOREIGN KEY (`Empresa_Empresa_ID`) REFERENCES `Empresa`(`Empresa_ID`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Categoria` (
  `id_categoria` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(100) NOT NULL,
  `descripcion` VARCHAR(100) NULL,
  `Empresa_id_empresa` INT NOT NULL,
  CONSTRAINT `Categoria_Empresa_FK`
    FOREIGN KEY (`Empresa_id_empresa`) REFERENCES `Empresa`(`id_empresa`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `Categoria_nombre_empresa_UN` UNIQUE (`nombre`, `Empresa_id_empresa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Producto` (
  `id_producto` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(100) NOT NULL,
  `descripcion` VARCHAR(100) NULL,
  `precio` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `imagen` VARCHAR(255) NULL,
  `Marca` VARCHAR(100) NULL,
  `Empresa_Empresa_ID` INT NULL,
  `Categoria_id_categoria` INT NOT NULL,
  CONSTRAINT `Producto_Empresa_FK`
    FOREIGN KEY (`Empresa_Empresa_ID`) REFERENCES `Empresa`(`Empresa_ID`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `Producto_Categoria_FK`
    FOREIGN KEY (`Categoria_id_categoria`) REFERENCES `Categoria`(`id_categoria`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Oferta` (
  `id_oferta` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(100) NOT NULL,
  `descuento` DECIMAL(5,2) NOT NULL DEFAULT 0,
  `descripcion` VARCHAR(100) NOT NULL,
  `imagen` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `producto_oferta` (
  `Producto_id_producto` INT NOT NULL,
  `Oferta_id_oferta` INT NOT NULL,
  `estado` VARCHAR(20) NOT NULL DEFAULT 'activa',
  CONSTRAINT `producto_oferta_PK` PRIMARY KEY (`Producto_id_producto`, `Oferta_id_oferta`),
  CONSTRAINT `producto_oferta_Producto_FK`
    FOREIGN KEY (`Producto_id_producto`) REFERENCES `Producto`(`id_producto`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `producto_oferta_Oferta_FK`
    FOREIGN KEY (`Oferta_id_oferta`) REFERENCES `Oferta`(`id_oferta`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Vacante` (
  `id_vacante` INT AUTO_INCREMENT PRIMARY KEY,
  `puesto` VARCHAR(150) NOT NULL,
  `descripcion` TEXT NOT NULL,
  `Empresa_Empresa_ID` INT NULL,
  `id_empresa` INT NOT NULL,
  CONSTRAINT `Vacante_Empresa_FK`
    FOREIGN KEY (`id_empresa`) REFERENCES `Empresa`(`id_empresa`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `Vacante_EmpresaID_FK`
    FOREIGN KEY (`Empresa_Empresa_ID`) REFERENCES `Empresa`(`Empresa_ID`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Solicitud_empleo` (
  `id_solicitud_empleo` INT AUTO_INCREMENT PRIMARY KEY,
  `fecha_postulacion` VARCHAR(30) NOT NULL,
  `nombre_completo` VARCHAR(50) NOT NULL,
  `descripcion_solicitante` VARCHAR(300) NULL,
  `cv_filename` VARCHAR(255) NULL,
  `Vacante_id_vacante` INT NOT NULL,
  CONSTRAINT `Solicitud_empleo_Vacante_FK`
    FOREIGN KEY (`Vacante_id_vacante`) REFERENCES `Vacante`(`id_vacante`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Contacto` (
  `id_contacto` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(80) NOT NULL,
  `apellido` VARCHAR(80) NULL,
  `contacto` VARCHAR(120) NOT NULL,
  `correo` VARCHAR(180) NULL,
  `Empresa_Empresa_ID` INT NULL,
  `Solicitud_empleo_id_solicitud_empleo` INT NULL,
  `id_empresa` INT NULL,
  CONSTRAINT `Contacto_Empresa_FK`
    FOREIGN KEY (`id_empresa`) REFERENCES `Empresa`(`id_empresa`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `Contacto_EmpresaID_FK`
    FOREIGN KEY (`Empresa_Empresa_ID`) REFERENCES `Empresa`(`Empresa_ID`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `Contacto_Solicitud_empleo_FK`
    FOREIGN KEY (`Solicitud_empleo_id_solicitud_empleo`) REFERENCES `Solicitud_empleo`(`id_solicitud_empleo`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Tipo_contacto` (
  `id_tipocontacto` INT AUTO_INCREMENT PRIMARY KEY,
  `Tipocontacto` VARCHAR(25) NULL,
  `Contacto_id_contacto` INT NOT NULL,
  CONSTRAINT `Tipo_contacto_Contacto_FK`
    FOREIGN KEY (`Contacto_id_contacto`) REFERENCES `Contacto`(`id_contacto`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATOS BASE DEL MODELO RELACIONAL
-- ============================================================
INSERT IGNORE INTO `Provincia` (`id_provincia`, `nombre`) VALUES (1, 'Distrito Nacional');
INSERT IGNORE INTO `Municipio` (`id_Municipio`, `nombre`, `Provincia_id_provincia`) VALUES (1, 'Santo Domingo', 1);
INSERT IGNORE INTO `Calle` (`id_calle`, `nombre`, `Municipio_id_Municipio`) VALUES (1, 'No especificada', 1);
INSERT IGNORE INTO `Direccion` (`id_direccion`, `sector`, `Provincia_id_provincia`) VALUES (1, 'No especificado', 1);
INSERT IGNORE INTO `Empresa` (`Empresa_ID`, `id_empresa`, `telefono`, `nombre`, `Direccion_id_dirrecion`, `mision`, `vision`, `valores`) VALUES
(1, 1, '', 'Ferretería Super Jimmy', 1,
 'Ofrecer productos ferreteros y soluciones prácticas con servicio cercano y responsable.',
 'Ser una ferretería de referencia por disponibilidad, servicio y confianza.',
 'Responsabilidad, honestidad, servicio, compromiso y calidad.');

INSERT IGNORE INTO `Horario` (`id_horario`, `hora_apertura`, `hora_cierre`, `dia_semana`, `Empresa_Empresa_ID`, `id_empresa`) VALUES
(1, '08:00', '18:00', 'Lunes a viernes', 1, 1),
(2, '08:00', '14:00', 'Sábado', 1, 1);

INSERT IGNORE INTO `Servicio` (`id_servicio`, `nombre`, `precio`, `descripcion`, `Empresa_Empresa_ID`, `id_empresa`) VALUES
(1, 'Venta de productos ferreteros', NULL, 'Atención y orientación en la compra de materiales y herramientas.', 1, 1),
(2, 'Cotización de materiales', NULL, 'Preparación de cotizaciones según disponibilidad y necesidad del cliente.', 1, 1),
(3, 'Entrega coordinada', NULL, 'Coordinación de entrega según zona, volumen y disponibilidad de ruta.', 1, 1);

