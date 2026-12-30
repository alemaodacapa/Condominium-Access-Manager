/* CAM – utilidades JS compartilhadas */
(function () {
  'use strict';

  window.CAM = {
    base: window.CAM_BASE || '/',
    csrf: window.CAM_CSRF || '',

    url(path) {
      return this.base + String(path).replace(/^\//, '');
    },

    /** Chamada à API PHP com JSON + CSRF */
    async api(path, options = {}) {
      const opts = Object.assign({ headers: {} }, options);
      opts.headers['X-CSRF-Token'] = this.csrf;
      if (opts.body && typeof opts.body === 'object' && !(opts.body instanceof FormData)) {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(opts.body);
      }
      const res = await fetch(this.url(path), opts);
      let data = null;
      try { data = await res.json(); } catch (e) { data = { ok: false, message: 'Resposta inválida do servidor.' }; }
      if (!res.ok && data.ok !== false) data = { ok: false, message: 'Erro HTTP ' + res.status };
      return data;
    },

    toast(message, type = '') {
      const root = document.getElementById('toast-root');
      if (!root) return alert(message);
      const el = document.createElement('div');
      el.className = 'toast ' + type;
      el.textContent = message;
      root.appendChild(el);
      setTimeout(() => el.remove(), 4200);
    },

    fmtDate(v) {
      if (!v) return '—';
      const d = new Date(String(v).replace(' ', 'T'));
      return isNaN(d) ? v : d.toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
    },

    badge(text, cls) {
      return `<span class="badge ${cls || 'badge-gray'}">${this.esc(text)}</span>`;
    },

    esc(s) {
      return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    },

    modalOpen(id) {
      const m = document.getElementById(id);
      if (m) m.classList.add('show');
    },
    modalClose(id) {
      const m = document.getElementById(id);
      if (m) m.classList.remove('show');
    }
  };

  // Fecha modais ao clicar no fundo
  document.addEventListener('click', (ev) => {
    if (ev.target.classList && ev.target.classList.contains('modal-backdrop')) {
      ev.target.classList.remove('show');
    }
  });
})();
