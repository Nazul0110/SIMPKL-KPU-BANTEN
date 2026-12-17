                                                                    
(function () {
  'use strict';
  if (window.SIMPKLDialog) return;

  let host = null;
  let pending = null;
  let previousFocus = null;
  const queue = [];
  const bypassSubmit = new WeakSet();

  function createHost() {
    if (host) return host;
    host = document.createElement('div');
    host.id = 'simpkl-dialog-v48';
    host.hidden = true;
    host.innerHTML =
      '<div class="sd48-backdrop" data-sd48-dismiss></div>' +
      '<section class="sd48-card" role="dialog" aria-modal="true" aria-labelledby="sd48-title" aria-describedby="sd48-message" tabindex="-1">' +
        '<div class="sd48-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="25" height="25" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.8h.01"/></svg></div>' +
        '<h2 id="sd48-title"></h2>' +
        '<p id="sd48-message"></p>' +
        '<div class="sd48-extra" hidden><label for="sd48-input">Teks</label><textarea id="sd48-input" readonly rows="2"></textarea></div>' +
        '<div class="sd48-actions"><button type="button" class="sd48-btn sd48-cancel" data-sd48-cancel>Batal</button>' +
        '<button type="button" class="sd48-btn sd48-confirm" data-sd48-confirm>Konfirmasi</button></div>' +
      '</section>';
    document.body.appendChild(host);
    host.querySelector('[data-sd48-cancel]').addEventListener('click', function () { finish(false); });
    host.querySelector('[data-sd48-confirm]').addEventListener('click', function () { finish(true); });
    host.querySelector('[data-sd48-dismiss]').addEventListener('click', function () {
      if (pending && pending.showCancel) finish(false);
    });
    return host;
  }

  function start(item) {
    createHost();
    pending = item;
    previousFocus = document.activeElement;
    host.dataset.tone = item.opts.tone || 'warning';
    host.querySelector('#sd48-title').textContent = item.opts.title || 'Konfirmasi';
    host.querySelector('#sd48-message').textContent = item.opts.message || '';
    const cancel = host.querySelector('[data-sd48-cancel]');
    const confirm = host.querySelector('[data-sd48-confirm]');
    const extra = host.querySelector('.sd48-extra');
    cancel.hidden = !item.showCancel;
    cancel.textContent = item.opts.cancelText || 'Batal';
    confirm.textContent = item.opts.confirmText || (item.showCancel ? 'Lanjutkan' : 'Tutup');
    extra.hidden = !item.opts.copyText;
    if (item.opts.copyText) {
      const ta = host.querySelector('#sd48-input');
      ta.value = String(item.opts.copyText);
      ta.setAttribute('aria-label', 'Teks untuk disalin');
    }
    host.hidden = false;
    document.body.classList.add('sd48-open');
    confirm.focus();
  }

  function finish(approved) {
    if (!pending) return;
    const current = pending;
    pending = null;
    host.hidden = true;
    document.body.classList.remove('sd48-open');
    if (previousFocus && typeof previousFocus.focus === 'function' && previousFocus.isConnected) previousFocus.focus();
    previousFocus = null;
    current.resolve(approved);
    if (queue.length) start(queue.shift());
  }

  function open(opts, showCancel) {
    return new Promise(function (resolve) {
      const item = {opts: opts || {}, showCancel: showCancel, resolve: resolve};
      if (pending) queue.push(item);
      else start(item);
    });
  }

  function confirmDialog(opts) { return open(opts, true); }
  function alertDialog(opts) {
    if (typeof opts === 'string') opts = {message: opts};
    return open(Object.assign({title: 'Informasi', tone: 'info', confirmText: 'Mengerti'}, opts), false);
  }

  document.addEventListener('keydown', function (event) {
    if (!pending) return;
    if (event.key === 'Escape' && pending.showCancel) {
      event.preventDefault(); finish(false); return;
    }
    if (event.key === 'Tab') {
      const controls = Array.from(host.querySelectorAll('.sd48-btn:not([hidden])'));
      const first = controls[0], last = controls[controls.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault(); last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault(); first.focus();
      }
    }
  }, true);

  function titleFor(message) {
    const s = String(message || '');
    if (/reset.{0,20}(?:password|kata sandi)/i.test(s)) {
      const nis = s.match(/(?:NIS\s*\/\s*NIM|NIM\s*\/\s*NISN)\s*:?\s*([\w-]+)/i);
      return {
        title: 'Reset Kata Sandi Peserta',
        message: (nis ? 'NIM/NISN: ' + nis[1] + '. ' : '') + 'Kata sandi lama akan diganti. Kata sandi sementara hanya ditampilkan satu kali.',
        confirmText: 'Reset Kata Sandi'
      };
    }
    if (/hapus/i.test(s)) return {title: 'Hapus Data?', message: s, confirmText: 'Hapus'};
    if (/tolak/i.test(s)) return {title: 'Tolak Pengajuan?', message: s, confirmText: 'Tolak'};
    if (/setujui|terima pengajuan/i.test(s)) return {title: 'Setujui Pengajuan?', message: s, confirmText: 'Setujui'};
    if (/jadwal/i.test(s)) return {title: 'Terapkan Jadwal?', message: s, confirmText: 'Terapkan'};
    if (/kirim ulang/i.test(s)) return {title: 'Kirim Ulang?', message: s, confirmText: 'Kirim'};
    return {title: 'Konfirmasi Tindakan', message: s || 'Lanjutkan tindakan ini?', confirmText: 'Lanjutkan'};
  }

  function literalConfirmation(handler) {
    if (typeof handler !== 'string' || !/^\s*return\s+(?:window\.)?confirm\s*\(/i.test(handler)) return null;
    const m = handler.match(/\bconfirm\s*\(\s*(['"])([\s\S]*?)\1\s*\)/i);
    return m ? m[2].replace(/\\'/g, "'").replace(/\\"/g, '"') : null;
  }

  function approvalSubmit(form, submitter) {
    bypassSubmit.add(form);
    try {
      if (typeof form.requestSubmit === 'function') {
        if (submitter && submitter.form === form) form.requestSubmit(submitter);
        else form.requestSubmit();
      } else {
        // Browser lama: token CSRF dan field yang ada tetap dipakai.
        if (submitter && submitter.name) {
          const input = document.createElement('input');
          input.type = 'hidden'; input.name = submitter.name; input.value = submitter.value;
          form.appendChild(input);
        }
        HTMLFormElement.prototype.submit.call(form);
      }
    } finally {
      bypassSubmit.delete(form);
    }
  }

  function decisionIsValid(form, submitter) {
    if (!form.hasAttribute('data-izin-decision')) return true;
    const decision = submitter ? submitter.value : '';
    const note = form.querySelector('textarea[name="catatan_admin"]');
    if (decision === 'ditolak' && note && note.value.trim().length < 5) {
      note.setCustomValidity('Isi alasan penolakan minimal 5 karakter.');
      note.reportValidity();
      note.focus();
      note.addEventListener('input', function clear() {
        note.setCustomValidity(''); note.removeEventListener('input', clear);
      });
      return false;
    }
    if (note) note.setCustomValidity('');
    return true;
  }

  function askBeforeSubmit(form, submitter, message) {
    if (!decisionIsValid(form, submitter)) return;
    const opts = titleFor(message);
                                                                                         
    if (form.hasAttribute('data-simpkl-dialog-title')) {
      opts.title = form.getAttribute('data-simpkl-dialog-title') || opts.title;
      opts.confirmText = form.getAttribute('data-simpkl-dialog-confirm') || opts.confirmText;
    }
    confirmDialog(opts).then(function (approved) {
      if (approved && form.isConnected) approvalSubmit(form, submitter);
    });
  }

  // Klik tombol dengan onclick="return confirm(...)" (sebelum inline onclick berjalan).
  document.addEventListener('click', function (event) {
    const el = event.target instanceof Element ? event.target.closest('[onclick]') : null;
    if (!el) return;
    const message = literalConfirmation(el.getAttribute('onclick'));
    if (!message) return;
    const form = el.form;
    const isSubmit = el.matches('button[type="submit"], input[type="submit"], button:not([type])');
    if (!form || !isSubmit) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    askBeforeSubmit(form, el, message);
  }, true);

  // Menangkap seluruh formulir data-confirm, onsubmit=confirm, serta keputusan izin.
  // Di-approve dengan requestSubmit agar validasi HTML5 dan tombol keputusan tetap berlaku.
  document.addEventListener('submit', function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (bypassSubmit.has(form)) {
      // Jangan lanjut ke konfirmasi native di listener lama / inline onsubmit.
      event.stopImmediatePropagation();
      return;
    }
    const submitter = event.submitter || null;
    const attr = form.getAttribute('onsubmit') || '';
    const message = form.getAttribute('data-confirm') || literalConfirmation(attr) ||
      (form.hasAttribute('data-izin-decision') ?
        (submitter && submitter.value === 'ditolak' ? 'Tolak pengajuan ini?' : 'Setujui pengajuan ini?') : null);
    if (!message) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    askBeforeSubmit(form, submitter, message);
  }, true);

  // Salin teks tanpa popup prompt() bawaan Chrome, termasuk jika clipboard diblokir.
  document.addEventListener('click', function (event) {
    const btn = event.target instanceof Element ? event.target.closest('[data-copy],[data-copy-target]') : null;
    if (!btn) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    const target = btn.getAttribute('data-copy-target');
    const element = target && document.getElementById(target);
    const value = btn.getAttribute('data-copy') || (element ? element.value || element.textContent : '') || '';
    if (!value) return;
    function copied() {
      btn.classList.add('sd48-copied');
      const before = btn.textContent;
      btn.textContent = 'Tersalin';
      window.setTimeout(function () { btn.textContent = before; btn.classList.remove('sd48-copied'); }, 1600);
    }
    function fallback() {
      alertDialog({title: 'Salin Teks', message: 'Pilih dan salin teks berikut.', copyText: value, confirmText: 'Tutup'});
    }
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(value).then(copied, fallback);
    else fallback();
  }, true);

  window.SIMPKLDialog = {confirm: confirmDialog, alert: alertDialog};
  // Hanya alert() yang bisa diganti tanpa memecahkan pola return true/false.
  // confirm() bawaan ditangani pada event klik/kirim formulir di atas.
  window.alert = function (message) { void alertDialog(String(message)); };
})();
