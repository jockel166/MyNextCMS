/* MyNextCMS 1.0 – Frontend Vanilla-JS (Lightbox & Hell/Dunkel-Theme-Switch) */
(function () {
    'use strict';

    // 1. Hell-/Dunkel-Modus-Umschalter (mynextgaming-Theme)
    var modeBtn = document.getElementById('mncModeToggle');
    if (modeBtn) {
        var htmlEl = document.documentElement;
        var storageKey = 'mnc_mng_mode';
        try {
            var saved = window.localStorage.getItem(storageKey);
            if (saved === 'dark' || saved === 'light') {
                htmlEl.setAttribute('data-mode', saved);
            }
        } catch (e) {}

        function syncModeLabel() {
            var current = htmlEl.getAttribute('data-mode') || 'dark';
            modeBtn.textContent = current === 'dark' ? 'Hell-Modus' : 'Dunkel-Modus';
        }
        syncModeLabel();

        modeBtn.addEventListener('click', function () {
            var next = (htmlEl.getAttribute('data-mode') || 'dark') === 'dark' ? 'light' : 'dark';
            htmlEl.setAttribute('data-mode', next);
            try { window.localStorage.setItem(storageKey, next); } catch (e) {}
            syncModeLabel();
        });
    }

    // 2. Zugängliche Lightbox für Bilder & Anhänge ([data-mnc-lightbox]) mit sichtbaren Schließen-Buttons + ESC + Backdrop-Klick
    function openLightbox(src, alt) {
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
        overlay.setAttribute('aria-label', alt || 'Bildansicht');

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
        img.alt = alt || 'Bildansicht';

        var bar = document.createElement('div');
        bar.className = 'mnc-lightbox-bar';
        var capSpan = document.createElement('span');
        capSpan.className = 'mnc-lightbox-caption';
        capSpan.textContent = alt || src.split('/').pop() || 'Bildansicht';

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

        cornerX.addEventListener('click', function (ev) {
            ev.stopPropagation();
            close();
        });
        stage.addEventListener('click', function (ev) {
            ev.stopPropagation();
        });
        bar.addEventListener('click', function (ev) {
            ev.stopPropagation();
        });
        overlay.addEventListener('click', function () {
            close();
        });
        document.addEventListener('keydown', onKey);

        stage.appendChild(cornerX);
        stage.appendChild(img);
        bar.appendChild(capSpan);
        overlay.appendChild(stage);
        overlay.appendChild(bar);
        document.body.appendChild(overlay);
        cornerX.focus();
    }

    window.MNC_OPEN_LIGHTBOX = openLightbox;

    document.addEventListener('click', function (ev) {
        var link = ev.target && ev.target.closest ? ev.target.closest('a[data-mnc-lightbox="1"]') : null;
        if (!link) {
            return;
        }
        ev.preventDefault();
        var imgEl = link.querySelector('img');
        var caption = link.getAttribute('title') || (imgEl ? (imgEl.getAttribute('alt') || '') : '');
        openLightbox(link.href || link.getAttribute('href'), caption);
    });

    // 3. HTML5-WebAudio PN-Benachrichtigungstöne (3 Klänge, 0 externe Assets) & Live-Ungelesen-Badge
    function playPmSound(preset) {
        var AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx || !preset || preset <= 0) {
            return;
        }
        try {
            var ctx = new AudioCtx();
            var profiles = {
                1: [[587.33, 0, 0.12], [880.0, 0.13, 0.18]],
                2: [[523.25, 0, 0.10], [659.25, 0.11, 0.10], [783.99, 0.22, 0.18]],
                3: [[698.46, 0, 0.16], [523.25, 0.18, 0.20]]
            };
            var notes = profiles[preset] || profiles[1];
            notes.forEach(function (n) {
                var osc = ctx.createOscillator();
                var gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(n[0], ctx.currentTime + n[1]);
                gain.gain.setValueAtTime(0.08, ctx.currentTime + n[1]);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + n[1] + n[2]);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(ctx.currentTime + n[1]);
                osc.stop(ctx.currentTime + n[1] + n[2] + 0.02);
            });
        } catch (e) {}
    }

    var pmBadge = document.querySelector('[data-mnc-pm-badge]');
    if (pmBadge && window.fetch) {
        var lastUnread = parseInt(pmBadge.getAttribute('data-mnc-pm-badge') || '0', 10) || 0;
        window.setInterval(function () {
            window.fetch('index.php?route=pm-poll', { credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (!data || !data.authenticated) {
                        return;
                    }
                    var next = parseInt(data.unread || 0, 10);
                    pmBadge.textContent = String(next);
                    pmBadge.style.display = next > 0 ? '' : 'none';
                    if (next > lastUnread && data.sound > 0) {
                        playPmSound(data.sound);
                    }
                    lastUnread = next;
                })
                .catch(function () {});
        }, 45000);
    }
    // Teaser-Slider (Startseite)
    document.querySelectorAll('[data-mnc-teaser-slider]').forEach(function (box) {
        var slides = box.querySelectorAll('.mnc-teaser-slide');
        var btns = box.querySelectorAll('[data-mnc-slide-btn]');
        if (slides.length < 2) {
            return;
        }
        var current = 0;
        var sec = parseInt(box.getAttribute('data-mnc-teaser-slider') || '6', 10);
        function show(idx) {
            current = (idx + slides.length) % slides.length;
            slides.forEach(function (s, i) { s.style.display = i === current ? '' : 'none'; });
            btns.forEach(function (b, i) { b.classList.toggle('mnc-btn-primary', i === current); });
        }
        btns.forEach(function (b) {
            b.addEventListener('click', function () {
                show(parseInt(b.getAttribute('data-mnc-slide-btn') || '0', 10));
            });
        });
        show(0);
        if (sec > 0) {
            window.setInterval(function () { show(current + 1); }, Math.max(3, sec) * 1000);
        }
    });

    // Benutzerprofil: Avatar <-> Foto Umschalter in der rechten Karte
    document.querySelectorAll('[data-mnc-prof-media]').forEach(function (card) {
        var btns = card.querySelectorAll('[data-mnc-media-tab]');
        var panes = card.querySelectorAll('[data-mnc-media-pane]');
        btns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = btn.getAttribute('data-mnc-media-tab');
                btns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
                panes.forEach(function (p) {
                    p.style.display = p.getAttribute('data-mnc-media-pane') === target ? '' : 'none';
                });
            });
        });
    });

    // Benutzerprofil: Lokale Info-Tabs (Account Infos, Forum, Kontakt, Freunde, Gästebuch) + Direkt-Trigger
    document.querySelectorAll('[data-mnc-prof-tabs]').forEach(function (nav) {
        var btns = nav.querySelectorAll('[data-mnc-prof-tab]');
        var panes = document.querySelectorAll('[data-mnc-prof-pane]');
        if (!btns.length || !panes.length) {
            return;
        }
        function openPane(target) {
            btns.forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-mnc-prof-tab') === target); });
            panes.forEach(function (p) {
                p.style.display = p.getAttribute('data-mnc-prof-pane') === target ? '' : 'none';
            });
        }
        btns.forEach(function (btn) {
            btn.addEventListener('click', function (ev) {
                var target = btn.getAttribute('data-mnc-prof-tab');
                if (!target) { return; }
                ev.preventDefault();
                openPane(target);
            });
        });
        document.querySelectorAll('[data-mnc-open-prof-tab]').forEach(function (trig) {
            trig.addEventListener('click', function (ev) {
                var target = trig.getAttribute('data-mnc-open-prof-tab');
                if (!target) { return; }
                ev.preventDefault();
                openPane(target);
                nav.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });
        });
        var hashMap = {
            '#infos': 'infos',
            '#forum': 'forum',
            '#kontakt': 'kontakt',
            '#gamer': 'gamer',
            '#freunde': 'freunde',
            '#profile-gb': 'guestbook'
        };
        if (window.location.hash && hashMap[window.location.hash]) {
            openPane(hashMap[window.location.hash]);
        }
    });

    // 4. „Druckbare Version“ (?print=1) direkt im Drucker-Dialog öffnen (ohne neuen Tab, per verstecktem Same-Origin-Iframe)
    document.addEventListener('click', function (ev) {
        if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) {
            return;
        }
        var link = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
        if (!link) {
            return;
        }
        var rawHref = link.href || link.getAttribute('href') || '';
        if (!/[?&]print=1(?:&|$)/i.test(rawHref)) {
            return;
        }
        var frameUrl = '';
        try {
            var parsed = new URL(rawHref, window.location.href);
            if (parsed.origin !== window.location.origin) {
                return;
            }
            parsed.searchParams.set('noprint', '1');
            frameUrl = parsed.toString();
        } catch (e) {
            return;
        }

        ev.preventDefault();

        var oldFrame = document.getElementById('mncPrintFrame');
        if (oldFrame && oldFrame.parentNode) {
            oldFrame.parentNode.removeChild(oldFrame);
        }

        var frame = document.createElement('iframe');
        frame.id = 'mncPrintFrame';
        frame.setAttribute('aria-hidden', 'true');
        frame.style.position = 'fixed';
        frame.style.right = '0';
        frame.style.bottom = '0';
        frame.style.width = '0';
        frame.style.height = '0';
        frame.style.border = '0';
        frame.style.visibility = 'hidden';

        var triggered = false;
        function removeFrame() {
            window.setTimeout(function () {
                if (frame && frame.parentNode) {
                    frame.parentNode.removeChild(frame);
                }
            }, 1500);
        }

        frame.addEventListener('load', function () {
            if (triggered) {
                return;
            }
            triggered = true;
            window.setTimeout(function () {
                try {
                    var win = frame.contentWindow;
                    if (win) {
                        if ('onafterprint' in win) {
                            win.addEventListener('afterprint', removeFrame, { once: true });
                        }
                        win.focus();
                        win.print();
                    }
                } catch (err) {
                    window.open(rawHref, '_blank', 'noopener');
                }
            }, 180);
        });

        frame.src = frameUrl;
        document.body.appendChild(frame);
    });

    // 5. Touch- & Mobil-Dropdown-Steuerung: 1. Tipp öffnet Untermenü (ohne sofortige Weiterleitung), 2. Tipp öffnet Link
    (function () {
        var isCoarsePointer = function () {
            try {
                if (window.matchMedia && (window.matchMedia('(hover: none)').matches || window.matchMedia('(pointer: coarse)').matches)) {
                    return true;
                }
            } catch (e) {}
            return ('ontouchstart' in window) || ((navigator.maxTouchPoints || 0) > 0);
        };

        var closeSubItems = function (scope, exceptLi) {
            var root = scope || document;
            root.querySelectorAll('.mnc-dropdown-item.is-sub-open').forEach(function (item) {
                if (exceptLi && (item === exceptLi || item.contains(exceptLi))) {
                    return;
                }
                item.classList.remove('is-sub-open');
                var link = item.querySelector(':scope > a');
                if (link) {
                    link.setAttribute('aria-expanded', 'false');
                }
            });
        };

        document.addEventListener('click', function (ev) {
            var link = ev.target && ev.target.closest ? ev.target.closest('.mnc-dropdown-item.has-sub > a') : null;
            if (!link) {
                if (!ev.target || !ev.target.closest || !ev.target.closest('.mnc-dropdown-bar')) {
                    closeSubItems(document, null);
                }
                return;
            }
            var li = link.parentElement;
            if (!li) {
                return;
            }
            var inCollapsedModNav = !!(li.closest('#mncModNav') && window.innerWidth <= 1180);
            var inCollapsedMngNav = !!(li.closest('#mncMobNav') && window.innerWidth <= 1024);
            var inTouchMode = isCoarsePointer() || inCollapsedModNav || inCollapsedMngNav;
            if (!inTouchMode) {
                return;
            }

            var rawHref = (link.getAttribute('href') || '').trim();
            var isDummyHref = rawHref === '' || rawHref === '#' || rawHref.toLowerCase().indexOf('javascript:') === 0;

            if (!li.classList.contains('is-sub-open')) {
                ev.preventDefault();
                closeSubItems(li.closest('.mnc-dropdown-bar') || document, li);
                li.classList.add('is-sub-open');
                link.setAttribute('aria-expanded', 'true');
            } else if (isDummyHref) {
                ev.preventDefault();
                li.classList.remove('is-sub-open');
                link.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') {
                closeSubItems(document, null);
            }
        });
    })();
})();
