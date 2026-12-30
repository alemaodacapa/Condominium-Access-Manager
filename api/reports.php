<?php
/** Relatórios agregados (JSON). GET com ?from=YYYY-MM-DD&to=YYYY-MM-DD */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
session_start_secure();

$user = current_user();
if (!$user) json_response(['ok' => false, 'message' => 'Não autenticado.'], 401);
if (!in_array($user['role'], ['admin','manager','reception','hr'], true)) {
    json_response(['ok' => false, 'message' => 'Sem permissão.'], 403);
}

$pdo = db();
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-d');
$range = [$from . ' 00:00:00', $to . ' 23:59:59'];

$out = [];

$st = $pdo->prepare("SELECT status, COUNT(*) n FROM visitors WHERE created_at BETWEEN ? AND ? GROUP BY status");
$st->execute($range); $out['visitors_by_status'] = $st->fetchAll();

$st = $pdo->prepare("SELECT DATE(created_at) d, COUNT(*) n FROM visitors WHERE created_at BETWEEN ? AND ? GROUP BY d ORDER BY d");
$st->execute($range); $out['visitors_per_day'] = $st->fetchAll();

$st = $pdo->prepare("SELECT status, COUNT(*) n FROM packages WHERE received_at BETWEEN ? AND ? GROUP BY status");
$st->execute($range); $out['packages_by_status'] = $st->fetchAll();

$st = $pdo->prepare("SELECT carrier, COUNT(*) n FROM packages WHERE received_at BETWEEN ? AND ? AND carrier IS NOT NULL GROUP BY carrier ORDER BY n DESC LIMIT 10");
$st->execute($range); $out['top_carriers'] = $st->fetchAll();

$st = $pdo->prepare("SELECT trade, COUNT(*) n FROM services WHERE created_at BETWEEN ? AND ? AND trade IS NOT NULL GROUP BY trade ORDER BY n DESC");
$st->execute($range); $out['services_by_trade'] = $st->fetchAll();

$st = $pdo->prepare("SELECT status, COUNT(*) n FROM support_tickets WHERE created_at BETWEEN ? AND ? GROUP BY status");
$st->execute($range); $out['tickets_by_status'] = $st->fetchAll();

$st = $pdo->prepare("SELECT action, COUNT(*) n FROM audit_log WHERE created_at BETWEEN ? AND ? GROUP BY action ORDER BY n DESC LIMIT 15");
$st->execute($range); $out['audit_summary'] = $st->fetchAll();

json_response(['ok' => true, 'from' => $from, 'to' => $to, 'data' => $out]);
