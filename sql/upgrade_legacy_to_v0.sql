-- Specs Server: upgrades a legacy database to v0.
--
--   mysql -u root -p specs < sql/upgrade_legacy_to_v0.sql
--
-- Make a backup first:  mysqldump -u root -p specs > specs_backup.sql
--
-- Nothing is deleted. Every report you already have is marked 'legacy'. Running it twice does no harm, and
-- the old version of the server keeps working with the upgraded table.
-- Works on MySQL 5.6.5 and later and on MariaDB. No special rights are needed beyond ALTER on the table.

SET @change = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE system_specs ADD COLUMN owner VARCHAR(100) NULL')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'system_specs' AND COLUMN_NAME = 'owner');
PREPARE step FROM @change; EXECUTE step; DEALLOCATE PREPARE step;

SET @change = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE system_specs ADD COLUMN denomination VARCHAR(100) NULL')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'system_specs' AND COLUMN_NAME = 'denomination');
PREPARE step FROM @change; EXECUTE step; DEALLOCATE PREPARE step;

SET @change = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE system_specs ADD COLUMN device VARCHAR(50) NULL')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'system_specs' AND COLUMN_NAME = 'device');
PREPARE step FROM @change; EXECUTE step; DEALLOCATE PREPARE step;

-- Reports from before this column existed keep an empty date.
SET @change = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE system_specs ADD COLUMN timestamp DATETIME NULL DEFAULT NULL')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'system_specs' AND COLUMN_NAME = 'timestamp');
PREPARE step FROM @change; EXECUTE step; DEALLOCATE PREPARE step;

SET @change = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE system_specs ADD COLUMN format VARCHAR(10) NOT NULL DEFAULT ''legacy''')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'system_specs' AND COLUMN_NAME = 'format');
PREPARE step FROM @change; EXECUTE step; DEALLOCATE PREPARE step;

SET @change = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE system_specs ADD COLUMN details MEDIUMTEXT NULL')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'system_specs' AND COLUMN_NAME = 'details');
PREPARE step FROM @change; EXECUTE step; DEALLOCATE PREPARE step;

SET @change = (SELECT IF(COUNT(*) > 0, 'SELECT 1', 'ALTER TABLE system_specs ADD INDEX system_specs_format (format)')
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'system_specs' AND INDEX_NAME = 'system_specs_format');
PREPARE step FROM @change; EXECUTE step; DEALLOCATE PREPARE step;

-- Any alphabet in names, and room for long ones.
ALTER TABLE system_specs CONVERT TO CHARACTER SET utf8mb4;
ALTER TABLE system_specs
    MODIFY version VARCHAR(100) NULL,
    MODIFY cpu     VARCHAR(255) NULL,
    MODIFY gpu     VARCHAR(255) NULL,
    MODIFY details MEDIUMTEXT NULL,
    MODIFY timestamp DATETIME NULL DEFAULT CURRENT_TIMESTAMP;

SELECT format, COUNT(*) AS reports FROM system_specs GROUP BY format;
