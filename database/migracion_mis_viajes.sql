SET @columna_total_existe = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reservaciones'
      AND COLUMN_NAME = 'total'
);
SET @sql_total = IF(
    @columna_total_existe = 0,
    'ALTER TABLE reservaciones ADD COLUMN total DECIMAL(10,2) NULL',
    'SELECT 1'
);
PREPARE stmt_total FROM @sql_total;
EXECUTE stmt_total;
DEALLOCATE PREPARE stmt_total;

SET @columna_creado_en_existe = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reservaciones'
      AND COLUMN_NAME = 'creado_en'
);
SET @sql_creado_en = IF(
    @columna_creado_en_existe = 0,
    'ALTER TABLE reservaciones ADD COLUMN creado_en DATETIME DEFAULT CURRENT_TIMESTAMP',
    'SELECT 1'
);
PREPARE stmt_creado_en FROM @sql_creado_en;
EXECUTE stmt_creado_en;
DEALLOCATE PREPARE stmt_creado_en;
