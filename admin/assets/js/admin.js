/* =====================================================================
   GREEN CONECTA - JS compartilhado do painel
   ===================================================================== */
(function () {
  'use strict';

  var APP_URL = (window.GREEN && window.GREEN.appUrl) || '';
  var CSRF = (window.GREEN && window.GREEN.csrf) || '';

  function escapeHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function objectToFormData(obj) {
    var fd = new FormData();
    Object.keys(obj || {}).forEach(function (k) { fd.append(k, obj[k]); });
    return fd;
  }

  var Green = {
    appUrl: APP_URL,
    csrf: CSRF,
    _quills: [],

    toast: function (msg, type) {
      type = type || 'success';
      var cont = document.getElementById('toastContainer');
      if (!cont) { window.alert(msg); return; }
      var bg = { success: 'text-bg-success', danger: 'text-bg-danger', error: 'text-bg-danger',
                 warning: 'text-bg-warning', info: 'text-bg-info' }[type] || 'text-bg-secondary';
      var id = 'tst' + Date.now() + Math.floor(Math.random() * 9999);
      var html = '<div id="' + id + '" class="toast align-items-center ' + bg + ' border-0" role="alert">' +
        '<div class="d-flex"><div class="toast-body">' + escapeHtml(msg) + '</div>' +
        '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div></div>';
      cont.insertAdjacentHTML('beforeend', html);
      var el = document.getElementById(id);
      var t = new bootstrap.Toast(el, { delay: 4000 });
      el.addEventListener('hidden.bs.toast', function () { el.remove(); });
      t.show();
    },

    confirm: function (message, callback) {
      var modalEl = document.getElementById('greenConfirmModal');
      if (!modalEl) { if (window.confirm(message)) { callback && callback(); } return; }
      document.getElementById('greenConfirmBody').textContent = message;
      var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      var ok = document.getElementById('greenConfirmOk');
      var handler = function () {
        ok.removeEventListener('click', handler);
        modal.hide();
        callback && callback();
      };
      ok.addEventListener('click', handler);
      modal.show();
    },

    post: function (url, data) {
      var fd = (data instanceof FormData) ? data : objectToFormData(data || {});
      if (!fd.has('_csrf')) { fd.append('_csrf', CSRF); }
      return fetch(url, {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (res) {
        return res.json().catch(function () {
          throw new Error('Resposta inválida do servidor.');
        });
      });
    },

    get: function (url) {
      return fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); });
    },

    initSelect2: function () {
      if (!window.jQuery || !window.jQuery.fn.select2) { return; }
      window.jQuery('.select2').each(function () {
        var $el = window.jQuery(this);
        if ($el.hasClass('select2-hidden-accessible')) { return; }
        var opts = {
          width: '100%',
          placeholder: this.dataset.placeholder || '',
          allowClear: this.dataset.allowClear === '1'
        };
        if (this.dataset.parent) { opts.dropdownParent = window.jQuery(this.dataset.parent); }
        $el.select2(opts);
      });
    },

    initQuill: function () {
      if (typeof window.Quill === 'undefined') { return; }
      document.querySelectorAll('.quill-editor').forEach(function (el) {
        if (el.__quill) { return; }
        var input = el.dataset.input ? document.querySelector(el.dataset.input) : null;
        var quill = new window.Quill(el, {
          theme: 'snow',
          placeholder: el.dataset.placeholder || 'Escreva o conteúdo...',
          modules: {
            toolbar: [
              [{ header: [1, 2, 3, false] }],
              ['bold', 'italic', 'underline', 'strike'],
              [{ color: [] }, { background: [] }],
              [{ list: 'ordered' }, { list: 'bullet' }],
              [{ align: [] }],
              ['blockquote', 'link', 'image'],
              ['clean']
            ]
          }
        });
        el.__quill = quill;
        if (input && input.value) { quill.clipboard.dangerouslyPasteHTML(input.value); }
        var sync = function () { if (input) { input.value = quill.root.innerHTML; } };
        quill.on('text-change', sync);
        Green._quills.push({ quill: quill, input: input });
        sync();
      });
    },

    syncQuills: function () {
      Green._quills.forEach(function (q) {
        if (q.input && q.quill) { q.input.value = q.quill.root.innerHTML; }
      });
    }
  };

  window.Green = Green;

  document.addEventListener('DOMContentLoaded', function () {
    var wrapper = document.getElementById('appWrapper');
    var toggle = document.getElementById('sidebarToggle');
    if (wrapper && localStorage.getItem('green_sidebar_mini') === '1') {
      wrapper.classList.add('mini');
    }
    if (toggle && wrapper) {
      toggle.addEventListener('click', function () {
        wrapper.classList.toggle('mini');
        localStorage.setItem('green_sidebar_mini', wrapper.classList.contains('mini') ? '1' : '0');
      });
    }

    Green.initSelect2();
    Green.initQuill();

    // Garante que o conteudo do Quill seja enviado junto ao formulario
    document.addEventListener('submit', function () { Green.syncQuills(); }, true);
  });
})();
