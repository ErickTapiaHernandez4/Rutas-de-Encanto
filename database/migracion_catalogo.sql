-- =========================================================
--  RUTAS DE ENCANTO — migracion_catalogo.sql (panel de administrador)
--  Importar DESPUÉS de rutas_de_encanto.sql y de migracion_qr_recepcion.sql.
--  No borra nada. Antes de agregar cada columna revisa si ya existe
--  (information_schema.COLUMNS), así que se puede importar varias veces.
--  Agrega:
--    - hoteles: descripcion, foto, servicios, direccion, telefono, activo, orden
--    - usuarios.hotel_id (si falta) y su llave foránea hacia hoteles
--  No toca reservaciones, viajes_guardados ni checkin_tokens.
-- =========================================================
SET NAMES utf8mb4;

-- ---------- Datos extra de los hoteles ----------
SET @existe_hoteles_descripcion = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hoteles' AND COLUMN_NAME = 'descripcion'
);
SET @sql = IF(@existe_hoteles_descripcion = 0, 'ALTER TABLE hoteles ADD COLUMN descripcion TEXT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @existe_hoteles_foto = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hoteles' AND COLUMN_NAME = 'foto'
);
SET @sql = IF(@existe_hoteles_foto = 0, 'ALTER TABLE hoteles ADD COLUMN foto VARCHAR(200) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @existe_hoteles_servicios = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hoteles' AND COLUMN_NAME = 'servicios'
);
SET @sql = IF(@existe_hoteles_servicios = 0, 'ALTER TABLE hoteles ADD COLUMN servicios VARCHAR(255) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @existe_hoteles_direccion = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hoteles' AND COLUMN_NAME = 'direccion'
);
SET @sql = IF(@existe_hoteles_direccion = 0, 'ALTER TABLE hoteles ADD COLUMN direccion VARCHAR(200) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @existe_hoteles_telefono = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hoteles' AND COLUMN_NAME = 'telefono'
);
SET @sql = IF(@existe_hoteles_telefono = 0, 'ALTER TABLE hoteles ADD COLUMN telefono VARCHAR(20) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @existe_hoteles_activo = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hoteles' AND COLUMN_NAME = 'activo'
);
SET @sql = IF(@existe_hoteles_activo = 0, 'ALTER TABLE hoteles ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @existe_hoteles_orden = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hoteles' AND COLUMN_NAME = 'orden'
);
SET @sql = IF(@existe_hoteles_orden = 0, 'ALTER TABLE hoteles ADD COLUMN orden INT NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Datos que estaban escritos a mano en hospedaje.html (los ids 1 a 6 no cambian).
-- Solo se llenan si todavía están vacíos.
UPDATE hoteles SET servicios = 'desayuno,centro',       orden = 1 WHERE id = 3 AND servicios IS NULL;
UPDATE hoteles SET servicios = 'alberca',               orden = 2 WHERE id = 4 AND servicios IS NULL;
UPDATE hoteles SET servicios = 'pet-friendly',          orden = 3 WHERE id = 1 AND servicios IS NULL;
UPDATE hoteles SET servicios = 'desayuno,pet-friendly', orden = 4 WHERE id = 2 AND servicios IS NULL;
UPDATE hoteles SET servicios = 'centro',                orden = 5 WHERE id = 5 AND servicios IS NULL;
UPDATE hoteles SET servicios = 'alberca,desayuno',      orden = 6 WHERE id = 6 AND servicios IS NULL;
UPDATE hoteles SET foto = 'img/hospedaje/hotel-1.png' WHERE id = 3 AND foto IS NULL;
UPDATE hoteles SET foto = 'img/hospedaje/hotel-3.png' WHERE id = 1 AND foto IS NULL;

-- ---------- Cuentas de recepción: a qué hotel pertenecen ----------
SET @existe_usuarios_hotel_id = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'hotel_id'
);
SET @sql = IF(@existe_usuarios_hotel_id = 0, 'ALTER TABLE usuarios ADD COLUMN hotel_id INT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @existe_fk_usuario_hotel = (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios'
      AND CONSTRAINT_NAME = 'fk_usuario_hotel'
);
SET @sql = IF(@existe_fk_usuario_hotel = 0,
    'ALTER TABLE usuarios ADD CONSTRAINT fk_usuario_hotel FOREIGN KEY (hotel_id) REFERENCES hoteles(id) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;