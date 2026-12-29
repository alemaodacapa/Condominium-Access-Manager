<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
session_start_secure();
auth_logout();
redirect(base_url('index.php'));
