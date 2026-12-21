(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-dialog]');
        if (!trigger) {
            return;
        }
        var id = trigger.getAttribute('data-dialog');
        var dialog = id ? document.getElementById(id) : null;
        if (!dialog) {
            return;
        }
        event.preventDefault();
        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) {
                dialog.showModal();
            }
        } else {
            dialog.setAttribute('open', 'open');
        }
    });

    document.addEventListener('click', function (event) {
        var target = event.target;
        if (target && target.tagName === 'DIALOG' && target.open) {
            target.close();
        }
    });
})();
