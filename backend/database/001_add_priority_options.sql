-- Legacy migration: adds the two priority levels used by the five-step scale.
-- Safe to run more than once: an existing name is not inserted a second time.
INSERT INTO `priority` (`priority_id`, `name`)
SELECT COALESCE((SELECT MAX(`priority_id`) FROM `priority`), 0) + 1, 'Very Low'
WHERE NOT EXISTS (SELECT 1 FROM `priority` WHERE `name` = 'Very Low');

INSERT INTO `priority` (`priority_id`, `name`)
SELECT COALESCE((SELECT MAX(`priority_id`) FROM `priority`), 0) + 1, 'Critical'
WHERE NOT EXISTS (SELECT 1 FROM `priority` WHERE `name` = 'Critical');

