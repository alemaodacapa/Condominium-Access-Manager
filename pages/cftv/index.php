<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role('admin', 'manager', 'reception');

$pageTitle = 'CFTV – Câmeras';
include dirname(__DIR__, 2) . '/includes/layout_header.php';

$cameras = db()->query('SELECT * FROM cameras ORDER BY location, name')->fetchAll();
?>
<div class="toolbar">
  <span style="color:var(--muted)">📹 <?= count($cameras) ?> câmera(s) cadastrada(s). As imagens são carregadas via proxy seguro do servidor (sem expor credenciais no navegador).</span>
  <span class="spacer"></span>
  <?php if (has_role('admin', 'manager')): ?>
    <button class="btn btn-outline" onclick="location.reload()">🔄 Recarregar tudo</button>
  <?php endif; ?>
</div>

<?php if (!$cameras): ?>
  <div class="card" style="text-align:center;padding:3rem">
    <p style="font-size:2rem">📹</p>
    <h3>Nenhuma câmera configurada ainda.</h3>
    <p style="color:var(--muted)">Cadastre as câmeras diretamente no banco (tabela <code>cameras</code>) ou pela API
      <code>PUT api/cameras.php</code>. Campos: nome, local, provedor (<em>image</em>=snapshot, <em>mjpeg</em>, <em>hls</em>, <em>embed</em>), URL, usuário/senha e intervalo de atualização.</p>
  </div>
<?php else: ?>
  <div class="grid-cams">
    <?php foreach ($cameras as $c): ?>
      <div class="card cam-card" data-id="<?= (int)$c['id'] ?>" data-provider="<?= e($c['provider']) ?>"
           data-refresh="<?= max(2, (int)$c['refresh_seconds']) ?>" data-online="<?= $c['online'] ? '1' : '0' ?>">
        <div class="cam-head">
          <strong><?= e($c['name']) ?></strong>
          <small><?= e($c['location'] ?? '') ?></small>
          <span class="badge <?= $c['online'] ? 'badge-green' : 'badge-gray' ?>"><?= $c['online'] ? 'online' : 'offline' ?></span>
        </div>
        <div class="cam-body">
          <?php if ($c['provider'] === 'embed'): ?>
            <iframe src="<?= e($c['url']) ?>" loading="lazy" allow="fullscreen"></iframe>
          <?php elseif ($c['provider'] === 'mjpeg'): ?>
            <img class="cam-img" src="<?= base_url('api/cameras.php?action=img&id=' . (int)$c['id']) ?>" alt="">
          <?php else: ?>
            <img class="cam-img" alt="">
          <?php endif; ?>
        </div>
        <div class="cam-foot">
          <button class="btn btn-outline btn-sm" onclick="Cam.full(<?= (int)$c['id'] ?>)">🔍 Tela cheia</button>
          <button class="btn btn-outline btn-sm" onclick="Cam.refresh(<?= (int)$c['id'] ?>)">🔄 Atualizar</button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="modal-backdrop" id="camfull">
    <div class="modal modal-lg">
      <div class="modal-head"><h3 id="camfulltitle">Câmera</h3>
        <button class="btn btn-outline" onclick="CAM.modalClose('camfull')">✕</button></div>
      <div style="text-align:center;background:#000;border-radius:.5rem">
        <img id="camfullimg" style="max-width:100%;max-height:75vh" alt="">
      </div>
    </div>
  </div>
<?php endif; ?>

<script>
(function () {
  const cards = document.querySelectorAll('.cam-card');

  function snap(card) {
    const img = card.querySelector('img.cam-img');
    if (!img) return;
    img.src = CAM.base + 'api/cameras.php?action=img&id=' + card.dataset.id + '&t=' + Date.now();
    img.onerror = () => { card.querySelector('.badge').className = 'badge badge-red'; };
    img.onload  = () => { const b = card.querySelector('.badge'); if (card.dataset.online === '1') b.className = 'badge badge-green'; };
  }

  cards.forEach(card => {
    const p = card.dataset.provider;
    if (p === 'image' || p === 'mjpeg') {
      snap(card);
      if (p === 'image') setInterval(() => snap(card), (+card.dataset.refresh) * 1000);
    }
  });

  window.Cam = {
    refresh(id) { snap(document.querySelector(`.cam-card[data-id="${id}"]`)); },
    full(id) {
      const card = document.querySelector(`.cam-card[data-id="${id}"]`);
      const img = card.querySelector('img.cam-img');
      document.getElementById('camfulltitle').textContent = card.querySelector('strong').textContent;
      document.getElementById('camfullimg').src = img ? img.src : card.querySelector('iframe')?.src || '';
      CAM.modalOpen('camfull');
    }
  };
})();
</script>
<?php include dirname(__DIR__, 2) . '/includes/layout_footer.php'; ?>
