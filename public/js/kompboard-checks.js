/* kompBoard — coches en Ajax, sans rechargement. */
(function () {
  var TOKEN = { acquis: '\u2713', en_cours: '~', non_acquis: '\u2715', '': '\u00b7' };
  var CLASS = { acquis: 'ok on', en_cours: 'mid on', non_acquis: 'ko on', '': 'nil on' };

  function paint(btn, state) {
    btn.textContent = TOKEN[state] || '\u00b7';
    btn.className = CLASS[state] || 'nil on';
    btn.setAttribute('data-state', state);
    btn.setAttribute('aria-label', state === 'acquis' ? 'Acquis' : (state === 'en_cours' ? 'En cours' : (state === 'non_acquis' ? 'Non acquis' : 'À venir')));
  }

  function refreshCount(section, isGroup, response, previous) {
    if (!section) { return; }
    var total = parseInt(section.getAttribute('data-total') || '0', 10);
    var ok = parseInt(section.getAttribute('data-ok') || '0', 10);
    if (isGroup) {
      ok = parseInt(response.count || 0, 10);
    } else {
      if (previous === 'acquis' && response.state !== 'acquis') { ok -= 1; }
      if (response.state === 'acquis' && previous !== 'acquis') { ok += 1; }
      if (ok < 0) { ok = 0; }
      if (total > 0 && ok > total) { ok = total; }
    }
    section.setAttribute('data-ok', String(ok));
    var label = section.querySelector('[data-role="group-count"]');
    if (label) { label.textContent = ok + '/' + total; }
  }

  function syncGroup(form, data) {
    var scope = form.closest('[data-ok]');
    if (!scope) { return; }
    var forms = scope.querySelectorAll('form[data-ajax]');
    for (var i = 0; i < forms.length; i++) {
      if (forms[i] === form) { continue; }
      var b = forms[i].querySelector('button[type="submit"]');
      var h = forms[i].querySelector('input[name="state"]');
      if (b) { paint(b, data.state); }
      if (h) { h.value = data.next; }
    }
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || !form.matches || !form.matches('form[data-ajax]')) { return; }
    event.preventDefault();
    var btn = form.querySelector('button[type="submit"]');
    var hidden = form.querySelector('input[name="state"]');
    if (!btn || !hidden || btn.disabled) { return; }

    var previous = btn.getAttribute('data-state') || '';
    var isGroup = (form.querySelector('input[name="do"]') || {}).value === 'check_all';
    var body = new FormData(form);
    body.set('ajax', '1');
    btn.disabled = true;

    fetch(form.getAttribute('action'), {
      method: 'POST',
      body: body,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) { return r.json(); }).then(function (data) {
      if (!data || !data.ok) { throw new Error('refus'); }
      paint(btn, data.state);
      hidden.value = data.next;
      refreshCount(form.closest('[data-ok]'), isGroup, data, previous);
      if (isGroup) { syncGroup(form, data); }
      btn.disabled = false;
    }).catch(function () {
      btn.disabled = false;
      form.removeAttribute('data-ajax');
      form.submit();
    });
  }, false);
})();
