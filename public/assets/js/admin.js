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
    // Sürüm geri yükleme düğmeleri editör betiğinin kendi formu ile POST edilir; çifte onay olmaması için burada atlanır.
    document.querySelectorAll('button[data-confirm]:not([data-revision-restore])').forEach(function (button) {
        button.addEventListener('click', function (event) {
            if (!window.confirm(button.dataset.confirm || 'Emin misiniz?')) {
                event.preventDefault();
            }
        });
    });

    // Kenar çubuğunu simge moduna daralt / genişlet.
    var shell = document.querySelector('.admin-shell');
    var sidebarToggle = document.getElementById('sidebar-toggle');
    var SIDEBAR_KEY = 'tamio_sidebar_collapsed';
    function applySidebar(collapsed) {
        if (!shell || !sidebarToggle) {
            return;
        }
        shell.classList.toggle('sidebar-collapsed', collapsed);
        sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        var label = collapsed ? 'Kenar çubuğunu genişlet' : 'Kenar çubuğunu daralt';
        sidebarToggle.setAttribute('aria-label', label);
        sidebarToggle.title = label;
    }
    var sidebarCollapsed = false;
    try {
        sidebarCollapsed = localStorage.getItem(SIDEBAR_KEY) === '1';
    } catch (e) {}
    applySidebar(sidebarCollapsed);
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            sidebarCollapsed = !sidebarCollapsed;
            applySidebar(sidebarCollapsed);
            try {
                localStorage.setItem(SIDEBAR_KEY, sidebarCollapsed ? '1' : '0');
            } catch (e) {}
        });
    }

    // Menü grup başlıklarını aç / kapat.
    var GROUP_KEY = 'tamio_nav_groups_collapsed';
    var groupState = {};
    try {
        groupState = JSON.parse(localStorage.getItem(GROUP_KEY) || '{}') || {};
    } catch (e) {
        groupState = {};
    }
    document.querySelectorAll('.nav-group').forEach(function (group) {
        var key = group.dataset.group || '';
        var toggle = group.querySelector('.nav-group-toggle');
        if (!toggle) {
            return;
        }
        function setGroup(open) {
            group.classList.toggle('collapsed', !open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        setGroup(!groupState[key]);
        toggle.addEventListener('click', function () {
            var open = group.classList.contains('collapsed');
            setGroup(open);
            if (key !== '') {
                groupState[key] = !open;
                try {
                    localStorage.setItem(GROUP_KEY, JSON.stringify(groupState));
                } catch (e) {}
            }
        });
    });
})();
