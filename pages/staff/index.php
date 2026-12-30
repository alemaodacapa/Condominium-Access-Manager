<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role('admin', 'manager', 'hr', 'reception');

$pageTitle = 'Funcionários em Serviço';
include dirname(__DIR__, 2) . '/includes/layout_header.php';

$pdo = db();

/* Marcação de turno do dia (registrado em employee_documents como "turno:X") */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'mark_shift') {
    csrf_require();
    $empId = (int)($_POST['employee_id'] ?? 0);
    $turno = in_array($_POST['turno'] ?? '', ['manhã', 'tarde', 'noite', 'folga'], true) ? $_POST['turno'] : null;
    if ($empId && $turno) {
        // remove marcação anterior de hoje e grava a nova
        $pdo->prepare("DELETE FROM employee_documents WHERE employee_id = ? AND kind LIKE 'turno:%' AND DATE(created_at) = CURDATE()")->execute([$empId]);
        if ($turno !== 'folga') {
            $pdo->prepare("INSERT INTO employee_documents (employee_id, kind, file, notes) VALUES (?, ?, '', ?)")
                ->execute([$empId, 'turno:' . $turno, 'Escala ' . date('Y-m-d')]);
        }
        audit('staff.mark_shift', 'employees', "id={$empId} turno={$turno}");
    }
    header('Location: ' . base_url('pages/staff/index.php'));
    exit;
}

$staff = $pdo->query(
    "SELECT * FROM employees WHERE status != 'desligado' ORDER BY department, name"
)->fetchAll();

foreach ($staff as &$s) {
    $st = $pdo->prepare("SELECT kind FROM employee_documents WHERE employee_id = ? AND kind LIKE 'turno:%' AND DATE(created_at) = CURDATE() LIMIT 1");
    $st->execute([$s['id']]);
    $row = $st->fetchColumn();
    $s['shift_today'] = $row ? substr($row, 6) : null;
}
unset($s);


?>
<div class="toolbar">
  <span style="color:var(--muted)">🧑‍💼 Escala de hoje — clique no turno para marcar/desmarcar o colaborador (portaria, limpeza, manutenção...).</span>
</div>

<div class="card">
  <div class="table-wrap"><table>
    <thead><tr><th></th><th>Nome</th><th>Cargo</th><th>Setor</th><th>Situação</th><th>Turno de hoje</th></tr></thead>
    <tbody>
    <?php foreach ($staff as $s): ?>
      <tr>
        <td><?php if (!empty($s['photo'])): ?><img class="avatar-cell" src="<?= base_url(e($s['photo'])) ?>" alt=""><?php else: ?>👤<?php endif; ?></td>
        <td><strong><?= e($s['name']) ?></strong></td>
        <td><?= e($s['role'] ?? '—') ?></td>
        <td><?= e($s['department'] ?? '—') ?></td>
        <td><span class="badge <?= ['ativo' => 'badge-green', 'ferias' => 'badge-blue', 'afastado' => 'badge-orange'][$s['status']] ?? 'badge-gray' ?>"><?= e($s['status']) ?></span></td>
        <td>
          <form method="post" style="display:flex;gap:.3rem;flex-wrap:wrap">
            <?= csrf_field() ?>
            <input type="hidden" name="act" value="mark_shift">
            <input type="hidden" name="employee_id" value="<?= (int)$s['id'] ?>">
            <?php foreach (['manhã', 'tarde', 'noite', 'folga'] as $t): ?>
              <button class="btn btn-sm <?= ($s['shift_today'] ?? '') === $t ? 'btn-primary' : 'btn-outline' ?>"
                      name="turno" value="<?= $t ?>"><?= $t ?></button>
            <?php endforeach; ?>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$staff): ?><tr><td colspan="6" style="color:var(--muted)">Nenhum funcionário ativo. Cadastre em Recursos Humanos.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php include dirname(__DIR__, 2) . '/includes/layout_footer.php'; ?>
