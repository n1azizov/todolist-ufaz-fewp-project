<?php
declare(strict_types=1);

final class TaskRepository
{
    private mysqli $db;
    public function __construct(mysqli $db) { $this->db = $db; }

    public function loadCatalog(): TaskCatalog
    {
        return new TaskCatalog(
            $this->options('priority', 'priority_id', 'Priority'),
            $this->options('status', 'status_id', 'Status'),
            $this->options('category', 'category_id', 'Category'),
            $this->options('color', 'color_id', 'Color'),
            $this->options('tags', 'tag_id', 'Tag')
        );
    }

    public function findTask(int $id): ?Task
    {
        $row = $this->findTaskData($id);
        if ($row === null) return null;
        $subtasks = array_map(static function (array $s): Subtask { return new Subtask($s['title'], (bool)$s['done'], (int)$s['subtask_id']); }, $row['subtasks']);
        $tags = array_map(static function (int $tagId): TaskTag { return new TaskTag($tagId); }, $row['tag_ids']);
        return new Task($row['title'], $row['description'], $row['due_date'], $row['created_at'], (int)$row['priority_id'], (int)$row['status_id'], (int)$row['category_id'], $row['color_id'] === null ? null : (int)$row['color_id'], $subtasks, $tags, (int)$row['task_id']);
    }

    public function findTaskData(int $id): ?array
    {
        $stmt = $this->execute('SELECT task_id,title,description,due_date,created_at,priority_id,status_id,category_id,color_id,archived_at FROM task WHERE task_id=? AND archived_at IS NULL', 'i', [$id]);
        $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if (!$row) return null;
        $row['subtasks'] = $this->taskSubtasks((int)$row['task_id']);
        $row['tag_ids'] = $this->taskTagIds((int)$row['task_id']);
        return $row;
    }

    public function getTasks(array $filters, string $sort): array
    {
        $where = []; $types = ''; $params = [];
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') { $where[] = '(t.title LIKE ? OR t.description LIKE ? OR EXISTS (SELECT 1 FROM task_tag x JOIN tags g ON g.tag_id=x.tag_id WHERE x.task_id=t.task_id AND g.name LIKE ?))'; $types .= 'sss'; $params[] = '%' . $search . '%'; $params[] = '%' . $search . '%'; $params[] = '%' . $search . '%'; }
        if (($filters['view'] ?? 'active') === 'trash') $where[] = 't.archived_at IS NOT NULL';
        else $where[] = 't.archived_at IS NULL';
        $statusFilter = (string)($filters['status'] ?? '');
        if ($statusFilter === 'active') { $where[] = 's.name<>?'; $types .= 's'; $params[] = 'Completed'; }
        elseif ($statusFilter !== '' && ctype_digit($statusFilter) && (int)$statusFilter > 0) { $where[] = 't.status_id=?'; $types .= 'i'; $params[] = (int)$statusFilter; }
        foreach (['priority'=>'priority_id','category'=>'category_id'] as $filter => $column) {
            $id = (int)($filters[$filter] ?? 0);
            if ($id > 0) { $where[] = 't.' . $column . '=?'; $types .= 'i'; $params[] = $id; }
        }
        if (($filters['date_from'] ?? '') !== '') { $where[] = 't.due_date>=?'; $types .= 's'; $params[] = $filters['date_from']; }
        if (($filters['date_to'] ?? '') !== '') { $where[] = 't.due_date<=?'; $types .= 's'; $params[] = $filters['date_to']; }

        $orderBy = [
            'newest'=>'t.task_id DESC', 'oldest'=>'t.task_id ASC',
            'due_asc'=>'t.due_date ASC, t.task_id DESC', 'due_desc'=>'t.due_date DESC, t.task_id DESC',
            'created_asc'=>'t.created_at ASC, t.task_id DESC', 'created_desc'=>'t.created_at DESC, t.task_id DESC',
            'priority_desc'=>"CASE p.name WHEN 'Critical' THEN 5 WHEN 'High' THEN 4 WHEN 'Medium' THEN 3 WHEN 'Low' THEN 2 WHEN 'Very Low' THEN 1 ELSE 0 END DESC, t.due_date ASC",
            'priority_asc'=>"CASE p.name WHEN 'Very Low' THEN 1 WHEN 'Low' THEN 2 WHEN 'Medium' THEN 3 WHEN 'High' THEN 4 WHEN 'Critical' THEN 5 ELSE 0 END ASC, t.due_date ASC",
            'title_asc'=>'t.title ASC, t.task_id DESC',
        ][$sort] ?? 't.task_id DESC';
        $sql = 'SELECT t.task_id,t.title,t.description,t.due_date,t.created_at,t.priority_id,p.name AS priority_name,t.status_id,s.name AS status_name,t.category_id,c.name AS category_name,t.color_id,co.name AS color_name,co.hex_code AS color_hex,t.archived_at FROM task t JOIN priority p ON p.priority_id=t.priority_id JOIN status s ON s.status_id=t.status_id JOIN category c ON c.category_id=t.category_id LEFT JOIN color co ON co.color_id=t.color_id';
        if ($where !== []) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY ' . $orderBy;
        $stmt = $this->execute($sql, $types, $params);
        $tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
        foreach ($tasks as &$task) {
            $id = (int)$task['task_id'];
            $task['subtasks'] = $this->taskSubtasks($id);
            $task['tags'] = $this->taskTags($id);
        }
        unset($task);
        return $tasks;
    }

    public function insert(Task $task): int
    {
        $this->db->begin_transaction();
        try {
            $id = $this->nextId('task', 'task_id');
            $this->insertTaskRow($id, $task, $this->resolveColorId($task));
            $this->replaceChildren($id, $task);
            $this->db->commit();
            $task->assignId($id);
            return $id;
        } catch (Throwable $exception) { $this->rollback(); throw $exception; }
    }

    public function update(Task $task): void
    {
        $id = $task->getId();
        if ($id === null) throw new InvalidArgumentException('The task to update has no ID.');
        $this->db->begin_transaction();
        try {
            $colorId = $this->resolveColorId($task);
            $stmt = $this->execute('UPDATE task SET title=?,description=?,due_date=?,priority_id=?,status_id=?,category_id=?,color_id=? WHERE task_id=?', 'sssiiiii', [$task->getTitle(),$task->getDescription(),$task->getDueDate(),$task->getPriorityId(),$task->getStatusId(),$task->getCategoryId(),$colorId,$id]);
            $stmt->close();
            if (!$this->exists('task', 'task_id', $id)) throw new RuntimeException('Task not found.');
            $this->replaceChildren($id, $task);
            $this->db->commit();
        } catch (Throwable $exception) { $this->rollback(); throw $exception; }
    }

    public function changeStatus(int $taskId, int $statusId): void
    {
        $stmt = $this->execute('UPDATE task SET status_id=? WHERE task_id=?', 'ii', [$statusId,$taskId]);
        $changed = $stmt->affected_rows; $stmt->close();
        if ($changed === 0 && !$this->exists('task','task_id',$taskId)) throw new RuntimeException('Task not found.');
    }

    public function toggleSubtask(int $subtaskId, TaskCatalog $catalog): void
    {
        $this->db->begin_transaction();
        try {
            $stmt = $this->execute('SELECT task_id,done FROM subtask WHERE subtask_id=? FOR UPDATE', 'i', [$subtaskId]);
            $subtask = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if (!$subtask) throw new RuntimeException('Subtask not found.');
            $taskId = (int)$subtask['task_id']; $done = (int)$subtask['done'] === 1 ? 0 : 1;
            $stmt = $this->execute('UPDATE subtask SET done=? WHERE subtask_id=?', 'ii', [$done,$subtaskId]); $stmt->close();
            $stmt = $this->execute('SELECT COUNT(*) AS total,COALESCE(SUM(done),0) AS finished FROM subtask WHERE task_id=?', 'i', [$taskId]);
            $counts = $stmt->get_result()->fetch_assoc(); $stmt->close();
            $completedId = $catalog->idForStatusName('Completed');
            $progressId = $catalog->idForStatusName('In Progress');
            if ($completedId !== null && $progressId !== null) {
                $nextStatus = (int)$counts['total'] > 0 && (int)$counts['finished'] === (int)$counts['total'] ? $completedId : $progressId;
                $stmt = $this->execute('UPDATE task SET status_id=? WHERE task_id=?', 'ii', [$nextStatus,$taskId]); $stmt->close();
            }
            $this->db->commit();
        } catch (Throwable $exception) { $this->rollback(); throw $exception; }
    }

    public function archive(int $taskId): void
    {
        $stmt = $this->execute('UPDATE task SET archived_at=NOW() WHERE task_id=? AND archived_at IS NULL', 'i', [$taskId]);
        $changed = $stmt->affected_rows; $stmt->close();
        if ($changed === 0 && !$this->exists('task', 'task_id', $taskId)) throw new RuntimeException('Task not found.');
    }

    public function restore(int $taskId): void
    {
        $stmt = $this->execute('UPDATE task SET archived_at=NULL WHERE task_id=? AND archived_at IS NOT NULL', 'i', [$taskId]);
        $changed = $stmt->affected_rows; $stmt->close();
        if ($changed === 0 && !$this->exists('task', 'task_id', $taskId)) throw new RuntimeException('Task not found.');
    }

    public function countArchived(): int
    {
        $stmt = $this->execute('SELECT COUNT(*) FROM task WHERE archived_at IS NOT NULL');
        $count = (int)$stmt->get_result()->fetch_row()[0]; $stmt->close(); return $count;
    }

    public function deleteForever(int $taskId): void
    {
        $this->db->begin_transaction();
        try {
            $stmt = $this->execute('SELECT task_id FROM task WHERE task_id=? AND archived_at IS NOT NULL FOR UPDATE', 'i', [$taskId]);
            $exists = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if (!$exists) throw new RuntimeException('Task not found.');
            foreach (['subtask','task_tag'] as $table) { $stmt = $this->execute('DELETE FROM `' . $table . '` WHERE task_id=?', 'i', [$taskId]); $stmt->close(); }
            $stmt = $this->execute('DELETE FROM task WHERE task_id=?', 'i', [$taskId]); $stmt->close();
            $this->db->commit();
        } catch (Throwable $exception) { $this->rollback(); throw $exception; }
    }

    private function insertTaskRow(int $id, Task $task, ?int $colorId): void
    {
        $stmt = $this->execute('INSERT INTO task (task_id,title,description,due_date,created_at,priority_id,status_id,category_id,color_id) VALUES (?,?,?,?,?,?,?,?,?)', 'issssiiii', [$id,$task->getTitle(),$task->getDescription(),$task->getDueDate(),$task->getCreatedAt(),$task->getPriorityId(),$task->getStatusId(),$task->getCategoryId(),$colorId]);
        $stmt->close();
    }

    private function replaceChildren(int $taskId, Task $task): void
    {
        foreach (['subtask','task_tag'] as $table) { $stmt = $this->execute('DELETE FROM `' . $table . '` WHERE task_id=?', 'i', [$taskId]); $stmt->close(); }
        $subtasks = $task->getSubtasks();
        if ($subtasks !== []) {
            $next = $this->nextId('subtask','subtask_id');
            foreach ($subtasks as $subtask) { $stmt = $this->execute('INSERT INTO subtask (subtask_id,title,done,task_id) VALUES (?,?,?,?)', 'isii', [$next++,$subtask->getTitle(),$subtask->isDone() ? 1 : 0,$taskId]); $stmt->close(); }
        }
        $unique = [];
        foreach ($task->getTags() as $tag) {
            $tagId = $tag->getTagId();
            if ($tagId === null) $tagId = $this->getOrCreateTag((string)$tag->getNewName());
            $unique[$tagId] = true;
        }
        foreach (array_keys($unique) as $tagId) { $stmt = $this->execute('INSERT INTO task_tag (task_id,tag_id) VALUES (?,?)', 'ii', [$taskId,(int)$tagId]); $stmt->close(); }
    }

    private function taskSubtasks(int $taskId): array
    {
        $stmt = $this->execute('SELECT subtask_id,title,done FROM subtask WHERE task_id=? ORDER BY subtask_id', 'i', [$taskId]);
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); return $rows;
    }
    private function taskTags(int $taskId): array
    {
        $stmt = $this->execute('SELECT g.name FROM tags g JOIN task_tag x ON x.tag_id=g.tag_id WHERE x.task_id=? ORDER BY g.name', 'i', [$taskId]);
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); return array_column($rows, 'name');
    }
    private function taskTagIds(int $taskId): array
    {
        $stmt = $this->execute('SELECT tag_id FROM task_tag WHERE task_id=?', 'i', [$taskId]);
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); return array_map('intval', array_column($rows, 'tag_id'));
    }
    private function options(string $table, string $idColumn, string $class): array
    {
        $allowed = ['priority'=>['priority_id','Priority'],'status'=>['status_id','Status'],'category'=>['category_id','Category'],'color'=>['color_id','Color'],'tags'=>['tag_id','Tag']];
        if (!isset($allowed[$table]) || $allowed[$table][0] !== $idColumn || $allowed[$table][1] !== $class) throw new LogicException('Invalid lookup table.');
        $extra = $table === 'color' ? ',hex_code' : '';
        $stmt = $this->execute('SELECT `' . $idColumn . '`,name' . $extra . ' FROM `' . $table . '` ORDER BY `' . $idColumn . '`');
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
        return array_map(static function (array $row) use ($class, $idColumn): LookupOption { return $class === 'Color' ? new Color((int)$row[$idColumn], (string)$row['name'], (string)$row['hex_code']) : new $class((int)$row[$idColumn], (string)$row['name']); }, $rows);
    }
    private function resolveColorId(Task $task): ?int
    {
        if ($task->getNewColorHex() === null) return $task->getColorId();
        $id = $this->nextId('color', 'color_id');
        $stmt = $this->execute('SELECT color_id FROM color WHERE hex_code=? LIMIT 1', 's', [$task->getNewColorHex()]);
        $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if ($row) return (int)$row['color_id'];
        $name = (string)$task->getNewColorName();
        $stmt = $this->execute('INSERT INTO color (color_id,name,hex_code) VALUES (?,?,?)', 'iss', [$id,$name,$task->getNewColorHex()]);
        $stmt->close();
        return $id;
    }
    private function getOrCreateTag(string $name): int
    {
        $id = $this->nextId('tags', 'tag_id');
        $stmt = $this->execute('SELECT tag_id FROM tags WHERE name=? LIMIT 1', 's', [$name]);
        $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if ($row) return (int)$row['tag_id'];
        $stmt = $this->execute('INSERT INTO tags (tag_id,name) VALUES (?,?)', 'is', [$id,$name]);
        $stmt->close();
        return $id;
    }
    private function nextId(string $table, string $column): int
    {
        $allowed = ['task'=>'task_id','subtask'=>'subtask_id','tags'=>'tag_id','color'=>'color_id'];
        if (($allowed[$table] ?? null) !== $column) throw new LogicException('Invalid sequence table.');
        $stmt = $this->execute('SELECT `' . $column . '` FROM `' . $table . '` ORDER BY `' . $column . '` DESC LIMIT 1 FOR UPDATE');
        $row = $stmt->get_result()->fetch_row(); $stmt->close(); return $row ? (int)$row[0] + 1 : 1;
    }
    private function exists(string $table, string $column, int $id): bool
    {
        $allowed = ['task'=>'task_id']; if (($allowed[$table] ?? null) !== $column) throw new LogicException('Invalid table.');
        $stmt = $this->execute('SELECT 1 FROM `' . $table . '` WHERE `' . $column . '`=?', 'i', [$id]); $found = (bool)$stmt->get_result()->fetch_row(); $stmt->close(); return $found;
    }
    private function execute(string $sql, string $types = '', array $params = []): mysqli_stmt
    {
        $stmt = $this->db->prepare($sql);
        if ($types !== '') { $args = [$types]; foreach ($params as $i => $_) $args[] = &$params[$i]; call_user_func_array([$stmt,'bind_param'], $args); }
        $stmt->execute(); return $stmt;
    }
    private function rollback(): void { try { $this->db->rollback(); } catch (Throwable $ignored) {} }
}
