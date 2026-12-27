(function () {
    'use strict';

    // Silme gibi tehlikeli işlemler için onay iste (satır içi olay işleyicisi CSP nedeniyle kullanılmaz).
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm || 'Emin misiniz?')) {
                event.preventDefault();
            }
        });
    });
    document.querySelectorAll('button[data-confirm]').forEach(function (button) {
        button.addEventListener('click', function (event) {
            if (!window.confirm(button.dataset.confirm || 'Emin misiniz?')) {
                event.preventDefault();
            }
        });
    });
})();
