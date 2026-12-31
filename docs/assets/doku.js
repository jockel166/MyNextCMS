/* MyNextCMS 1.0 – Online-Handbuch Interaktionen (Hell/Dunkel, Volltextsuche, AddOn-Filter & Mobile-TOC) */
(function () {
    'use strict';

    var html = document.documentElement;
    var modeBtn = document.getElementById('dModeBtn');
    var storageKey = 'mnc_doku_mode';

    function applyMode(mode) {
        var m = mode === 'light' ? 'light' : 'dark';
        html.setAttribute('data-mode', m);
        if (modeBtn) {
            modeBtn.innerHTML = m === 'dark' ? '&#9728; Hell' : '&#9790; Dunkel';
        }
    }

    try {
        var saved = window.localStorage.getItem(storageKey);
        if (saved === 'light' || saved === 'dark') {
            applyMode(saved);
        } else {
            applyMode('dark');
        }
    } catch (e) {
        applyMode('dark');
    }

    if (modeBtn) {
        modeBtn.addEventListener('click', function () {
            var next = (html.getAttribute('data-mode') || 'dark') === 'dark' ? 'light' : 'dark';
            applyMode(next);
            try { window.localStorage.setItem(storageKey, next); } catch (e) {}
        });
    }

    // Mobiles Inhaltsverzeichnis auf-/zuklappen
    var tocBtn = document.getElementById('dMobTocBtn');
    var sidebar = document.getElementById('dSidebar');
    if (tocBtn && sidebar) {
        tocBtn.addEventListener('click', function () {
            sidebar.classList.toggle('is-open');
        });
        sidebar.querySelectorAll('.d-toc a').forEach(function (a) {
            a.addEventListener('click', function () {
                if (window.innerWidth <= 960) {
                    sidebar.classList.remove('is-open');
                }
            });
        });
    }

    // Volltextsuche über alle Handbuch-Kapitel
    var searchInput = document.getElementById('dSearchInput');
    var searchMeta = document.getElementById('dSearchMeta');
    var sections = Array.prototype.slice.call(document.querySelectorAll('.d-section'));
    if (searchInput && sections.length) {
        searchInput.addEventListener('input', function () {
            var q = searchInput.value.trim().toLowerCase();
            if (!q) {
                sections.forEach(function (s) { s.classList.remove('is-hidden'); });
                if (searchMeta) { searchMeta.textContent = ''; }
                return;
            }
            var hits = 0;
            sections.forEach(function (s) {
                var txt = (s.textContent || '').toLowerCase();
                var match = txt.indexOf(q) !== -1;
                s.classList.toggle('is-hidden', !match);
                if (match) { hits++; }
            });
            if (searchMeta) {
                searchMeta.textContent = hits === 0
                    ? 'Keine Treffer für „' + searchInput.value.trim() + '“.'
                    : hits + ' von ' + sections.length + ' Kapiteln enthalten Treffer.';
            }
        });
    }

    // AddOn-Tabellenfilter
    var addonInput = document.getElementById('dAddonFilter');
    var addonRows = Array.prototype.slice.call(document.querySelectorAll('#dAddonTable tbody tr'));
    if (addonInput && addonRows.length) {
        addonInput.addEventListener('input', function () {
            var q = addonInput.value.trim().toLowerCase();
            addonRows.forEach(function (row) {
                var match = !q || (row.textContent || '').toLowerCase().indexOf(q) !== -1;
                row.style.display = match ? '' : 'none';
            });
        });
    }

    // Scroll-Spy für aktives Kapitel in der Sidebar
    var tocLinks = Array.prototype.slice.call(document.querySelectorAll('.d-toc a'));
    if ('IntersectionObserver' in window && tocLinks.length && sections.length) {
        var linkById = {};
        tocLinks.forEach(function (a) {
            var href = a.getAttribute('href') || '';
            if (href.charAt(0) === '#') {
                linkById[href.slice(1)] = a;
            }
        });
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting && linkById[entry.target.id]) {
                    tocLinks.forEach(function (l) { l.classList.remove('is-active'); });
                    linkById[entry.target.id].classList.add('is-active');
                }
            });
        }, { rootMargin: '-18% 0px -70% 0px' });
        sections.forEach(function (s) { if (s.id) { io.observe(s); } });
    }

    // Lokale Klick-Lightbox für Handbuch-Screenshots (0 CDNs)
    var shotLinks = Array.prototype.slice.call(document.querySelectorAll('[data-d-lightbox="1"]'));
    if (shotLinks.length) {
        var lb = document.createElement('div');
        lb.className = 'd-lightbox';
        lb.innerHTML = '<button type="button" class="d-lightbox-close" aria-label="Schließen">&times;</button>'
            + '<div class="d-lightbox-box"><img src="" alt=""><div class="d-lightbox-cap"></div></div>';
        document.body.appendChild(lb);
        var lbImg = lb.querySelector('img');
        var lbCap = lb.querySelector('.d-lightbox-cap');
        var lbClose = lb.querySelector('.d-lightbox-close');
        function closeLb() { lb.classList.remove('is-open'); }
        lb.addEventListener('click', function (ev) { if (ev.target === lb || ev.target === lbClose) { closeLb(); } });
        document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { closeLb(); } });
        shotLinks.forEach(function (a) {
            a.addEventListener('click', function (ev) {
                ev.preventDefault();
                lbImg.src = a.getAttribute('href') || '';
                lbImg.alt = a.getAttribute('title') || '';
                lbCap.textContent = a.getAttribute('title') || '';
                lb.classList.add('is-open');
            });
        });
    }
})();
