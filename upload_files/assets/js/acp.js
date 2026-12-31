/* MyNextCMS 1.0 – ACP Vanilla-JS (klappbare Akkordeon-Navigation, Live-Filter, Mobil-Drawer, Color-Sync) */
(function () {
    'use strict';

    var STORAGE_KEY = 'mnc_acp_open_groups_v2';

    function loadOpenGroups() {
        try {
            var raw = window.localStorage.getItem(STORAGE_KEY);
            return raw ? JSON.parse(raw) : {};
        } catch (e) {
            return {};
        }
    }

    function saveOpenGroups(state) {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
        } catch (e) {
            // Ignorieren im Private-Mode
        }
    }

    var openState = loadOpenGroups();
    var groups = document.querySelectorAll('.mnc-acp-group[data-group]');
    groups.forEach(function (group) {
        var key = group.getAttribute('data-group');
        var hasActive = group.querySelector('a.is-active') !== null;

        // Standard: nur aktive Gruppe (oder explizit geöffnete) offen halten -> kein endloses Scrollen!
        if (hasActive || openState[key] === true) {
            group.classList.remove('is-collapsed');
        } else {
            group.classList.add('is-collapsed');
        }

        var btn = group.querySelector('.mnc-acp-group-toggle');
        if (btn) {
            btn.addEventListener('click', function () {
                var isNowCollapsed = group.classList.toggle('is-collapsed');
                openState[key] = !isNowCollapsed;
                saveOpenGroups(openState);
            });
        }
    });

    // Alle Gruppen auf-/zuklappen
    var toggleAllBtn = document.getElementById('mncAcpToggleAll');
    if (toggleAllBtn) {
        toggleAllBtn.addEventListener('click', function () {
            var anyCollapsed = false;
            groups.forEach(function (g) {
                if (g.classList.contains('is-collapsed')) {
                    anyCollapsed = true;
                }
            });
            groups.forEach(function (g) {
                var key = g.getAttribute('data-group');
                if (anyCollapsed) {
                    g.classList.remove('is-collapsed');
                    openState[key] = true;
                } else {
                    g.classList.add('is-collapsed');
                    openState[key] = false;
                }
            });
            saveOpenGroups(openState);
        });
    }

    // Live-Filter für ACP-Menü
    var filterInput = document.getElementById('mncAcpNavFilter');
    if (filterInput) {
        filterInput.addEventListener('input', function () {
            var q = filterInput.value.trim().toLowerCase();
            groups.forEach(function (group) {
                var key = group.getAttribute('data-group');
                var items = group.querySelectorAll('.mnc-acp-group-list li');
                var matches = 0;
                items.forEach(function (li) {
                    var txt = (li.textContent || '').toLowerCase();
                    var ok = q === '' || txt.indexOf(q) !== -1;
                    li.style.display = ok ? '' : 'none';
                    if (ok) {
                        matches++;
                    }
                });
                if (q === '') {
                    group.style.display = '';
                    var hasActive = group.querySelector('a.is-active') !== null;
                    if (hasActive || openState[key] === true) {
                        group.classList.remove('is-collapsed');
                    } else {
                        group.classList.add('is-collapsed');
                    }
                } else {
                    group.style.display = matches > 0 ? '' : 'none';
                    group.classList.remove('is-collapsed');
                }
            });
        });
    }

    // Mobiler Sidebar-Drawer (inkl. Schließen bei Außenklick & ESC)
    var menuToggle = document.getElementById('mncAcpMenuToggle');
    var sidebar = document.getElementById('mncAcpSidebar');
    if (menuToggle && sidebar) {
        function closeSidebar() {
            sidebar.classList.remove('is-open');
            menuToggle.setAttribute('aria-expanded', 'false');
        }
        menuToggle.addEventListener('click', function (ev) {
            ev.stopPropagation();
            var open = sidebar.classList.toggle('is-open');
            menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (ev) {
            if (!sidebar.classList.contains('is-open')) {
                return;
            }
            if (ev.target && (sidebar.contains(ev.target) || menuToggle.contains(ev.target))) {
                return;
            }
            closeSidebar();
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && sidebar.classList.contains('is-open')) {
                closeSidebar();
            }
        });
    }

    // Color-Picker <-> Hex-Input Synchronisation für Rollen-Statusfarben
    document.querySelectorAll('.mnc-color-input').forEach(function (wrap) {
        var picker = wrap.querySelector('input[type="color"]');
        var text = wrap.querySelector('input[type="text"]');
        if (!picker || !text) {
            return;
        }
        picker.addEventListener('input', function () {
            text.value = picker.value.replace(/^#/, '');
        });
        text.addEventListener('input', function () {
            var clean = text.value.trim().replace(/^#/, '');
            if (/^[0-9a-fA-F]{6}$/.test(clean)) {
                picker.value = '#' + clean;
            }
        });
    });

    // Globale ACP-Lightbox für [data-mnc-lightbox="1"] (z. B. [IMGLIGHT]/[img] in Live-Vorschau) & [data-mnc-acp-preview="1"]
    function openAcpLightbox(src, caption) {
        if (!src) {
            return;
        }
        var existing = document.querySelector('.mnc-lightbox');
        if (existing && existing.parentNode) {
            existing.parentNode.removeChild(existing);
        }

        var prevOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        var overlay = document.createElement('div');
        overlay.className = 'mnc-lightbox';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', caption || 'Bildansicht');

        var stage = document.createElement('div');
        stage.className = 'mnc-lightbox-stage';

        var cornerX = document.createElement('button');
        cornerX.type = 'button';
        cornerX.className = 'mnc-lightbox-corner-x';
        cornerX.setAttribute('aria-label', 'Bild schließen');
        cornerX.title = 'Schließen (ESC)';
        cornerX.innerHTML = '&times;';

        var img = document.createElement('img');
        img.src = src;
        img.alt = caption || 'Bildansicht';

        var bar = document.createElement('div');
        bar.className = 'mnc-lightbox-bar';
        var capSpan = document.createElement('span');
        capSpan.className = 'mnc-lightbox-caption';
        capSpan.textContent = caption || src.split('/').pop() || 'Bildansicht';

        function close() {
            document.removeEventListener('keydown', onKey);
            document.body.style.overflow = prevOverflow;
            if (overlay.parentNode) {
                overlay.parentNode.removeChild(overlay);
            }
        }
        function onKey(ev) {
            if (ev.key === 'Escape') {
                close();
            }
        }

        cornerX.addEventListener('click', function (ev) { ev.stopPropagation(); close(); });
        stage.addEventListener('click', function (ev) { ev.stopPropagation(); });
        bar.addEventListener('click', function (ev) { ev.stopPropagation(); });
        overlay.addEventListener('click', close);
        document.addEventListener('keydown', onKey);

        stage.appendChild(cornerX);
        stage.appendChild(img);
        bar.appendChild(capSpan);
        overlay.appendChild(stage);
        overlay.appendChild(bar);
        document.body.appendChild(overlay);
        cornerX.focus();
    }

    window.MNC_OPEN_LIGHTBOX = openAcpLightbox;

    document.addEventListener('click', function (ev) {
        var link = ev.target && ev.target.closest ? ev.target.closest('a[data-mnc-lightbox="1"], a[data-mnc-acp-preview="1"]') : null;
        if (!link) {
            return;
        }
        ev.preventDefault();
        var src = link.href || link.getAttribute('href') || '';
        var imgEl = link.querySelector('img');
        var caption = link.getAttribute('title') || (imgEl ? (imgEl.getAttribute('alt') || '') : '');
        if (!src && imgEl) {
            src = imgEl.src || '';
        }
        openAcpLightbox(src, caption);
    });
})();
