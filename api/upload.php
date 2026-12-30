<?php
/** Upload de imagem/documento para formulários. POST multipart: file + subdir */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
session_start_secure();

if (!current_user()) json_response(['ok' => false, 'message' => 'Não autenticado.'], 401);
csrf_require();

$subdir = basename((string)($_POST['subdir'] ?? 'general'));
if (!in_array($subdir, ['residents','visitors','services','packages','general','employees','tickets'], true)) {
    json_response(['ok' => false, 'message' => 'Destino inválido.'], 422);
}

$path = isset($_FILES['file']) ? save_upload($_FILES['file'], $subdir) : null;
if (!$path) {
    json_response(['ok' => false, 'message' => 'Falha no upload (formato/tamanho). Permitido: jpg, png, webp, pdf até 5MB.'], 422);
}
json_response(['ok' => true, 'path' => $path, 'url' => CAM_BASE_URL ?? ('/' . $path)]);
