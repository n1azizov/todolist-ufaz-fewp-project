-- Safe on the existing schema, including databases where hex_code is present.
-- Re-running does not duplicate priority rows.

SET @has_hex_code := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'color' AND COLUMN_NAME = 'hex_code'
);
SET @color_column_sql := IF(
  @has_hex_code = 0,
  'ALTER TABLE `color` ADD COLUMN `hex_code` varchar(7) NOT NULL DEFAULT ''#94a3b8''',
  'SELECT ''color.hex_code already exists; skipped'' AS migration_note'
);
PREPARE color_column_stmt FROM @color_column_sql;
EXECUTE color_column_stmt;
DEALLOCATE PREPARE color_column_stmt;

UPDATE `color`
SET `hex_code` = CASE LOWER(`name`)
  WHEN 'red' THEN '#ef4444'
  WHEN 'blue' THEN '#3b82f6'
  WHEN 'green' THEN '#22c55e'
  WHEN 'yellow' THEN '#eab308'
  ELSE `hex_code`
END;

INSERT INTO `priority` (`priority_id`, `name`)
SELECT COALESCE((SELECT MAX(`priority_id`) FROM `priority`), 0) + 1, 'Very Low'
WHERE NOT EXISTS (SELECT 1 FROM `priority` WHERE `name` = 'Very Low');

INSERT INTO `priority` (`priority_id`, `name`)
SELECT COALESCE((SELECT MAX(`priority_id`) FROM `priority`), 0) + 1, 'Critical'
WHERE NOT EXISTS (SELECT 1 FROM `priority` WHERE `name` = 'Critical');

SET @critical_priority_id := (SELECT `priority_id` FROM `priority` WHERE `name` = 'Critical' LIMIT 1);
UPDATE `task` AS t
JOIN `priority` AS p ON p.`priority_id` = t.`priority_id`
SET t.`priority_id` = @critical_priority_id
WHERE p.`name` = 'Very High';
DELETE FROM `priority` WHERE `name` = 'Very High';
