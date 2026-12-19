<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
appStartSession();
$flash=appTakeFlash(); $catalog=null; $tasks=[]; $dbError=null; $archivedCount=0;
$view = isset($_GET['view']) && $_GET['view'] === 'trash' ? 'trash' : 'active';
$searchInput = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
if (preg_match('//u', $searchInput) !== 1) $searchInput = '';
if (preg_match_all('/./us', $searchInput, $searchCharacters) && count($searchCharacters[0]) > 120) $searchInput = implode('', array_slice($searchCharacters[0], 0, 120));
$filters=[
    'search'=>$searchInput,
    'status'=>isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : 'all',
    'priority'=>isset($_GET['priority']) && is_string($_GET['priority']) ? $_GET['priority'] : '',
    'category'=>isset($_GET['category']) && is_string($_GET['category']) ? $_GET['category'] : '',
    'date_from'=>isset($_GET['date_from']) && is_string($_GET['date_from']) ? $_GET['date_from'] : '',
    'date_to'=>isset($_GET['date_to']) && is_string($_GET['date_to']) ? $_GET['date_to'] : '',
];
$filters['view'] = $view;
$sort=isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'newest';
$dateToIso=static function(string $value): string {
    if (!preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/',$value,$m) || !checkdate((int)$m[2],(int)$m[1],(int)$m[3])) return '';
    $date=DateTimeImmutable::createFromFormat('!d/m/Y',$value);
    return $date!==false && $date->format('d/m/Y')===$value ? $date->format('Y-m-d') : '';
};
$filters['date_from']=$dateToIso($filters['date_from']);
$filters['date_to']=$dateToIso($filters['date_to']);
$dateFromDisplay=$filters['date_from']!=='' ? DateTimeImmutable::createFromFormat('!Y-m-d',$filters['date_from'])->format('d/m/Y') : '';
$dateToDisplay=$filters['date_to']!=='' ? DateTimeImmutable::createFromFormat('!Y-m-d',$filters['date_to'])->format('d/m/Y') : '';
$safeSort=['newest','oldest','due_asc','due_desc','created_asc','created_desc','priority_desc','priority_asc','title_asc'];
if (!in_array($sort,$safeSort,true)) $sort='newest';
$statusAllowed=$filters['status']==='' || $filters['status']==='all' || $filters['status']==='active' || ctype_digit($filters['status']);
if (!$statusAllowed) $filters['status']='active';
if ($filters['status']==='all') $filters['status']='';
try {
    $conn=Database::connect(); $repository=new TaskRepository($conn); $catalog=$repository->loadCatalog();
    $archivedCount=$repository->countArchived();
    if ($filters['status'] !== 'active' && $filters['status'] !== '' && $filters['status'] !== 'all' && !$catalog->hasStatus((int)$filters['status'])) $filters['status']='active';
    if ($filters['priority'] !== '' && (!ctype_digit($filters['priority']) || !$catalog->hasPriority((int)$filters['priority']))) $filters['priority']='';
    if ($filters['category'] !== '' && (!ctype_digit($filters['category']) || !$catalog->hasCategory((int)$filters['category']))) $filters['category']='';
    $tasks=$repository->getTasks($filters,$sort);
} catch (Throwable $exception) { error_log('Task Manager summary load error: '.$exception->getMessage()); $dbError='The task summary could not load from the database. Check the server database settings.'; }

$statusCounts=[]; $priorityCounts=[]; $categoryCounts=[];
if ($catalog instanceof TaskCatalog) {
    foreach ($catalog->getStatuses() as $o) $statusCounts[$o->getName()]=0;
    foreach ($catalog->getPriorities() as $o) $priorityCounts[$o->getName()]=0;
    foreach ($catalog->getCategories() as $o) $categoryCounts[$o->getName()]=0;
}
$completed=0; $overdue=0; $upcoming=0; $today=date('Y-m-d'); $soon=date('Y-m-d',strtotime('+7 days'));
foreach ($tasks as $task) {
    $statusCounts[$task['status_name']]=($statusCounts[$task['status_name']]??0)+1;
    $priorityCounts[$task['priority_name']]=($priorityCounts[$task['priority_name']]??0)+1;
    $categoryCounts[$task['category_name']]=($categoryCounts[$task['category_name']]??0)+1;
    if (strcasecmp($task['status_name'],'Completed')===0) $completed++;
    elseif ($task['due_date']<$today) $overdue++;
    elseif ($task['due_date']<=$soon) $upcoming++;
}
$total=count($tasks); $completionRate=$total>0?(int)round(($completed/$total)*100):0;
$colorHex=static function(?string $hex): string { return is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/',$hex) ? $hex : '#cbd5e1'; };
$formatDate=static function(?string $value): string { $stamp=$value!==null ? strtotime($value) : false; return $stamp===false ? '' : date('d/m/Y',$stamp); };
$maxCount=static function(array $counts): int { return max(1, ...array_values($counts ?: [0])); };
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Task Summary</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="View and manage tasks from your database.">
  <link rel="stylesheet" href="style.css">
</head>
<body class="summary-page">
<div class="page">
  <header>
    <h1><?= $view === 'trash' ? 'Trash bin' : 'Task Summary' ?></h1>
    <p><?= $view === 'trash' ? 'Archived tasks can be restored or permanently deleted.' : 'View and manage the tasks saved in your database.' ?></p>
  </header>
  <div class="back-row"><a class="back-link" href="index.php">← Back to task creation</a><?php if ($view === 'trash'): ?> <a class="back-link" href="task-summary.php">Active tasks</a><?php else: ?> <a class="back-link" href="task-summary.php?view=trash">Trash bin (<?= $archivedCount ?>)</a><?php endif; ?></div>
  <?php if ($dbError !== null): ?><div class="notice error" role="alert"><?= appEscape($dbError) ?></div><?php endif; ?>
  <?php if (($flash['message'] ?? '') !== ''): ?><div class="notice <?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>" role="status"><?= appEscape((string)$flash['message']) ?></div><?php endif; ?>
  <div class="summary-total"><strong><?= $total ?></strong><?= $total === 1 ? 'task' : 'tasks' ?> shown</div>

  <section class="stats-grid" aria-label="Task statistics">
    <div class="stat-card"><span><?= $view === 'trash' ? 'Archived shown' : 'Tasks shown' ?></span><strong><?= $total ?></strong></div>
    <div class="stat-card"><span>Completed</span><strong><?= $completionRate ?>%</strong><span><?= $completed ?> completed</span></div>
    <div class="stat-card"><span>Overdue</span><strong><?= $overdue ?></strong><span>Uncompleted</span></div>
    <div class="stat-card"><span>Due in 7 days</span><strong><?= $upcoming ?></strong></div>
  </section>
  <section class="chart-grid" aria-label="Task charts">
    <?php foreach ([['Tasks by status',$statusCounts,'#2563eb'],['Tasks by priority',$priorityCounts,'#a16207'],['Tasks by category',$categoryCounts,'#16805d']] as [$chartTitle,$counts,$chartColor]): $max=$maxCount($counts); ?>
      <article class="chart-card"><h2><?= appEscape($chartTitle) ?></h2><?php if (!$counts): ?><span class="small-note">No values to show.</span><?php else: foreach ($counts as $label=>$count): ?><div class="bar-row"><div class="bar-label"><span><?= appEscape((string)$label) ?></span><strong><?= (int)$count ?></strong></div><div class="bar-track"><span class="bar-fill" style="width:<?= round(($count/$max)*100) ?>%;--bar:<?= $chartColor ?>"></span></div></div><?php endforeach; endif; ?></article>
    <?php endforeach; ?>
  </section>

  <form class="filters" method="get" action="task-summary.php">
    <?php if ($view === 'trash'): ?><input type="hidden" name="view" value="trash"><?php endif; ?>
    <label class="filter-search">Search:
      <input type="search" name="search" value="<?= appEscape($filters['search']) ?>" placeholder="Title, description, or tag">
    </label>
    <label>Status:
      <select name="status"><option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="all" <?= $filters['status'] === '' ? 'selected' : '' ?>>All</option><?php if ($catalog instanceof TaskCatalog): foreach ($catalog->getStatuses() as $option): ?><option value="<?= $option->getId() ?>" <?= $filters['status'] === (string)$option->getId() ? 'selected' : '' ?>><?= appEscape($option->getName()) ?></option><?php endforeach; endif; ?></select>
    </label>
    <label>Priority:
      <select name="priority"><option value="">All</option><?php if ($catalog instanceof TaskCatalog): foreach ($catalog->getPriorities() as $option): ?><option value="<?= $option->getId() ?>" <?= $filters['priority'] === (string)$option->getId() ? 'selected' : '' ?>><?= appEscape($option->getName()) ?></option><?php endforeach; endif; ?></select>
    </label>
    <label>Category:
      <select name="category"><option value="">All</option><?php if ($catalog instanceof TaskCatalog): foreach ($catalog->getCategories() as $option): ?><option value="<?= $option->getId() ?>" <?= $filters['category'] === (string)$option->getId() ? 'selected' : '' ?>><?= appEscape($option->getName()) ?></option><?php endforeach; endif; ?></select>
    </label>
    <label>Due from: <input type="text" name="date_from" value="<?= appEscape($dateFromDisplay) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" pattern="\d{2}/\d{2}/\d{4}"></label>
    <label>to: <input type="text" name="date_to" value="<?= appEscape($dateToDisplay) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" pattern="\d{2}/\d{2}/\d{4}"></label>
    <label>Sort:
      <select name="sort"><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option><option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest</option><option value="due_asc" <?= $sort === 'due_asc' ? 'selected' : '' ?>>Due ↑</option><option value="due_desc" <?= $sort === 'due_desc' ? 'selected' : '' ?>>Due ↓</option><option value="created_asc" <?= $sort === 'created_asc' ? 'selected' : '' ?>>Created ↑</option><option value="created_desc" <?= $sort === 'created_desc' ? 'selected' : '' ?>>Created ↓</option><option value="priority_desc" <?= $sort === 'priority_desc' ? 'selected' : '' ?>>Priority high to low</option><option value="priority_asc" <?= $sort === 'priority_asc' ? 'selected' : '' ?>>Priority low to high</option><option value="title_asc" <?= $sort === 'title_asc' ? 'selected' : '' ?>>Title A–Z</option></select>
    </label>
    <button class="filter-button" type="submit">Apply</button>
    <a class="filter-button" href="task-summary.php<?= $view === 'trash' ? '?view=trash' : '' ?>">Reset</a>
  </form>

  <div class="table-wrapper">
    <table>
      <thead><tr><th>ID</th><th>Title</th><th>Category</th><th>Priority</th><th>Status</th><th>Tags</th><th>Subtasks</th><th>Due</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (!$tasks): ?><tr><td class="empty-state" colspan="9"><?= $view === 'trash' ? 'The trash bin is empty.' : 'No tasks match these filters.' ?></td></tr><?php endif; ?>
      <?php foreach ($tasks as $task): $subtasks=$task['subtasks']; $finished=count(array_filter($subtasks,static fn(array $step): bool => (int)$step['done'] === 1)); $isOverdue=$task['due_date']<$today && strcasecmp($task['status_name'],'Completed')!==0; ?>
        <tr class="task-main-row has-details" tabindex="0" aria-expanded="false" data-details-id="task-details-<?= (int)$task['task_id'] ?>" style="--task-tint:<?= $task['color_hex'] !== null ? $colorHex($task['color_hex']) : 'transparent' ?>" onclick="toggleRowDetails(this,event)" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();toggleRowDetails(this,event)}">
          <td><?= (int)$task['task_id'] ?></td>
          <td><strong><?= appEscape($task['title']) ?></strong><?php if ($task['description'] !== ''): ?><br><span class="small-note"><?= appEscape($task['description']) ?></span><?php endif; ?></td>
          <td><?= appEscape($task['category_name']) ?></td>
          <td><span class="badge badge-priority-<?= (int)$task['priority_id'] ?>"><?= appEscape($task['priority_name']) ?></span></td>
          <td><?php if ($view === 'trash'): ?><span class="pill pill-status-<?= (int)$task['status_id'] ?>"><?= appEscape($task['status_name']) ?></span><?php else: ?><form action="actions.php" method="post" class="status-control"><?= appCsrfField() ?><input type="hidden" name="action" value="change_status"><input type="hidden" name="task_id" value="<?= (int)$task['task_id'] ?>"><label class="visually-hidden" for="status-<?= (int)$task['task_id'] ?>">Task status</label><select id="status-<?= (int)$task['task_id'] ?>" class="status-select status-select-<?= (int)$task['status_id'] ?>" name="status_id" onchange="this.form.submit()"><?php if ($catalog instanceof TaskCatalog): foreach ($catalog->getStatuses() as $option): ?><option value="<?= $option->getId() ?>" <?= (int)$task['status_id'] === $option->getId() ? 'selected' : '' ?>><?= appEscape($option->getName()) ?></option><?php endforeach; endif; ?></select><noscript><button class="compact-button" type="submit">Update</button></noscript></form><?php endif; ?></td>
          <td><div class="table-tags"><?php foreach ($task['tags'] as $tag): ?><span class="table-tag"><?= appEscape($tag) ?></span><?php endforeach; ?><?php if (!$task['tags']): ?>—<?php endif; ?></div></td>
          <td><?php if ($subtasks): ?><span class="subtask-row-hint"><?= $finished ?>/<?= count($subtasks) ?> steps</span><?php else: ?>—<?php endif; ?></td>
          <td><?= appEscape($formatDate($task['due_date'])) ?><?php if ($isOverdue): ?><span class="overdue">Overdue</span><?php endif; ?></td>
          <td><div class="row-actions">
            <?php if ($view === 'trash'): ?>
              <form action="actions.php" method="post"><?= appCsrfField() ?><input type="hidden" name="action" value="restore"><input type="hidden" name="task_id" value="<?= (int)$task['task_id'] ?>"><button type="submit" class="icon-button" aria-label="Restore <?= appEscape($task['title']) ?>" title="Restore"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.64-6.36L3 8m0-5v5h5M12 8v5l3 2"/></svg></button></form>
              <form action="actions.php" method="post" onsubmit="return confirm('Permanently delete this task and its subtasks? This cannot be undone.')"><?= appCsrfField() ?><input type="hidden" name="action" value="purge"><input type="hidden" name="task_id" value="<?= (int)$task['task_id'] ?>"><button type="submit" class="icon-button icon-danger" aria-label="Permanently delete <?= appEscape($task['title']) ?>" title="Delete permanently"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg></button></form>
            <?php else: ?>
              <a class="icon-button" href="index.php?edit=<?= (int)$task['task_id'] ?>" aria-label="Edit <?= appEscape($task['title']) ?>" title="Edit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 16.5-.8 4.3 4.3-.8L19.7 7.8a2.5 2.5 0 0 0-3.5-3.5L4 16.5ZM14.8 5.7l3.5 3.5"/></svg></a>
              <form action="actions.php" method="post" onsubmit="return confirm('Move this task to the trash bin?')"><?= appCsrfField() ?><input type="hidden" name="action" value="archive"><input type="hidden" name="task_id" value="<?= (int)$task['task_id'] ?>"><button type="submit" class="icon-button icon-danger" aria-label="Move <?= appEscape($task['title']) ?> to trash" title="Move to trash"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"/></svg></button></form>
            <?php endif; ?>
          </div></td>
        </tr>
        <tr id="task-details-<?= (int)$task['task_id'] ?>" class="subtask-detail-row" hidden><td colspan="9"><div class="subtasks-panel"><strong>Task details</strong><small class="created-date">Created <?= appEscape($formatDate($task['created_at'])) ?></small><?php if ($subtasks): ?><div class="subtask-list"><?php foreach ($subtasks as $step): ?><span class="subtask-item"><form action="actions.php" method="post" class="subtask-toggle-form"><?= appCsrfField() ?><input type="hidden" name="action" value="toggle_subtask"><input type="hidden" name="subtask_id" value="<?= (int)$step['subtask_id'] ?>"><label><input type="checkbox" <?= (int)$step['done'] === 1 ? 'checked' : '' ?>><span class="<?= (int)$step['done'] === 1 ? 'done-text' : '' ?>"><?= appEscape($step['title']) ?></span></label><span class="save-indicator" aria-live="polite"></span><noscript><button class="compact-button" type="submit">Update</button></noscript></form></span><?php endforeach; ?></div><?php else: ?><p class="small-note">No subtasks for this task.</p><?php endif; ?></div></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <footer><span>&copy; 2026 Nadir Azizov &middot; UFAZ BEWP Project</span></footer>
</div>
<script src="assets/summary.js" defer></script>
</body>
</html>
