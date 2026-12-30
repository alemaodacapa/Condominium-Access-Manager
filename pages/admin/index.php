<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role('admin', 'manager');

$pageTitle = 'Administração do Site (TI)';
include dirname(__DIR__, 2) . '/includes/layout_header.php';

$pdo = db();

/* ---- Ações POST (formulários normais com CSRF) ---- */
$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $act = $_POST['act'] ?? '';

    if ($act === 'create_user') {
        $name  = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $role  = $_POST['role'] ?? 'staff';
        $pass  = $_POST['password'] ?? '';
        $allowed = ['admin','manager','hr','reception','staff','resident'];
        if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($pass) >= 8 && in_array($role, $allowed, true)) {
            try {
                $st = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, active) VALUES (?,?,?,?,1)');
                $st->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
                audit('admin.create_user', 'users', "Usuário {$email} ({$role})");
                $flash = ['ok', "Usuário {$email} criado."];
            } catch (PDOException $e) {
                $flash = ['err', 'Erro: e-mail já cadastrado?'];
            }
        } else {
            $flash = ['err', 'Preencha nome, e-mail válido, papel correto e senha com 8+ caracteres.'];
        }
    }

    if ($act === 'toggle_user') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id && $id !== (int)$pdo->query("SELECT id FROM users WHERE role='admin' ORDER BY id LIMIT 1")->fetchColumn()) {
            $pdo->prepare('UPDATE users SET active = 1 - active WHERE id = ?')->execute([$id]);
            audit('admin.toggle_user', 'users', "userID={$id}");
            $flash = ['ok', 'Status do usuário alterado.'];
        }
    }

    if ($act === 'reset_pass') {
        $id   = (int)($_POST['id'] ?? 0);
        $pass = $_POST['password'] ?? '';
        if ($id && strlen($pass) >= 8) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($pass, PASSWORD_DEFAULT), $id]);
            audit('admin.reset_password', 'users', "userID={$id}");
            $flash = ['ok', 'Senha redefinida. Comunique o usuário por canal seguro.'];
        } else {
            $flash = ['err', 'Senha deve ter 8+ caracteres.'];
        }
    }

    if ($act === 'add_camera') {
        $name = trim($_POST['name'] ?? '');
        $url  = trim($_POST['url'] ?? '');
        if ($name && filter_var($url, FILTER_VALIDATE_URL)) {
            $st = $pdo->prepare('INSERT INTO cameras (name, location, provider, url, username, password, refresh_seconds) VALUES (?,?,?,?,?,?,?)');
            $st->execute([$name, trim($_POST['location'] ?? ''), $_POST['provider'] ?? 'image', $url,
                          trim($_POST['username'] ?? '') ?: null, $_POST['password'] ?? '' ?: null,
                          max(2, (int)($_POST['refresh_seconds'] ?? 5))]);
            audit('admin.add_camera', 'cameras', $name);
            $flash = ['ok', "Câmera \"{$name}\" adicionada ao painel CFTV."];
        } else {
            $flash = ['err', 'Informe nome e URL válida (http/https).'];
        }
    }

    if ($act === 'del_camera') {
        $pdo->prepare('DELETE FROM cameras WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        audit('admin.del_camera', 'cameras', 'id=' . (int)($_POST['id'] ?? 0));
        $flash = ['ok', 'Câmera removida.'];
    }

    header('Location: ' . base_url('pages/admin/index.php' . ($flash ? '?msg=' . rawurlencode($flash[1]) : '')));
    exit;
}

if (isset($_GET['msg'])) { $flash = ['ok', $_GET['msg']]; }

$users    = $pdo->query('SELECT * FROM users ORDER BY role, name')->fetchAll();
$cameras  = $pdo->query('SELECT * FROM cameras ORDER BY name')->fetchAll();
$auditLog = $pdo->query('SELECT a.*, u.name AS user_name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
                         ORDER BY a.created_at DESC LIMIT 40')->fetchAll();
$dbVersion = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
?>
<?php if ($flash): ?>
  <div class="alert alert-<?= $flash[0] === 'ok' ? 'green' : 'red' ?>"><?= e($flash[1]) ?></div>
<?php endif; ?>

<div class="grid-2">
  <!-- Usuários -->
  <div class="card">
    <h3>👥 Usuários & Acessos</h3>
    <div class="table-wrap"><table>
      <thead><tr><th>Nome</th><th>E-mail</th><th>Papel</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($users as $us): ?>
        <tr>
          <td><?= e($us['name']) ?></td>
          <td><?= e($us['email']) ?></td>
          <td><span class="badge badge-blue"><?= e(role_label($us['role'])) ?></span></td>
          <td><span class="badge <?= $us['active'] ? 'badge-green' : 'badge-gray' ?>"><?= $us['active'] ? 'ativo' : 'inativo' ?></span></td>
          <td style="white-space:nowrap">
            <form method="post" style="display:inline"><?= csrf_field() ?>
              <input type="hidden" name="act" value="toggle_user"><input type="hidden" name="id" value="<?= (int)$us['id'] ?>">
              <button class="btn btn-outline btn-sm"><?= $us['active'] ? '🚫 Desativar' : '✅ Ativar' ?></button>
            </form>
            <button class="btn btn-outline btn-sm" onclick="Adm.resetPass(<?= (int)$us['id'] ?>, '<?= e(addslashes($us['name'])) ?>')">🔑 Senha</button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>

    <details style="margin-top:.8rem">
      <summary><strong>➕ Criar novo usuário</strong></summary>
      <form method="post" style="display:grid;gap:.5rem;margin-top:.6rem">
        <?= csrf_field() ?><input type="hidden" name="act" value="create_user">
        <input name="name" placeholder="Nome completo" required>
        <input name="email" type="email" placeholder="E-mail" required>
        <select name="role">
          <?php foreach (['reception'=>'Portaria','staff'=>'Funcionário','hr'=>'RH','manager'=>'Gerência','admin'=>'Administrador','resident'=>'Morador'] as $k => $v): ?>
            <option value="<?= $k ?>"><?= $v ?></option>
          <?php endforeach; ?>
        </select>
        <input name="password" type="text" placeholder="Senha inicial (8+ caracteres)" required minlength="8">
        <button class="btn btn-primary">Criar usuário</button>
      </form>
    </details>
  </div>

  <!-- Câmeras -->
  <div class="card">
    <h3>📹 Câmeras CFTV</h3>
    <?php if (!$cameras): ?><p style="color:var(--muted)">Nenhuma câmera cadastrada.</p><?php endif; ?>
    <?php foreach ($cameras as $c): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;padding:.4rem 0;border-bottom:1px solid var(--border,#ddd)">
        <span><strong><?= e($c['name']) ?></strong> <small style="color:var(--muted)"><?= e($c['location'] ?? '') ?> · <?= e($c['provider']) ?></small></span>
        <form method="post" onsubmit="return confirm('Remover esta câmera?')"><?= csrf_field() ?>
          <input type="hidden" name="act" value="del_camera"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button class="btn btn-danger btn-sm">🗑️</button>
        </form>
      </div>
    <?php endforeach; ?>

    <details style="margin-top:.8rem">
      <summary><strong>➕ Adicionar câmera</strong></summary>
      <form method="post" style="display:grid;gap:.5rem;margin-top:.6rem">
        <?= csrf_field() ?><input type="hidden" name="act" value="add_camera">
        <input name="name" placeholder="Nome (ex.: Portaria Principal)" required>
        <input name="location" placeholder="Local (ex.: Acesso de veículos)">
        <select name="provider">
          <option value="image">Snapshot (imagem periódica)</option>
          <option value="mjpeg">MJPEG stream</option>
          <option value="hls">HLS (.m3u8)</option>
          <option value="embed">Embed/iframe</option>
        </select>
        <input name="url" placeholder="URL http(s)://" required>
        <input name="username" placeholder="Usuário (se houver auth)">
        <input name="password" type="text" placeholder="Senha (se houver auth)">
        <label>Atualização (segundos): <input name="refresh_seconds" type="number" min="2" value="5" style="width:5rem"></label>
        <button class="btn btn-primary">Adicionar câmera</button>
      </form>
    </details>
  </div>
</div>

<!-- Auditoria -->
<div class="card" style="margin-top:1rem">
  <h3>🧾 Auditoria (últimas 40 ações) <small style="color:var(--muted)">· PHP <?= e(PHP_VERSION) ?> · MySQL <?= e($dbVersion) ?></small></h3>
  <div class="table-wrap"><table>
    <thead><tr><th>Quando</th><th>Usuário</th><th>Ação</th><th>Entidade</th><th>Detalhes</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($auditLog as $a): ?>
      <tr>
        <td><?= e($a['created_at']) ?></td>
        <td><?= e($a['user_name'] ?? '—') ?></td>
        <td><code><?= e($a['action']) ?></code></td>
        <td><?= e($a['entity'] ?? '') ?></td>
        <td><?= e($a['details'] ?? '') ?></td>
        <td><?= e($a['ip'] ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$auditLog): ?><tr><td colspan="6" style="color:var(--muted)">Sem registros ainda.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>

<script>
window.Adm = {
  resetPass(id, name) {
    const p = prompt(`Nova senha para ${name} (mín. 8 caracteres):`);
    if (!p || p.length < 8) return;
    const f = document.createElement('form');
    f.method = 'post';
    f.innerHTML = `<?= csrf_field() ?>
      <input type="hidden" name="act" value="reset_pass">
      <input type="hidden" name="id" value="${id}">
      <input type="hidden" name="password" value="${p.replace(/"/g, '&quot;')}">`;
    document.body.appendChild(f);
    f.submit();
  }
};
</script>
<?php include dirname(__DIR__, 2) . '/includes/layout_footer.php'; ?>
