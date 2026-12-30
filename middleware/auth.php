<?php
/**
 * Middleware de autenticação para páginas.
 * Uso: require __DIR__ . '/../../middleware/auth.php';
 * Opcional: definir $requiredRoles = ['admin','reception']; ANTES do require.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

session_start_secure();
require_login();

if (isset($requiredRoles) && is_array($requiredRoles) && $requiredRoles !== []) {
    call_user_func_array('require_role', $requiredRoles);
}

$currentUser = current_user();
