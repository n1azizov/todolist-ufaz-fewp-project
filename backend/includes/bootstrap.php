<?php
declare(strict_types=1);

require_once __DIR__ . '/../classes/LookupOption.php';
require_once __DIR__ . '/../classes/Subtask.php';
require_once __DIR__ . '/../classes/TaskTag.php';
require_once __DIR__ . '/../classes/Task.php';
require_once __DIR__ . '/../classes/TaskCatalog.php';
require_once __DIR__ . '/../classes/TaskValidator.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/TaskRepository.php';
require_once __DIR__ . '/../classes/TaskService.php';

if (!function_exists('appEscape')) {
    function appEscape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}
if (!function_exists('appStartSession')) {
    function appStartSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params(['httponly'=>true,'secure'=>isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','samesite'=>'Lax']);
        session_start();
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}
if (!function_exists('appCsrfField')) {
    function appCsrfField(): string { appStartSession(); return '<input type="hidden" name="csrf_token" value="' . appEscape((string)$_SESSION['csrf_token']) . '">'; }
}
if (!function_exists('appCheckCsrf')) {
    function appCheckCsrf(array $input): bool
    {
        appStartSession();
        $token = isset($input['csrf_token']) && is_string($input['csrf_token']) ? $input['csrf_token'] : '';
        return hash_equals((string)$_SESSION['csrf_token'], $token);
    }
}
if (!function_exists('appFlash')) {
    function appFlash(string $type, string $message, array $old = []): void
    {
        appStartSession();
        $_SESSION['flash'] = ['type'=>$type,'message'=>$message,'old'=>$old];
    }
}
if (!function_exists('appTakeFlash')) {
    function appTakeFlash(): array
    {
        appStartSession();
        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return is_array($flash) ? $flash : [];
    }
}
if (!function_exists('appRedirect')) {
    function appRedirect(string $location): void { header('Location: ' . $location, true, 303); exit; }
}
