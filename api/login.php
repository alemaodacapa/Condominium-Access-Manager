<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
session_start_secure();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Use POST.'], 405);
}
$result = attempt_login((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''));
json_response($result, $result['ok'] ? 200 : 401);
