<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role('admin', 'manager', 'reception', 'hr');

$pageTitle = 'Relatórios';
include dirname(__DIR__, 2) . '/includes/layout_header.php';
?>
<div class="card">
  <div class="toolbar">
    <label>De: <input type="date" id="rptfrom" value="<?= e(date('Y-m-01')) ?>"></label>
    <label>Até: <input type="date" id="rptto" value="<?= e(date('Y-m-d')) ?>"></label>
    <button class="btn btn-primary" onclick="Rpt.load()">📊 Gerar relatório</button>
    <span class="spacer"></span>
    <button class="btn btn-outline" onclick="window.print()">🖨️ Imprimir / PDF</button>
  </div>
</div>

<div class="grid-2" style="margin-top:1rem">
  <div class="card"><h3>Visitas por status</h3><div id="rp-visitors"></div></div>
  <div class="card"><h3>Visitas por dia</h3><div id="rp-vdays"></div></div>
  <div class="card"><h3>Encomendas por status</h3><div id="rp-packages"></div></div>
  <div class="card"><h3>Top transportadoras</h3><div id="rp-carriers"></div></div>
  <div class="card"><h3>Prestadores por atividade</h3><div id="rp-services"></div></div>
  <div class="card"><h3>Chamados de suporte</h3><div id="rp-tickets"></div></div>
</div>
<div class="card" style="margin-top:1rem"><h3>Ações no sistema (auditoria)</h3><div id="rp-audit"></div></div>

<style>
.bar-row{display:flex;align-items:center;gap:.6rem;margin:.35rem 0}
.bar-label{min-width:140px;font-size:.85rem}
.bar-track{flex:1;background:var(--bg,#eef1f5);border-radius:.4rem;height:1.1rem;overflow:hidden}
.bar-fill{height:100%;background:var(--primary,#2563eb);border-radius:.4rem;transition:width .4s}
.bar-val{min-width:44px;text-align:right;font-weight:600;font-size:.85rem}
@media print{.sidebar,.topbar,.toolbar button,.toolbar input{display:none!important}}
</style>

<script>
(function () {
  function bars(el, rows, key, valKey) {
    const total = Math.max(1, ...rows.map(r => +r[valKey]));
    document.getElementById(el).innerHTML = rows.length ? rows.map(r => `
      <div class="bar-row">
        <span class="bar-label">${CAM.esc(String(r[key] ?? '—').replace(/_/g, ' '))}</span>
        <span class="bar-track"><span class="bar-fill" style="width:${Math.round(100 * (+r[valKey]) / total)}%"></span></span>
        <span class="bar-val">${r[valKey]}</span>
      </div>`).join('') : '<p style="color:var(--muted)">Sem dados no período.</p>';
  }

  window.Rpt = {
    async load() {
      const from = document.getElementById('rptfrom').value;
      const to = document.getElementById('rptto').value;
      const res = await CAM.api(`api/reports.php?from=${from}&to=${to}`);
      if (!res.ok) { CAM.toast(res.message || 'Erro', 'err'); return; }
      const d = res.data;
      bars('rp-visitors', d.visitors_by_status, 'status', 'n');
      bars('rp-vdays', d.visitors_per_day, 'd', 'n');
      bars('rp-packages', d.packages_by_status, 'status', 'n');
      bars('rp-carriers', d.top_carriers, 'carrier', 'n');
      bars('rp-services', d.services_by_trade, 'trade', 'n');
      bars('rp-tickets', d.tickets_by_status, 'status', 'n');
      bars('rp-audit', d.audit_summary, 'action', 'n');
    }
  };
  Rpt.load();
})();
</script>
<?php include dirname(__DIR__, 2) . '/includes/layout_footer.php'; ?>
