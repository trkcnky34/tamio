(function () {
    'use strict';

    // AdSense birimlerini başlat (CSP uyumlu, satır içi betik yok).
    var slots = document.querySelectorAll('ins.adsbygoogle');
    if (slots.length > 0) {
        window.adsbygoogle = window.adsbygoogle || [];
        slots.forEach(function () {
            try {
                window.adsbygoogle.push({});
            } catch (error) {
                // Reklam engelleyici veya ağ hatasında sayfayı bozma.
            }
        });
    }

    // Mobil üst menü açılır/kapanır.
    var navToggle = document.getElementById('site-nav-toggle');
    var siteNav = document.getElementById('site-nav');
    if (navToggle && siteNav) {
        navToggle.addEventListener('click', function () {
            var open = siteNav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && siteNav.classList.contains('is-open')) {
                siteNav.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
                navToggle.focus();
            }
        });
    }

    var LIST_KEY = 'tamio_reading_list';
    var FONT_KEY = 'tamio_font_scale';

    function readList() {
        try {
            var raw = localStorage.getItem(LIST_KEY);
            if (!raw) return [];
            var parsed = JSON.parse(raw);
            if (!Array.isArray(parsed)) return [];
            return parsed.filter(function (item) {
                return item && typeof item.slug === 'string';
            });
        } catch (e) {
            return [];
        }
    }

    function writeList(list) {
        try {
            localStorage.setItem(LIST_KEY, JSON.stringify(list.slice(0, 20)));
        } catch (e) {
            // Depolama dolu veya erişilemezse sessizce geç.
        }
        window.dispatchEvent(new Event('tamio:reading-list'));
    }

    function isBookmarked(slug) {
        return readList().some(function (item) { return item.slug === slug; });
    }

    function toggleBookmark(item) {
        var list = readList();
        var index = list.findIndex(function (entry) { return entry.slug === item.slug; });
        if (index >= 0) {
            list.splice(index, 1);
        } else {
            list.unshift(item);
        }
        writeList(list);
        return index < 0;
    }

    function applyFont(scale) {
        if (scale !== 'sm' && scale !== 'md' && scale !== 'lg') {
            scale = 'md';
        }
        document.documentElement.setAttribute('data-reader-font', scale);
        try {
            localStorage.setItem(FONT_KEY, scale);
        } catch (e) {
            // Yoksay.
        }
        document.querySelectorAll('.reader-size').forEach(function (button) {
            var active = button.getAttribute('data-size') === scale;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    function syncBookmarkButtons() {
        document.querySelectorAll('.reader-bookmark').forEach(function (button) {
            var slug = button.getAttribute('data-slug');
            var saved = isBookmarked(slug);
            button.classList.toggle('active', saved);
            button.setAttribute('aria-pressed', saved ? 'true' : 'false');
            button.textContent = saved ? 'Okuma listesinden çıkar' : 'Okuma listesine ekle';
        });
    }

    document.querySelectorAll('.reader-bookmark').forEach(function (button) {
        button.addEventListener('click', function () {
            var item = {
                slug: button.getAttribute('data-slug'),
                title: button.getAttribute('data-title'),
                url: button.getAttribute('data-url')
            };
            var saved = toggleBookmark(item);
            button.classList.toggle('active', saved);
            button.setAttribute('aria-pressed', saved ? 'true' : 'false');
            button.textContent = saved ? 'Okuma listesinden çıkar' : 'Okuma listesine ekle';
            updateCount();
            renderDrawer();
        });
    });

    document.querySelectorAll('.reader-size').forEach(function (button) {
        button.addEventListener('click', function () {
            applyFont(button.getAttribute('data-size'));
        });
    });

    var trigger = document.getElementById('reading-list-trigger');
    var drawer = document.getElementById('reading-list-drawer');
    var backdrop = document.getElementById('reading-list-backdrop');
    var closeButton = document.getElementById('reading-list-close');
    var bodyEl = document.getElementById('reading-list-body');
    var countEl = document.getElementById('reading-list-count');

    function updateCount() {
        if (!countEl) return;
        var count = readList().length;
        if (count > 0) {
            countEl.textContent = String(count);
            countEl.hidden = false;
        } else {
            countEl.hidden = true;
        }
    }

    function renderDrawer() {
        if (!bodyEl) return;
        var list = readList();
        if (list.length === 0) {
            bodyEl.innerHTML = '<p class="muted">Okuma listesi boş.</p>';
            return;
        }
        var ul = document.createElement('ul');
        ul.className = 'reading-list-items';
        list.forEach(function (item) {
            var li = document.createElement('li');
            li.className = 'reading-list-item';

            var link = document.createElement('a');
            link.href = item.url || '#';
            link.textContent = item.title || item.slug;
            li.appendChild(link);

            var meta = document.createElement('div');
            meta.className = 'reading-list-meta';
            meta.textContent = item.slug;
            li.appendChild(meta);

            var removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'reading-list-remove';
            removeButton.textContent = 'Kaldır';
            removeButton.addEventListener('click', function () {
                toggleBookmark(item);
                renderDrawer();
                syncBookmarkButtons();
                updateCount();
            });
            li.appendChild(removeButton);

            ul.appendChild(li);
        });
        bodyEl.innerHTML = '';
        bodyEl.appendChild(ul);
    }

    function openDrawer() {
        if (!drawer || !backdrop) return;
        drawer.hidden = false;
        backdrop.hidden = false;
        document.body.style.overflow = 'hidden';
        if (trigger) trigger.setAttribute('aria-expanded', 'true');
        renderDrawer();
    }

    function closeDrawer() {
        if (!drawer || !backdrop) return;
        drawer.hidden = true;
        backdrop.hidden = true;
        document.body.style.overflow = '';
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
    }

    if (trigger) trigger.addEventListener('click', openDrawer);
    if (closeButton) closeButton.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeDrawer();
    });

    window.addEventListener('tamio:reading-list', function () {
        updateCount();
        if (drawer && !drawer.hidden) renderDrawer();
        syncBookmarkButtons();
    });

    try {
        applyFont(localStorage.getItem(FONT_KEY) || 'md');
    } catch (e) {
        applyFont('md');
    }
    syncBookmarkButtons();
    updateCount();
})();