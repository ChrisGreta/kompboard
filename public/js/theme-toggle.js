/* Bascule clair / sombre, sans script en ligne. */
(function () {
  var key = 'kanban-theme';
  var root = document.documentElement;
  function apply(value) {
    if (value === 'dark') { root.setAttribute('data-theme', 'dark'); }
    else { root.removeAttribute('data-theme'); }
  }
  try { apply(localStorage.getItem(key)); } catch (e) {}
  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-action="toggle-theme"]');
    if (!button) { return; }
    var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    apply(next);
    try { localStorage.setItem(key, next); } catch (e) {}
  });
})();
