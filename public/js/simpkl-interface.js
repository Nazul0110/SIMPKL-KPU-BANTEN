(function () {
  'use strict';
  const handled = new WeakSet();
  const busy = new Map();
  const flashSelector = '[data-simpkl-flash], .auth-body .notice.notice-error, .wa41-flash';
  function register(node) {
    if (handled.has(node) || node.closest('[data-simpkl-persistent]')) return;
    handled.add(node);
    const error = node.dataset.simpklFlash === 'error' || node.matches('.notice-error,.wa41-error');
    const success = node.dataset.simpklFlash === 'success';
    if (!node.hasAttribute('role')) node.setAttribute('role', error ? 'alert' : 'status');
    node.setAttribute('data-si-flash', '');
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'si-dismiss';
    close.setAttribute('aria-label','Tutup pemberitahuan');
    close.textContent = '×';
    node.appendChild(close);
    let timer = null;
    let remaining = 8000;
    let started = 0;
    let hover = false;
    const auto = ((success && !error) || (error && node.hasAttribute('data-simpkl-auto-dismiss'))) && !node.querySelector('a,input,textarea,select,[data-copy],[data-copy-target]');
    function pause() {
      if (timer === null) return;
      clearTimeout(timer); timer = null;
      remaining = Math.max(0, remaining - (performance.now() - started));
    }
    function dismiss() {
      pause(); document.removeEventListener('visibilitychange', visibility);
      node.remove();
    }
    function resume() {
      if (!auto || timer !== null || !node.isConnected || document.hidden || hover || node.contains(document.activeElement)) return;
      started = performance.now(); timer = setTimeout(dismiss, remaining);
    }
    function visibility() { if (document.hidden) pause(); else resume(); }
    close.addEventListener('click', dismiss);
    node.addEventListener('focusin', pause);
    node.addEventListener('focusout', () => setTimeout(resume, 0));
    node.addEventListener('mouseenter', () => { hover = true; pause(); });
    node.addEventListener('mouseleave', () => { hover = false; resume(); });
    if (auto) { document.addEventListener('visibilitychange', visibility); resume(); }
  }
  function scan(root) {
    if (root.nodeType === 1 && root.matches(flashSelector)) register(root);
    if (root.querySelectorAll) root.querySelectorAll(flashSelector).forEach(register);
  }
  function eligible(form, submitter) {
    if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') return false;
    if (!form.matches('.auth-body .auth-center form, .profile-v43-form')) return false;
    if (form.matches('[data-confirm],[onsubmit],[data-profile-crop]') || (submitter && submitter.hasAttribute('onclick'))) return false;
    const target = (submitter && submitter.getAttribute('formtarget')) || form.target;
    if (target && target !== '_self') return false;
    const action = new URL((submitter && submitter.getAttribute('formaction')) || form.action, location.href);
    return action.origin === location.origin;
  }
  function reset() {
    busy.forEach(({button, progress, priorBusy, priorDisabled},form) => {
      if (priorBusy === null) form.removeAttribute('aria-busy'); else form.setAttribute('aria-busy',priorBusy);
      if (button) {
        button.classList.remove('si-submitting');
        if (priorDisabled === null) button.removeAttribute('aria-disabled'); else button.setAttribute('aria-disabled',priorDisabled);
      }
      progress.remove();
    });
    busy.clear();
  }
  function init() {
    scan(document);
    new MutationObserver(records => records.forEach(record => record.addedNodes.forEach(scan))).observe(document.body,{childList:true,subtree:true});
    document.addEventListener('submit', event => {
      if (busy.has(event.target)) { event.preventDefault(); event.stopImmediatePropagation(); }
    },true);
    window.addEventListener('submit', event => {
      const form = event.target;
      const button = event.submitter || null;
      if (event.defaultPrevented || !eligible(form,button) || busy.has(form)) return;
      const progress = document.createElement('p');
      progress.className = 'si-progress';
      progress.setAttribute('role','status');
      progress.textContent = 'Sedang diproses…';
      busy.set(form,{button,progress,priorBusy:form.getAttribute('aria-busy'),priorDisabled:button ? button.getAttribute('aria-disabled') : null});
      form.setAttribute('aria-busy','true');
      if (button) { button.classList.add('si-submitting'); button.setAttribute('aria-disabled','true'); }
      form.appendChild(progress);
    });
    window.addEventListener('pageshow', reset);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',init,{once:true}); else init();
})();
