<?php
/**
 * CAM – Controle Administrativo Modular
 * Configuração central do sistema.
 *
 * Em produção (Hostinger), crie um arquivo config/config.local.php com as
 * credenciais reais — ele está no .gitignore e NÃO deve ser versionado.
 */

declare(strict_types=1);

// ---- Ambiente --------------------------------------------------------------
define('APP_NAME', 'CAM – Painel Condominial');
define('APP_VERSION', '2.0');
define('APP_ENV', getenv('APP_ENV') ?: 'production'); // production | development

// Exibição de erros apenas em desenvolvimento
if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

date_default_timezone_set('America/Sao_Paulo');

// ---- Banco de dados (padrões de desenvolvimento) ---------------------------
$db = [
    'host'    => 'localhost',
    'port'    => 3306,
    'name'    => 'cam_db',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
];

// Credenciais reais (Hostinger) vêm de config.local.php — fora do Git
$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $db = array_merge($db, $local['db'] ?? $local);
    }
}

define('DB_HOST', $db['host']);
define('DB_PORT', (int)$db['port']);
define('DB_NAME', $db['name']);
define('DB_USER', $db['user']);
define('DB_PASS', $db['pass']);
define('DB_CHARSET', $db['charset']);

// ---- Sessão / Segurança -----------------------------------------------------
define('SESSION_NAME', 'cam_session');
define('SESSION_LIFETIME', 7200);            // 2 horas de inatividade
define('CSRF_TOKEN_NAME', 'cam_csrf');

// ---- Uploads ----------------------------------------------------------------
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads');
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024);  // 5 MB
define('UPLOAD_ALLOWED_EXT', ['jpg', 'jpeg', 'png', 'webp', 'pdf']);

// ---- Integração CFTV ---------------------------------------------------------
// provedores suportados: image (snapshot HTTP), mjpeg, hls, embed
define('CFTV_DEFAULT_PROVIDER', 'image');

// ---- API de Cancelas ----------------------------------------------------------
// As chaves por fabricante ficam no banco (tabela gate_providers) e/ou aqui.
$gateKeys = [];
if (is_file($localFile)) {
    $gateKeys = $local['gates'] ?? [];
}
define('GATE_PROVIDER_KEYS', $gateKeys); // ex.: ['intelbras' => ['api_key' => '...']]

// ---- E-mail (suporte ao morador) -----------------------------------------------
define('MAIL_SUPPORT_TO', 'suporte@painelsummerside.com.br');
define('MAIL_FROM', 'no-reply@painelsummerside.com.br');
