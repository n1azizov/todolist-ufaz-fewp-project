<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
appStartSession();
$flash = appTakeFlash();
$old = is_array($flash['old'] ?? null) ? $flash['old'] : [];
$editId = isset($_GET['edit']) && ctype_digit((string)$_GET['edit']) ? (int)$_GET['edit'] : 0;
if ($editId === 0 && isset($old['task_id']) && is_scalar($old['task_id'])) $editId = (int)$old['task_id'];
$connectionError = null; $catalog = null; $taskData = null;
try {
    $conn = Database::connect(); $repository = new TaskRepository($conn); $catalog = $repository->loadCatalog();
    if ($editId > 0) {
        $taskData = $repository->findTaskData($editId);
        if ($taskData === null) { appFlash('error', 'Task not found.'); appRedirect('task-summary.php'); }
    }
} catch (Throwable $exception) {
    error_log('Task Manager form load error: ' . $exception->getMessage());
    $connectionError = 'The task form could not load its database options. Check the server database settings.';
}
$isEditing = $taskData !== null;
$field = static function (string $key, string $fallback = '') use ($old, $taskData): string {
    if (isset($old[$key]) && is_string($old[$key])) return $old[$key];
    if (is_array($taskData) && isset($taskData[$key]) && is_scalar($taskData[$key])) return (string)$taskData[$key];
    return $fallback;
};
$dueDateValue = $field('due_date');
if (!isset($old['due_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDateValue)) {
    $parsedDueDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDateValue);
    if ($parsedDueDate !== false) $dueDateValue = $parsedDueDate->format('d/m/Y');
}
$selectedTags = [];
$tagInput = $old['tag_ids'] ?? ($taskData['tag_ids'] ?? []);
if (is_array($tagInput)) foreach ($tagInput as $tagId) if (is_string($tagId) || is_int($tagId)) $selectedTags[] = (string)$tagId;
$newTags = is_array($old['new_tags'] ?? null) ? array_values(array_filter($old['new_tags'], 'is_string')) : [];
$selectedColor = $field('color_id');
$newColorHex = $field('new_color_hex');
$newColorName = $field('new_color_name');
$newColorPreview = preg_match('/^#[0-9a-fA-F]{6}$/', $newColorHex) ? strtoupper($newColorHex) : '#6f7a88';
$subtaskText = $field('subtasks');
if ($isEditing && !isset($old['subtasks'])) $subtaskText = implode("\n", array_column($taskData['subtasks'], 'title'));
$action = $isEditing ? 'update' : 'create';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?= $isEditing ? 'Edit task' : 'To-Do List – New Task' ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="style.css">
</head>
<body class="form-page">
<div class="page">
  <header>
    <div class="form-header-row"><div><h1>Task To-Do List</h1>
    <p><?= $isEditing ? 'Update a task in your personal to-do list.' : 'Create a new task for your personal to-do list.' ?></p></div>
    <a class="summary-home-link" href="task-summary.php"><span aria-hidden="true">▤</span> Task summary</a></div>
  </header>
  <main>
    <?php if ($connectionError !== null): ?><div class="notice error" role="alert"><strong>Database connection needed.</strong><p><?= appEscape($connectionError) ?></p></div><?php endif; ?>
    <?php if (($flash['message'] ?? '') !== ''): ?><div class="notice <?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>" role="status"><?= appEscape((string)$flash['message']) ?></div><?php endif; ?>
    <form class="task-form" id="taskForm" action="actions.php" method="post">
      <?= appCsrfField() ?>
      <input type="hidden" name="action" value="<?= $action ?>">
      <?php if ($isEditing): ?><input type="hidden" name="task_id" value="<?= (int)$taskData['task_id'] ?>"><?php endif; ?>
      <fieldset>
        <legend>Task details</legend>
        <div class="form-group">
          <label for="titleTask">Task title *</label>
          <input type="text" id="titleTask" name="title" maxlength="255" placeholder="e.g. Prepare the biology presentation" value="<?= appEscape($field('title')) ?>" required>
        </div>
        <div class="form-group">
          <label for="description">Description <span class="small-note">(optional)</span></label>
          <textarea id="description" name="description" placeholder="Add a few details if needed..."><?= appEscape($field('description')) ?></textarea>
        </div>
        <div class="form-group">
          <label for="dueDate">Due date *</label>
          <input type="text" id="dueDate" name="due_date" value="<?= appEscape($dueDateValue) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" pattern="\d{2}/\d{2}/\d{4}" autocomplete="off" required>
          <small class="small-note">Required by the current database.</small>
        </div>
      </fieldset>

      <fieldset>
        <legend>Labels &amp; Organization</legend>
        <div class="inline-grid">
          <div class="form-group">
            <label for="priority">Priority *</label>
            <select id="priority" name="priority_id" required>
              <option value="">Select priority</option>
              <?php if ($catalog instanceof TaskCatalog): foreach ($catalog->getPriorities() as $option): ?><option value="<?= $option->getId() ?>" <?= $field('priority_id') === (string)$option->getId() ? 'selected' : '' ?>><?= appEscape($option->getName()) ?></option><?php endforeach; endif; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="status">Status *</label>
            <select id="status" name="status_id" required>
              <option value="">Select status</option>
              <?php if ($catalog instanceof TaskCatalog): foreach ($catalog->getStatuses() as $option): ?><option value="<?= $option->getId() ?>" <?= $field('status_id', (string)$catalog->idForStatusName('Pending')) === (string)$option->getId() ? 'selected' : '' ?>><?= appEscape($option->getName()) ?></option><?php endforeach; endif; ?>
            </select>
          </div>
        </div>
        <div class="inline-grid">
          <div class="form-group">
            <label for="category">Category *</label>
            <select id="category" name="category_id" required>
              <option value="">Select category</option>
              <?php if ($catalog instanceof TaskCatalog): foreach ($catalog->getCategories() as $option): ?><option value="<?= $option->getId() ?>" <?= $field('category_id') === (string)$option->getId() ? 'selected' : '' ?>><?= appEscape($option->getName()) ?></option><?php endforeach; endif; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Color tag</label>
            <input type="hidden" id="newColorHex" name="new_color_hex" value="<?= appEscape($newColorHex) ?>">
            <input type="hidden" id="newColorName" name="new_color_name" value="<?= appEscape($newColorName) ?>">
            <div class="color-swatches" role="radiogroup" aria-label="Choose a task color">
              <label class="color-choice"><input type="radio" name="color_id" value="" <?= $selectedColor === '' ? 'checked' : '' ?>><span class="swatch" style="--swatch:#fff"></span><span>None</span></label>
              <?php if ($catalog instanceof TaskCatalog): foreach ($catalog->getColors() as $option): ?><label class="color-choice"><input type="radio" name="color_id" value="<?= $option->getId() ?>" <?= $selectedColor === (string)$option->getId() ? 'checked' : '' ?>><span class="swatch" style="--swatch:<?= appEscape($option->getHex()) ?>"></span><span><?= appEscape($option->getName()) ?></span></label><?php endforeach; endif; ?>
              <label class="color-choice new-color-choice" id="newColorChoice" <?= $newColorHex === '' ? 'hidden' : '' ?>><input type="radio" name="color_id" value="custom" <?= $selectedColor === 'custom' ? 'checked' : '' ?>><span class="swatch" id="newColorSwatch" style="--swatch:<?= appEscape($newColorPreview) ?>"></span><span id="newColorLabel"><?= appEscape($newColorName) ?></span></label>
              <button class="clear-color" type="button" id="removeColor" <?= $selectedColor === '' && $newColorHex === '' ? 'hidden' : '' ?>>Clear</button>
            </div>
            <div class="new-color-controls">
              <input type="color" id="colorPicker" value="<?= appEscape($newColorPreview) ?>" aria-label="Choose a new color">
              <label class="visually-hidden" for="colorHexInput">Color hex value</label>
              <input type="text" id="colorHexInput" value="<?= appEscape($newColorPreview) ?>" maxlength="7" inputmode="text" placeholder="#59708A" aria-label="Color hex value">
              <input type="text" id="newColorNameInput" maxlength="25" placeholder="Name this color" value="<?= appEscape($newColorName) ?>" aria-label="Name this color">
              <button class="compact-button" type="button" id="addColorButton">Add color</button>
            </div>
            <small class="small-note" id="colorMessage" aria-live="polite">Choose a swatch, or preview a custom color and give it a name.</small>
          </div>
        </div>
        <div class="form-group">
          <label for="tagSearch">Tags <span class="small-note">(optional)</span></label>
          <div class="tag-picker">
            <div class="tag-search-wrap"><span aria-hidden="true">⌕</span><input type="search" id="tagSearch" placeholder="Search tags..." aria-label="Search available tags"></div>
            <div class="tag-choice-list" id="tagOptions">
              <?php if ($catalog instanceof TaskCatalog): foreach ($catalog->getTags() as $option): ?>
                <label class="tag-option" data-tag-option><input type="checkbox" name="tag_ids[]" value="<?= $option->getId() ?>" <?= in_array((string)$option->getId(), $selectedTags, true) ? 'checked' : '' ?>><span class="tag-name"><?= appEscape($option->getName()) ?></span></label>
              <?php endforeach; endif; ?>
              <span class="small-note" id="noTags" <?= $catalog instanceof TaskCatalog && $catalog->getTags() ? 'hidden' : '' ?>>No matching tags.</span>
            </div>
            <div id="customTags" class="selected-tags" aria-live="polite">
              <?php foreach ($newTags as $newTag): ?><span class="tag-chip custom-tag-chip"><span><?= appEscape($newTag) ?></span><input type="hidden" name="new_tags[]" value="<?= appEscape($newTag) ?>"><button type="button" aria-label="Remove <?= appEscape($newTag) ?> tag">×</button></span><?php endforeach; ?>
            </div>
            <div class="add-tag-row">
              <label class="visually-hidden" for="newTagInput">Add tags</label>
              <input id="newTagInput" type="text" maxlength="260" placeholder="Add a tag (separate multiple with commas)" aria-label="Add tags separated by commas">
              <button class="compact-button" type="button" id="addTagButton">Add tags</button>
            </div>
            <small class="tag-add-message" id="tagAddFeedback">Type a tag and press Enter, or add several with commas.</small>
          </div>
        </div>
        <div class="form-group">
          <label for="subtasks">Subtasks <span class="small-note">(optional, one per line)</span></label>
          <textarea id="subtasks" name="subtasks" placeholder="Write subtasks here, one per line..."><?= appEscape($subtaskText) ?></textarea>
        </div>
      </fieldset>

      <div class="button-row">
        <button type="submit" <?= $catalog instanceof TaskCatalog ? '' : 'disabled' ?>><?= $isEditing ? 'Save changes' : 'Save task' ?></button>
      </div>
    </form>
  </main>
  <footer>
    <span>Author: Nadir Azizov</span>
    <span>&copy; 2026 Nadir Azizov &middot; UFAZ BEWP Project</span>
  </footer>
</div>
<script src="assets/app.js" defer></script>
</body>
</html>
