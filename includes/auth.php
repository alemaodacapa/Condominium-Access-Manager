<?php
/**
 * Autenticação, sessão segura, níveis de acesso, CSRF e helpers gerais.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';

/* ------------------------------------------------------------------ */
/* Sessão                                                              */
/* ------------------------------------------------------------------ */

function session_start_secure(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name(SESSION_NAME);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', !empty($_SERVER['HTTPS']) ? '1' : '0');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);

    session_start();

    // Expira sessão ociosa
    if (isset($_SESSION['last_activity']) &&
        (time() - (int)$_SESSION['last_activity']) > SESSION_LIFETIME) {
        auth_logout();
    }
    $_SESSION['last_activity'] = time();

    // Anti fixação: regenera id uma vez por sessão nova
    if (!isset($_SESSION['_initialized'])) {
        session_regenerate_id(true);
        $_SESSION['_initialized'] = true;
    }
}

/* ------------------------------------------------------------------ */
/* Papéis / níveis de acesso                                           */
/* ------------------------------------------------------------------ */

const ROLES = [
    'admin'      => 'Administrador / TI',
    'manager'    => 'Gerência Geral',
    'hr'         => 'Recursos Humanos',
    'reception'  => 'Portaria / Recepção',
    'staff'      => 'Funcionário',
    'resident'   => 'Morador',
];

function role_label(string $role): string
{
    return ROLES[$role] ?? $role;
}

/** Usuário logado (array) ou null. */
function current_user(): ?array
{
    session_start_secure();
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(string ...$roles): bool
{
    $u = current_user();
    return $u !== null && in_array($u['role'], $roles, true);
}

/* ------------------------------------------------------------------ */
/* Login / Logout                                                      */
/* ------------------------------------------------------------------ */

function attempt_login(string $email, string $password): array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND active = 1 LIMIT 1');
    $stmt->execute([mb_strtolower(trim($email))]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'message' => 'E-mail ou senha inválidos.'];
    }

    // Re-hash transparente se o algoritmo padrão mudou
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $new = password_hash($password, PASSWORD_DEFAULT);
        $up = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $up->execute([$new, $user['id']]);
    }

    session_start_secure();
    session_regenerate_id(true);

    unset($user['password_hash']);
    $_SESSION['user'] = $user;
    $_SESSION['last_activity'] = time();

    db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);

    return ['ok' => true, 'message' => 'Bem-vindo(a), ' . $user['name'] . '!'];
}

function auth_logout(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}

/* ------------------------------------------------------------------ */
/* Proteção de páginas                                                 */
/* ------------------------------------------------------------------ */

function require_login(): void
{
    session_start_secure();
    if (!is_logged_in()) {
        header('Location: ' . base_url('index.php'));
        exit;
    }
}

function require_role(string ...$roles): void
{
    require_login();
    if (!has_role(...$roles)) {
        http_response_code(403);
        exit('<h1>403 – Acesso negado</h1><p>Seu perfil não tem permissão para esta área. <a href="javascript:history.back()">Voltar</a></p>');
    }
}

/* ------------------------------------------------------------------ */
/* CSRF                                                                */
/* ------------------------------------------------------------------ */

function csrf_token(): string
{
    session_start_secure();
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrf_field(): string
{
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . csrf_token() . '">';
}

function csrf_validate(?string $token = null): bool
{
    session_start_secure();
    $token = $token ?? ($_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return !empty($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], (string)$token);
}

function csrf_require(): void
{
    if (!csrf_validate()) {
        http_response_code(419);
        json_response(['ok' => false, 'message' => 'Token CSRF inválido. Recarregue a página.']);
    }
}

/* ------------------------------------------------------------------ */
/* Helpers                                                             */
/* ------------------------------------------------------------------ */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $docRoot = str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $dir = str_replace('\\', '/', dirname((string)$_SERVER['SCRIPT_FILENAME']));
        $prefix = $docRoot !== '' && strpos($dir, $docRoot) === 0 ? substr($dir, strlen($docRoot)) : '';
        $base = rtrim($prefix, '/') . '/';
    }
    return $base . ltrim($path, '/');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Lê corpo JSON de requisições POST/PUT da API. */
function request_json(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode((string)$raw, true);
    if (is_array($data)) {
        return $data;
    }
    return $_POST;
}

/**
 * Salva imagem enviada via multipart/form-data.
 * @return string|null caminho relativo (ex.: uploads/residents/abc.jpg) ou null em erro
 */
function save_upload(array $file, string $subdir): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, UPLOAD_ALLOWED_EXT, true)) {
        return null;
    }

    $dir = UPLOAD_DIR . '/' . trim($subdir, '/');
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return null;
    }

    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . $name;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return null;
    }

    return 'uploads/' . trim($subdir, '/') . '/' . $name;
}

/** Registra auditoria. */
function audit(string $action, string $entity = '', string $details = ''): void
{
    try {
        $u = current_user();
        $stmt = db()->prepare(
            'INSERT INTO audit_log (user_id, action, entity, details, ip) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $u['id'] ?? null,
            $action,
            $entity,
            mb_substr($details, 0, 500),
            $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
    } catch (Throwable $t) {
        // Auditoria nunca derruba a operação principal
    }
}
