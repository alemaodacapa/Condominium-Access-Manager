<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role('admin', 'manager', 'reception');

$pageTitle = 'Cancelas – Controle Remoto';
include dirname(__DIR__, 2) . '/includes/layout_header.php';
?>
<div class="toolbar">
  <span style="color:var(--muted)">🚧 Comandos enviados em tempo real via API dos fabricantes. Toda ação fica registrada no histórico e na auditoria.</span>
</div>

<div class="grid-2">
  <div class="card">
    <h3>Cancelas cadastradas</h3>
    <div id="gatesList" style="display:grid;gap:.8rem;margin-top:.8rem">
      <p style="color:var(--muted)">Carregando…</p>
    </div>
  </div>
  <div class="card">
    <h3>Últimos comandos</h3>
    <div class="table-wrap"><table>
      <thead><tr><th>Data/Hora</th><th>Cancela</th><th>Comando</th><th>Resultado</th><th>Operador</th></tr></thead>
      <tbody id="gateHistory"><tr><td colspan="5" style="color:var(--muted)">Carregando…</td></tr></tbody>
    </table></div>
  </div>
</div>

<script>
(function () {
  const stateIcons = { aberta: '🟢', fechada: '🔴', intermitente: '🟡', desconhecido: '⚪' };
  const cmdLabels  = { open: 'Abrir', close: 'Fechar', hold: 'Manter aberta', cancel: 'Cancelar' };

  async function load() {
    const res = await CAM.api('api/gates.php');
    if (!res.ok) { CAM.toast(res.message || 'Erro ao carregar cancelas', 'err'); return; }

    const list = document.getElementById('gatesList');
    if (!res.data.length) {
      list.innerHTML = '<p style="color:var(--muted)">Nenhuma cancela ativa. Cadastre nas tabelas <code>gates</code> / <code>gate_providers</code>.</p>';
    } else {
      list.innerHTML = res.data.map(g => `
        <div class="gate-item">
          <div>
            <strong>${CAM.esc(g.name)}</strong>
            <small style="color:var(--muted);display:block">${CAM.esc(g.location || '')} · ${CAM.esc(g.provider_brand || 'sem provedor')} ·
              ${stateIcons[g.state] || '⚪'} ${CAM.esc(g.state)}</small>
          </div>
          <div style="display:flex;gap:.4rem;flex-wrap:wrap">
            <button class="btn btn-primary btn-sm" onclick="Gates.cmd(${g.id},'open')">🔓 Abrir</button>
            <button class="btn btn-danger btn-sm" onclick="Gates.cmd(${g.id},'close')">🔒 Fechar</button>
            <button class="btn btn-outline btn-sm" onclick="Gates.cmd(${g.id},'hold')">↔️ Manter</button>
            <button class="btn btn-outline btn-sm" onclick="Gates.cmd(${g.id},'cancel')">✋ Cancelar</button>
          </div>
        </div>`).join('');
    }

    document.getElementById('gateHistory').innerHTML = (res.history || []).map(h => `
      <tr>
        <td>${CAM.fmtDate(h.created_at)}</td>
        <td>${CAM.esc(h.gate_name || '—')}</td>
        <td>${CAM.esc(cmdLabels[h.command] || h.command)}</td>
        <td><span class="badge ${h.result === 'ok' ? 'badge-green' : h.result === 'simulado' ? 'badge-blue' : 'badge-red'}">${CAM.esc(h.result)}</span></td>
        <td>${CAM.esc(h.user_name || '—')}</td>
      </tr>`).join('') || '<tr><td colspan="5" style="color:var(--muted)">Sem registros.</td></tr>';
  }

  window.Gates = {
    async cmd(id, command) {
      if (!confirm(`Enviar comando "${cmdLabels[command]}" para esta cancela?`)) return;
      const res = await CAM.api('api/gates.php', { method: 'POST', body: { id, command } });
      CAM.toast(res.message || (res.ok ? 'Comando enviado.' : 'Falha no comando.'), res.ok ? 'ok' : 'err');
      load();
    }
  };

  load();
  setInterval(load, 30000); // atualiza estados a cada 30s
})();
</script>
<?php include dirname(__DIR__, 2) . '/includes/layout_footer.php'; ?>
