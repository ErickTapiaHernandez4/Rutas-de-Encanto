SET @columna_verificado_por_existe = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'checkin_tokens'
      AND COLUMN_NAME = 'verificado_por'
);
SET @sql_verificado_por = IF(
    @columna_verificado_por_existe = 0,
    'ALTER TABLE checkin_tokens ADD COLUMN verificado_por INT NULL',
    'SELECT 1'
);
PREPARE stmt_verificado_por FROM @sql_verificado_por;
EXECUTE stmt_verificado_por;
DEALLOCATE PREPARE stmt_verificado_por;

SET @columna_usado_en_existe = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'checkin_tokens'
      AND COLUMN_NAME = 'usado_en'
);
SET @sql_usado_en = IF(
    @columna_usado_en_existe = 0,
    'ALTER TABLE checkin_tokens ADD COLUMN usado_en DATETIME NULL',
    'SELECT 1'
);
PREPARE stmt_usado_en FROM @sql_usado_en;
EXECUTE stmt_usado_en;
DEALLOCATE PREPARE stmt_usado_en;

SET @columna_hotel_id_existe = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'usuarios'
      AND COLUMN_NAME = 'hotel_id'
);
SET @sql_hotel_id = IF(
    @columna_hotel_id_existe = 0,
    'ALTER TABLE usuarios ADD COLUMN hotel_id INT NULL',
    'SELECT 1'
);
PREPARE stmt_hotel_id FROM @sql_hotel_id;
EXECUTE stmt_hotel_id;
DEALLOCATE PREPARE stmt_hotel_id;
