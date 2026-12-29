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

    // Tema özelleştir: renk, yazı tipi ve köşe değişikliklerini kaydetmeden önizle.
    var preview = document.querySelector('[data-theme-preview]');
    var customizeForm = document.querySelector('[data-theme-customize-form]');
    if (preview && customizeForm) {
        var FONT_STACKS = {
            serif: 'Georgia, "Times New Roman", serif',
            sans: 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'
        };
        var PREVIEW_VARS = {
            theme_brand: 'brand',
            theme_brand_dark: 'brand-dark',
            theme_brand_soft: 'brand-soft',
            theme_bg: 'bg',
            theme_surface: 'surface',
            theme_ink: 'ink',
            theme_muted: 'muted',
            theme_line: 'line'
        };
        function isReset(field) {
            var box = customizeForm.querySelector('input[name="reset_' + field + '"]');
            return !!(box && box.checked);
        }
        function updateThemePreview() {
            Object.keys(PREVIEW_VARS).forEach(function (name) {
                var input = customizeForm.querySelector('input[name="' + name + '"]');
                if (!input) {
                    return;
                }
                var value = isReset(name.replace(/^theme_/, '')) ? (input.dataset.default || input.value) : (input.value || input.dataset.default || '#888888');
                preview.style.setProperty('--pv-' + PREVIEW_VARS[name], value);
            });
            var radiusInput = customizeForm.querySelector('input[name="theme_radius"]');
            var radius = isReset('radius') ? '' : (radiusInput ? radiusInput.value : '');
            if (radius === '' || isNaN(Number(radius))) {
                radius = customizeForm.dataset.defaultRadius || '0';
            }
            radius = Math.max(0, Math.min(30, Number(radius)));
            preview.style.setProperty('--pv-radius', radius + 'px');
            var fontSelect = customizeForm.querySelector('select[name="theme_font"]');
            var fontValue = fontSelect && fontSelect.value ? fontSelect.value : (customizeForm.dataset.defaultFont || 'serif');
            var stack = FONT_STACKS[fontValue] || FONT_STACKS.serif;
            preview.style.setProperty('--pv-font-display', stack);
            preview.style.setProperty('--pv-font-body', stack);
        }
        customizeForm.addEventListener('input', updateThemePreview);
        customizeForm.addEventListener('change', updateThemePreview);
        updateThemePreview();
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
