/* Visual unlock is convenience; PHP checks the authoritative server time. */
(function () {
  'use strict';
  var button = document.getElementById('simpkl-btn-pulang');
  if (!button || !button.dataset.simpklUnlockMs) return;
  var unlock = Number(button.dataset.simpklUnlockMs);
  var servedAt = Number(button.dataset.simpklServerMs);
  var expire = Number(button.dataset.simpklExpireMs);
  if (!Number.isFinite(unlock) || !Number.isFinite(servedAt)) return;

  // Use server-provided time instead of trusting the device's local time zone.
  var started = performance.now();
  var message = document.getElementById('simpkl-waktu-pulang');
  var warning = document.getElementById('simpkl-target-pulang');
  var formatted = new Date(unlock).toLocaleTimeString('id-ID', {timeZone:'Asia/Jakarta', hour:'2-digit', minute:'2-digit'});
  function refresh() {
    var serverNow = servedAt + (performance.now() - started);
    if (warning) warning.style.display = serverNow >= Number(warning.dataset.startMs) && serverNow < Number(warning.dataset.targetMs) ? '' : 'none';
    if (Number.isFinite(expire) && serverNow >= expire) {
      button.disabled = true;
      button.textContent = 'Absen Pulang';
      if (message) message.textContent = 'Tanggal telah berganti.';
      return;
    }
    var remainingMs = unlock - serverNow;
    if (remainingMs <= 0) {
      button.disabled = false;
      button.textContent = 'Absen Pulang';
      if (message) message.textContent = '';
    } else {
      button.disabled = true;
      button.textContent = 'Absen Pulang';
      if (message) {
        message.textContent = 'Absen pulang mulai ' + formatted + ' WIB';
      }
    }
  }
  refresh();
  window.setInterval(refresh, 3000);
  document.addEventListener('visibilitychange', refresh);
})();
