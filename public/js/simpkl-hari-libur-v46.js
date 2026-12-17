                                                                   
(function () {
  'use strict';
  function init() {
    var calendar = document.getElementById('kalender-hari-libur');
    if (!calendar) return;
    var form = document.querySelector('.hc-side-panel .hc-form');
    var editing = !!(form && form.querySelector('input[name="_method"][value="PUT"]'));
    var dateInput = document.getElementById('hc-tanggal');
    var selectedLabel = document.getElementById('hc-selected-date');
    var selectedDescription = document.getElementById('hc-selected-description');
    var selectedSource = document.getElementById('hc-selected-source');
    calendar.addEventListener('click', function (event) {
      var anchor = event.target.closest('a.hc-day[data-hc-date]');
      if (!anchor || !calendar.contains(anchor)) return;
      if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      if (editing) return; // Saat mengedit libur, tetap pakai navigasi bawaan.
      event.preventDefault();
      var cell = anchor.closest('td.hc-cell');
      if (!cell) return;
      calendar.querySelectorAll('td.hc-selected').forEach(function (td) { td.classList.remove('hc-selected'); });
      cell.classList.add('hc-selected');
      if (selectedLabel) selectedLabel.textContent = anchor.getAttribute('data-hc-label') || '';
      var state = anchor.getAttribute('data-hc-state') || 'kerja';
      if (selectedDescription) {
        selectedDescription.textContent = anchor.getAttribute('data-hc-description') || 'Hari kerja';
        selectedDescription.setAttribute('data-hc-state', state);
      }
      if (selectedSource) {
        selectedSource.textContent = state === 'nasional' ? 'Nasional' : (state === 'kantor' ? 'KPU' : '');
        selectedSource.hidden = state !== 'nasional' && state !== 'kantor';
      }
      var date = anchor.getAttribute('data-hc-date');
      if (dateInput && date) dateInput.value = date;
      if (date && window.history && window.history.replaceState) {
        var url = new URL(window.location.href);
        url.searchParams.set('tanggal', date);
        url.hash = '';
        window.history.replaceState(window.history.state, '', url.pathname + url.search);
      }
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
