// KompBoard : impression du livret ECF (aucun script en ligne, CSP compatible).
document.addEventListener('click', function (event) {
    var bouton = event.target.closest('[data-print]');
    if (!bouton) {
        return;
    }
    event.preventDefault();
    window.print();
});
