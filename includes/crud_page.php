<?php
/**
 * Helper para páginas CRUD: formulário simples que grava via API + tabela com busca.
 * Uso na página:
 *   $crud = new CrudPage(title, apiEndpoint, subdirUpload, fields, columns, listRoles, writeRoles);
 *   $crud->render();
 */

declare(strict_types=1);

class CrudPage
{
    public function __construct(
        public string $title,
        public string $api,
        public array $fields,          // [['name','label','type'=>'text|select|file|textarea|date|datetime|number','options'=>[..],'required'=>bool,'placeholder'=>..]]
        public array $columns,         // [['key','label','type'=>'text|badge|image|date']]
        public array $writeRoles = ['admin','manager','reception'],
        public ?array $listRoles = null, // null = qualquer logado
        public string $uploadSubdir = 'general',
        public string $badgeMap = '',   // JSON literal p/ JS
        public string $extraJs = ''
    ) {
        $this->listRoles ??= ['admin','manager','reception','hr','resident','staff'];
    }

    public function render(): void
    {
        require_login();
        if (!has_role(...$this->listRoles)) {
            require_role('admin');
        }
        $canWrite = has_role(...$this->writeRoles);
        $pageTitle = $this->title;

        include dirname(__DIR__) . '/includes/layout_header.php';
        $j = fn($v) => htmlspecialchars(json_encode($v, JSON_UNESCAPED_UNICODE), ENT_QUOTES);
        ?>
<div class="card">
  <div class="toolbar">
    <input type="search" id="cruds" placeholder="🔎 Buscar..." oninput="Crud.search(this.value)">
    <select id="crudstatus" onchange="Crud.search()">
      <option value="">Todos os status</option>
    </select>
    <span class="spacer"></span>
    <?php if ($canWrite): ?>
      <button class="btn btn-primary" onclick="Crud.openForm()">➕ Novo registro</button>
    <?php endif; ?>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><?php foreach ($this->columns as $c): ?><th><?= e($c['label']) ?></th><?php endforeach; ?><th></th></tr></thead>
    <tbody id="crudbody"><tr><td colspan="9" style="color:var(--muted)">Carregando…</td></tr></tbody>
  </table></div>
</div>

<?php if ($canWrite): ?>
<div class="modal-backdrop" id="crudmodal">
  <div class="modal">
    <div class="modal-head"><h3 id="crudmodaltitle">Novo registro</h3>
      <button class="btn btn-outline" onclick="CAM.modalClose('crudmodal')">✕</button></div>
    <form id="crudform" enctype="multipart/form-data" onsubmit="return Crud.save(event)">
      <input type="hidden" name="id">
      <div class="form-grid">
        <?php foreach ($this->fields as $f): ?>
          <div>
            <label><?= e($f['label']) ?><?= !empty($f['required']) ? ' *' : '' ?></label>
            <?php $req = !empty($f['required']) ? 'required' : ''; ?>
            <?php if (($f['type'] ?? 'text') === 'select'): ?>
              <select name="<?= e($f['name']) ?>" <?= $req ?>>
                <?php foreach (($f['options'] ?? []) as $ov): ?>
                  <option value="<?= e(is_array($ov) ? $ov[0] : $ov) ?>"><?= e(is_array($ov) ? $ov[1] : $ov) ?></option>
                <?php endforeach; ?>
              </select>
            <?php elseif (($f['type'] ?? 'text') === 'textarea'): ?>
              <textarea name="<?= e($f['name']) ?>" <?= $req ?>></textarea>
            <?php elseif (($f['type'] ?? 'text') === 'file'): ?>
              <input type="file" name="<?= e($f['name']) ?>" accept=".jpg,.jpeg,.png,.webp,.pdf" onchange="Crud.upload(this,'<?= e($f['name']) ?>')">
              <input type="hidden" name="<?= e($f['name']) ?>" data-filefield>
              <small style="color:var(--muted)" data-preview="<?= e($f['name']) ?>"></small>
            <?php else: ?>
              <input type="<?= e($f['type'] ?? 'text') ?>" name="<?= e($f['name']) ?>" <?= $req ?>
                     placeholder="<?= e($f['placeholder'] ?? '') ?>">
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">💾 Salvar</button>
        <button class="btn btn-outline" type="button" onclick="CAM.modalClose('crudmodal')">Cancelar</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
const CrudCfg = {
  api: <?= $j($this->api) ?>,
  canWrite: <?= $canWrite ? 'true' : 'false' ?>,
  columns: <?= $j(array_map(fn($c) => [$c['key'], $c['label'], $c['type'] ?? 'text'], $this->columns)) ?>,
  badgeMap: <?= $j($this->badgeMap ? json_decode($this->badgeMap, true) : new stdClass()) ?>,
  uploadSubdir: <?= $j($this->uploadSubdir) ?>
};
</script>
<script src="<?= base_url('js/crud.js') ?>"></script>
<?= $this->extraJs ?>
<?php
        include dirname(__DIR__) . '/includes/layout_footer.php';
    }
}
