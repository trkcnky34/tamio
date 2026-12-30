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

    // Mobil panel menüsü: tek düğmeyle aç / kapat.
    var mobileNavToggle = document.getElementById('mobile-nav-toggle');
    if (mobileNavToggle && shell) {
        var setMobileNav = function (open) {
            shell.classList.toggle('nav-open', open);
            mobileNavToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            mobileNavToggle.setAttribute('aria-label', open ? 'Menüyü kapat' : 'Menüyü aç');
        };
        mobileNavToggle.addEventListener('click', function () {
            setMobileNav(!shell.classList.contains('nav-open'));
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && shell.classList.contains('nav-open')) {
                setMobileNav(false);
                mobileNavToggle.focus();
            }
        });
    }

    // WordPress (WXR) aktarımı: tek tıklamayla parça parça sonuna kadar ilerlet.
    var wxrPanel = document.querySelector('[data-wxr-job]');
    if (wxrPanel) {
        var wxrForm = wxrPanel.querySelector('[data-wxr-form]');
        var wxrBar = wxrPanel.querySelector('.wxr-progress-bar');
        var wxrTrack = wxrPanel.querySelector('.wxr-progress');
        var wxrWrap = wxrPanel.querySelector('.wxr-progress-wrap');
        var wxrStatus = wxrPanel.querySelector('[data-wxr-status]');
        var wxrError = wxrPanel.querySelector('[data-wxr-error]');
        var wxrPause = wxrPanel.querySelector('[data-wxr-pause]');
        var wxrSubmit = wxrPanel.querySelector('[data-wxr-submit]');
        var wxrJob = wxrPanel.dataset.wxrJob || '';
        var wxrPaused = false;
        var wxrRunning = false;
        var wxrPauseKey = 'tamio_wxr_paused_' + wxrJob;
        try {
            wxrPaused = sessionStorage.getItem(wxrPauseKey) === '1';
        } catch (e) {}
        var wxrSetPaused = function (value) {
            wxrPaused = value;
            try {
                sessionStorage.setItem(wxrPauseKey, value ? '1' : '0');
            } catch (e) {}
            wxrUpdateButtons();
        };
        var wxrUpdateButtons = function () {
            if (!wxrForm) {
                return;
            }
            if (wxrPause) {
                wxrPause.hidden = false;
                wxrPause.disabled = false;
                wxrPause.textContent = wxrRunning ? 'Duraklat' : (wxrPaused ? 'Devam et' : 'Duraklat');
            }
            if (wxrSubmit) {
                wxrSubmit.disabled = wxrRunning;
                if (wxrRunning) {
                    wxrSubmit.textContent = 'İşleniyor…';
                } else if (wxrPaused || !wxrError.hidden) {
                    wxrSubmit.textContent = 'Devam et';
                }
            }
        };
        var wxrUpdateProgress = function (state) {
            var total = Number(state.total || 0);
            var processed = Number(state.processed || 0);
            var percent = total > 0 ? Math.min(100, Math.floor((processed / total) * 100)) : 0;
            if (wxrBar) {
                wxrBar.style.width = percent + '%';
            }
            if (wxrTrack) {
                wxrTrack.setAttribute('aria-valuenow', String(percent));
            }
            if (wxrStatus) {
                wxrStatus.textContent = 'İşlem: ' + processed + ' / ' + total + ' kayıt · %' + percent;
            }
            wxrPanel.dataset.wxrStage = state.stage || '';
        };
        var wxrFail = function (message) {
            wxrRunning = false;
            if (wxrError) {
                wxrError.hidden = false;
                wxrError.textContent = 'Aktarım durdu: ' + message + ' “Devam et” düğmesiyle kaldığı yerden sürdürebilirsiniz.';
            }
            wxrUpdateButtons();
        };
        var wxrRun = function () {
            if (!wxrForm || wxrRunning) {
                return;
            }
            wxrRunning = true;
            if (wxrError) {
                wxrError.hidden = true;
            }
            wxrUpdateButtons();
            var body = new FormData(wxrForm);
            fetch(wxrForm.action, {
                method: 'POST',
                body: body,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            }).then(function (response) {
                return response.json().catch(function () {
                    throw new Error('Sunucu yanıtı okunamadı.');
                });
            }).then(function (result) {
                if (!result || !result.ok || !result.state) {
                    throw new Error((result && result.error) ? result.error : 'Parça işlenemedi.');
                }
                wxrUpdateProgress(result.state);
                if (result.state.stage === 'done') {
                    wxrRunning = false;
                    if (wxrWrap) {
                        wxrWrap.hidden = true;
                    }
                    window.location.reload();
                    return;
                }
                if (wxrPaused) {
                    wxrRunning = false;
                    wxrUpdateButtons();
                    return;
                }
                wxrRunning = false;
                wxrRun();
            }).catch(function (error) {
                wxrFail(error && error.message ? error.message : 'Bilinmeyen hata.');
            });
        };
        if (wxrForm) {
            wxrForm.addEventListener('submit', function (event) {
                event.preventDefault();
                wxrSetPaused(false);
                wxrRun();
            });
        }
        if (wxrPause) {
            wxrPause.addEventListener('click', function () {
                if (wxrRunning) {
                    wxrSetPaused(true);
                } else {
                    wxrSetPaused(false);
                    wxrRun();
                }
            });
        }
        if (wxrForm) {
            if (wxrPanel.dataset.wxrStage === 'processing' && !wxrPaused) {
                wxrRun();
            } else {
                wxrUpdateButtons();
            }
        }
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

    // ---- Medya kırpma diyaloğu ----
    (function () {
        var dialog = document.getElementById('crop-dialog');
        var form = document.getElementById('crop-form');
        var stage = document.getElementById('crop-stage');
        var img = document.getElementById('crop-image');
        var box = document.getElementById('crop-box');
        var info = document.getElementById('crop-info');
        var errorBox = document.getElementById('crop-error');
        var pathInput = document.getElementById('crop-path');
        var cancelBtn = document.getElementById('crop-cancel');
        if (!dialog || !form || !stage || !img || !box || !pathInput) return;
        var fields = {
            x: document.getElementById('crop-x'),
            y: document.getElementById('crop-y'),
            w: document.getElementById('crop-w'),
            h: document.getElementById('crop-h')
        };
        var selection = null;
        var dragStart = null;

        function clamp01(value) { return Math.max(0, Math.min(1, value)); }

        function syncBox() {
            if (!selection) {
                box.hidden = true;
                if (info) info.textContent = '';
                Object.keys(fields).forEach(function (key) { if (fields[key]) fields[key].value = ''; });
                return;
            }
            var rect = img.getBoundingClientRect();
            var stageRect = stage.getBoundingClientRect();
            var left = rect.left - stageRect.left;
            var top = rect.top - stageRect.top;
            box.hidden = false;
            box.style.left = (left + selection.x * rect.width) + 'px';
            box.style.top = (top + selection.y * rect.height) + 'px';
            box.style.width = (selection.w * rect.width) + 'px';
            box.style.height = (selection.h * rect.height) + 'px';
            if (fields.x) fields.x.value = selection.x.toFixed(4);
            if (fields.y) fields.y.value = selection.y.toFixed(4);
            if (fields.w) fields.w.value = selection.w.toFixed(4);
            if (fields.h) fields.h.value = selection.h.toFixed(4);
            if (info) info.textContent = 'Seçilen alan: %' + Math.round(selection.w * 100) + ' × %' + Math.round(selection.h * 100);
        }

        function pointToImage(event) {
            var rect = img.getBoundingClientRect();
            return {
                x: clamp01((event.clientX - rect.left) / Math.max(1, rect.width)),
                y: clamp01((event.clientY - rect.top) / Math.max(1, rect.height))
            };
        }

        stage.addEventListener('pointerdown', function (event) {
            if (!img.complete || img.naturalWidth === 0) return;
            var rect = img.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) return;
            event.preventDefault();
            dragStart = pointToImage(event);
            selection = { x: dragStart.x, y: dragStart.y, w: 0, h: 0 };
            if (stage.setPointerCapture) {
                try { stage.setPointerCapture(event.pointerId); } catch (e) {}
            }
            syncBox();
        });
        stage.addEventListener('pointermove', function (event) {
            if (!dragStart) return;
            var p = pointToImage(event);
            selection = {
                x: Math.min(dragStart.x, p.x),
                y: Math.min(dragStart.y, p.y),
                w: Math.abs(p.x - dragStart.x),
                h: Math.abs(p.y - dragStart.y)
            };
            syncBox();
        });
        function endDrag() { dragStart = null; }
        stage.addEventListener('pointerup', endDrag);
        stage.addEventListener('pointercancel', endDrag);

        document.querySelectorAll('[data-media-crop]').forEach(function (button) {
            button.addEventListener('click', function () {
                pathInput.value = button.dataset.path || '';
                img.src = button.dataset.src || '';
                selection = null;
                if (errorBox) errorBox.hidden = true;
                syncBox();
                if (typeof dialog.showModal === 'function') dialog.showModal();
                else dialog.setAttribute('open', '');
            });
        });
        if (cancelBtn) cancelBtn.addEventListener('click', function () {
            if (typeof dialog.close === 'function') dialog.close();
            else dialog.removeAttribute('open');
        });
        img.addEventListener('load', syncBox);
        window.addEventListener('resize', syncBox);
        form.addEventListener('submit', function (event) {
            if (!selection || selection.w < 0.05 || selection.h < 0.05) {
                event.preventDefault();
                if (errorBox) {
                    errorBox.textContent = 'Görsel üzerinde en az %5 büyüklüğünde bir alan seçin.';
                    errorBox.hidden = false;
                }
                return;
            }
            if (errorBox) errorBox.hidden = true;
        });
    })();
})();
