<?php
/**
 * Dashboard dinâmico por perfil:
 * admin/manager (gerência geral), reception (portaria), hr, resident (morador), staff.
 */

declare(strict_types=1);

require __DIR__ . '/middleware/auth.php';

$pageTitle = 'Painel Inicial';
$pdo  = db();
$role = $currentUser['role'];
$residentId = (int)($currentUser['resident_id'] ?? 0);

function count_rows(PDO $pdo, string $sql, array $params = []): int
{
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return (int)$st->fetchColumn();
}

/* ---------- Métricas escopadas por perfil ---------- */
$isResident = ($role === 'resident');
$resFilter  = $isResident ? ' AND resident_id = ?' : '';
$resParams  = $isResident ? [$residentId] : [];

$stats = [
    'visitantes_hoje' => count_rows($pdo,
        "SELECT COUNT(*) FROM visitors WHERE DATE(created_at) = CURDATE()" . $resFilter, $resParams),
    'em_visita' => count_rows($pdo,
        "SELECT COUNT(*) FROM visitors WHERE status = 'em_visita'" . $resFilter, $resParams),
    'servicos_abertos' => count_rows($pdo,
        "SELECT COUNT(*) FROM services WHERE status IN ('agendado','em_andamento')" . $resFilter, $resParams),
    'pacotes_recebidos' => count_rows($pdo,
        "SELECT COUNT(*) FROM packages WHERE status IN ('recebido','notificado')" . $resFilter, $resParams),
    'chamados_abertos' => count_rows($pdo,
        "SELECT COUNT(*) FROM support_tickets WHERE status IN ('aberto','em_andamento')" . $resFilter, $resParams),
];

if (!$isResident) {
    $stats['moradores']   = count_rows($pdo, "SELECT COUNT(*) FROM residents WHERE status='ativo'");
    $stats['funcionarios'] = count_rows($pdo, "SELECT COUNT(*) FROM employees WHERE status='ativo'");
    $stats['cancelas']    = count_rows($pdo, "SELECT COUNT(*) FROM gates WHERE active=1");
    $stats['cameras']     = count_rows($pdo, "SELECT COUNT(*) FROM cameras WHERE online=1");
}

/* ---------- Últimos registros ---------- */
$recentVisitors = $pdo->prepare(
    'SELECT v.*, r.name AS resident_name FROM visitors v
     LEFT JOIN residents r ON r.id = v.resident_id
     WHERE 1' . ($isResident ? ' AND v.resident_id = ?' : '') . '
     ORDER BY v.created_at DESC LIMIT 8'
);
$recentVisitors->execute($isResident ? [$residentId] : []);
$recentVisitors = $recentVisitors->fetchAll();

$recentPackages = $pdo->prepare(
    'SELECT * FROM packages WHERE 1' . ($isResident ? ' AND resident_id = ?' : '') . '
     ORDER BY received_at DESC LIMIT 8'
);
$recentPackages->execute($isResident ? [$residentId] : []);
$recentPackages = $recentPackages->fetchAll();

$pkgStatus = ['recebido'=>'badge-yellow','notificado'=>'badge-blue','entregue'=>'badge-green','devolvido'=>'badge-red'];
$visStatus = ['agendado'=>'badge-blue','em_visita'=>'badge-green','saiu'=>'badge-gray','cancelado'=>'badge-red'];

include __DIR__ . '/includes/layout_header.php';
?>

<?php if ($isResident): ?>
  <div class="grid grid-4">
    <div class="stat"><span class="num"><?= $stats['visitantes_hoje'] ?></span><span class="lbl">Visitantes hoje</span></div>
    <div class="stat"><span class="num"><?= $stats['em_visita'] ?></span><span class="lbl">Em visita agora</span></div>
    <div class="stat"><span class="num"><?= $stats['pacotes_recebidos'] ?></span><span class="lbl">Encomendas aguardando retirada</span></div>
    <div class="stat"><span class="num"><?= $stats['chamados_abertos'] ?></span><span class="lbl">Chamados de suporte abertos</span></div>
  </div>

  <div class="card" style="margin-top:1rem">
    <h3>Ações rápidas do morador</h3>
    <div class="form-actions">
      <a class="btn btn-primary" href="<?= base_url('pages/visitors/index.php') ?>">🧍 Autorizar visitante</a>
      <a class="btn btn-outline" href="<?= base_url('pages/packages/index.php') ?>">📦 Minhas encomendas</a>
      <a class="btn btn-outline" href="<?= base_url('pages/support/index.php') ?>">🆘 Abrir chamado</a>
    </div>
  </div>
<?php else: ?>
  <div class="grid grid-4">
    <div class="stat"><span class="num"><?= $stats['moradores'] ?? 0 ?></span><span class="lbl">Moradores ativos</span></div>
    <div class="stat"><span class="num"><?= $stats['visitantes_hoje'] ?></span><span class="lbl">Visitantes hoje</span></div>
    <div class="stat"><span class="num"><?= $stats['em_visita'] ?></span><span class="lbl">Pessoas em visita</span></div>
    <div class="stat"><span class="num"><?= $stats['servicos_abertos'] ?></span><span class="lbl">Serviços em aberto</span></div>
    <div class="stat"><span class="num"><?= $stats['pacotes_recebidos'] ?></span><span class="lbl">Encomendas no estoque</span></div>
    <div class="stat"><span class="num"><?= $stats['chamados_abertos'] ?></span><span class="lbl">Chamados abertos</span></div>
    <div class="stat"><span class="num"><?= $stats['funcionarios'] ?? 0 ?></span><span class="lbl">Funcionários ativos</span></div>
    <div class="stat"><span class="num"><?= ($stats['cameras'] ?? 0) . ' / ' . ($stats['cancelas'] ?? 0) ?></span><span class="lbl">Câmeras online / Cancelas</span></div>
  </div>

  <div class="card" style="margin-top:1rem">
    <h3>Ações rápidas da portaria / administração</h3>
    <div class="form-actions">
      <a class="btn btn-primary" href="<?= base_url('pages/visitors/add.php') ?>">🧍 Registrar visitante</a>
      <a class="btn btn-success" href="<?= base_url('pages/packages/add.php') ?>">📦 Receber mercadoria</a>
      <a class="btn btn-warning" href="<?= base_url('pages/services/add.php') ?>">🛠️ Registrar serviço</a>
      <a class="btn btn-outline" href="<?= base_url('pages/gates/index.php') ?>">🚧 Cancelas</a>
      <a class="btn btn-outline" href="<?= base_url('pages/cftv/index.php') ?>">📹 CFTV</a>
      <a class="btn btn-outline" href="<?= base_url('pages/residents/add.php') ?>">🏢 Novo morador</a>
    </div>
  </div>
<?php endif; ?>

<div class="grid grid-2" style="margin-top:1rem">
  <div class="card">
    <h3>🧍 Visitantes recentes</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Nome</th><?php if (!$isResident): ?><th>Morador</th><?php endif; ?><th>Status</th><th>Entrada</th></tr></thead>
        <tbody>
        <?php if (!$recentVisitors): ?>
          <tr><td colspan="4" style="color:var(--muted)">Nenhum registro ainda.</td></tr>
        <?php endif; ?>
        <?php foreach ($recentVisitors as $v): ?>
          <tr>
            <td><?= e($v['name']) ?></td>
            <?php if (!$isResident): ?><td><?= e($v['resident_name'] ?? '—') ?></td><?php endif; ?>
            <td><?= CAM_BADGE($v['status'], $visStatus) ?></td>
            <td><?= e($v['entry_at'] ?: $v['scheduled_at'] ?: $v['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h3>📦 Últimas mercadorias</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Destinatário</th><th>Transportadora</th><th>Status</th><th>Recebido em</th></tr></thead>
        <tbody>
        <?php if (!$recentPackages): ?>
          <tr><td colspan="4" style="color:var(--muted)">Nenhuma encomenda registrada.</td></tr>
        <?php endif; ?>
        <?php foreach ($recentPackages as $p): ?>
          <tr>
            <td><?= e($p['recipient_name']) ?></td>
            <td><?= e($p['carrier'] ?? '—') ?></td>
            <td><?= CAM_BADGE($p['status'], $pkgStatus) ?><?= $p['verified'] ? ' ✅' : '' ?></td>
            <td><?= e($p['received_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
function CAM_BADGE(string $val, array $map): string
{
    return '<span class="badge ' . ($map[$val] ?? 'badge-gray') . '">' . htmlspecialchars(ucfirst($val)) . '</span>';
}

include __DIR__ . '/includes/layout_footer.php';
