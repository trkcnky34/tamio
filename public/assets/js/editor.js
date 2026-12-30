(function () {
    'use strict';

    const form = document.querySelector('.editor-form');
    if (!form) return;

    const content = document.getElementById('content');
    const toolbar = document.querySelector('.editor-toolbar');
    const writerButton = document.getElementById('writer-generate');
    const writerStatus = document.getElementById('writer-status');
    const visual = document.getElementById('content-visual');
    const modeButtons = Array.prototype.slice.call(document.querySelectorAll('[data-editor-mode]'));
    let editorMode = 'visual';
    let visualDirty = false;
    let savedRange = null;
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
    const writeUrl = form.dataset.writeUrl || '';
    const uploadUrl = form.dataset.uploadUrl || '';
    const editorKey = form.dataset.editorKey || 'new';
    const isEditor = form.dataset.isEditor === '1';
    const savedAt = Number(form.dataset.savedAt || 0) * 1000;
    const stableKey = 'tamio_autosave_' + editorKey;
    const submittedKey = 'tamio_autosave_submitted';
    const draftFields = ['title', 'content', 'excerpt', 'slug'];

    const progress = document.getElementById('upload-progress');
    const progressbar = document.getElementById('upload-progress-bar');
    const progressText = document.getElementById('upload-progress-text');

    const linkDialog = document.getElementById('link-dialog');
    const linkForm = document.getElementById('link-dialog-form');
    const linkTextInput = document.getElementById('link-text');
    const linkUrlInput = document.getElementById('link-url');
    const linkError = document.getElementById('link-error');
    const linkCancel = document.getElementById('link-cancel');

    const blockDialog = document.getElementById('block-dialog');
    const blockForm = document.getElementById('block-dialog-form');
    const blockTitle = document.getElementById('block-dialog-title');
    const blockDesc = document.getElementById('block-dialog-desc');
    const blockFields = document.getElementById('block-fields');
    const blockError = document.getElementById('block-error');
    const blockCancel = document.getElementById('block-cancel');

    const featuredDrop = document.querySelector('[data-featured-drop]');
    const publishSummary = document.getElementById('publish-summary');
    const statusSelect = document.getElementById('status');
    const scheduleInput = document.getElementById('published_at');

    const mediaListUrl = form.dataset.mediaListUrl || '';
    const mediaDialog = document.getElementById('media-dialog');
    const mediaList = document.getElementById('media-list');
    const mediaState = document.getElementById('media-state');
    const mediaClose = document.getElementById('media-close');
    const mediaTitle = document.getElementById('media-dialog-title');
    const mediaSearch = document.getElementById('media-search');
    const mediaType = document.getElementById('media-type');
    const mediaDateFrom = document.getElementById('media-date-from');
    const mediaDateTo = document.getElementById('media-date-to');
    const mediaSelectedEl = document.getElementById('media-selected');
    const mediaSelectedWrap = document.getElementById('media-selected-wrap');
    const mediaConfirm = document.getElementById('media-confirm');

    function val(name) {
        const el = form.querySelector('[name="' + name + '"]');
        return el ? el.value : '';
    }

    function esc(value) {
        return String(value).replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function editorConfig() {
        let cfg = null;
        let classCfg = null;
        try { cfg = JSON.parse(form.dataset.allowedTags || 'null'); } catch (e) { cfg = null; }
        try { classCfg = JSON.parse(form.dataset.allowedClasses || 'null'); } catch (e) { classCfg = null; }
        return { cfg: cfg && typeof cfg === 'object' ? cfg : null, classCfg: classCfg && typeof classCfg === 'object' ? classCfg : null };
    }

    // Sunucudaki Security beyaz listesinin istemci kopyası: yapıştırma ve önizleme temizliği.
    function sanitizeEditorHtml(raw) {
        const conf = editorConfig();
        const allowedClassesFor = function (tag) {
            if (!conf.classCfg) return [];
            const classes = conf.classCfg[tag.toLowerCase()];
            return Array.isArray(classes) ? classes : [];
        };
        const allowedTag = function (tag) {
            if (conf.cfg) return Object.prototype.hasOwnProperty.call(conf.cfg, tag.toLowerCase());
            return /^(p|h2|h3|h4|ul|ol|li|blockquote|pre|code|strong|em|a|img|figure|figcaption|table|thead|tbody|tr|th|td|br|hr)$/i.test(tag);
        };
        const allowedAttr = function (tag, attr) {
            if (conf.cfg) {
                const attrs = conf.cfg[tag.toLowerCase()];
                return Array.isArray(attrs) && attrs.indexOf(attr.toLowerCase()) !== -1;
            }
            const t = tag.toUpperCase();
            if (t === 'A') return attr === 'href' || attr === 'title';
            if (t === 'IMG') return attr === 'src' || attr === 'alt' || attr === 'width' || attr === 'height' || attr === 'loading';
            if (t === 'IFRAME') return attr === 'src' || attr === 'title' || attr === 'width' || attr === 'height' || attr === 'loading' || attr === 'allow' || attr === 'allowfullscreen' || attr === 'frameborder';
            return false;
        };
        const safeAttrValue = function (tag, attr, value) {
            const v = String(value || '').trim();
            if (attr === 'href') return /^(https?:|mailto:|tel:|\/|#)/i.test(v) && !v.startsWith('//') && !/[\x00-\x20]/.test(v);
            if (attr === 'src') {
                if (tag.toLowerCase() === 'iframe') return /^https:\/\//i.test(v) && !/[\x00-\x20]/.test(v);
                return /^(https?:|\/)/i.test(v) && !v.startsWith('//') && !/[\x00-\x20]/.test(v);
            }
            if (attr === 'width' || attr === 'height') return v === '' || /^\d+$/.test(v);
            if (attr === 'loading') return v === 'lazy' || v === 'eager';
            if (attr === 'class') {
                const allowed = allowedClassesFor(tag);
                if (allowed.length === 0) return false;
                const classes = v.split(/\s+/).filter(Boolean);
                return classes.length > 0 && classes.every(function (name) { return allowed.indexOf(name) !== -1; });
            }
            if (attr === 'allow' || attr === 'allowfullscreen' || attr === 'frameborder') return true;
            if (attr === 'alt' || attr === 'title') return true;
            return false;
        };
        const doc = new DOMParser().parseFromString(String(raw || ''), 'text/html');
        const dropTags = ['script', 'style', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'svg', 'math', 'template', 'noscript'];
        const clean = function (node) {
            Array.prototype.slice.call(node.childNodes).forEach(function (child) {
                if (child.nodeType === Node.COMMENT_NODE) { child.remove(); return; }
                if (child.nodeType !== Node.ELEMENT_NODE) return;
                const tag = child.tagName.toLowerCase();
                if (dropTags.indexOf(tag) !== -1) { child.remove(); return; }
                clean(child);
                if (!allowedTag(tag)) {
                    while (child.firstChild) node.insertBefore(child.firstChild, child);
                    child.remove();
                    return;
                }
                Array.prototype.slice.call(child.attributes).forEach(function (attr) {
                    const name = attr.name.toLowerCase();
                    if (name === 'style' || !(allowedAttr(tag, name) && safeAttrValue(tag, name, attr.value))) {
                        child.removeAttribute(attr.name);
                    }
                });
            });
        };
        clean(doc.body);
        Array.prototype.slice.call(doc.body.querySelectorAll('p')).forEach(function (el) {
            if (el.textContent.trim() === '' && !el.querySelector('img, br, iframe')) el.remove();
        });
        return doc.body.innerHTML;
    }

    function saveSelection() {
        if (!visual) return;
        const sel = window.getSelection ? window.getSelection() : null;
        if (sel && sel.rangeCount > 0) {
            const range = sel.getRangeAt(0);
            if (visual.contains(range.commonAncestorContainer)) savedRange = range.cloneRange();
        }
    }
    function currentVisualRange() {
        if (!visual) return null;
        const sel = window.getSelection ? window.getSelection() : null;
        if (sel && sel.rangeCount > 0 && visual.contains(sel.getRangeAt(0).commonAncestorContainer)) {
            return sel.getRangeAt(0).cloneRange();
        }
        return null;
    }
    function restoreSelection() {
        if (!visual) return;
        let range = currentVisualRange();
        if (!range && savedRange && visual.contains(savedRange.commonAncestorContainer)) {
            range = savedRange.cloneRange();
        }
        visual.focus();
        const sel = window.getSelection();
        if (!sel) return;
        if (range) {
            sel.removeAllRanges();
            sel.addRange(range);
        } else if (visual.lastChild) {
            // Seçim kaybolduysa içeriğin sonuna ekle.
            const endRange = document.createRange();
            endRange.setStartAfter(visual.lastChild);
            endRange.collapse(true);
            sel.removeAllRanges();
            sel.addRange(endRange);
        }
        if (sel.rangeCount > 0) savedRange = sel.getRangeAt(0).cloneRange();
    }
    function notifyVisualInput() {
        if (!visual || !content) return;
        content.value = visual.innerHTML.trim();
        visualDirty = true;
        content.dispatchEvent(new Event('input', { bubbles: true }));
    }
    function insertVisualHtml(html) {
        if (!visual) return;
        restoreSelection();
        document.execCommand('insertHTML', false, html);
        notifyVisualInput();
    }
    function wrapVisualSelection(tag, placeholder) {
        if (!visual) return;
        restoreSelection();
        const sel = window.getSelection ? window.getSelection() : null;
        let selected = '';
        if (sel && savedRange && !savedRange.collapsed) selected = savedRange.toString();
        if (selected) {
            document.execCommand('insertHTML', false, '<' + tag + '>' + esc(selected) + '</' + tag + '>');
        } else {
            document.execCommand('insertHTML', false, '<' + tag + '>' + esc(placeholder) + '</' + tag + '>');
        }
        notifyVisualInput();
    }
    function applyVisualFormat(action) {
        if (!visual) return;
        restoreSelection();
        if (action.wrap === 'strong') { document.execCommand('bold', false, null); notifyVisualInput(); return; }
        if (action.wrap === 'em') { document.execCommand('italic', false, null); notifyVisualInput(); return; }
        if (action.insert === 'h2' || action.insert === 'h3' || action.insert === 'h4') {
            document.execCommand('formatBlock', false, action.insert.toUpperCase());
            notifyVisualInput();
            return;
        }
        if (action.insert === 'ul') { document.execCommand('insertUnorderedList', false, null); notifyVisualInput(); return; }
        if (action.insert === 'ol') { document.execCommand('insertOrderedList', false, null); notifyVisualInput(); return; }
        if (action.insert === 'blockquote') { document.execCommand('formatBlock', false, 'BLOCKQUOTE'); notifyVisualInput(); return; }
        if (action.insert === 'code') { wrapVisualSelection('code', 'kod'); return; }
        if (action.insert === 'pre') { document.execCommand('formatBlock', false, 'PRE'); notifyVisualInput(); return; }
    }

    function setEditorMode(next) {
        if (next !== 'code' && next !== 'visual') return;
        if (editorMode === 'visual' && next === 'code' && visualDirty && visual && content) {
            content.value = visual.innerHTML.trim();
        }
        editorMode = next;
        modeButtons.forEach(function (item) {
            const selected = item.dataset.editorMode === next;
            item.classList.toggle('active', selected);
            item.setAttribute('aria-selected', selected ? 'true' : 'false');
        });
        const editPane = document.getElementById('content-edit');
        if (editPane) editPane.hidden = next !== 'code';
        if (visual) visual.hidden = next !== 'visual';
        if (next === 'visual') {
            if (visual && content) {
                visual.innerHTML = content.value;
                visualDirty = false;
            }
            if (visual) visual.focus();
        } else if (content) {
            content.focus();
        }
    }
    modeButtons.forEach(function (button) {
        button.addEventListener('click', function () { setEditorMode(button.dataset.editorMode); });
    });

    if (visual && content) {
        // Eski içerik olduğu gibi yüklenir; kullanıcı dokunmadan kaydedilirse metin alanı değişmez.
        visual.innerHTML = content.value;
        if (typeof document.execCommand === 'function') {
            try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}
            try { document.execCommand('styleWithCSS', false, false); } catch (e) {}
        }
        visual.addEventListener('input', notifyVisualInput);
        // Word ve web'den yapıştırılan biçim çöpünü temizle.
        visual.addEventListener('paste', function (e) {
            const cd = e.clipboardData;
            if (!cd) return;
            e.preventDefault();
            const html = cd.getData('text/html');
            if (html) {
                document.execCommand('insertHTML', false, sanitizeEditorHtml(html));
            } else {
                const text = cd.getData('text/plain') || '';
                document.execCommand('insertHTML', false, esc(text).replace(/\r\n|\r|\n/g, '<br>'));
            }
            notifyVisualInput();
        });
        visual.addEventListener('keyup', saveSelection);
        visual.addEventListener('mouseup', saveSelection);
        visual.addEventListener('blur', saveSelection);
        visual.addEventListener('selectionchange', function () { if (document.activeElement === visual) saveSelection(); });
        content.addEventListener('input', function () {
            if (editorMode === 'code') visualDirty = false;
        });
    }

    if (writerButton && writerStatus && content) {
        writerButton.addEventListener('click', async function () {
            const topic = document.getElementById('writer-topic');
            const brief = document.getElementById('writer-brief');
            if (!topic || !brief || !topic.value.trim() || !brief.value.trim()) {
                writerStatus.textContent = 'Konu ve yazıda ele alınacak noktaları girin.';
                writerStatus.dataset.state = 'error';
                (!topic || !topic.value.trim() ? topic : brief).focus();
                return;
            }
            const token = form.querySelector('input[name="_token"]');
            const payload = new FormData();
            payload.append('topic', topic.value.trim());
            payload.append('brief', brief.value.trim());
            payload.append('audience', document.getElementById('writer-audience')?.value.trim() || '');
            payload.append('tone', document.getElementById('writer-tone')?.value.trim() || '');
            payload.append('word_count', document.getElementById('writer-length')?.value || '1100');
            if (token) payload.append('_token', token.value);

            writerButton.disabled = true;
            writerButton.textContent = 'Taslak hazırlanıyor…';
            writerStatus.textContent = 'Yazı hazırlanıyor. Bu işlem bir dakika kadar sürebilir.';
            writerStatus.dataset.state = 'loading';
            try {
                if (!writeUrl) throw new Error('AI yazı adresi tanımlı değil. Sayfayı yenileyip tekrar deneyin.');
                const response = await fetch(writeUrl, {
                    method: 'POST', body: payload, credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                });
                const result = await response.json();
                if (!response.ok || !result.article) throw new Error(result.error || 'Yazı oluşturulamadı.');
                if (content.value.trim() && !window.confirm('Mevcut başlık, özet ve içerik AI taslağıyla değiştirilsin mi?')) {
                    writerStatus.textContent = 'Mevcut içerik korundu; oluşturulan taslak aktarılmadı.';
                    writerStatus.dataset.state = '';
                    return;
                }

                const article = result.article;
                const setField = function (name, value) {
                    const field = form.querySelector('[name="' + name + '"]');
                    if (!field || !value) return;
                    field.value = value;
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                    field.dispatchEvent(new Event('change', { bubbles: true }));
                };
                setField('title', article.title || '');
                setField('excerpt', article.excerpt || '');
                setField('content', article.content || '');
                setField('seo_title', article.seo_title || '');
                setField('seo_description', article.seo_description || '');
                setField('focus_keyword', article.focus_keyword || '');
                const warnings = Array.isArray(article.warnings) ? article.warnings : [];
                writerStatus.textContent = warnings.length
                    ? 'Taslak editöre aktarıldı. Uyarılar: ' + warnings.join(' ')
                    : 'Taslak editöre aktarıldı. İçeriği kontrol edip düzenleyebilirsiniz.';
                writerStatus.dataset.state = 'success';
                if (editorMode === 'visual' && visual && content) { visual.innerHTML = content.value; visualDirty = false; }
            } catch (error) {
                writerStatus.textContent = error instanceof Error ? error.message : 'Yazı oluşturulamadı.';
                writerStatus.dataset.state = 'error';
            } finally {
                writerButton.disabled = false;
                writerButton.textContent = '✳ Taslak oluştur';
            }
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
        if (editorMode === 'visual' && visual) {
            if (action.wrap === 'a') { openLinkDialog(); return; }
            applyVisualFormat(action);
            return;
        }
        // Bağlantı ekleme için erişilebilir bir diyalog kullan (window.prompt yerine).
        if (action.wrap === 'a') {
            openLinkDialog();
            return;
        }

        const start = content.selectionStart;
        const end = content.selectionEnd;
        const selected = content.value.slice(start, end);
        let replacement = '';
        let selectFrom = null;
        let selectTo = null;

        if (action.wrap) {
            const tag = action.wrap;
            const placeholder = tag === 'strong' ? 'kalın metin' : 'italik metin';
            const open = '<' + tag + '>';
            replacement = open + (selected || placeholder) + '</' + tag + '>';
            if (!selected) {
                selectFrom = start + open.length;
                selectTo = selectFrom + placeholder.length;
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
                    selectTo = start + open.length + placeholder.length;
                }
            }
        }

        content.focus();
        content.setRangeText(replacement, start, end, 'end');
        if (selectFrom !== null) content.setSelectionRange(selectFrom, selectTo);
        content.dispatchEvent(new Event('input', { bubbles: true }));
    }

    // ---- Erişilebilir bağlantı diyalogu ----
    let linkContext = { start: 0, end: 0, selected: '' };
    let linkConfirmed = false;
    let lastFocus = null;

    function openLinkDialog() {
        if (!content || !linkDialog) return;
        lastFocus = document.activeElement;
        if (editorMode === 'visual' && visual) {
            saveSelection();
            const sel = window.getSelection ? window.getSelection() : null;
            const selected = savedRange ? savedRange.toString() : '';
            linkContext = { start: 0, end: 0, selected: selected, visual: true };
        } else {
            const start = content.selectionStart;
            const end = content.selectionEnd;
            linkContext = { start: start, end: end, selected: content.value.slice(start, end), visual: false };
        }
        linkTextInput.value = linkContext.selected || '';
        linkUrlInput.value = '';
        linkError.hidden = true;
        linkUrlInput.removeAttribute('aria-invalid');
        linkConfirmed = false;
        if (typeof linkDialog.showModal === 'function') linkDialog.showModal();
        else linkDialog.setAttribute('open', '');
        linkTextInput.focus();
    }

    function insertLink(url, text) {
        const openTag = '<a href="' + esc(url) + '">';
        const snippet = openTag + esc(text) + '</a>';
        if (linkContext.visual && visual) {
            restoreSelection();
            document.execCommand('insertHTML', false, snippet);
            notifyVisualInput();
            setStatus('Bağlantı eklendi.');
            return;
        }
        content.focus();
        content.setSelectionRange(linkContext.start, linkContext.end);
        content.setRangeText(snippet, linkContext.start, linkContext.end, 'end');
        const caret = linkContext.start + snippet.length;
        content.setSelectionRange(caret, caret);
        content.dispatchEvent(new Event('input', { bubbles: true }));
        setStatus('Bağlantı eklendi.');
    }

    function closeDialog(result) {
        if (typeof linkDialog.close === 'function') linkDialog.close(result);
        else linkDialog.removeAttribute('open');
    }

    if (linkDialog && linkForm) {
        linkForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const url = safeLinkUrl(linkUrlInput.value);
            if (!url) {
                linkError.textContent = 'Geçersiz bağlantı. http(s), mailto, tel veya site içi yol girin.';
                linkError.hidden = false;
                linkUrlInput.setAttribute('aria-invalid', 'true');
                linkUrlInput.setAttribute('aria-describedby', 'link-error');
                linkUrlInput.focus();
                return;
            }
            const text = linkTextInput.value.trim() || linkContext.selected || 'bağlantı metni';
            linkError.hidden = true;
            linkUrlInput.removeAttribute('aria-invalid');
            linkConfirmed = true;
            // Modal diyalog açıkken görsel alan odaklanamaz; önce kapat sonra ekle.
            closeDialog('confirm');
            insertLink(url, text);
        });
        if (linkCancel) linkCancel.addEventListener('click', function () { closeDialog('cancel'); });
        linkDialog.addEventListener('close', function () {
            if (!linkConfirmed && lastFocus && typeof lastFocus.focus === 'function') {
                lastFocus.focus();
            }
            linkConfirmed = false;
        });
    }

    // ---- Editör blokları: galeri, düğme, bilgi kutusu, sütun ----
    let blockContext = { start: 0, end: 0, type: '' };
    let blockLastFocus = null;

    function showBlockError(message) {
        if (!blockError) return;
        blockError.textContent = message;
        blockError.hidden = false;
    }

    function insertBlockSnippet(snippet, selectSubject) {
        if (!content) return;
        if (editorMode === 'visual' && visual) {
            if (blockDialog && blockDialog.open) closeBlockDialog();
            restoreSelection();
            document.execCommand('insertHTML', false, snippet);
            notifyVisualInput();
            return;
        }
        const start = blockContext.start;
        const end = blockContext.end;
        const prefix = start > 0 && content.value.charAt(start - 1) !== '\n' ? '\n' : '';
        const text = prefix + snippet + '\n';
        content.focus();
        content.setSelectionRange(start, end);
        content.setRangeText(text, start, end, 'end');
        if (selectSubject) {
            const idx = text.indexOf(selectSubject);
            if (idx >= 0) {
                const from = start + prefix.length + idx;
                content.setSelectionRange(from, from + selectSubject.length);
            }
        }
        content.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function openBlockDialog(type) {
        if (!content) return;
        if (editorMode === 'visual' && visual) saveSelection();
        const start = editorMode === 'code' ? content.selectionStart : 0;
        const end = editorMode === 'code' ? content.selectionEnd : 0;
        blockContext = { start: start, end: end, type: type };

        if (type === 'columns') {
            const snippet = '<div class="columns">\n<div class="column"><p>Birinci sütun</p></div>\n<div class="column"><p>İkinci sütun</p></div>\n</div>';
            insertBlockSnippet(snippet, 'Birinci sütun');
            setStatus('Sütun bloğu eklendi.');
            return;
        }
        if (!blockDialog || !blockFields) return;

        blockLastFocus = document.activeElement;
        if (blockError) blockError.hidden = true;
        blockFields.textContent = '';
        if (type === 'gallery') {
            if (blockTitle) blockTitle.textContent = 'Galeri ekle';
            if (blockDesc) blockDesc.textContent = 'Her satıra bir görsel adresi yazın (http(s) veya / ile başlayan). Görseller duyarlı bir galeri ızgarasında gösterilir.';
            blockFields.innerHTML = '<label class="field-label" for="block-gallery-urls">Görsel adresleri</label><textarea id="block-gallery-urls" rows="4" placeholder="/uploads/gorsel-1.jpg\n/uploads/gorsel-2.jpg"></textarea><button type="button" id="block-gallery-pick" class="btn btn-ghost btn-sm">Kütüphaneden seç</button>';
        } else if (type === 'button') {
            if (blockTitle) blockTitle.textContent = 'Düğme ekle';
            if (blockDesc) blockDesc.textContent = 'Bağlantılı bir düğme bloğu ekler.';
            blockFields.innerHTML = '<label class="field-label" for="block-button-label">Düğme metni</label><input id="block-button-label" type="text" maxlength="120" placeholder="İletişime geç"><label class="field-label" for="block-button-url">Adres</label><input id="block-button-url" type="text" maxlength="500" placeholder="https://ornek.com veya /iletisim">';
        } else if (type === 'info') {
            if (blockTitle) blockTitle.textContent = 'Bilgi kutusu ekle';
            if (blockDesc) blockDesc.textContent = 'Öne çıkan bir not veya uyarı kutusu ekler.';
            blockFields.innerHTML = '<label class="field-label" for="block-info-title">Başlık (isteğe bağlı)</label><input id="block-info-title" type="text" maxlength="160" placeholder="Bilmeniz gerekenler"><label class="field-label" for="block-info-text">Metin</label><textarea id="block-info-text" rows="3" placeholder="Kısa açıklama"></textarea>';
        } else if (type === 'table') {
            if (blockTitle) blockTitle.textContent = 'Tablo ekle';
            if (blockDesc) blockDesc.textContent = 'Satır ve sütun sayısını girin; ilk satır başlık olur.';
            blockFields.innerHTML = '<label class="field-label" for="block-table-rows">Satır (başlık dahil)</label><input id="block-table-rows" type="number" min="2" max="30" value="3"><label class="field-label" for="block-table-cols">Sütun</label><input id="block-table-cols" type="number" min="1" max="10" value="3">';
        } else if (type === 'video') {
            if (blockTitle) blockTitle.textContent = 'Video ekle';
            if (blockDesc) blockDesc.textContent = 'YouTube, Vimeo, Dailymotion, Twitter veya Instagram gömme adresi girin (https).';
            blockFields.innerHTML = '<label class="field-label" for="block-video-url">Video adresi</label><input id="block-video-url" type="text" inputmode="url" maxlength="500" placeholder="https://www.youtube.com/embed/..."><label class="field-label" for="block-video-title">Başlık (erişilebilirlik)</label><input id="block-video-title" type="text" maxlength="160" placeholder="Video başlığı">';
        } else {
            return;
        }
        if (typeof blockDialog.showModal === 'function') blockDialog.showModal();
        else blockDialog.setAttribute('open', '');
        const first = blockFields.querySelector('input, textarea');
        if (first) first.focus();
    }

    function closeBlockDialog() {
        if (!blockDialog) return;
        if (typeof blockDialog.close === 'function') blockDialog.close();
        else blockDialog.removeAttribute('open');
    }

    if (blockDialog) {
        if (blockCancel) blockCancel.addEventListener('click', closeBlockDialog);
        blockDialog.addEventListener('close', function () {
            if (blockLastFocus && typeof blockLastFocus.focus === 'function') blockLastFocus.focus();
        });
    }

    if (blockForm) {
        blockForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const type = blockContext.type;
            if (type === 'gallery') {
                const field = document.getElementById('block-gallery-urls');
                const urls = (field ? field.value : '').split(/\r?\n/).map(function (line) { return line.trim(); }).filter(function (line) {
                    return line !== '' && /^(https?:\/\/|\/(?!\/))/.test(line);
                });
                if (urls.length === 0) {
                    showBlockError('En az bir geçerli görsel adresi girin.');
                    return;
                }
                const figures = urls.map(function (url, index) {
                    return '<figure class="gallery-item"><img src="' + esc(url) + '" alt="Galeri görseli ' + (index + 1) + '"></figure>';
                });
                insertBlockSnippet('<div class="gallery">\n' + figures.join('\n') + '\n</div>');
                setStatus('Galeri bloğu eklendi.');
            } else if (type === 'button') {
                const labelField = document.getElementById('block-button-label');
                const urlField = document.getElementById('block-button-url');
                const label = (labelField ? labelField.value : '').trim() || 'Düğme';
                const url = (urlField ? urlField.value : '').trim();
                if (!/^(https?:\/\/|mailto:|tel:|\/(?!\/)|#)/.test(url)) {
                    showBlockError('Geçerli bir adres girin (http(s), mailto, tel veya site içi yol).');
                    return;
                }
                insertBlockSnippet('<p class="button-block"><a class="button" href="' + esc(url) + '">' + esc(label) + '</a></p>');
                setStatus('Düğme bloğu eklendi.');
            } else if (type === 'info') {
                const titleField = document.getElementById('block-info-title');
                const textField = document.getElementById('block-info-text');
                const title = (titleField ? titleField.value : '').trim();
                const text = (textField ? textField.value : '').trim();
                if (title === '' && text === '') {
                    showBlockError('Bir başlık veya metin girin.');
                    return;
                }
                insertBlockSnippet('<div class="info-box">' + (title !== '' ? '<strong>' + esc(title) + '</strong>' : '') + (text !== '' ? '<p>' + esc(text) + '</p>' : '') + '</div>');
                setStatus('Bilgi kutusu eklendi.');
            } else if (type === 'table') {
                const rowsField = document.getElementById('block-table-rows');
                const colsField = document.getElementById('block-table-cols');
                const rows = Math.max(2, Math.min(30, parseInt(rowsField ? rowsField.value : '3', 10) || 3));
                const cols = Math.max(1, Math.min(10, parseInt(colsField ? colsField.value : '3', 10) || 3));
                let html = '<table><thead><tr>';
                for (let c = 1; c <= cols; c++) html += '<th>Başlık ' + c + '</th>';
                html += '</tr></thead><tbody>';
                for (let r = 2; r <= rows; r++) {
                    html += '<tr>';
                    for (let c = 1; c <= cols; c++) html += '<td>Hücre</td>';
                    html += '</tr>';
                }
                html += '</tbody></table>';
                insertBlockSnippet(html);
                setStatus('Tablo eklendi.');
            } else if (type === 'video') {
                const urlField = document.getElementById('block-video-url');
                const titleField = document.getElementById('block-video-title');
                let url = (urlField ? urlField.value : '').trim();
                const watch = url.match(/^https?:\/\/(?:www\.|m\.)?youtube\.com\/watch\?(?:.*&)?v=([A-Za-z0-9_-]{6,})/);
                const shortLink = url.match(/^https?:\/\/youtu\.be\/([A-Za-z0-9_-]{6,})/);
                if (watch) url = 'https://www.youtube.com/embed/' + watch[1];
                else if (shortLink) url = 'https://www.youtube.com/embed/' + shortLink[1];
                const allowedHost = /^https:\/\/(www\.youtube\.com|youtube\.com|www\.youtube-nocookie\.com|player\.vimeo\.com|vimeo\.com|www\.dailymotion\.com|platform\.twitter\.com|twitter\.com|www\.instagram\.com)\//i;
                if (!allowedHost.test(url)) {
                    showBlockError('Geçerli bir gömme adresi girin (YouTube, Vimeo, Dailymotion, Twitter veya Instagram).');
                    return;
                }
                const videoTitle = (titleField ? titleField.value : '').trim() || 'Video';
                insertBlockSnippet('<iframe src="' + esc(url) + '" title="' + esc(videoTitle) + '" loading="lazy" allowfullscreen></iframe>');
                setStatus('Video eklendi.');
            }
            closeBlockDialog();
        });
    }

    if (content && toolbar) {
        const buttons = Array.prototype.slice.call(toolbar.querySelectorAll('button'));

        // Araç çubuğu tıklaması görsel düzenleyicideki seçimi kaybetmesin.
        toolbar.addEventListener('mousedown', function (e) {
            if (e.target.closest('button')) e.preventDefault();
        });

        toolbar.addEventListener('click', function (e) {
            const btn = e.target.closest('button');
            if (!btn || !toolbar.contains(btn)) return;
            e.preventDefault();
            if (btn.dataset.wrap) applyFormat({ wrap: btn.dataset.wrap });
            else if (btn.dataset.insert) applyFormat({ insert: btn.dataset.insert });
            else if (btn.dataset.block) openBlockDialog(btn.dataset.block);
            else if (btn.hasAttribute('data-media-picker')) openMediaDialog();
            else if (btn.dataset.cmd) {
                if (editorMode === 'visual' && visual) {
                    restoreSelection();
                    document.execCommand(btn.dataset.cmd, false, null);
                    notifyVisualInput();
                } else if (content) {
                    content.focus();
                }
            }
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

    // Klavye kısayolları: B/I/K içerik alanında; S ve Enter form genelinde.
    function triggerSubmit() {
        const submit = form.querySelector('button[type="submit"]');
        if (submit) submit.click();
    }

    document.addEventListener('keydown', function (e) {
        if (!(e.ctrlKey || e.metaKey) || e.altKey || e.repeat) return;
        const key = e.key.toLowerCase();
        const dialogOpen = (linkDialog && linkDialog.open) || (mediaDialog && mediaDialog.open);
        if (key === 's') {
            e.preventDefault();
            // Diyalog açıkken ana formu tetikleme.
            if (dialogOpen) return;
            triggerSubmit();
            return;
        }
        if (key === 'enter' && form.contains(document.activeElement)) {
            // Diyalog açıkken ana formu tetikleme.
            if (dialogOpen) return;
            e.preventDefault();
            triggerSubmit();
            return;
        }
        const active = document.activeElement;
        if (editorMode === 'visual') {
            if (!visual || !(active === visual || visual.contains(active))) return;
        } else if (active !== content) {
            return;
        }
        if (key === 'b') { e.preventDefault(); applyFormat({ wrap: 'strong' }); }
        else if (key === 'i') { e.preventDefault(); applyFormat({ wrap: 'em' }); }
        else if (key === 'k') { e.preventDefault(); applyFormat({ wrap: 'a' }); }
    });

    // ---- Sürüm geri yükleme ----
    // Gömülü <form> geçerli HTML olmadığından düğme ana formla bağlantılı kalırdı;
    // bunun yerine düz buton + body seviyesinde oluşturulan bağımsız form ile POST edilir.
    document.querySelectorAll('button[data-revision-restore]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (btn.dataset.confirm && !window.confirm(btn.dataset.confirm)) return;
            const target = btn.dataset.revisionRestore;
            if (!target) return;
            const standalone = document.createElement('form');
            standalone.method = 'POST';
            standalone.action = target;
            const token = form.querySelector('input[name="_token"]');
            if (token) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = '_token';
                hidden.value = token.value;
                standalone.appendChild(hidden);
            }
            document.body.appendChild(standalone);
            standalone.submit();
            standalone.remove();
        });
    });

    // ---- Medya kütüphanesi seçim diyalogu ----
    let mediaLastFocus = null;
    let mediaHandled = false;
    let mediaMode = 'insert';
    let mediaCallback = null;
    let mediaSelected = [];
    let mediaLoadSeq = 0;
    let mediaFilterTimer = null;

    function openMediaDialog(mode, callback) {
        if (!mediaDialog) return;
        mediaMode = typeof mode === 'string' ? mode : 'insert';
        mediaCallback = typeof mode === 'function' ? mode : (typeof callback === 'function' ? callback : null);
        if (mediaTitle) {
            mediaTitle.textContent = mediaMode === 'gallery'
                ? 'Galeri için görsel seçin'
                : (mediaMode === 'featured' ? 'Öne çıkan görsel seçin' : 'Medya kütüphanesinden görsel ekle');
        }
        mediaHandled = false;
        mediaLastFocus = document.activeElement;
        mediaSelected = [];
        renderMediaSelected();
        if (typeof mediaDialog.showModal === 'function') mediaDialog.showModal();
        else mediaDialog.setAttribute('open', '');
        if (mediaClose) mediaClose.focus();
        loadMediaList();
    }

    function scheduleMediaReload() {
        if (mediaFilterTimer) clearTimeout(mediaFilterTimer);
        mediaFilterTimer = setTimeout(function () { mediaFilterTimer = null; loadMediaList(); }, 200);
    }

    async function loadMediaList() {
        if (!mediaList) return;
        if (!mediaListUrl) {
            if (mediaState) mediaState.textContent = 'Kütüphane ucu tanımlı değil.';
            return;
        }
        const params = new URLSearchParams();
        if (mediaSearch && mediaSearch.value.trim() !== '') params.set('q', mediaSearch.value.trim());
        if (mediaType && mediaType.value !== '') params.set('type', mediaType.value);
        if (mediaDateFrom && mediaDateFrom.value !== '') params.set('from', mediaDateFrom.value);
        if (mediaDateTo && mediaDateTo.value !== '') params.set('to', mediaDateTo.value);
        const query = params.toString();
        const seq = ++mediaLoadSeq;
        if (mediaState) mediaState.textContent = 'Görseller yükleniyor…';
        try {
            const r = await fetch(mediaListUrl + (query !== '' ? '?' + query : ''), { credentials: 'same-origin' });
            if (!r.ok) throw new Error('HTTP ' + r.status);
            const data = await r.json();
            if (seq !== mediaLoadSeq || !mediaDialog || !mediaDialog.open) return;
            const items = Array.isArray(data.items) ? data.items : [];
            mediaList.textContent = '';
            if (items.length === 0) {
                if (mediaState) {
                    mediaState.textContent = (mediaSearch && mediaSearch.value.trim() !== '') || (mediaType && mediaType.value !== '')
                        || (mediaDateFrom && mediaDateFrom.value !== '') || (mediaDateTo && mediaDateTo.value !== '')
                        ? 'Bu filtreye uyan görsel yok.' : 'Kütüphanede görsel yok. Sürükle-bırak ile yükleyin.';
                }
                return;
            }
            if (mediaState) mediaState.textContent = '';
            items.forEach(function (item) {
                const card = document.createElement('div');
                card.className = 'media-item';
                card.dataset.path = String(item.path || '');
                const img = document.createElement('img');
                img.src = item.thumb || item.url;
                img.alt = 'Önizleme: ' + (item.name || '');
                img.loading = 'lazy';
                img.addEventListener('error', function () {
                    if (item.url && img.src !== item.url) img.src = item.url;
                });
                img.addEventListener('click', function () {
                    const check = card.querySelector('.media-item-check');
                    if (check) {
                        check.checked = !check.checked;
                        toggleMediaSelected(item, check.checked);
                    }
                });
                const caption = document.createElement('span');
                caption.className = 'media-item-name';
                caption.textContent = String(item.name || '').slice(0, 24);
                const pick = document.createElement('label');
                pick.className = 'media-item-pick';
                const check = document.createElement('input');
                check.type = 'checkbox';
                check.className = 'media-item-check';
                check.checked = mediaSelected.some(function (selected) { return selected.path === item.path; });
                check.addEventListener('change', function () { toggleMediaSelected(item, check.checked); });
                pick.appendChild(check);
                pick.appendChild(document.createTextNode(' Seç'));
                const actions = document.createElement('div');
                actions.className = 'media-item-actions';
                const insertBtn = document.createElement('button');
                insertBtn.type = 'button';
                insertBtn.className = 'table-action';
                insertBtn.textContent = 'İçeriğe ekle';
                insertBtn.addEventListener('click', function () { insertMediaItem(item); });
                insertBtn.setAttribute('aria-label', 'İçeriğe ekle: ' + (item.name || item.path));
                const featBtn = document.createElement('button');
                featBtn.type = 'button';
                featBtn.className = 'table-action';
                featBtn.textContent = 'Öne çıkan yap';
                featBtn.addEventListener('click', function () { setFeaturedMedia(item); });
                featBtn.setAttribute('aria-label', 'Öne çıkan yap: ' + (item.name || item.path));
                actions.appendChild(insertBtn);
                actions.appendChild(featBtn);
                card.appendChild(img);
                card.appendChild(caption);
                card.appendChild(pick);
                card.appendChild(actions);
                mediaList.appendChild(card);
            });
        } catch (err) {
            if (seq !== mediaLoadSeq) return;
            if (mediaState) mediaState.textContent = 'Kütüphane listelenemedi: ' + err.message;
        }
    }

    function syncMediaChecks() {
        if (!mediaList) return;
        mediaList.querySelectorAll('.media-item').forEach(function (card) {
            const check = card.querySelector('.media-item-check');
            if (!check) return;
            check.checked = mediaSelected.some(function (selected) { return selected.path === card.dataset.path; });
        });
    }

    function toggleMediaSelected(item, checked) {
        if (mediaMode === 'featured') {
            mediaSelected = checked ? [item] : [];
        } else if (checked) {
            if (!mediaSelected.some(function (selected) { return selected.path === item.path; })) {
                mediaSelected.push(item);
            }
        } else {
            mediaSelected = mediaSelected.filter(function (selected) { return selected.path !== item.path; });
        }
        renderMediaSelected();
        syncMediaChecks();
    }

    function moveMediaSelected(from, to) {
        if (from < 0 || to < 0 || from >= mediaSelected.length || to >= mediaSelected.length || from === to) return;
        const moved = mediaSelected.splice(from, 1)[0];
        mediaSelected.splice(to, 0, moved);
        renderMediaSelected();
        syncMediaChecks();
    }

    function renderMediaSelected() {
        if (mediaSelectedEl) {
            mediaSelectedEl.textContent = '';
            mediaSelected.forEach(function (item, index) {
                const li = document.createElement('li');
                li.className = 'media-selected-item';
                li.draggable = true;
                li.dataset.path = String(item.path || '');
                li.addEventListener('dragstart', function (event) {
                    if (event.dataTransfer) {
                        event.dataTransfer.effectAllowed = 'move';
                        event.dataTransfer.setData('text/plain', String(item.path || ''));
                    }
                    li.classList.add('dragging');
                });
                li.addEventListener('dragend', function () { li.classList.remove('dragging'); });
                li.addEventListener('dragover', function (event) { event.preventDefault(); });
                li.addEventListener('drop', function (event) {
                    event.preventDefault();
                    const fromPath = event.dataTransfer ? event.dataTransfer.getData('text/plain') : '';
                    const fromIndex = mediaSelected.findIndex(function (selected) { return selected.path === fromPath; });
                    if (fromIndex >= 0) moveMediaSelected(fromIndex, index);
                });
                const order = document.createElement('span');
                order.className = 'media-selected-name';
                order.textContent = (index + 1) + '. ' + (item.name || item.path);
                const controls = document.createElement('span');
                controls.className = 'media-selected-controls';
                const up = document.createElement('button');
                up.type = 'button';
                up.className = 'table-action';
                up.textContent = 'Yukarı';
                up.setAttribute('aria-label', (item.name || item.path) + ' yukarı taşı');
                up.disabled = index === 0;
                up.addEventListener('click', function () { moveMediaSelected(index, index - 1); });
                const down = document.createElement('button');
                down.type = 'button';
                down.className = 'table-action';
                down.textContent = 'Aşağı';
                down.setAttribute('aria-label', (item.name || item.path) + ' aşağı taşı');
                down.disabled = index === mediaSelected.length - 1;
                down.addEventListener('click', function () { moveMediaSelected(index, index + 1); });
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'table-action danger';
                remove.textContent = 'Kaldır';
                remove.setAttribute('aria-label', (item.name || item.path) + ' seçimden kaldır');
                remove.addEventListener('click', function () {
                    mediaSelected = mediaSelected.filter(function (selected) { return selected.path !== item.path; });
                    renderMediaSelected();
                    syncMediaChecks();
                });
                controls.appendChild(up);
                controls.appendChild(down);
                controls.appendChild(remove);
                li.appendChild(order);
                li.appendChild(controls);
                mediaSelectedEl.appendChild(li);
            });
        }
        if (mediaSelectedWrap) mediaSelectedWrap.hidden = mediaSelected.length === 0;
        if (mediaConfirm) {
            mediaConfirm.hidden = mediaSelected.length === 0;
            mediaConfirm.disabled = mediaSelected.length === 0;
            mediaConfirm.textContent = mediaMode === 'gallery'
                ? 'Galeriye ekle (' + mediaSelected.length + ')'
                : (mediaMode === 'featured' ? 'Öne çıkan yap (' + mediaSelected.length + ')' : 'Seçilenleri ekle (' + mediaSelected.length + ')');
        }
    }

    function insertMediaItem(item, keepOpen) {
        if (!content) return;
        const snippet = '<p><img src="' + esc(item.path) + '" alt="' + esc(item.alt || '') + '"></p>';
        if (editorMode === 'visual' && visual) {
            insertVisualHtml(snippet);
            if (keepOpen) return;
            setStatus('Görsel içeriğe eklendi: ' + item.path);
            closeMediaDialog();
            return;
        }
        const textSnippet = '\n' + snippet + '\n';
        const pos = content.selectionEnd ?? content.value.length;
        content.focus();
        content.setRangeText(textSnippet, pos, pos, 'end');
        content.dispatchEvent(new Event('input', { bubbles: true }));
        if (keepOpen) return;
        setStatus('Görsel içeriğe eklendi: ' + item.path);
        closeMediaDialog();
    }

    function setFeaturedMedia(item) {
        fillFeatured(item.path, item.url);
        setStatus('Öne çıkan görsel seçildi: ' + item.path);
        closeMediaDialog();
    }

    function closeMediaDialog() {
        if (!mediaDialog) return;
        if (typeof mediaDialog.close === 'function') mediaDialog.close();
        else mediaDialog.removeAttribute('open');
    }

    if (mediaDialog) {
        if (mediaClose) mediaClose.addEventListener('click', function () { mediaHandled = true; closeMediaDialog(); });
        mediaDialog.addEventListener('close', function () {
            if (!mediaHandled && mediaLastFocus && typeof mediaLastFocus.focus === 'function') {
                mediaLastFocus.focus();
            }
            mediaHandled = false;
        });
        [mediaSearch, mediaType, mediaDateFrom, mediaDateTo].forEach(function (el) {
            if (!el) return;
            el.addEventListener('input', scheduleMediaReload);
            el.addEventListener('change', scheduleMediaReload);
        });
        if (mediaConfirm) {
            mediaConfirm.addEventListener('click', function () {
                if (mediaSelected.length === 0) return;
                const chosen = mediaSelected.slice();
                if (mediaMode === 'gallery') {
                    const paths = chosen.map(function (item) { return String(item.path || ''); });
                    if (mediaCallback) {
                        mediaCallback(paths);
                    } else {
                        const field = document.getElementById('block-gallery-urls');
                        if (field) field.value = paths.join('\n');
                    }
                    setStatus(paths.length + ' görsel galeriye seçildi.');
                    closeMediaDialog();
                    return;
                }
                if (mediaMode === 'featured') {
                    setFeaturedMedia(chosen[0]);
                    return;
                }
                if (mediaCallback) {
                    mediaCallback(chosen);
                    closeMediaDialog();
                    return;
                }
                if (editorMode === 'visual' && visual) {
                    const html = chosen.map(function (item) {
                        return '<p><img src="' + esc(item.path) + '" alt="' + esc(item.alt || '') + '"></p>';
                    }).join('');
                    insertVisualHtml(html);
                } else if (content) {
                    const text = chosen.map(function (item) {
                        return '<p><img src="' + esc(item.path) + '" alt="' + esc(item.alt || '') + '"></p>';
                    }).join('\n');
                    const pos = content.selectionEnd ?? content.value.length;
                    content.focus();
                    content.setRangeText('\n' + text + '\n', pos, pos, 'end');
                    content.dispatchEvent(new Event('input', { bubbles: true }));
                }
                setStatus(chosen.length + ' görsel içeriğe eklendi.');
                closeMediaDialog();
            });
        }
    }

    const featuredPick = document.getElementById('featured-pick');
    if (featuredPick) {
        featuredPick.addEventListener('click', function () { openMediaDialog('featured'); });
    }
    if (blockFields) {
        blockFields.addEventListener('click', function (event) {
            const target = event.target instanceof Element ? event.target.closest('#block-gallery-pick') : null;
            if (!target) return;
            openMediaDialog('gallery', function (paths) {
                const field = document.getElementById('block-gallery-urls');
                if (field) {
                    field.value = paths.join('\n');
                    field.focus();
                }
            });
        });
    }

    // ---- Başlıktan otomatik slug üretimi (kullanıcı elle değiştirmedikçe) ----
    const titleInput = document.querySelector('[data-slug-source]');
    const slugInput = document.querySelector('[data-slug-target]');
    if (titleInput && slugInput) {
        let manuallyEdited = slugInput.value.trim() !== '';
        slugInput.addEventListener('input', function () {
            manuallyEdited = slugInput.value.trim() !== '';
        });
        titleInput.addEventListener('input', function () {
            if (manuallyEdited) return;
            slugInput.placeholder = slugify(titleInput.value);
        });
    }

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

    form.addEventListener('submit', function (event) {
        if (editorMode === 'visual' && visual && content && visualDirty) {
            content.value = visual.innerHTML.trim();
        }
        if (content && content.value.trim() === '') {
            event.preventDefault();
            setStatus('İçerik boş olamaz. Lütfen bir şeyler yazın.');
            if (editorMode === 'visual' && visual) visual.focus();
            else if (content) content.focus();
            return;
        }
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
            if (visual && content) { visual.innerHTML = content.value; visualDirty = false; }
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

    // ---- Sürükle-bırak görsel yükleme (ilerleme durumu ile) ----
    const allowedImageTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    function isAllowedImage(file) {
        return allowedImageTypes.indexOf(file.type) !== -1 && file.size <= 5 * 1024 * 1024;
    }

    function showProgress(pct) {
        if (!progress || !progressbar) return;
        progress.hidden = false;
        const p = Math.max(0, Math.min(100, Math.round(pct)));
        progressbar.style.width = p + '%';
        progressbar.setAttribute('aria-valuenow', String(p));
        if (progressText) progressText.textContent = 'Görsel yükleniyor, yüzde ' + p;
    }

    function hideProgress() {
        if (!progress) return;
        progress.hidden = true;
    }

    function uploadImage(file) {
        return new Promise(function (resolve, reject) {
            if (!uploadUrl) { reject('Yükleme ucu tanımlı değil.'); return; }
            const fd = new FormData();
            fd.append('featured_image', file);
            fd.append('_token', val('_token'));
            const xhr = new XMLHttpRequest();
            showProgress(0);
            xhr.open('POST', uploadUrl, true);
            xhr.upload.addEventListener('progress', function (ev) {
                if (ev.lengthComputable) showProgress((ev.loaded / ev.total) * 100);
            });
            xhr.addEventListener('load', function () {
                hideProgress();
                let data = { ok: false };
                try { data = JSON.parse(xhr.responseText); } catch (err) {}
                if (xhr.status >= 200 && xhr.status < 300 && data.ok) resolve(data);
                else reject(data.error || 'Yükleme başarısız (' + xhr.status + ').');
            });
            xhr.addEventListener('error', function () { hideProgress(); reject('Yükleme sırasında ağ hatası.'); });
            xhr.addEventListener('abort', function () { hideProgress(); reject('Yükleme iptal edildi.'); });
            xhr.send(fd);
        });
    }

    function hasFiles(e) {
        return Array.prototype.some.call(e.dataTransfer ? e.dataTransfer.types : [], function (t) { return t === 'Files'; });
    }

    function attachDrop(zone, onFile) {
        if (!zone) return;
        ['dragenter', 'dragover'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) {
                if (!hasFiles(e)) return;
                e.preventDefault();
                zone.classList.add('drag-over');
            });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) {
                e.preventDefault();
                zone.classList.remove('drag-over');
            });
        });
        zone.addEventListener('drop', function (e) {
            const files = e.dataTransfer ? e.dataTransfer.files : null;
            const file = files && files.length ? files[0] : null;
            if (file) onFile(file);
        });
    }

    // İçerik alanına bırakılan görsel: yükle ve <img> olarak metne ekle.
    attachDrop(content, function (file) {
        if (!isAllowedImage(file)) { setStatus('Desteklenmeyen görsel türü ya da 5 MB sınırı aşıldı.'); return; }
        setStatus('Görsel yükleniyor…');
        uploadImage(file).then(function (data) {
            const snippet = '\n<p><img src="' + esc(data.path) + '" alt=""></p>\n';
            const pos = content.selectionEnd ?? content.value.length;
            content.focus();
            content.setRangeText(snippet, pos, pos, 'end');
            content.dispatchEvent(new Event('input', { bubbles: true }));
            setStatus('Görsel yüklendi ve içeriğe eklendi: ' + data.path);
        }).catch(function (err) {
            setStatus('Görsel yüklenemedi: ' + err);
        });
    });

    // Görsel düzenleyiciye bırakılan görsel: yükle ve <img> olarak ekle.
    attachDrop(visual, function (file) {
        if (!isAllowedImage(file)) { setStatus('Desteklenmeyen görsel türü ya da 5 MB sınırı aşıldı.'); return; }
        setStatus('Görsel yükleniyor…');
        uploadImage(file).then(function (data) {
            const snippet = '<p><img src="' + esc(data.path) + '" alt=""></p>';
            if (editorMode === 'visual' && visual) {
                insertVisualHtml(snippet);
            } else if (content) {
                const pos = content.selectionEnd ?? content.value.length;
                content.focus();
                content.setRangeText('\n' + snippet + '\n', pos, pos, 'end');
                content.dispatchEvent(new Event('input', { bubbles: true }));
            }
            setStatus('Görsel yüklendi ve içeriğe eklendi: ' + data.path);
        }).catch(function (err) {
            setStatus('Görsel yüklenemedi: ' + err);
        });
    });

    // Öne çıkan görsel alanına değer + önizleme yazar (sürükleme ve kütüphane seçim ortak kullanır).
    function fillFeatured(path, url) {
        const urlInput = document.getElementById('featured_image_url');
        if (urlInput) urlInput.value = path;
        let preview = document.getElementById('featured-preview');
        if (!preview && featuredDrop) {
            preview = document.createElement('img');
            preview.id = 'featured-preview';
            preview.className = 'image-preview';
            preview.alt = 'Öne çıkan görsel önizlemesi';
            featuredDrop.insertBefore(preview, featuredDrop.firstChild);
        }
        if (preview) preview.src = url || (window.location.origin + path);
        form.dispatchEvent(new Event('input', { bubbles: true }));
    }

    // Öne çıkan görsel paneline bırakılan görsel: yükle ve URL alanına yaz.
    attachDrop(featuredDrop, function (file) {
        if (!isAllowedImage(file)) { setStatus('Desteklenmeyen görsel türü ya da 5 MB sınırı aşıldı.'); return; }
        setStatus('Öne çıkan görsel yükleniyor…');
        uploadImage(file).then(function (data) {
            fillFeatured(data.path, data.url);
            setStatus('Öne çıkan görsel yüklendi: ' + data.path);
        }).catch(function (err) {
            setStatus('Öne çıkan görsel yüklenemedi: ' + err);
        });
    });

        // ---- Yayın durumu özet satırı ----
    function updatePublishSummary() {
        if (!publishSummary || !statusSelect) return;
        const status = statusSelect.value;
        const scheduled = scheduleInput ? scheduleInput.value : '';
        const publishBar = publishSummary.closest('.publish-bar');
        let state = 'draft';
        if (status === 'pending' || (status === 'published' && !isEditor)) {
            state = 'pending';
            publishSummary.textContent = status === 'pending'
                ? 'Editör onayı bekliyor; yayına alınması için editörün onaylaması gerekir.'
                : 'Editör onayına gönderilecek; onaylandığında yayına girer.';
        } else if (status === 'published') {
            if (scheduled) {
                const t = new Date(scheduled);
                if (isNaN(t.getTime())) {
                    state = 'published';
                    publishSummary.textContent = 'Yayında (geçersiz tarih; derhal yayına girer).';
                } else if (t.getTime() > Date.now()) {
                    state = 'scheduled';
                    publishSummary.textContent = t.toLocaleString() + ' tarihinde otomatik yayına girecek.';
                } else {
                    state = 'published';
                    publishSummary.textContent = 'Yayında (geçmiş tarih; derhal yayında).';
                }
            } else {
                state = 'published';
                publishSummary.textContent = 'Kaydedildiğinde hemen yayına girecek.';
            }
        } else {
            publishSummary.textContent = 'Taslak olarak kaydedilecek, yayına girmeyecek.';
        }
        if (publishBar) publishBar.setAttribute('data-state', state);
    }
    if (statusSelect) {
        statusSelect.addEventListener('change', updatePublishSummary);
        if (scheduleInput) scheduleInput.addEventListener('change', updatePublishSummary);
    }
    updatePublishSummary();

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
        updateWordCount();
    }

    function updateWordCount() {
        const el = document.getElementById('content-wordcount');
        if (!el || !content) return;
        const text = String(content.value).replace(/<[^>]*>/g, ' ').trim();
        const words = text === '' ? 0 : text.split(/\s+/).length;
        const minutes = words === 0 ? 0 : Math.max(1, Math.ceil(words / 200));
        el.textContent = words + ' kelime · ~' + minutes + ' dk okuma';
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
