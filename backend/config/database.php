<?php
declare(strict_types=1);

$password = getenv('TASK_DB_PASSWORD');
$settings = [
    'host' => getenv('TASK_DB_HOST') ?: 'localhost',
    'port' => (int)(getenv('TASK_DB_PORT') ?: '3306'),
    'database' => getenv('TASK_DB_NAME') ?: 'task_manager',
    'username' => getenv('TASK_DB_USER') ?: 'root',
    'password' => $password === false ? '' : $password,
];

$localFile = __DIR__ . '/database.local.php';
if (is_file($localFile)) {
    $localSettings = require $localFile;
    if (is_array($localSettings)) $settings = array_merge($settings, $localSettings);
}
return $settings;
