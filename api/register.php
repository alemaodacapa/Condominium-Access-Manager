<?php
/** Cadastro de usuários — somente admin/gerência/hr criam contas. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
session_start_secure();
csrf_require();

$user = current_user();
if (!$user || !in_array($user['role'], ['admin', 'manager', 'hr'], true)) {
    json_response(['ok' => false, 'message' => 'Apenas administração pode cadastrar usuários.'], 403);
}

$b = request_json();
$name  = trim((string)($b['name'] ?? ''));
$email = mb_strtolower(trim((string)($b['email'] ?? '')));
$pass  = (string)($b['password'] ?? '');
$role  = (string)($b['role'] ?? 'resident');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
    json_response(['ok' => false, 'message' => 'Nome, e-mail válido e senha com 8+ caracteres são obrigatórios.'], 422);
}
if (!array_key_exists($role, ROLES)) {
    json_response(['ok' => false, 'message' => 'Perfil inválido.'], 422);
}

$pdo = db();
$st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$st->execute([$email]);
if ($st->fetch()) {
    json_response(['ok' => false, 'message' => 'E-mail já cadastrado.'], 409);
}

$pdo->prepare('INSERT INTO users (name, email, phone, password_hash, role, resident_id) VALUES (?,?,?,?,?,?)')
    ->execute([$name, $email, $b['phone'] ?? null, password_hash($pass, PASSWORD_DEFAULT), $role, $b['resident_id'] ?? null]);

audit('create', 'users', 'Usuário: ' . $email);
json_response(['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Usuário criado.']);
