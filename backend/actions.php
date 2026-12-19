<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
appStartSession();

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
$sendJson = static function(bool $success, string $message, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['success'=>$success,'message'=>$message], JSON_UNESCAPED_UNICODE);
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) { $sendJson(false, 'Invalid request.', 405); exit; }
    appRedirect('task-summary.php');
}
if (!appCheckCsrf($_POST)) {
    if ($isAjax) { $sendJson(false, 'Your session expired. Reload the page and try again.', 419); exit; }
    appFlash('error', 'This form expired. Refresh the page and try again.');
    appRedirect('task-summary.php');
}

$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
$taskId = isset($_POST['task_id']) && is_scalar($_POST['task_id']) ? (int)$_POST['task_id'] : 0;
$redirect = 'task-summary.php';
try {
    $conn = Database::connect();
    $repository = new TaskRepository($conn);
    $catalog = $repository->loadCatalog();
    $validator = new TaskValidator($catalog);
    $service = new TaskService($validator, $repository);

    if ($action === 'create' || $action === 'update') {
        $errors = $service->validate($_POST);
        if ($errors !== []) {
            $old = $_POST;
            if ($action === 'update') $old['task_id'] = $taskId;
            appFlash('error', implode(' ', array_values($errors)), $old);
            appRedirect($action === 'update' ? 'index.php?edit=' . $taskId : 'index.php');
        }
        if ($action === 'create') {
            $task = $service->create($_POST);
            appFlash('success', 'Task #' . (int)$task->getId() . ' was saved.');
        } else {
            if ($taskId < 1 || ($existing = $repository->findTask($taskId)) === null) throw new RuntimeException('Task not found.');
            $service->update($existing, $_POST);
            appFlash('success', 'Task updated.');
        }
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        appRedirect('task-summary.php');
    }

    if ($action === 'change_status') {
        $statusId = isset($_POST['status_id']) && is_scalar($_POST['status_id']) ? (int)$_POST['status_id'] : 0;
        if ($taskId < 1 || !$catalog->hasStatus($statusId)) throw new InvalidArgumentException('Choose a valid task status.');
        $repository->changeStatus($taskId, $statusId);
        appFlash('success', 'Task status updated.');
    } elseif ($action === 'toggle_subtask') {
        $subtaskId = isset($_POST['subtask_id']) && is_scalar($_POST['subtask_id']) ? (int)$_POST['subtask_id'] : 0;
        if ($subtaskId < 1) throw new InvalidArgumentException('Invalid subtask.');
        $repository->toggleSubtask($subtaskId, $catalog);
        if ($isAjax) { $sendJson(true, 'Subtask saved.'); exit; }
        appFlash('success', 'Subtask updated.');
    } elseif ($action === 'archive' || $action === 'delete') {
        if ($taskId < 1) throw new InvalidArgumentException('Invalid task.');
        $repository->archive($taskId);
        appFlash('success', 'Task moved to the trash bin.');
    } elseif ($action === 'restore') {
        if ($taskId < 1) throw new InvalidArgumentException('Invalid task.');
        $repository->restore($taskId);
        $redirect = 'task-summary.php?view=trash';
        appFlash('success', 'Task restored.');
    } elseif ($action === 'purge') {
        if ($taskId < 1) throw new InvalidArgumentException('Invalid task.');
        $repository->deleteForever($taskId);
        $redirect = 'task-summary.php?view=trash';
        appFlash('success', 'Task permanently deleted.');
    } else {
        throw new InvalidArgumentException('Unknown task action.');
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} catch (Throwable $exception) {
    error_log('Task Manager action error: ' . $exception->getMessage());
    $safeMessage = $exception instanceof InvalidArgumentException || in_array($exception->getMessage(), ['Task not found.','Subtask not found.'], true);
    if ($isAjax) { $sendJson(false, $safeMessage ? $exception->getMessage() : 'Could not save this subtask.', $safeMessage ? 400 : 500); exit; }
    appFlash('error', $safeMessage ? $exception->getMessage() : 'The operation failed. Check the database settings and try again.');
}

appRedirect($redirect);
