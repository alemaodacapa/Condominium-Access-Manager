<?php
/**
 * API CFTV — gestão de câmeras e proxy de imagens (evita CORS/mistura de conteúdo).
 *
 *   GET  api/cameras.php            → lista câmeras
 *   POST api/cameras.php?action=img&id=N → snapshot via servidor (proxy seguro)
 *   PUT/PATCH api/cameras.php       → criar/editar (admin/gerência)
 *   DELETE api/cameras.php          → remover (admin)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
session_start_secure();

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'message' => 'Não autenticado.'], 401);
}

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

/* ---------------- PROXY DE IMAGEM ---------------- */
if ($method === 'POST' && ($_GET['action'] ?? '') === 'img') {
    $st = $pdo->prepare('SELECT * FROM cameras WHERE id = ? AND online = 1 LIMIT 1');
    $st->execute([(int)($_GET['id'] ?? 0)]);
    $cam = $st->fetch();
    if (!$cam) {
        http_response_code(404);
        exit;
    }

    $ch = curl_init($cam['url']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_SSL_VERIFYPEER => APP_ENV !== 'development', // câmeras costumam ter cert autoassinada
    ]);
    if (!empty($cam['username'])) {
        curl_setopt($ch, CURLOPT_USERPWD, $cam['username'] . ':' . (string)$cam['password']);
    }

    $body = curl_exec($ch);
    $type = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'image/jpeg';
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($body === false || $code >= 400) {
        header('Content-Type: application/json');
        http_response_code(502);
        echo json_encode(['ok' => false, 'message' => 'Câmera indisponível']);
        exit;
    }

    header('Content-Type: ' . $type);
    header('Cache-Control: no-store');
    echo $body;
    exit;
}

/* ---------------- LISTAR ---------------- */
if ($method === 'GET') {
    $cams = $pdo->query('SELECT id,name,location,provider,url,refresh_seconds,online,notes FROM cameras ORDER BY name')->fetchAll();
    json_response(['ok' => true, 'data' => $cams]);
}

csrf_require();
$body = request_json();

/* ---------------- CRIAR / EDITAR ---------------- */
if ($method === 'PUT' || $method === 'PATCH') {
    if (!in_array($user['role'], ['admin', 'manager'], true)) {
        json_response(['ok' => false, 'message' => 'Somente administração gerencia câmeras.'], 403);
    }

    $fields = ['name', 'location', 'provider', 'url', 'username', 'password', 'refresh_seconds', 'online', 'notes'];
    $id = (int)($body['id'] ?? 0);

    if ($id > 0) {
        $set = []; $vals = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $body)) { $set[] = "`$f`=?"; $vals[] = $body[$f] === '' ? null : $body[$f]; }
        }
        if (!$set) json_response(['ok' => false, 'message' => 'Nada para atualizar.'], 422);
        $vals[] = $id;
        $pdo->prepare('UPDATE cameras SET ' . implode(',', $set) . ' WHERE id=?')->execute($vals);
        audit('update', 'cameras', 'Câmera #' . $id);
        json_response(['ok' => true, 'message' => 'Câmera atualizada.']);
    }

    if (empty($body['name']) || empty($body['url'])) {
        json_response(['ok' => false, 'message' => 'Nome e URL são obrigatórios.'], 422);
    }
    $pdo->prepare('INSERT INTO cameras (name,location,provider,url,username,password,refresh_seconds,online,notes) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([
            $body['name'], $body['location'] ?? null,
            in_array($body['provider'] ?? 'image', ['image','mjpeg','hls','embed'], true) ? $body['provider'] : 'image',
            $body['url'], $body['username'] ?? null, $body['password'] ?? null,
            max(1, (int)($body['refresh_seconds'] ?? 5)), $body['online'] ?? 1, $body['notes'] ?? null,
        ]);
    audit('create', 'cameras', 'Câmera: ' . $body['name']);
    json_response(['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Câmera cadastrada.']);
}

/* ---------------- REMOVER ---------------- */
if ($method === 'DELETE') {
    if ($user['role'] !== 'admin') {
        json_response(['ok' => false, 'message' => 'Somente admin remove câmeras.'], 403);
    }
    $pdo->prepare('DELETE FROM cameras WHERE id = ?')->execute([(int)($body['id'] ?? $_GET['id'] ?? 0)]);
    audit('delete', 'cameras', 'Câmera #' . (int)($body['id'] ?? 0));
    json_response(['ok' => true, 'message' => 'Câmera removida.']);
}

json_response(['ok' => false, 'message' => 'Método não suportado.'], 405);
