<?php
/**
 * API de Cancelas — comandos remotos (abrir/fechar/interromper) via provedores.
 *
 * Endpoints:
 *   GET  api/gates.php            → lista cancelas + estado
 *   POST api/gates.php            → { id, command: open|close|hold|cancel }
 *   PUT  api/gates.php            → admin: criar/editar cancela/provedor
 *
 * Integração com fabricantes: a classe GateAdapter abaixo chama a URL do
 * controlador (tabela gate_providers). Para APIs proprietárias (Intelbras
 * ITHD/GateControl, Dadok Connect, Phyx etc.) basta implementar o método
 * signRequest() com o esquema de autenticação do fabricante.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
session_start_secure();

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'message' => 'Não autenticado.'], 401);
}

const GATE_WRITE_ROLES = ['admin', 'manager', 'reception'];
const COMMAND_LABELS = [
    'open'   => 'Abrir',
    'close'  => 'Fechar',
    'hold'   => 'Manter aberta',
    'cancel' => 'Cancelar comando',
];

class GateAdapter
{
    /**
     * Envia um comando ao provedor da cancela.
     * @return array{ok:bool,simulated?:bool,message:string,response?:mixed}
     */
    public static function send(array $gate, ?array $provider, string $command): array
    {
        if (!in_array($command, array_keys(COMMAND_LABELS), true)) {
            return ['ok' => false, 'message' => 'Comando inválido.'];
        }

        // Sem URL configurada → modo simulado (demonstração/segurança)
        if (!$provider || empty($provider['api_url'])) {
            return [
                'ok'        => true,
                'simulated' => true,
                'message'   => sprintf(
                    '%s: comando "%s" executado em MODO SIMULADO (configure a API do fabricante em gate_providers).',
                    $gate['name'], COMMAND_LABELS[$command]
                ),
            ];
        }

        $url = rtrim((string)$provider['api_url'], '/') . '/gate/' . rawurlencode((string)($gate['device_id'] ?: $gate['id'])) . '/' . $command;

        $headers = ['Accept: application/json'];
        switch ($provider['auth_type']) {
            case 'bearer':
                $headers[] = 'Authorization: Bearer ' . $provider['api_key'];
                break;
            case 'basic':
                $headers[] = 'Basic ' . base64_encode($provider['api_key'] . ':' . (string)$provider['api_secret']);
                break;
            case 'api_key':
            default:
                $sep = strpos($url, '?') === false ? '?' : '&';
                $url .= $sep . 'api_key=' . urlencode((string)$provider['api_key']);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'channel' => $gate['channel'] ?? null,
                'operator' => $user_name = $_SESSION['user']['name'] ?? '',
                'timestamp' => date(DATE_ATOM),
            ]),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $resp = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($resp === false) {
            return ['ok' => false, 'message' => 'Falha de comunicação com a cancela: ' . $err];
        }

        $data = json_decode((string)$resp, true);
        $ok = $code >= 200 && $code < 300 && (!is_array($data) || ($data['success'] ?? true));

        return [
            'ok'       => $ok,
            'message'  => $ok
                ? COMMAND_LABELS[$command] . ' enviado para ' . $gate['name'] . '.'
                : 'Provedor recusou o comando (HTTP ' . $code . ').',
            'response' => $data ?? $resp,
        ];
    }
}

$pdo  = db();
$method = $_SERVER['REQUEST_METHOD'];

/* ---------------- LISTAR ---------------- */
if ($method === 'GET') {
    $gates = $pdo->query(
        'SELECT g.*, p.brand AS provider_brand FROM gates g
         LEFT JOIN gate_providers p ON p.id = g.provider_id
         WHERE g.active = 1 ORDER BY g.name'
    )->fetchAll();

    $history = $pdo->query(
        'SELECT gc.*, g.name AS gate_name, u.name AS user_name
         FROM gate_commands gc
         LEFT JOIN gates g ON g.id = gc.gate_id
         LEFT JOIN users u ON u.id = gc.user_id
         ORDER BY gc.created_at DESC LIMIT 15'
    )->fetchAll();

    json_response(['ok' => true, 'data' => $gates, 'history' => $history]);
}

csrf_require();
$body = request_json();

/* ---------------- COMANDO REMOTO ---------------- */
if ($method === 'POST') {
    if (!in_array($user['role'], GATE_WRITE_ROLES, true)) {
        json_response(['ok' => false, 'message' => 'Sem permissão para operar cancelas.'], 403);
    }

    $gateId  = (int)($body['id'] ?? 0);
    $command = (string)($body['command'] ?? '');

    $st = $pdo->prepare(
        'SELECT g.*, p.brand, p.api_url, p.api_key, p.api_secret, p.auth_type, p.active AS provider_active
         FROM gates g LEFT JOIN gate_providers p ON p.id = g.provider_id
         WHERE g.id = ? AND g.active = 1 LIMIT 1'
    );
    $st->execute([$gateId]);
    $gate = $st->fetch();

    if (!$gate) {
        json_response(['ok' => false, 'message' => 'Cancela não encontrada.'], 404);
    }

    $provider = $gate['api_url'] !== null ? $gate : null;
    $result = GateAdapter::send($gate, $provider, $command);

    // Persiste histórico + novo estado estimado
    $newState = match ($command) {
        'open'          => 'aberta',
        'close'         => 'fechada',
        'hold'          => 'intermitente',
        default         => $gate['state'],
    };

    $pdo->prepare('INSERT INTO gate_commands (gate_id, user_id, command, result, response) VALUES (?,?,?,?,?)')
        ->execute([
            $gateId,
            $user['id'],
            $command,
            $result['ok'] ? (($result['simulated'] ?? false) ? 'simulado' : 'ok') : 'erro',
            mb_substr(json_encode($result, JSON_UNESCAPED_UNICODE) ?: '', 0, 1000),
        ]);

    if ($result['ok'] && empty($result['simulated'])) {
        $pdo->prepare('UPDATE gates SET state = ?, last_action_at = NOW(), last_action_by = ? WHERE id = ?')
            ->execute([$newState, $user['id'], $gateId]);
    }

    audit('gate_' . $command, 'gates', $gate['name'] . ' → ' . ($result['simulated'] ?? false ? 'simulado' : $result['message']));

    json_response($result, $result['ok'] ? 200 : 502);
}

/* ---------------- ADMIN: criar/atualizar cancela ---------------- */
if ($method === 'PUT' || $method === 'PATCH') {
    if (!in_array($user['role'], ['admin', 'manager'], true)) {
        json_response(['ok' => false, 'message' => 'Somente administração gerencia cancelas.'], 403);
    }

    $fields = ['provider_id', 'name', 'location', 'device_id', 'channel', 'active'];
    $id = (int)($body['id'] ?? 0);

    if ($id > 0) {
        $set = []; $vals = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $body)) { $set[] = "`$f`=?"; $vals[] = $body[$f] === '' ? null : $body[$f]; }
        }
        if (!$set) json_response(['ok' => false, 'message' => 'Nada para atualizar.'], 422);
        $vals[] = $id;
        $pdo->prepare('UPDATE gates SET ' . implode(',', $set) . ' WHERE id=?')->execute($vals);
        json_response(['ok' => true, 'message' => 'Cancela atualizada.']);
    }

    if (empty($body['name'])) {
        json_response(['ok' => false, 'message' => 'Nome é obrigatório.'], 422);
    }
    $pdo->prepare('INSERT INTO gates (provider_id,name,location,device_id,channel,active) VALUES (?,?,?,?,?,?)')
        ->execute([
            $body['provider_id'] ?? null, $body['name'], $body['location'] ?? null,
            $body['device_id'] ?? null, $body['channel'] ?? null, $body['active'] ?? 1,
        ]);
    json_response(['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Cancela cadastrada.']);
}

json_response(['ok' => false, 'message' => 'Método não suportado.'], 405);
