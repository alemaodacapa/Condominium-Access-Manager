/* CRUD genérico no navegador — usado por todas as páginas de registro */
(function () {
  'use strict';
  const cfg = window.CrudCfg;
  let rows = [];

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }

  function cell(row, key, type) {
    const v = row[key];
    if (type === 'badge') {
      const cls = (cfg.badgeMap && cfg.badgeMap[v]) || 'badge-gray';
      return `<span class="badge ${cls}">${esc(v ? v.replace(/_/g, ' ') : '—')}</span>`;
    }
    if (type === 'image') {
      return v ? `<img class="avatar-cell" src="${CAM.base}${esc(v)}" alt="">` : '<span style="color:var(--muted)">sem foto</span>';
    }
    if (type === 'date') return esc(v ? CAM.fmtDate(v) : '—');
    return esc(v ?? '—');
  }

  async function load() {
    const q = (document.getElementById('cruds')?.value || '').trim();
    const status = document.getElementById('crudstatus')?.value || '';
    const params = new URLSearchParams();
    if (q) params.set('q', q);
    if (status) params.set('status', status);
    const res = await CAM.api(cfg.api + '?' + params.toString());
    if (!res.ok) { CAM.toast(res.message || 'Erro ao carregar', 'err'); return; }
    rows = res.data || [];
    render();
  }

  function render() {
    const tb = document.getElementById('crudbody');
    if (!rows.length) {
      tb.innerHTML = `<tr><td colspan="${cfg.columns.length + 1}" style="color:var(--muted)">Nenhum registro encontrado.</td></tr>`;
      return;
    }
    tb.innerHTML = rows.map(r => `<tr>
      ${cfg.columns.map(c => `<td>${cell(r, c[0], c[2])}</td>`).join('')}
      <td style="white-space:nowrap">
        ${cfg.canWrite ? `
          <button class="btn btn-outline" style="padding:.3rem .6rem" onclick="Crud.edit(${r.id})">✏️</button>
          <button class="btn btn-danger" style="padding:.3rem .6rem" onclick="Crud.remove(${r.id})">🗑️</button>` : ''}
      </td></tr>`).join('');
  }

  window.Crud = {
    search() { clearTimeout(this._t); this._t = setTimeout(load, 350); },

    openForm(data) {
      const f = document.getElementById('crudform');
      f.reset();
      f.querySelector('[name=id]').value = data?.id || '';
      if (data) for (const [k, v] of Object.entries(data)) {
        const el = f.elements[k];
        if (el) el.value = v ?? '';
      }
      document.getElementById('crudmodaltitle').textContent = data ? 'Editar registro #' + data.id : 'Novo registro';
      CAM.modalOpen('crudmodal');
    },

    edit(id) { this.openForm(rows.find(r => r.id == id)); },

    async save(ev) {
      ev.preventDefault();
      const f = ev.target;
      const body = {};
      new FormData(f).forEach((v, k) => { if (!(v instanceof File) || v.size) body[k] = v; });
      // remove campos file vazios
      f.querySelectorAll('input[type=file]').forEach(i => { if (!i.files.length) delete body[i.name]; });
      const id = parseInt(body.id || 0);
      delete body.id;
      const res = await CAM.api(cfg.api, {
        method: id ? 'PUT' : 'POST',
        body: id ? Object.assign({ id }, body) : body
      });
      CAM.toast(res.message || (res.ok ? 'Salvo!' : 'Erro'), res.ok ? 'ok' : 'err');
      if (res.ok) { CAM.modalClose('crudmodal'); load(); }
      return false;
    },

    async remove(id) {
      if (!confirm('Excluir este registro? Esta ação não pode ser desfeita.')) return;
      const res = await CAM.api(cfg.api, { method: 'DELETE', body: { id } });
      CAM.toast(res.message, res.ok ? 'ok' : 'err');
      if (res.ok) load();
    },

    async upload(input, field) {
      if (!input.files.length) return;
      const fd = new FormData();
      fd.append('file', input.files[0]);
      fd.append('subdir', cfg.uploadSubdir);
      const res = await fetch(CAM.url('api/upload.php'), {
        method: 'POST', headers: { 'X-CSRF-Token': CAM.csrf }, body: fd
      });
      const data = await res.json();
      const form = input.closest('form');
      if (data.ok) {
        form.querySelector(`input[type=hidden][name=${field}]`).value = data.path;
        form.querySelector(`[data-preview="${field}"]`).textContent = '✅ arquivo enviado';
      } else {
        CAM.toast(data.message || 'Falha no upload', 'err');
      }
    }
  };

  function CSRF() { return ''; }
  load();
})();
