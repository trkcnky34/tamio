(function () {
    'use strict';

    const form = document.querySelector('.editor-form');
    if (!form) return;

    const content = document.getElementById('content');
    const toolbar = document.querySelector('.editor-toolbar');
    const statusEl = document.getElementById('editor-status');
    const banner = document.getElementById('autosave-banner');
    const bannerMsg = document.getElementById('autosave-message');
    const restoreBtn = document.getElementById('autosave-restore');
    const discardBtn = document.getElementById('autosave-discard');
    const scoreEl = document.querySelector('.seo-score strong');
    const analysisState = document.getElementById('seo-analysis-state');
    const checksEl = document.querySelector('.seo-checks');
    const searchPreview = document.getElementById('search-preview');
    const socialPreview = document.getElementById('social-preview');
    const analyzeUrl = form.dataset.analyzeUrl || '';
    const editorKey = form.dataset.editorKey || 'new';
    const savedAt = Number(form.dataset.savedAt || 0) * 1000;
    const stableKey = 'tamio_autosave_' + editorKey;
    const submittedKey = 'tamio_autosave_submitted';
    const draftFields = ['title', 'content', 'excerpt', 'slug'];

    function val(name) {
        const el = form.querySelector('[name="' + name + '"]');
        return el ? el.value : '';
    }

    function esc(value) {
        return String(value).replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function slugify(value) {
        const map = { 'ğ': 'g', 'Ğ': 'g', 'ü': 'u', 'Ü': 'u', 'ş': 's', 'Ş': 's', 'ı': 'i', 'İ': 'i', 'ö': 'o', 'Ö': 'o', 'ç': 'c', 'Ç': 'c' };
        let text = String(value).replace(/[ğĞüÜşŞıİöÖçÇ]/g, function (ch) { return map[ch]; });
        text = text.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
        return text || 'icerik';
    }

    function setStatus(message) {
        if (statusEl) statusEl.textContent = message;
    }

    function currentValues() {
        const data = {};
        draftFields.forEach(function (name) { data[name] = val(name); });
        return data;
    }

    function matches(current, draft) {
        return draftFields.every(function (name) { return String(draft[name] ?? '') === String(current[name] ?? ''); });
    }

    function formatTime(ts) {
        const d = new Date(ts);
        return isNaN(d.getTime()) ? '' : d.toLocaleString();
    }

    // ---- Biçimlendirme araç çubuğu ----
    function safeLinkUrl(raw) {
        const url = String(raw).trim();
        if (url === '' || /[\x00-\x1F\x7F]/.test(url)) return null;
        if (url[0] === '/' || url[0] === '#' || url[0] === '?') {
            return !url.startsWith('//') && !url.includes('\\') ? url : null;
        }
        try {
            const parsed = new URL(url, window.location.origin);
            if (['http:', 'https:', 'mailto:', 'tel:'].indexOf(parsed.protocol) === -1) return null;
            return url;
        } catch (e) {
            return null;
        }
    }

    function applyFormat(action) {
        if (!content) return;
        const start = content.selectionStart;
        const end = content.selectionEnd;
        const selected = content.value.slice(start, end);
        let replacement = '';
        let selectFrom = null;
        let selectTo = null;

        if (action.wrap) {
            const tag = action.wrap;
            if (tag === 'a') {
                const question = selected
                    ? '“' + selected.slice(0, 40) + '” metnine eklenecek bağlantı adresi (https://...):'
                    : 'Bağlantı adresi (https://...) ve bağlantı metni:';
                const raw = window.prompt(question, 'https://');
                if (raw === null) return;
                const url = safeLinkUrl(raw);
                if (!url) {
                    setStatus('Geçersiz bağlantı adresi. Yalnızca http(s), mailto, tel veya site içi yollar kullanılabilir.');
                    return;
                }
                const label = selected || 'bağlantı metni';
                const open = '<a href="' + esc(url) + '">';
                replacement = open + label + '</a>';
                if (!selected) {
                    selectFrom = start + open.length;
                    selectTo = selectFrom + label.length;
                }
            } else {
                const placeholder = tag === 'strong' ? 'kalın metin' : 'italik metin';
                const open = '<' + tag + '>';
                replacement = open + (selected || placeholder) + '</' + tag + '>';
                if (!selected) {
                    selectFrom = start + open.length;
                    selectTo = selectFrom + placeholder.length;
                }
            }
        } else if (action.insert) {
            const tag = action.insert;
            if (tag === 'ul') {
                const open = '\n<ul>\n<li>';
                replacement = open + (selected || 'öğe') + '</li>\n</ul>\n';
                if (!selected) {
                    selectFrom = start + open.length;
                    selectTo = selectFrom + 3;
                }
            } else if (tag === 'blockquote') {
                const open = '\n<blockquote>';
                replacement = open + (selected || 'alıntı') + '</blockquote>\n';
                if (!selected) {
                    selectFrom = start + open.length;
                    selectTo = selectFrom + 6;
                }
            } else if (tag === 'code') {
                const open = '<code>';
                replacement = open + (selected || 'kod') + '</code>';
                if (!selected) {
                    selectFrom = start + open.length;
                    selectTo = selectFrom + 3;
                }
            } else {
                const placeholder = tag === 'h2' ? 'Bölüm başlığı' : 'Alt başlık';
                const open = '\n<' + tag + '>';
                replacement = open + (selected || placeholder) + '</' + tag + '>\n';
                if (!selected) {
                    selectFrom = start + open.length;
                    selectTo = selectFrom + placeholder.length;
                }
            }
        }

        content.setRangeText(replacement, start, end, 'end');
        if (selectFrom !== null) content.setSelectionRange(selectFrom, selectTo);
        content.focus();
        content.dispatchEvent(new Event('input', { bubbles: true }));
    }

    if (content && toolbar) {
        const buttons = Array.prototype.slice.call(toolbar.querySelectorAll('button'));

        toolbar.addEventListener('click', function (e) {
            const btn = e.target.closest('button');
            if (!btn || !toolbar.contains(btn)) return;
            e.preventDefault();
            if (btn.dataset.wrap) applyFormat({ wrap: btn.dataset.wrap });
            else if (btn.dataset.insert) applyFormat({ insert: btn.dataset.insert });
        });

        // ARIA toolbar desen: ok tuşları arasında dolaşan tek odak (roving tabindex).
        function focusButton(next) {
            buttons.forEach(function (btn) { btn.tabIndex = -1; });
            next.tabIndex = 0;
            next.focus();
        }

        toolbar.addEventListener('keydown', function (e) {
            const index = buttons.indexOf(document.activeElement);
            if (index === -1) return;
            let next = null;
            if (e.key === 'ArrowRight') next = buttons[(index + 1) % buttons.length];
            else if (e.key === 'ArrowLeft') next = buttons[(index - 1 + buttons.length) % buttons.length];
            else if (e.key === 'Home') next = buttons[0];
            else if (e.key === 'End') next = buttons[buttons.length - 1];
            if (next) {
                e.preventDefault();
                focusButton(next);
            }
        });
    }

    // Klavye kısayolları: B/I/K yalnızca içerik alanı odaktayken.
    document.addEventListener('keydown', function (e) {
        if (!(e.ctrlKey || e.metaKey) || e.altKey || e.repeat) return;
        const key = e.key.toLowerCase();
        if (key === 's') {
            e.preventDefault();
            const submit = form.querySelector('button[type="submit"]');
            if (submit) submit.click();
            return;
        }
        if (document.activeElement !== content) return;
        if (key === 'b') { e.preventDefault(); applyFormat({ wrap: 'strong' }); }
        else if (key === 'i') { e.preventDefault(); applyFormat({ wrap: 'em' }); }
        else if (key === 'k') { e.preventDefault(); applyFormat({ wrap: 'a' }); }
    });

    // ---- Yerel taslak (autosave) ----
    let autosaveTimer = null;
    let activeDraft = null;

    function clearDraft(key) {
        try { localStorage.removeItem('tamio_autosave_' + (key || editorKey)); } catch (err) {}
    }

    function readDraft() {
        try {
            const raw = localStorage.getItem(stableKey);
            if (!raw) return null;
            const d = JSON.parse(raw);
            if (!d || typeof d.ts !== 'number') return null;
            if (Date.now() - d.ts > 24 * 3600 * 1000) {
                clearDraft();
                return null;
            }
            return d;
        } catch (err) {
            return null;
        }
    }

    function saveDraft() {
        try {
            const data = currentValues();
            data.ts = Date.now();
            localStorage.setItem(stableKey, JSON.stringify(data));
            activeDraft = data;
            setStatus('Taslak tarayıcıya kaydedildi · ' + new Date(data.ts).toLocaleTimeString());
            if (banner) banner.hidden = true;
        } catch (err) {
            setStatus('Taslak tarayıcıya kaydedilemedi (depolama dolu veya kapalı).');
        }
    }

    function showBanner(draft) {
        activeDraft = draft;
        if (!banner || !bannerMsg) return;
        bannerMsg.textContent = 'Kaydedilmemiş bir taslak bulundu (' + formatTime(draft.ts) + ').';
        banner.hidden = false;
        banner.focus({ preventScroll: true });
    }

    let pendingKey = null;
    try {
        pendingKey = sessionStorage.getItem(submittedKey);
        sessionStorage.removeItem(submittedKey);
    } catch (err) {
        pendingKey = null;
    }

    const loadedDraft = readDraft();
    if (loadedDraft) {
        // Sunucuda kaydı onaylanan (saved parametresi) ya da mevcut içerikle eşleşen taslak gereksizdir.
        const saved = savedAt > 0 && loadedDraft.ts <= savedAt;
        if (saved || matches(loadedDraft, currentValues())) {
            clearDraft();
            if (saved && pendingKey && pendingKey !== editorKey) clearDraft(pendingKey);
        } else {
            showBanner(loadedDraft);
        }
    }

    form.addEventListener('submit', function () {
        // Buradan sonraki ilk yükleme kayıtlıysa taslakları silmek için işaret bırak.
        try { sessionStorage.setItem(submittedKey, editorKey); } catch (err) {}
    });

    if (restoreBtn) {
        restoreBtn.addEventListener('click', function () {
            if (!activeDraft) return;
            draftFields.forEach(function (name) {
                const el = form.querySelector('[name="' + name + '"]');
                if (el && activeDraft[name] !== undefined) el.value = String(activeDraft[name]);
            });
            if (banner) banner.hidden = true;
            setStatus('Yerel taslak geri yüklendi.');
            form.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }

    if (discardBtn) {
        discardBtn.addEventListener('click', function () {
            clearDraft();
            activeDraft = null;
            if (banner) banner.hidden = true;
            setStatus('Yerel taslak silindi.');
        });
    }

    form.addEventListener('input', function () {
        clearTimeout(autosaveTimer);
        autosaveTimer = setTimeout(saveDraft, 1500);
    });

    // ---- SEO sayaçları, önizleme ve canlı analiz ----
    const counterSpecs = [
        { id: 'seo_title', field: 'seo_title', min: 50, max: 60, limit: 120 },
        { id: 'seo_description', field: 'seo_description', min: 120, max: 160, limit: 320 },
    ].map(function (spec) {
        spec.el = document.getElementById(spec.id + '_count');
        spec.state = document.getElementById(spec.id + '_state');
        return spec;
    });

    function updateCounters() {
        counterSpecs.forEach(function (spec) {
            if (!spec.el) return;
            const len = val(spec.field).trim().length;
            const inRange = len >= spec.min && len <= spec.max;
            spec.el.textContent = len + '/' + spec.limit;
            spec.el.classList.toggle('char-count-good', len > 0 && inRange);
            spec.el.classList.toggle('char-count-warn', len > 0 && !inRange);
            if (spec.state) {
                spec.state.textContent = len === 0
                    ? ''
                    : inRange ? 'ideal aralıkta' : 'önerilen aralığın dışında';
            }
        });
    }

    function updatePreviews() {
        const title = esc(val('seo_title') || val('title') || 'Başlık');
        const desc = esc(val('seo_description') || val('excerpt'));
        const slug = esc(slugify(val('slug') || val('title')));
        if (searchPreview) {
            searchPreview.innerHTML = '<div style="font-size:18px;color:#1a0dab;">' + title + '</div>' +
                '<div style="color:#006621;">' + esc(window.location.origin) + '/' + slug + '</div>' +
                '<div style="color:#545454;">' + desc + '</div>';
        }
        if (socialPreview) {
            socialPreview.innerHTML = '<div style="border:1px solid #ddd;padding:8px;max-width:400px;">' +
                '<strong>' + title + '</strong><br>' +
                '<span style="color:#606770;font-size:13px;">' + desc + '</span></div>';
        }
    }

    let analyzeTimer = null;
    let analyzeController = null;

    function renderChecks(checks) {
        if (!checksEl) return;
        checksEl.textContent = '';
        (checks || []).forEach(function (c) {
            const li = document.createElement('li');
            li.className = 'seo-check seo-check-' + String(c.status || '').replace(/[^a-z-]/gi, '');
            li.textContent = String(c.message || '');
            checksEl.appendChild(li);
        });
    }

    function analyze() {
        updateCounters();
        updatePreviews();
        if (!analyzeUrl) return;
        if (analyzeController) analyzeController.abort();
        analyzeController = new AbortController();
        if (analysisState) analysisState.textContent = 'Analiz ediliyor…';
        const params = new URLSearchParams();
        ['title', 'slug', 'content', 'seo_title', 'seo_description', 'focus_keyword'].forEach(function (name) {
            params.set(name, val(name));
        });
        params.set('featured_image', val('featured_image_url'));
        params.set('_token', val('_token'));
        fetch(analyzeUrl, {
            method: 'POST',
            body: params,
            credentials: 'same-origin',
            signal: analyzeController.signal,
        })
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function (data) {
                if (scoreEl && typeof data.score === 'number') scoreEl.textContent = String(data.score);
                renderChecks(data.checks);
                if (analysisState) analysisState.textContent = '';
            })
            .catch(function (err) {
                if (err.name === 'AbortError') return;
                if (analysisState) analysisState.textContent = 'Analiz yapılamadı.';
            });
    }

    form.addEventListener('input', function () {
        clearTimeout(analyzeTimer);
        analyzeTimer = setTimeout(analyze, 600);
    });

    updateCounters();
    updatePreviews();
})();
