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

    // Başlıktan otomatik slug üretimi (kullanıcı slug alanını elle değiştirmediyse).
    var titleInput = document.querySelector('[data-slug-source]');
    var slugInput = document.querySelector('[data-slug-target]');
    if (titleInput && slugInput) {
        var manuallyEdited = slugInput.value.trim() !== '';
        slugInput.addEventListener('input', function () {
            manuallyEdited = slugInput.value.trim() !== '';
        });
        titleInput.addEventListener('input', function () {
            if (manuallyEdited) {
                return;
            }
            slugInput.placeholder = slugify(titleInput.value);
        });
    }

    function slugify(value) {
        var map = { 'ğ': 'g', 'Ğ': 'g', 'ü': 'u', 'Ü': 'u', 'ş': 's', 'Ş': 's', 'ı': 'i', 'İ': 'i', 'ö': 'o', 'Ö': 'o', 'ç': 'c', 'Ç': 'c' };
        return value
            .split('')
            .map(function (ch) { return map[ch] || ch; })
            .join('')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '') || 'icerik';
    }
})();
