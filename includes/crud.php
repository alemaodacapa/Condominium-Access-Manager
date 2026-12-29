<?php
/**
 * API CRUD genérico controlado (JSON).
 * Uso: api/{recurso}.php — cada arquivo define $table/$fields e chama crud_handle().
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

session_start_secure();

/**
 * @param array $cfg [
 *   'table'        => nome da tabela,
 *   'allowedRoles' => roles que podem ESCREVER (listar exige login),
 *   'fields'       => campos aceitos no create/update,
 *   'searchCols'   => colunas para ?q=,
 *   'orderBy'      => ordem padrão,
 *   'residentScope'=> coluna que vincula ao morador logado (ou null),
 * ]
 */
function crud_handle(array $cfg): void
{
    $method = $_SERVER['REQUEST_METHOD'];
    $pdo    = db();
    $user   = current_user();

    if (!$user) {
        json_response(['ok' => false, 'message' => 'Não autenticado.'], 401);
    }

    $canWrite = in_array($user['role'], $cfg['allowedRoles'], true);

    // Escopo do morador: só enxerga os próprios registros
    $scopeResident = isset($cfg['residentScope']) && $user['role'] === 'resident';

    /* ---------------- LIST ---------------- */
    if ($method === 'GET') {
        $where = ['1=1'];
        $params = [];

        if ($scopeResident) {
            $where[] = $pdo->quote($cfg['residentScope']) . ' = ' . $pdo->quote((int)($user['resident_id'] ?? 0));
        }

        if (!empty($_GET['q']) && !empty($cfg['searchCols'])) {
            $like = [];
            foreach ($cfg['searchCols'] as $c) {
                $like[] = "`$c` LIKE ?";
                $params[] = '%' . $_GET['q'] . '%';
            }
            $where[] = '(' . implode(' OR ', $like) . ')';
        }

        if (isset($_GET['status']) && $_GET['status'] !== '') {
            $where[] = 'status = ?';
            $params[] = $_GET['status'];
        }

        if (!empty($_GET['id'])) {
            $where[] = 'id = ?';
            $params[] = (int)$_GET['id'];
        }

        $limit = min(max((int)($_GET['limit'] ?? 100), 1), 500);
        $sql = 'SELECT * FROM `' . $cfg['table'] . '` WHERE ' . implode(' AND ', $where) .
               ' ORDER BY ' . ($cfg['orderBy'] ?? 'id DESC') . ' LIMIT ' . $limit;
        $st = $pdo->prepare($sql);
        $st->execute($params);

        json_response(['ok' => true, 'data' => $st->fetchAll()]);
    }

    /* ---------------- WRITE GUARD ---------------- */
    if (!$canWrite) {
        json_response(['ok' => false, 'message' => 'Sem permissão para esta operação.'], 403);
    }
    csrf_require();

    $body = request_json();
    $id   = (int)($body['id'] ?? $_GET['id'] ?? 0);

    /* ---------------- CREATE ---------------- */
    if ($method === 'POST') {
        $data = [];
        foreach ($cfg['fields'] as $f) {
            if (array_key_exists($f, $body)) {
                $data[$f] = $body[$f] === '' ? null : $body[$f];
            }
        }
        if (isset($cfg['createdByField']) && $cfg['createdByField']) {
            $data[$cfg['createdByField']] = $user['id'];
        }
        if (!$data) {
            json_response(['ok' => false, 'message' => 'Nenhum campo enviado.'], 422);
        }

        $cols = implode(', ', array_map(fn($c) => "`$c`", array_keys($data)));
        $ph   = implode(', ', array_fill(0, count($data), '?'));
        $st = $pdo->prepare("INSERT INTO `{$cfg['table']}` ($cols) VALUES ($ph)");
        $st->execute(array_values($data));
        $newId = (int)$pdo->lastInsertId();

        audit('create', $cfg['table'], 'Registro #' . $newId);
        json_response(['ok' => true, 'id' => $newId, 'message' => 'Salvo com sucesso.']);
    }

    /* ---------------- UPDATE ---------------- */
    if ($method === 'PUT' || $method === 'PATCH') {
        if (!$id) {
            json_response(['ok' => false, 'message' => 'ID ausente.'], 422);
        }
        $set = [];
        $vals = [];
        foreach ($cfg['fields'] as $f) {
            if (array_key_exists($f, $body)) {
                $set[] = "`$f` = ?";
                $vals[] = $body[$f] === '' ? null : $body[$f];
            }
        }
        if (!$set) {
            json_response(['ok' => false, 'message' => 'Nada para atualizar.'], 422);
        }
        $vals[] = $id;
        $st = $pdo->prepare("UPDATE `{$cfg['table']}` SET " . implode(', ', $set) . ' WHERE id = ?');
        $st->execute($vals);

        audit('update', $cfg['table'], 'Registro #' . $id);
        json_response(['ok' => true, 'message' => 'Atualizado.']);
    }

    /* ---------------- DELETE ---------------- */
    if ($method === 'DELETE') {
        if (!$id) {
            json_response(['ok' => false, 'message' => 'ID ausente.'], 422);
        }
        $st = $pdo->prepare("DELETE FROM `{$cfg['table']}` WHERE id = ?");
        $st->execute([$id]);

        audit('delete', $cfg['table'], 'Registro #' . $id);
        json_response(['ok' => true, 'message' => 'Removido.']);
    }

    json_response(['ok' => false, 'message' => 'Método não suportado.'], 405);
}
