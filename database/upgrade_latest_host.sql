-- Select the target database in phpMyAdmin before importing this file.
-- Safe to run again: existing product columns and indexes are checked first.

ALTER TABLE products
  MODIFY COLUMN description VARCHAR(500) DEFAULT '',
  MODIFY COLUMN diameter_mm DECIMAL(10,4) NULL,
  MODIFY COLUMN length_mm DECIMAL(10,4) NOT NULL;

SET @qr_upgrade_sql = IF(
  EXISTS(
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'products'
      AND COLUMN_NAME = 'jde'
  ),
  'SELECT 1',
  CONCAT(
    'ALTER TABLE products ADD COLUMN jde VARCHAR(80) DEFAULT ',
    CHAR(39), CHAR(39), ' AFTER description'
  )
);
PREPARE qr_upgrade_stmt FROM @qr_upgrade_sql;
EXECUTE qr_upgrade_stmt;
DEALLOCATE PREPARE qr_upgrade_stmt;

SET @qr_upgrade_sql = IF(
  EXISTS(
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'products'
      AND COLUMN_NAME = 'short_description'
  ),
  'SELECT 1',
  CONCAT(
    'ALTER TABLE products ADD COLUMN short_description VARCHAR(500) DEFAULT ',
    CHAR(39), CHAR(39), ' AFTER jde'
  )
);
PREPARE qr_upgrade_stmt FROM @qr_upgrade_sql;
EXECUTE qr_upgrade_stmt;
DEALLOCATE PREPARE qr_upgrade_stmt;

SET @qr_upgrade_sql = IF(
  EXISTS(
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'products'
      AND COLUMN_NAME = 'coating'
  ),
  'SELECT 1',
  CONCAT(
    'ALTER TABLE products ADD COLUMN coating VARCHAR(120) DEFAULT ',
    CHAR(39), CHAR(39), ' AFTER short_description'
  )
);
PREPARE qr_upgrade_stmt FROM @qr_upgrade_sql;
EXECUTE qr_upgrade_stmt;
DEALLOCATE PREPARE qr_upgrade_stmt;

SET @qr_upgrade_sql = IF(
  EXISTS(
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'products'
      AND COLUMN_NAME = 'shelf_location'
  ),
  'SELECT 1',
  CONCAT(
    'ALTER TABLE products ADD COLUMN shelf_location VARCHAR(80) DEFAULT ',
    CHAR(39), CHAR(39), ' AFTER coating'
  )
);
PREPARE qr_upgrade_stmt FROM @qr_upgrade_sql;
EXECUTE qr_upgrade_stmt;
DEALLOCATE PREPARE qr_upgrade_stmt;

SET @qr_upgrade_sql = IF(
  EXISTS(
    SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'products'
      AND INDEX_NAME = 'idx_jde'
  ),
  'SELECT 1',
  'ALTER TABLE products ADD INDEX idx_jde (jde)'
);
PREPARE qr_upgrade_stmt FROM @qr_upgrade_sql;
EXECUTE qr_upgrade_stmt;
DEALLOCATE PREPARE qr_upgrade_stmt;

CREATE TABLE IF NOT EXISTS qr_label_settings (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  settings_json TEXT NOT NULL,
  updated_by INT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
