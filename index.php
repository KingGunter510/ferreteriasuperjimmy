<?php
/**
 * Ferretería Super Jimmy
 * Aplicación organizada en PHP + MySQL para XAMPP/phpMyAdmin.
 */

// ── CONFIGURACIÓN ────────────────────────────────────────────────────────────
require_once __DIR__ . '/config/conexion.php';
if (is_file(__DIR__ . '/config/correo.php')) {
    require_once __DIR__ . '/config/correo.php';
}

define('UPLOAD_CV',       __DIR__ . '/subir_archivos/cv');
define('UPLOAD_PROD_IMG', __DIR__ . '/subir_archivos/productos');
define('MAX_FILE_SIZE',   16 * 1024 * 1024); // 16 MB
define('ALLOWED_CV',      ['pdf','doc','docx']);
define('ALLOWED_IMG',     ['png','jpg','jpeg','webp','gif']);

// Claves de administración activas:
// 1) jimmy2026
// 2) superjimmy2026
// 3) ferreteria2026
// Para cambiar/agregar claves: genera hashes con
// php -r "echo password_hash('NUEVA_CLAVE', PASSWORD_BCRYPT);"
// y colócalos separados por coma en ADMIN_PASSWORD_HASHES.
define('ADMIN_HASHES', array_filter(array_map('trim', explode(',', getenv('ADMIN_PASSWORD_HASHES') ?: implode(',', [
    '$2y$12$Yco7CwYypOb89IlYt0i8IOcvTLuwrP763vKAb9PoRY7rAtLp/6Jn.',
    '$2y$12$9qytbKuAAttS4GoFTg058uU/oTFS7J0k.QQUJkzsfnO8GN1dr9wou',
    '$2y$12$474WVlWoXdMJofNIpk5mGe66.ZjSGYl5uc3pos/P8qeaAw7n1U8nO',
])))));

// Correo que recibirá las aplicaciones de vacantes.
// Para prueba quedó configurado el correo indicado.
if (!defined('VACANTES_EMAIL')) { define('VACANTES_EMAIL', getenv('VACANTES_EMAIL') ?: 'contabilidadjimmy06@gmail.com'); }
if (!defined('SITE_EMAIL_FROM')) { define('SITE_EMAIL_FROM', getenv('SITE_EMAIL_FROM') ?: 'no-reply@ferreteriasuperjimmy.local'); }
if (!defined('SMTP_ENABLED')) { define('SMTP_ENABLED', (getenv('SMTP_ENABLED') ?: '0') === '1'); }
if (!defined('SMTP_HOST')) { define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com'); }
if (!defined('SMTP_PORT')) { define('SMTP_PORT', (int)(getenv('SMTP_PORT') ?: 587)); }
if (!defined('SMTP_USER')) { define('SMTP_USER', getenv('SMTP_USER') ?: ''); }
if (!defined('SMTP_PASS')) { define('SMTP_PASS', getenv('SMTP_PASS') ?: ''); }
if (!defined('SMTP_FROM_EMAIL')) { define('SMTP_FROM_EMAIL', getenv('SMTP_FROM_EMAIL') ?: (SMTP_USER ?: SITE_EMAIL_FROM)); }
if (!defined('SMTP_FROM_NAME')) { define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: 'Ferretería Super Jimmy'); }

session_name('superjimmy_session');
session_start();

@mkdir(UPLOAD_CV,       0755, true);
@mkdir(UPLOAD_PROD_IMG, 0755, true);

// ── CORS ─────────────────────────────────────────────────────────────────────
header('Access-Control-Allow-Origin: ' . ($_SERVER['HTTP_ORIGIN'] ?? '*'));
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// ── BASE DE DATOS (MySQL/MariaDB vía PDO) ────────────────────────────────────

function crear_modelo_logico_relacional(): void {
    db()->exec(<<<'SQL'
-- ============================================================
-- MODELO LÓGICO / RELACIONAL OFICIAL SEGÚN LOS DIAGRAMAS
-- Entidades: Direccion, Servicio, Calle, Municipio, Provincia,
-- Horario, Oferta, Producto, Empresa, Vacante, producto_oferta,
-- Solicitud_empleo, Tipo_contacto, Contacto y Categoria.
-- ============================================================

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

SQL);
}

function sincronizar_modelo_logico_desde_tablas_web(): void {
    $pdo = db();
    $pdo->exec(<<<'SQL'
INSERT IGNORE INTO `Provincia` (`id_provincia`, `nombre`) VALUES (1, 'Distrito Nacional');
INSERT IGNORE INTO `Municipio` (`id_Municipio`, `nombre`, `Provincia_id_provincia`) VALUES (1, 'Santo Domingo', 1);
INSERT IGNORE INTO `Calle` (`id_calle`, `nombre`, `Municipio_id_Municipio`) VALUES (1, 'No especificada', 1);
INSERT IGNORE INTO `Direccion` (`id_direccion`, `sector`, `Provincia_id_provincia`) VALUES (1, 'No especificado', 1);
INSERT IGNORE INTO `Empresa` (`Empresa_ID`, `id_empresa`, `telefono`, `nombre`, `Direccion_id_dirrecion`, `mision`, `vision`, `valores`) VALUES
(1, 1, '', 'Ferretería Super Jimmy', 1, 'Ofrecer productos ferreteros y soluciones prácticas con servicio cercano y responsable.', 'Ser una ferretería de referencia por disponibilidad, servicio y confianza.', 'Responsabilidad, honestidad, servicio, compromiso y calidad.');
INSERT IGNORE INTO `Horario` (`id_horario`, `hora_apertura`, `hora_cierre`, `dia_semana`, `Empresa_Empresa_ID`, `id_empresa`) VALUES
(1, '08:00', '18:00', 'Lunes a viernes', 1, 1),
(2, '08:00', '14:00', 'Sábado', 1, 1);
INSERT IGNORE INTO `Servicio` (`id_servicio`, `nombre`, `precio`, `descripcion`, `Empresa_Empresa_ID`, `id_empresa`) VALUES
(1, 'Venta de productos ferreteros', NULL, 'Atención y orientación en la compra de materiales y herramientas.', 1, 1),
(2, 'Cotización de materiales', NULL, 'Preparación de cotizaciones según disponibilidad y necesidad del cliente.', 1, 1),
(3, 'Entrega coordinada', NULL, 'Coordinación de entrega según zona, volumen y disponibilidad de ruta.', 1, 1);

INSERT IGNORE INTO `Categoria` (`nombre`, `descripcion`, `Empresa_id_empresa`)
SELECT DISTINCT COALESCE(NULLIF(TRIM(`categoria`), ''), 'General'), CONCAT('Categoría ', COALESCE(NULLIF(TRIM(`categoria`), ''), 'General')), 1
FROM `productos`;

INSERT IGNORE INTO `Producto` (`id_producto`, `nombre`, `descripcion`, `precio`, `imagen`, `Marca`, `Empresa_Empresa_ID`, `Categoria_id_categoria`)
SELECT p.`id`, LEFT(p.`nombre`, 100), LEFT(COALESCE(p.`descripcion`, ''), 100), p.`precio`, p.`imagen`, p.`marca`, 1, c.`id_categoria`
FROM `productos` p
JOIN `Categoria` c ON c.`nombre` = COALESCE(NULLIF(TRIM(p.`categoria`), ''), 'General') AND c.`Empresa_id_empresa` = 1;

INSERT IGNORE INTO `Oferta` (`id_oferta`, `nombre`, `descuento`, `descripcion`, `imagen`)
SELECT p.`id`, LEFT(CONCAT('Oferta ', p.`nombre`), 100),
       CASE WHEN p.`precio` > 0 AND p.`precio_oferta` IS NOT NULL THEN ROUND((1 - (p.`precio_oferta` / p.`precio`)) * 100, 2) ELSE 0 END,
       LEFT(COALESCE(p.`descripcion`, 'Oferta disponible'), 100), p.`imagen`
FROM `productos` p
WHERE p.`en_oferta` = 1;

INSERT IGNORE INTO `producto_oferta` (`Producto_id_producto`, `Oferta_id_oferta`, `estado`)
SELECT p.`id`, p.`id`, 'activa'
FROM `productos` p
WHERE p.`en_oferta` = 1;

INSERT IGNORE INTO `Vacante` (`id_vacante`, `puesto`, `descripcion`, `Empresa_Empresa_ID`, `id_empresa`)
SELECT v.`id`, v.`titulo`, COALESCE(v.`descripcion`, ''), 1, 1
FROM `vacantes` v;
SQL);
}

function sincronizar_producto_modelo_logico(int $productoId): void {
    $pdo = db();
    $st = $pdo->prepare("SELECT * FROM productos WHERE id=?");
    $st->execute([$productoId]);
    $p = $st->fetch();
    if (!$p) return;

    $categoria = trim((string)($p['categoria'] ?? 'General')) ?: 'General';
    $pdo->prepare("INSERT IGNORE INTO `Categoria` (`nombre`, `descripcion`, `Empresa_id_empresa`) VALUES (?, ?, 1)")
        ->execute([$categoria, 'Categoría ' . $categoria]);
    $catSt = $pdo->prepare("SELECT id_categoria FROM `Categoria` WHERE nombre=? AND Empresa_id_empresa=1 LIMIT 1");
    $catSt->execute([$categoria]);
    $catId = (int)$catSt->fetchColumn();
    if ($catId <= 0) return;

    $pdo->prepare("
        INSERT INTO `Producto` (`id_producto`, `nombre`, `descripcion`, `precio`, `imagen`, `Marca`, `Empresa_Empresa_ID`, `Categoria_id_categoria`)
        VALUES (?, ?, ?, ?, ?, ?, 1, ?)
        ON DUPLICATE KEY UPDATE nombre=VALUES(nombre), descripcion=VALUES(descripcion), precio=VALUES(precio), imagen=VALUES(imagen), Marca=VALUES(Marca), Categoria_id_categoria=VALUES(Categoria_id_categoria)
    ")->execute([
        (int)$p['id'], substr((string)$p['nombre'], 0, 100), substr((string)($p['descripcion'] ?? ''), 0, 100), (float)$p['precio'], $p['imagen'] ?? null, $p['marca'] ?? null, $catId
    ]);

    if ((int)$p['en_oferta'] === 1) {
        $descuento = 0;
        if ((float)$p['precio'] > 0 && $p['precio_oferta'] !== null) {
            $descuento = round((1 - ((float)$p['precio_oferta'] / (float)$p['precio'])) * 100, 2);
        }
        $pdo->prepare("
            INSERT INTO `Oferta` (`id_oferta`, `nombre`, `descuento`, `descripcion`, `imagen`)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE nombre=VALUES(nombre), descuento=VALUES(descuento), descripcion=VALUES(descripcion), imagen=VALUES(imagen)
        ")->execute([(int)$p['id'], substr('Oferta ' . (string)$p['nombre'], 0, 100), $descuento, substr((string)($p['descripcion'] ?: 'Oferta disponible'), 0, 100), $p['imagen'] ?? null]);
        $pdo->prepare("
            INSERT INTO `producto_oferta` (`Producto_id_producto`, `Oferta_id_oferta`, `estado`) VALUES (?, ?, 'activa')
            ON DUPLICATE KEY UPDATE estado='activa'
        ")->execute([(int)$p['id'], (int)$p['id']]);
    } else {
        $pdo->prepare("UPDATE `producto_oferta` SET estado='inactiva' WHERE Producto_id_producto=?")->execute([(int)$p['id']]);
    }
}

function sincronizar_vacante_modelo_logico(int $vacanteId): void {
    $pdo = db();
    $st = $pdo->prepare("SELECT * FROM vacantes WHERE id=?");
    $st->execute([$vacanteId]);
    $v = $st->fetch();
    if (!$v) return;
    $pdo->prepare("
        INSERT INTO `Vacante` (`id_vacante`, `puesto`, `descripcion`, `Empresa_Empresa_ID`, `id_empresa`)
        VALUES (?, ?, ?, 1, 1)
        ON DUPLICATE KEY UPDATE puesto=VALUES(puesto), descripcion=VALUES(descripcion)
    ")->execute([(int)$v['id'], $v['titulo'], $v['descripcion'] ?? '']);
}

function registrar_solicitud_modelo_logico(int $aplicacionId, int $vacanteId, string $nombre, string $email, string $telefono, string $mensaje, ?string $cv_filename): void {
    $pdo = db();
    sincronizar_vacante_modelo_logico($vacanteId);

    $pdo->prepare("
        INSERT IGNORE INTO `Solicitud_empleo` (`id_solicitud_empleo`, `fecha_postulacion`, `nombre_completo`, `descripcion_solicitante`, `cv_filename`, `Vacante_id_vacante`)
        VALUES (?, ?, ?, ?, ?, ?)
    ")->execute([$aplicacionId, date('Y-m-d H:i:s'), substr($nombre, 0, 50), substr($mensaje, 0, 300), $cv_filename, $vacanteId]);

    $partes = preg_split('/\s+/', trim($nombre), 2);
    $nombreBase = substr($partes[0] ?? $nombre, 0, 80);
    $apellido = isset($partes[1]) ? substr($partes[1], 0, 80) : null;
    $contacto = $telefono ?: $email;

    $pdo->prepare("
        INSERT INTO `Contacto` (`nombre`, `apellido`, `contacto`, `correo`, `Empresa_Empresa_ID`, `Solicitud_empleo_id_solicitud_empleo`, `id_empresa`)
        VALUES (?, ?, ?, ?, 1, ?, 1)
    ")->execute([$nombreBase, $apellido, $contacto, $email, $aplicacionId]);
    $contactoId = (int)$pdo->lastInsertId();
    if ($contactoId > 0) {
        $pdo->prepare("INSERT INTO `Tipo_contacto` (`Tipocontacto`, `Contacto_id_contacto`) VALUES ('Email', ?)")->execute([$contactoId]);
    }
}

function init_db(): void {
    crear_modelo_logico_relacional();
    db()->exec("
        CREATE TABLE IF NOT EXISTS vacantes (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            titulo      VARCHAR(180) NOT NULL,
            tipo        VARCHAR(80) DEFAULT 'Tiempo completo',
            modalidad   VARCHAR(80) DEFAULT 'Presencial',
            descripcion TEXT NULL,
            activa      TINYINT(1) DEFAULT 1,
            creada_en   DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        CREATE TABLE IF NOT EXISTS aplicaciones (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            vacante_id  INT NOT NULL,
            nombre      VARCHAR(160) NOT NULL,
            email       VARCHAR(180) NOT NULL,
            telefono    VARCHAR(60) NULL,
            mensaje     TEXT NULL,
            cv_filename VARCHAR(255) NULL,
            enviado_en  DATETIME DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_aplicaciones_vacantes
                FOREIGN KEY (vacante_id) REFERENCES vacantes(id)
                ON UPDATE CASCADE ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        CREATE TABLE IF NOT EXISTS productos (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            nombre        VARCHAR(255) NOT NULL,
            marca         VARCHAR(120) NULL,
            ref           VARCHAR(80) NULL,
            precio        DECIMAL(12,2) NOT NULL DEFAULT 0,
            descripcion   TEXT NULL,
            imagen        VARCHAR(255) NULL,
            categoria     VARCHAR(120) DEFAULT 'General',
            en_oferta     TINYINT(1) DEFAULT 0,
            precio_oferta DECIMAL(12,2) NULL,
            activo        TINYINT(1) DEFAULT 1,
            creado_en     DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_categoria (categoria),
            INDEX idx_activo (activo),
            INDEX idx_oferta (en_oferta),
            INDEX idx_ref (ref)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    poblar_db_minima();
}

function poblar_db_minima(): void {
    $pdo = db();

    if ((int)$pdo->query("SELECT COUNT(*) FROM vacantes")->fetchColumn() === 0) {
        $pdo->exec("
            INSERT INTO vacantes (titulo, tipo, modalidad, descripcion) VALUES
            ('Área de Caja','Tiempo completo','Presencial','Buscamos persona responsable, honesta y con buena actitud para manejo de caja. Experiencia en cobros y trato al cliente es un plus.'),
            ('Área de Ventas','Tiempo completo','Presencial','Buscamos persona con habilidades de comunicación y servicio al cliente para apoyar en ventas y asesoría de productos en tienda.'),
            ('Chofer','Tiempo completo','Presencial','Buscamos chofer responsable para entregas a domicilio. Requiere licencia de conducir vigente y conocimiento de las rutas locales.');
        ");
    }

    // Si todavía no importaste el SQL grande, deja productos de muestra para que la página funcione.
    if ((int)$pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn() === 0) {
        $pdo->exec("
            INSERT INTO productos (nombre, marca, precio, descripcion, categoria, en_oferta, precio_oferta) VALUES
            ('Pintura Interior Blanca 1 Galón','Premium',850,'Alta cobertura para interiores.','Pinturas',1,595),
            ('Cable Eléctrico 12 AWG (Rollo 100m)','TechWire',1500,'Cable certificado para instalaciones.','Electricidad',1,1125),
            ('Set de Plomería Completo','HidroPlus',2400,'Tuberías PVC + accesorios.','Plomería',1,1920),
            ('Taladro Percutor 750W','PowerTool',3200,'Ideal para concreto y madera.','Herramientas',0,NULL),
            ('Cemento Portland 50kg','CementoRD',680,'Para construcción general.','Construcción',0,NULL),
            ('Lavamanos Cerámico Blanco','CeraStyle',1850,'Moderno y resistente.','Cerámicas',0,NULL),
            ('Silla de Madera Tapizada','MuebleCraft',2200,'Confort y durabilidad.','Muebles',0,NULL),
            ('Ventilador de Techo 52\"','AirMax',4500,'3 velocidades, silencioso.','Electrodomésticos',0,NULL);
        ");
    }

    // Mantiene visible y actualizado el modelo lógico/relacional del diagrama.
    sincronizar_modelo_logico_desde_tablas_web();
}

// ── HELPERS ──────────────────────────────────────────────────────────────────
function json_out(mixed $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function get_body(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw ?: '{}', true) ?? [];
}

function allowed_file(string $filename, array $allowed): bool {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, $allowed, true);
}

function secure_filename(string $filename): string {
    $ext  = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $base = preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($filename, PATHINFO_FILENAME));
    return substr($base, 0, 80) . '.' . $ext;
}

function admin_required(): void {
    if (empty($_SESSION['admin'])) { json_out(['error' => 'No autorizado'], 401); }
}

function vacante_to_dict(array $row): array {
    return [
        'id'        => (int)$row['id'],
        'titulo'    => $row['titulo'],
        'tipo'      => $row['tipo'],
        'modalidad' => $row['modalidad'],
        'descripcion'=> $row['descripcion'],
        'activa'    => (bool)$row['activa'],
        'creada_en' => $row['creada_en'],
    ];
}

function aplicacion_to_dict(array $row): array {
    return [
        'id'          => (int)$row['id'],
        'vacante_id'  => (int)$row['vacante_id'],
        'vacante'     => $row['vacante_titulo'] ?? '',
        'nombre'      => $row['nombre'],
        'email'       => $row['email'],
        'telefono'    => $row['telefono'],
        'mensaje'     => $row['mensaje'],
        'cv_filename' => $row['cv_filename'],
        'enviado_en'  => $row['enviado_en'],
    ];
}

function safe_mail_header(string $value): string {
    return trim(str_replace(["\r", "\n"], '', $value));
}

function enviar_correo_aplicacion(array $vacante, string $nombre, string $email, string $telefono, string $mensaje, ?string $cv_filename): bool {
    $to = trim(VACANTES_EMAIL);
    if ($to === '') return false;

    $subject = 'Nueva aplicación a vacante: ' . ($vacante['titulo'] ?? 'Vacante');
    $boundary = 'superjimmy_' . md5(uniqid('', true));
    $replyTo = safe_mail_header($email);

    $fromEmail = SMTP_ENABLED && trim((string)SMTP_FROM_EMAIL) !== '' ? safe_mail_header((string)SMTP_FROM_EMAIL) : safe_mail_header(SITE_EMAIL_FROM);
    $fromName = safe_mail_header((string)SMTP_FROM_NAME);

    $texto = "Se recibió una nueva aplicación en la página web de Ferretería Super Jimmy.\r\n\r\n"
        . "Vacante: " . ($vacante['titulo'] ?? 'Vacante') . "\r\n"
        . "Nombre: $nombre\r\n"
        . "Correo: $email\r\n"
        . "Teléfono: " . ($telefono ?: 'No indicado') . "\r\n\r\n"
        . "Mensaje:\r\n" . ($mensaje ?: 'No indicado') . "\r\n\r\n"
        . "Fecha: " . date('d/m/Y H:i') . "\r\n";

    $body  = "--$boundary\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $texto . "\r\n";

    if ($cv_filename) {
        $cv_filename = basename($cv_filename);
        $path = UPLOAD_CV . '/' . $cv_filename;
        if (is_file($path) && is_readable($path)) {
            $fileData = chunk_split(base64_encode((string)file_get_contents($path)));
            $mime = mime_by_ext(strtolower(pathinfo($cv_filename, PATHINFO_EXTENSION)));
            $body .= "--$boundary\r\n";
            $body .= "Content-Type: $mime; name=\"$cv_filename\"\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n";
            $body .= "Content-Disposition: attachment; filename=\"$cv_filename\"\r\n\r\n";
            $body .= $fileData . "\r\n";
        }
    }

    $body .= "--$boundary--\r\n";

    $headers = [
        'MIME-Version: 1.0',
        'From: ' . $fromName . ' <' . $fromEmail . '>',
        'Reply-To: ' . $replyTo,
        'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
    ];

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    if (SMTP_ENABLED && trim((string)SMTP_USER) !== '' && trim((string)SMTP_PASS) !== '') {
        return smtp_send_mail($to, $encodedSubject, $body, $headers, $fromEmail);
    }

    return @mail($to, $encodedSubject, $body, implode("\r\n", $headers));
}

function smtp_read_response($socket): string {
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $response;
}

function smtp_command($socket, string $command, array $expectedCodes): bool {
    if ($command !== '') {
        fwrite($socket, $command . "\r\n");
    }
    $response = smtp_read_response($socket);
    $code = (int)substr($response, 0, 3);
    return in_array($code, $expectedCodes, true);
}

function smtp_send_mail(string $to, string $subject, string $body, array $headers, string $fromEmail): bool {
    $host = (string)SMTP_HOST;
    $port = (int)SMTP_PORT;
    $user = (string)SMTP_USER;
    $pass = (string)SMTP_PASS;
    $errno = 0;
    $errstr = '';

    $socket = @fsockopen($host, $port, $errno, $errstr, 20);
    if (!$socket) {
        return false;
    }
    stream_set_timeout($socket, 20);

    if (!smtp_command($socket, '', [220])) { fclose($socket); return false; }
    if (!smtp_command($socket, 'EHLO localhost', [250])) { fclose($socket); return false; }

    if ($port === 587) {
        if (!smtp_command($socket, 'STARTTLS', [220])) { fclose($socket); return false; }
        if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { fclose($socket); return false; }
        if (!smtp_command($socket, 'EHLO localhost', [250])) { fclose($socket); return false; }
    }

    if (!smtp_command($socket, 'AUTH LOGIN', [334])) { fclose($socket); return false; }
    if (!smtp_command($socket, base64_encode($user), [334])) { fclose($socket); return false; }
    if (!smtp_command($socket, base64_encode($pass), [235])) { fclose($socket); return false; }

    if (!smtp_command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250])) { fclose($socket); return false; }
    if (!smtp_command($socket, 'RCPT TO:<' . safe_mail_header($to) . '>', [250, 251])) { fclose($socket); return false; }
    if (!smtp_command($socket, 'DATA', [354])) { fclose($socket); return false; }

    $messageHeaders = array_merge([
        'To: <' . safe_mail_header($to) . '>',
        'Subject: ' . $subject,
        'Date: ' . date(DATE_RFC2822),
    ], $headers);

    $message = implode("\r\n", $messageHeaders) . "\r\n\r\n" . $body;
    $message = preg_replace('/^\./m', '..', $message);
    fwrite($socket, $message . "\r\n.\r\n");
    $response = smtp_read_response($socket);
    $sent = in_array((int)substr($response, 0, 3), [250], true);
    smtp_command($socket, 'QUIT', [221, 250]);
    fclose($socket);
    return $sent;
}

function producto_to_dict(array $row): array {
    $imagen = $row['imagen']
        ? '/subir_archivos/productos/' . $row['imagen']
        : null;
    return [
        'id'           => (int)$row['id'],
        'nombre'       => $row['nombre'],
        'marca'        => $row['marca'],
        'ref'          => $row['ref'] ?? '',
        'precio'       => (float)$row['precio'],
        'descripcion'  => $row['descripcion'],
        'imagen'       => $imagen,
        'categoria'    => $row['categoria'],
        'en_oferta'    => (bool)$row['en_oferta'],
        'precio_oferta'=> $row['precio_oferta'] !== null ? (float)$row['precio_oferta'] : null,
        'activo'       => (bool)$row['activo'],
        'creado_en'    => $row['creado_en'],
    ];
}

// ── ENRUTADOR ─────────────────────────────────────────────────────────────────
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'HEAD') { $method = 'GET'; }
if ($method === 'POST' && isset($_GET['_method'])) {
    $override = strtoupper((string)$_GET['_method']);
    if (in_array($override, ['PUT','DELETE'], true)) { $method = $override; }
}

// Quitar base path si la app está en subdirectorio.
// Solo se aplica cuando el front-controller real es index.php; esto evita romper
// la carga de CSS/JS en el servidor PHP integrado.
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$base = (basename($scriptName) === 'index.php') ? rtrim(dirname($scriptName), '/') : '';
if ($base && strpos($uri, $base) === 0) {
    $uri = substr($uri, strlen($base));
}
$uri = '/' . ltrim($uri, '/');

// ── RUTAS DE PÁGINAS MODULARES ─────────────────────────────────────────────
if ($uri === '/'                && $method === 'GET') { render_view('inicio.php'); }
if ($uri === '/inicio'          && $method === 'GET') { render_view('inicio.php'); }
if ($uri === '/productos'       && $method === 'GET') { render_view('productos.php'); }
if ($uri === '/vacantes'        && $method === 'GET') { render_view('vacantes.php'); }
if ($uri === '/admin'           && $method === 'GET') { render_view('admin.php'); }
if ($uri === '/admin/productos' && $method === 'GET') { render_view('admin.php'); }
if ($uri === '/admin/vacantes'  && $method === 'GET') { render_view('admin.php'); }

// Servir imágenes de productos
if (preg_match('#^/subir_archivos/productos/(.+)$#', $uri, $m)) {
    serve_upload(UPLOAD_PROD_IMG, $m[1]);
}
// Servir CVs (solo admin)
if (preg_match('#^/subir_archivos/cv/(.+)$#', $uri, $m)) {
    admin_required();
    serve_upload(UPLOAD_CV, $m[1]);
}

// Si no es API y no coincidió con una ruta anterior, intentar servir archivo estático.
// Esto evita cargar la base de datos para CSS, JS, imágenes y recursos del frontend.
if (!str_starts_with($uri, '/api/')) {
    serve_static_file($uri);
}

// ── API ──────────────────────────────────────────────────────────────────────
init_db();

// Vacantes
if ($uri === '/api/vacantes' && $method === 'GET')    route_listar_vacantes();
if ($uri === '/api/vacantes' && $method === 'POST') { admin_required(); route_crear_vacante(); }
if (preg_match('#^/api/vacantes/(\d+)$#', $uri, $m)) {
    $vid = (int)$m[1];
    if ($method === 'GET')    route_obtener_vacante($vid);
    if ($method === 'PUT')  { admin_required(); route_actualizar_vacante($vid); }
    if ($method === 'DELETE') { admin_required(); route_eliminar_vacante($vid); }
}
if (preg_match('#^/api/vacantes/(\d+)/aplicar$#', $uri, $m) && $method === 'POST')
    route_aplicar_vacante((int)$m[1]);
if (preg_match('#^/api/vacantes/(\d+)/aplicaciones$#', $uri, $m) && $method === 'GET') {
    admin_required();
    route_aplicaciones_por_vacante((int)$m[1]);
}

// Aplicaciones
if ($uri === '/api/aplicaciones' && $method === 'GET') { admin_required(); route_listar_aplicaciones(); }

// Admin auth
if ($uri === '/api/admin/login'  && $method === 'POST') route_admin_login();
if ($uri === '/api/admin/logout' && $method === 'POST') route_admin_logout();
if ($uri === '/api/admin/check'  && $method === 'GET')  route_admin_check();

// Productos
if ($uri === '/api/productos' && $method === 'GET')  route_listar_productos();
if ($uri === '/api/productos' && $method === 'POST') { admin_required(); route_crear_producto(); }
if (preg_match('#^/api/productos/(\d+)$#', $uri, $m)) {
    $pid = (int)$m[1];
    if ($method === 'GET')    route_obtener_producto($pid);
    if ($method === 'PUT')  { admin_required(); route_actualizar_producto($pid); }
    if ($method === 'DELETE'){ admin_required(); route_eliminar_producto($pid); }
}
if ($uri === '/api/categorias' && $method === 'GET') route_listar_categorias();

// Si ninguna ruta API coincide, responder 404.
serve_static_file($uri);

// ── HELPERS DE ARCHIVOS ──────────────────────────────────────────────────────
function render_view(string $name): never {
    $path = __DIR__ . '/paginas/' . basename($name);
    if (!file_exists($path)) { http_response_code(404); echo '404 Not Found'; exit; }
    header('Content-Type: text/html; charset=utf-8');
    include $path;
    exit;
}

function serve_file(string $name): never {
    $path = __DIR__ . '/' . $name;
    if (!file_exists($path)) { http_response_code(404); echo '404 Not Found'; exit; }
    $mime = mime_by_ext(pathinfo($name, PATHINFO_EXTENSION));
    header("Content-Type: $mime");
    readfile($path);
    exit;
}

function serve_upload(string $dir, string $filename): never {
    $filename = basename($filename);
    $path = $dir . '/' . $filename;
    if (!file_exists($path)) { http_response_code(404); echo '404'; exit; }
    $ext  = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    header('Content-Type: ' . mime_by_ext($ext));
    header('Content-Disposition: inline; filename="' . $filename . '"');
    readfile($path);
    exit;
}

function serve_static_file(string $uri): never {
    $safe = realpath(__DIR__ . $uri);
    if ($safe && strpos($safe, __DIR__) === 0 && is_file($safe)) {
        $ext = strtolower(pathinfo($safe, PATHINFO_EXTENSION));
        header('Content-Type: ' . mime_by_ext($ext));
        readfile($safe);
        exit;
    }
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

function mime_by_ext(string $ext): string {
    return match($ext) {
        'html'        => 'text/html; charset=utf-8',
        'css'         => 'text/css',
        'js'          => 'application/javascript',
        'json'        => 'application/json',
        'png'         => 'image/png',
        'jpg','jpeg'  => 'image/jpeg',
        'gif'         => 'image/gif',
        'webp'        => 'image/webp',
        'svg'         => 'image/svg+xml',
        'pdf'         => 'application/pdf',
        'doc'         => 'application/msword',
        'docx'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'ico'         => 'image/x-icon',
        'woff'        => 'font/woff',
        'woff2'       => 'font/woff2',
        'ttf'         => 'font/ttf',
        default       => 'application/octet-stream',
    };
}

// ── CONTROLADORES: VACANTES ───────────────────────────────────────────────────
function route_listar_vacantes(): never {
    // Público: solo vacantes activas. Admin: todas, incluyendo inactivas para poder editarlas/reactivarlas.
    $adminMode = isset($_GET['admin']) && $_GET['admin'] === '1';
    if ($adminMode) {
        admin_required();
        $rows = db()->query("SELECT * FROM vacantes ORDER BY activa DESC, creada_en DESC")->fetchAll();
    } else {
        $rows = db()->query("SELECT * FROM vacantes WHERE activa=1 ORDER BY creada_en DESC")->fetchAll();
    }
    json_out(array_map('vacante_to_dict', $rows));
}

function route_obtener_vacante(int $id): never {
    $st = db()->prepare("SELECT * FROM vacantes WHERE id=?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) json_out(['error' => 'Not found'], 404);
    json_out(vacante_to_dict($row));
}

function route_crear_vacante(): never {
    $data = get_body();
    if (empty($data['titulo'])) json_out(['error' => 'El campo titulo es requerido'], 400);
    $activa = isset($data['activa']) ? (int)(bool)$data['activa'] : 1;
    $st = db()->prepare("INSERT INTO vacantes (titulo, tipo, modalidad, descripcion, activa) VALUES (?,?,?,?,?)");
    $st->execute([
        $data['titulo'],
        $data['tipo']       ?? 'Tiempo completo',
        $data['modalidad']  ?? 'Presencial',
        $data['descripcion'] ?? null,
        $activa,
    ]);
    $id = db()->lastInsertId();
    sincronizar_vacante_modelo_logico((int)$id);
    $row = db()->prepare("SELECT * FROM vacantes WHERE id=?");
    $row->execute([$id]);
    json_out(vacante_to_dict($row->fetch()), 201);
}

function route_actualizar_vacante(int $id): never {
    $st = db()->prepare("SELECT * FROM vacantes WHERE id=?");
    $st->execute([$id]);
    $vacante = $st->fetch();
    if (!$vacante) json_out(['error' => 'Not found'], 404);

    $data  = get_body();
    $titulo      = $data['titulo']      ?? $vacante['titulo'];
    $tipo        = $data['tipo']        ?? $vacante['tipo'];
    $modalidad   = $data['modalidad']   ?? $vacante['modalidad'];
    $descripcion = $data['descripcion'] ?? $vacante['descripcion'];
    $activa      = isset($data['activa']) ? (int)(bool)$data['activa'] : (int)$vacante['activa'];

    db()->prepare("UPDATE vacantes SET titulo=?, tipo=?, modalidad=?, descripcion=?, activa=? WHERE id=?")
       ->execute([$titulo, $tipo, $modalidad, $descripcion, $activa, $id]);
    sincronizar_vacante_modelo_logico($id);

    $st->execute([$id]);
    json_out(vacante_to_dict(db()->query("SELECT * FROM vacantes WHERE id=$id")->fetch()));
}

function route_eliminar_vacante(int $id): never {
    $st = db()->prepare("SELECT id FROM vacantes WHERE id=?");
    $st->execute([$id]);
    if (!$st->fetch()) json_out(['error' => 'Not found'], 404);
    db()->prepare("UPDATE vacantes SET activa=0 WHERE id=?")->execute([$id]);
    sincronizar_vacante_modelo_logico($id);
    json_out(['mensaje' => 'Vacante desactivada correctamente']);
}

function route_aplicar_vacante(int $vid): never {
    $st = db()->prepare("SELECT id, titulo FROM vacantes WHERE id=? AND activa=1");
    $st->execute([$vid]);
    $vacante = $st->fetch();
    if (!$vacante) json_out(['error' => 'Vacante no encontrada o inactiva'], 404);

    $nombre = trim($_POST['nombre'] ?? '');
    $email  = trim($_POST['email']  ?? '');
    if (!$nombre || !$email) json_out(['error' => 'nombre y email son requeridos'], 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['error' => 'El correo electrónico no es válido'], 400);

    $telefono = trim($_POST['telefono'] ?? '');
    $mensaje  = trim($_POST['mensaje']  ?? '');

    $cv_filename = null;
    if (!empty($_FILES['cv']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['cv'];
        if ($file['size'] > MAX_FILE_SIZE) json_out(['error' => 'Archivo demasiado grande'], 400);
        if (!allowed_file($file['name'], ALLOWED_CV)) json_out(['error' => 'Formato de CV no permitido'], 400);
        $safe = secure_filename($file['name']);
        $ts   = date('YmdHis');
        $cv_filename = "{$ts}_{$safe}";
        move_uploaded_file($file['tmp_name'], UPLOAD_CV . '/' . $cv_filename);
    }

    $st = db()->prepare("INSERT INTO aplicaciones (vacante_id, nombre, email, telefono, mensaje, cv_filename)
                         VALUES (?,?,?,?,?,?)");
    $st->execute([$vid, $nombre, $email, $telefono ?: null, $mensaje ?: null, $cv_filename]);
    $aId = db()->lastInsertId();
    registrar_solicitud_modelo_logico((int)$aId, $vid, $nombre, $email, $telefono, $mensaje, $cv_filename);

    $correo_enviado = enviar_correo_aplicacion($vacante, $nombre, $email, $telefono, $mensaje, $cv_filename);

    json_out([
        'mensaje' => '¡Aplicación enviada correctamente!',
        'id' => (int)$aId,
        'correo_enviado' => $correo_enviado
    ], 201);
}

function route_listar_aplicaciones(): never {
    $rows = db()->query("
        SELECT a.*, v.titulo AS vacante_titulo
        FROM aplicaciones a
        JOIN vacantes v ON a.vacante_id = v.id
        ORDER BY a.enviado_en DESC
    ")->fetchAll();
    json_out(array_map('aplicacion_to_dict', $rows));
}

function route_aplicaciones_por_vacante(int $vid): never {
    $st = db()->prepare("SELECT id FROM vacantes WHERE id=?");
    $st->execute([$vid]);
    if (!$st->fetch()) json_out(['error' => 'Not found'], 404);
    $rows = db()->prepare("
        SELECT a.*, v.titulo AS vacante_titulo
        FROM aplicaciones a
        JOIN vacantes v ON a.vacante_id = v.id
        WHERE a.vacante_id=?
        ORDER BY a.enviado_en DESC
    ");
    $rows->execute([$vid]);
    json_out(array_map('aplicacion_to_dict', $rows->fetchAll()));
}

// ── CONTROLADORES: ADMIN AUTH ────────────────────────────────────────────────
function route_admin_login(): never {
    $data = get_body();
    $password = $data['password'] ?? '';
    if ($password) {
        foreach (ADMIN_HASHES as $hash) {
            if ($hash && password_verify($password, $hash)) {
                $_SESSION['admin'] = true;
                json_out(['ok' => true]);
            }
        }
    }
    json_out(['error' => 'Contraseña incorrecta'], 401);
}

function route_admin_logout(): never {
    unset($_SESSION['admin']);
    session_destroy();
    json_out(['ok' => true]);
}

function route_admin_check(): never {
    json_out(['admin' => !empty($_SESSION['admin'])]);
}

// ── CONTROLADORES: PRODUCTOS ─────────────────────────────────────────────────
function route_listar_productos(): never {
    $cat    = $_GET['categoria'] ?? null;
    $oferta = $_GET['oferta']    ?? null;
    $sql = "SELECT * FROM productos WHERE activo=1";
    $params = [];
    if ($cat)    { $sql .= " AND categoria=?"; $params[] = $cat; }
    if ($oferta) { $sql .= " AND en_oferta=1"; }
    $sql .= " ORDER BY creado_en DESC";
    $st = db()->prepare($sql);
    $st->execute($params);
    json_out(array_map('producto_to_dict', $st->fetchAll()));
}

function route_obtener_producto(int $id): never {
    $st = db()->prepare("SELECT * FROM productos WHERE id=?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) json_out(['error' => 'Not found'], 404);
    json_out(producto_to_dict($row));
}

function route_crear_producto(): never {
    $nombre = trim($_POST['nombre'] ?? '');
    if (!$nombre) json_out(['error' => 'nombre es requerido'], 400);
    $precio = filter_var($_POST['precio'] ?? 0, FILTER_VALIDATE_FLOAT);
    if ($precio === false) json_out(['error' => 'precio inválido'], 400);

    $imagen = null;
    if (!empty($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $img = $_FILES['imagen'];
        if ($img['size'] <= MAX_FILE_SIZE && allowed_file($img['name'], ALLOWED_IMG)) {
            $safe   = secure_filename($img['name']);
            $ts     = date('YmdHis');
            $imagen = "{$ts}_{$safe}";
            move_uploaded_file($img['tmp_name'], UPLOAD_PROD_IMG . '/' . $imagen);
        }
    }

    $precio_oferta = null;
    if (isset($_POST['precio_oferta']) && $_POST['precio_oferta'] !== '') {
        $po = filter_var($_POST['precio_oferta'], FILTER_VALIDATE_FLOAT);
        if ($po !== false) $precio_oferta = $po;
    }
    $en_oferta = ($_POST['en_oferta'] ?? '') === 'true' ? 1 : 0;

    $st = db()->prepare("INSERT INTO productos (nombre, marca, ref, precio, descripcion, imagen, categoria, en_oferta, precio_oferta)
                         VALUES (?,?,?,?,?,?,?,?,?)");
    $st->execute([$nombre, $_POST['marca'] ?? null, $_POST['ref'] ?? null, $precio,
        $_POST['descripcion'] ?? null, $imagen,
        $_POST['categoria']   ?? 'General',
        $en_oferta, $precio_oferta]);
    $pid = db()->lastInsertId();
    sincronizar_producto_modelo_logico((int)$pid);
    $st  = db()->prepare("SELECT * FROM productos WHERE id=?");
    $st->execute([$pid]);
    json_out(producto_to_dict($st->fetch()), 201);
}

function route_actualizar_producto(int $id): never {
    $st = db()->prepare("SELECT * FROM productos WHERE id=?");
    $st->execute([$id]);
    $producto = $st->fetch();
    if (!$producto) json_out(['error' => 'Not found'], 404);

    // Imagen
    if (!empty($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $img = $_FILES['imagen'];
        if ($img['size'] <= MAX_FILE_SIZE && allowed_file($img['name'], ALLOWED_IMG)) {
            $safe   = secure_filename($img['name']);
            $ts     = date('YmdHis');
            $fn     = "{$ts}_{$safe}";
            move_uploaded_file($img['tmp_name'], UPLOAD_PROD_IMG . '/' . $fn);
            $producto['imagen'] = $fn;
        }
    }

    foreach (['nombre','marca','ref','descripcion','categoria'] as $campo) {
        if (isset($_POST[$campo])) $producto[$campo] = $_POST[$campo];
    }
    if (isset($_POST['precio'])) {
        $p = filter_var($_POST['precio'], FILTER_VALIDATE_FLOAT);
        if ($p !== false) $producto['precio'] = $p;
    }
    if (isset($_POST['precio_oferta']) && $_POST['precio_oferta'] !== '') {
        $po = filter_var($_POST['precio_oferta'], FILTER_VALIDATE_FLOAT);
        if ($po !== false) $producto['precio_oferta'] = $po;
    }
    if (isset($_POST['en_oferta'])) {
        $producto['en_oferta'] = ($_POST['en_oferta'] === 'true') ? 1 : 0;
    }

    db()->prepare("UPDATE productos SET nombre=?, marca=?, ref=?, precio=?, descripcion=?, imagen=?,
                   categoria=?, en_oferta=?, precio_oferta=? WHERE id=?")
       ->execute([
           $producto['nombre'], $producto['marca'], $producto['ref'] ?? null, $producto['precio'],
           $producto['descripcion'], $producto['imagen'], $producto['categoria'],
           $producto['en_oferta'], $producto['precio_oferta'], $id
       ]);

    sincronizar_producto_modelo_logico($id);
    $st->execute([$id]);
    json_out(producto_to_dict(db()->query("SELECT * FROM productos WHERE id=$id")->fetch()));
}

function route_eliminar_producto(int $id): never {
    $st = db()->prepare("SELECT id FROM productos WHERE id=?");
    $st->execute([$id]);
    if (!$st->fetch()) json_out(['error' => 'Not found'], 404);
    db()->prepare("UPDATE productos SET activo=0 WHERE id=?")->execute([$id]);
    db()->prepare("UPDATE `producto_oferta` SET estado='inactiva' WHERE Producto_id_producto=?")->execute([$id]);
    json_out(['mensaje' => 'Producto desactivado']);
}

function route_listar_categorias(): never {
    $rows = db()->query("SELECT DISTINCT categoria FROM productos WHERE activo=1")->fetchAll();
    json_out(array_column($rows, 'categoria'));
}
