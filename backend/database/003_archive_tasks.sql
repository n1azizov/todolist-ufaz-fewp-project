-- Safe to run against the existing project database more than once.
SET @has_archived_at := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'task' AND COLUMN_NAME = 'archived_at'
);
SET @archive_column_sql := IF(
  @has_archived_at = 0,
  'ALTER TABLE `task` ADD COLUMN `archived_at` datetime NULL DEFAULT NULL',
  'SELECT ''task.archived_at already exists; skipped'' AS migration_note'
);
PREPARE archive_column_stmt FROM @archive_column_sql;
EXECUTE archive_column_stmt;
DEALLOCATE PREPARE archive_column_stmt;

SET @has_archive_index := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'task' AND INDEX_NAME = 'idx_task_archived_at'
);
SET @archive_index_sql := IF(
  @has_archive_index = 0,
  'ALTER TABLE `task` ADD KEY `idx_task_archived_at` (`archived_at`)',
  'SELECT ''idx_task_archived_at already exists; skipped'' AS migration_note'
);
PREPARE archive_index_stmt FROM @archive_index_sql;
EXECUTE archive_index_stmt;
DEALLOCATE PREPARE archive_index_stmt;
