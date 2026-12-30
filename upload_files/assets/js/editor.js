/* MyNextCMS 1.0 – Clean-Room Profi-BBCode-Editor (2-zeilige bunte Icon-Toolbar, Farbpalette, Live-Vorschau & Smilies-Panel, 0 CDNs) */
(function () {
    'use strict';

    function ico(inner, stroke) {
        return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="' + (stroke || '#334155')
            + '" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + inner + '</svg>';
    }

    var ROW1 = [
        { html: '<strong style="color:#1e293b;font-family:Georgia,serif;font-size:13px;">B</strong>', title: 'Fett [b]', open: '[b]', close: '[/b]' },
        { html: '<em style="color:#1e293b;font-family:Georgia,serif;font-size:13px;font-weight:700;">I</em>', title: 'Kursiv [i]', open: '[i]', close: '[/i]' },
        { html: '<span style="text-decoration:underline;color:#1e293b;font-family:Georgia,serif;font-size:12.5px;font-weight:700;">U</span>', title: 'Unterstrichen [u]', open: '[u]', close: '[/u]' },
        { html: '<span style="text-decoration:line-through;color:#1e293b;font-family:Georgia,serif;font-size:12.5px;font-weight:700;">S</span>', title: 'Durchgestrichen [s]', open: '[s]', close: '[/s]' },
        { html: '<span style="color:#1e293b;font-size:11px;font-weight:700;font-family:Georgia,serif;">x<sup style="color:#2563eb;font-size:8.5px;">2</sup></span>', title: 'Hochgestellt [sup]', open: '[sup]', close: '[/sup]' },
        { html: '<span style="color:#1e293b;font-size:11px;font-weight:700;font-family:Georgia,serif;">x<sub style="color:#2563eb;font-size:8.5px;">2</sub></span>', title: 'Tiefgestellt [sub]', open: '[sub]', close: '[/sub]' },
        { sep: true },
        { html: '<span style="color:#1e293b;font-size:10px;font-weight:800;letter-spacing:-0.03em;">H1</span>', title: 'Überschrift 1 [h1]', open: '[h1]', close: '[/h1]' },
        { html: '<span style="color:#1e293b;font-size:10px;font-weight:800;letter-spacing:-0.03em;">H2</span>', title: 'Überschrift 2 [h2]', open: '[h2]', close: '[/h2]' },
        { html: '<span style="color:#1e293b;font-size:10px;font-weight:800;letter-spacing:-0.03em;">H3</span>', title: 'Überschrift 3 [h3]', open: '[h3]', close: '[/h3]' },
        { html: '<span style="color:#1e293b;font-size:10px;font-weight:800;letter-spacing:-0.03em;">H4</span>', title: 'Überschrift 4 [h4]', open: '[h4]', close: '[/h4]' },
        { html: '<span style="color:#1e293b;font-size:10px;font-weight:800;letter-spacing:-0.03em;">H5</span>', title: 'Überschrift 5 [h5]', open: '[h5]', close: '[/h5]' },
        { html: '<span style="color:#1e293b;font-size:10px;font-weight:800;letter-spacing:-0.03em;">H6</span>', title: 'Überschrift 6 [h6]', open: '[h6]', close: '[/h6]' },
        { sep: true },
        { html: ico('<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="10" x2="15" y2="10"/><line x1="3" y1="14" x2="21" y2="14"/><line x1="3" y1="18" x2="14" y2="18"/>', '#334155'), title: 'Linksbündig [left]', open: '[left]', close: '[/left]' },
        { html: ico('<line x1="3" y1="6" x2="21" y2="6"/><line x1="6" y1="10" x2="18" y2="10"/><line x1="3" y1="14" x2="21" y2="14"/><line x1="6" y1="18" x2="18" y2="18"/>', '#334155'), title: 'Zentriert [center]', open: '[center]', close: '[/center]' },
        { html: ico('<line x1="3" y1="6" x2="21" y2="6"/><line x1="9" y1="10" x2="21" y2="10"/><line x1="3" y1="14" x2="21" y2="14"/><line x1="10" y1="18" x2="21" y2="18"/>', '#334155'), title: 'Rechtsbündig [right]', open: '[right]', close: '[/right]' },
        { html: ico('<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="3" y1="14" x2="21" y2="14"/><line x1="3" y1="18" x2="21" y2="18"/>', '#334155'), title: 'Blocksatz [justify]', open: '[justify]', close: '[/justify]' },
        { html: ico('<line x1="9" y1="6" x2="20" y2="6"/><line x1="9" y1="12" x2="20" y2="12"/><line x1="9" y1="18" x2="20" y2="18"/><circle cx="4.5" cy="6" r="1.4" fill="#3b82f6" stroke="none"/><circle cx="4.5" cy="12" r="1.4" fill="#3b82f6" stroke="none"/><circle cx="4.5" cy="18" r="1.4" fill="#3b82f6" stroke="none"/>', '#334155'), title: 'Aufzählung [list]', open: '[list]\n[*] ', close: '\n[/list]' },
        { html: ico('<line x1="3" y1="12" x2="21" y2="12"/>', '#334155'), title: 'Trennlinie [hr]', insert: '\n[hr]\n' },
        { html: '<span style="color:#1e293b;font-size:13px;font-weight:700;font-family:Georgia,serif;line-height:1;">&para;</span>', title: 'Absatz einfügen', insert: '\n\n' },
        { html: ico('<path d="M4 5h10v7H9l-3 2.5V12H4z" fill="#e0f2fe"/><path d="M11 10h9v7h-2v2.5L15 17h-4z" fill="#ffffff"/>', '#64748b'), title: 'Zitat [quote]', open: '[quote]', close: '[/quote]' },
        { html: ico('<polyline points="15 17 20 12 15 7"/><polyline points="9 7 4 12 9 17"/>', '#1e293b'), title: 'Code-Block [code]', open: '[code]\n', close: '\n[/code]' },
        { sep: true },
        { html: '<span style="font-size:11.5px;font-weight:700;color:#334155;">&euro;</span>', title: 'Euro €', insert: '€' },
        { html: '<span style="font-size:11.5px;font-weight:700;color:#334155;">&copy;</span>', title: 'Copyright ©', insert: '©' },
        { html: '<span style="font-size:11.5px;font-weight:700;color:#334155;">&reg;</span>', title: 'Registriert ®', insert: '®' },
        { html: '<span style="font-size:9.5px;font-weight:700;color:#334155;">TM</span>', title: 'Trademark ™', insert: '™' }
    ];

    var ROW2_LEFT = [
        { html: ico('<path d="M9 12h6"/><path d="M11 8H7a4 4 0 0 0 0 8h4"/><path d="M13 8h4a4 4 0 0 1 0 8h-4"/>', '#334155'), title: 'Link einfügen [url]', action: 'prompt_url' },
        { html: ico('<rect x="2" y="5" width="20" height="14" rx="1.8" fill="#eff6ff"/><polyline points="2 6 12 13 22 6"/>', '#3b82f6'), title: 'E-Mail-Link [email]', action: 'prompt_email' },
        { html: '<svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="4" width="15" height="16" rx="1.5" fill="#e0f2fe" stroke="#64748b" stroke-width="1.6"/><circle cx="15.5" cy="9" r="2" fill="#f59e0b"/><path d="M7 18l4-5 3 3 3-2 3 4z" fill="#22c55e"/><path d="M11 12H3m0 0l3.5-3.5M3 12l3.5 3.5" fill="none" stroke="#16a34a" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>', title: 'Bild linksbündig [imgl]', action: 'prompt_imgl' },
        { html: '<svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="1.5" fill="#e0f2fe" stroke="#64748b" stroke-width="1.6"/><circle cx="9" cy="9" r="2.2" fill="#f59e0b"/><path d="M4 18l5-6 4 4 3-3 4 5z" fill="#22c55e"/></svg>', title: 'Bild einfügen [img]', action: 'prompt_img' },
        { html: '<svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="15" height="16" rx="1.5" fill="#e0f2fe" stroke="#64748b" stroke-width="1.6"/><circle cx="8.5" cy="9" r="2" fill="#f59e0b"/><path d="M4 18l4-5 3 3 3-2 3 4z" fill="#22c55e"/><path d="M13 12h8m0 0l-3.5-3.5M21 12l-3.5 3.5" fill="none" stroke="#16a34a" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>', title: 'Bild rechtsbündig [imgr]', action: 'prompt_imgr' },
        { html: '<svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="5" width="14" height="14" rx="1.5" fill="#e0f2fe" stroke="#64748b" stroke-width="1.5"/><path d="M6 17l4-4 3 3 2-2 3 3z" fill="#22c55e"/><path d="M3 8V3h5M21 8V3h-5M3 16v5h5M21 16v5h-5" fill="none" stroke="#16a34a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>', title: 'Bild mit Lightbox [imglight]', action: 'prompt_imglight' },
        { html: '<svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="1.5" fill="#ffffff" stroke="#64748b" stroke-width="1.5"/><path d="M6 9h4M8 7v4M14 9h4M6 14h12M6 17h12" stroke="#334155" stroke-width="1.7" stroke-linecap="round"/></svg>', title: 'Spoiler / Aufklappbox [spoiler]', open: '[spoiler=Details]', close: '[/spoiler]' },
        { html: '<svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polygon points="7,3 11.5,11 2.5,11" fill="#facc15" stroke="#ca8a04" stroke-width="1"/><circle cx="17.5" cy="7" r="4" fill="#2563eb"/><circle cx="7" cy="17.5" r="4" fill="#22c55e"/><circle cx="17.5" cy="17.5" r="4" fill="#ef4444"/></svg>', title: 'Hinweis-Box [info]', open: '[info]', close: '[/info]' },
        { html: '<svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="1.8" fill="#e0f2fe" stroke="#2563eb" stroke-width="1.6"/><line x1="3" y1="10" x2="21" y2="10" stroke="#2563eb" stroke-width="1.5"/><line x1="3" y1="15" x2="21" y2="15" stroke="#2563eb" stroke-width="1.3"/><line x1="10" y1="4" x2="10" y2="20" stroke="#2563eb" stroke-width="1.4"/></svg>', title: 'Tabelle einfügen [table]', insert: '[table]\n[tr][th]Spalte 1[/th][th]Spalte 2[/th][/tr]\n[tr][td]Wert 1[/td][td]Wert 2[/td][/tr]\n[/table]' }
    ];

    var SWATCHES = ['#ffffff', '#cbd5e1', '#0ea5e9', '#1d4ed8', '#dc2626', '#f97316', '#facc15', '#22c55e', '#1e293b'];

    var ROW2_RIGHT = [
        { html: '<svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="#3b82f6" stroke="#1d4ed8" stroke-width="1.3"/><path d="M9.4 9.5a2.7 2.7 0 0 1 5.2.9c0 1.8-2.6 2.1-2.6 3.7" fill="none" stroke="#fff" stroke-width="2.3" stroke-linecap="round"/><circle cx="12" cy="17.5" r="1.3" fill="#fff"/></svg>', title: 'BBCode- & Smilie-Hilfe öffnen', action: 'open_help', plain: true }
    ];

    var FALLBACK_YT_BTN = { html: ico('<rect x="2" y="5" width="20" height="14" rx="3" fill="rgba(239,68,68,0.18)"/><polygon points="10 9 16 12 10 15 10 9" fill="#dc2626"/>', '#dc2626'), title: 'YouTube 2-Klick-Video [youtube]', open: '[youtube]', close: '[/youtube]' };

    var DEFAULT_PRIMARY_SMILIES = [
        { code: ':)', glyph: '🙂', title: 'Lächeln' },
        { code: ':D', glyph: '😄', title: 'Grinsen' },
        { code: ';)', glyph: '😉', title: 'Zwinkern' },
        { code: ':lol:', glyph: '😂', title: 'Lachen' },
        { code: ':cool:', glyph: '😎', title: 'Cool' },
        { code: ':P', glyph: '😛', title: 'Zunge' },
        { code: ':love:', glyph: '😍', title: 'Verliebt' },
        { code: ':think:', glyph: '🤔', title: 'Nachdenklich' },
        { code: ':wow:', glyph: '😮', title: 'Erstaunt' },
        { code: ':(', glyph: '🙁', title: 'Traurig' },
        { code: ':cry:', glyph: '😢', title: 'Weinen' },
        { code: ':angry:', glyph: '😡', title: 'Wütend' },
        { code: ':thumbsup:', glyph: '👍', title: 'Daumen hoch' },
        { code: ':thumbsdown:', glyph: '👎', title: 'Daumen runter' },
        { code: ':clap:', glyph: '👏', title: 'Applaus' },
        { code: ':fire:', glyph: '🔥', title: 'Stark / Fire' },
        { code: ':gg:', glyph: '🏆', title: 'GG / Pokal' },
        { code: ':target:', glyph: '🎯', title: 'Volltreffer' },
        { code: ':heart:', glyph: '❤️', title: 'Herz' },
        { code: ':star:', glyph: '⭐', title: 'Stern' }
    ];

    var DEFAULT_EXTRA_SMILIES = [
        { code: ':game:', glyph: '🎮', title: 'Gaming' },
        { code: ':sword:', glyph: '⚔️', title: 'Clanwar / Kampf' },
        { code: ':shield:', glyph: '🛡️', title: 'Schutz / Clan' },
        { code: ':rocket:', glyph: '🚀', title: 'Rakete' },
        { code: ':bolt:', glyph: '⚡', title: 'Blitz' },
        { code: ':party:', glyph: '🎉', title: 'Party' },
        { code: ':beer:', glyph: '🍺', title: 'Prost' },
        { code: ':coffee:', glyph: '☕', title: 'Kaffee' },
        { code: ':cake:', glyph: '🎂', title: 'Geburtstag' },
        { code: ':ok:', glyph: '✅', title: 'OK / Erledigt' },
        { code: ':no:', glyph: '❌', title: 'Nein / Fehler' },
        { code: ':warn:', glyph: '⚠️', title: 'Warnung' },
        { code: ':idea:', glyph: '💡', title: 'Idee' },
        { code: ':100:', glyph: '💯', title: '100 Prozent' }
    ];

    function detectSiteRoot() {
        var sc = document.currentScript;
        if (!sc || !sc.src) {
            sc = document.querySelector('script[src*="assets/js/editor.js"]');
        }
        if (sc && sc.src) {
            var idx = sc.src.indexOf('assets/js/editor.js');
            if (idx !== -1) {
                return sc.src.substring(0, idx);
            }
        }
        return window.location.pathname.indexOf('/admin') !== -1 ? '../' : '';
    }

    var SITE_ROOT = detectSiteRoot();
    var HAS_DB_SMILIES = !!(window.MNC_SMILIES && (
        (Array.isArray(window.MNC_SMILIES.primary) && window.MNC_SMILIES.primary.length > 0)
        || (Array.isArray(window.MNC_SMILIES.extra) && window.MNC_SMILIES.extra.length > 0)
    ));
    var PRIMARY_SMILIES = HAS_DB_SMILIES ? (window.MNC_SMILIES.primary || []) : DEFAULT_PRIMARY_SMILIES;
    var EXTRA_SMILIES = HAS_DB_SMILIES ? (window.MNC_SMILIES.extra || []) : DEFAULT_EXTRA_SMILIES;
    var PLUGIN_BUTTONS = Array.isArray(window.MNC_EDITOR_BUTTONS) ? window.MNC_EDITOR_BUTTONS : [];
    var HAS_PLUGIN_YT = PLUGIN_BUTTONS.some(function (b) {
        return b && typeof b.tag === 'string' && b.tag.toLowerCase() === 'youtube';
    });

    function resolveSmilieUrl(img) {
        if (!img) {
            return '';
        }
        if (/^(?:https?:)?\/\//i.test(img) || img.charAt(0) === '/') {
            return img;
        }
        return SITE_ROOT + img.replace(/^\.\//, '');
    }

    function wrapSelection(textarea, openTag, closeTag) {
        var start = textarea.selectionStart || 0;
        var end = textarea.selectionEnd || 0;
        var value = textarea.value;
        var selected = value.substring(start, end);
        var replacement = openTag + selected + closeTag;
        textarea.value = value.substring(0, start) + replacement + value.substring(end);
        textarea.focus();
        var cursor = start + openTag.length + selected.length;
        textarea.setSelectionRange(cursor, cursor);
        textarea.dispatchEvent(new Event('input'));
    }

    function insertText(textarea, text) {
        var start = textarea.selectionStart || 0;
        var end = textarea.selectionEnd || 0;
        var value = textarea.value;
        var prefix = (start > 0 && !/\s$/.test(value.substring(0, start)) && text.charAt(0) === ':') ? ' ' : '';
        var suffix = text.charAt(0) === ':' ? ' ' : '';
        var insert = prefix + text + suffix;
        textarea.value = value.substring(0, start) + insert + value.substring(end);
        textarea.focus();
        var cursor = start + insert.length;
        textarea.setSelectionRange(cursor, cursor);
        textarea.dispatchEvent(new Event('input'));
    }

    function escapeHtml(str) {
        return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function unescapeBasic(str) {
        return String(str || '').replace(/&amp;/g, '&').replace(/&quot;/g, '"').replace(/&lt;/g, '<').replace(/&gt;/g, '>');
    }

    function resolvePreviewUrl(raw) {
        var u = unescapeBasic(raw).trim();
        if (!u) return '';
        if (/^(?:javascript|vbscript|data):/i.test(u)) return '';
        if (/^https?:\/\//i.test(u) || u.indexOf('/') === 0) return u;
        if (u.indexOf('..') !== -1) return '';
        return SITE_ROOT + u.replace(/^\.\//, '');
    }

    function resolveLocalMediaPreviewUrl(raw, subDir) {
        var u = unescapeBasic(raw).trim();
        if (!u || u.indexOf('..') !== -1 || /^(?:javascript|vbscript|data):/i.test(u)) return '';
        if (/^https?:\/\//i.test(u) || u.indexOf('/') === 0) return u;
        if (/^uploads\//i.test(u)) return SITE_ROOT + u.replace(/ /g, '%20');
        var file = u.replace(/^.*[/\\]/, '');
        return SITE_ROOT + subDir + encodeURIComponent(file);
    }

    function renderPreviewImage(fullRaw, thumbRaw, floatDir) {
        var full = resolvePreviewUrl(fullRaw || thumbRaw);
        var thumb = resolvePreviewUrl(thumbRaw || fullRaw);
        if (!thumb) return '';
        var st = 'max-width:100%;max-height:380px;height:auto;border-radius:6px;border:1px solid #d5e2da;margin:4px 0;display:block;';
        var wrapSt = 'display:inline-block;cursor:zoom-in;max-width:100%;';
        if (floatDir === 'left') { wrapSt += 'float:left;margin:0 12px 8px 0;'; }
        if (floatDir === 'right') { wrapSt += 'float:right;margin:0 0 8px 12px;'; }
        if (floatDir === 'center') { wrapSt += 'display:block;margin:6px auto;text-align:center;'; st += 'margin:4px auto;'; }
        var caption = unescapeBasic(fullRaw || thumbRaw).trim().replace(/^.*[/\\]/, '');
        return '<a href="' + escapeHtml(full || thumb) + '" data-mnc-lightbox="1" class="mnc-bb-img-link" title="' + escapeHtml(caption || 'Bild in Lightbox öffnen') + '" style="' + wrapSt + '">'
            + '<img src="' + escapeHtml(thumb) + '" alt="' + escapeHtml(caption || 'Vorschau') + '" style="' + st + '"></a>';
    }

    function renderPreviewPlayerFrame(embedUrl, title, providerLabel, watchUrl) {
        return '<div class="mnc-bb-yt-player" style="max-width:560px;">'
            + '<div class="mnc-bb-yt-frame">'
            + '<iframe src="' + escapeHtml(embedUrl) + '" title="' + escapeHtml(title) + '" loading="lazy"'
            + ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"'
            + ' referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>'
            + '</div>'
            + '<div class="mnc-bb-yt-bar"><span>' + escapeHtml(providerLabel) + '</span>'
            + '<a href="' + escapeHtml(watchUrl) + '" target="_blank" rel="noopener noreferrer">Auf ' + escapeHtml(providerLabel) + ' ansehen &#8599;</a>'
            + '</div></div>';
    }

    function renderPreviewMediaTag(tagLower, innerEsc) {
        var raw = unescapeBasic(innerEsc).trim();
        if (!raw || /^(?:javascript|vbscript|data):/i.test(raw)) return '';

        var m;
        if (tagLower === 'youtube') {
            var ytId = '';
            if (/^[A-Za-z0-9_\-]{11}$/.test(raw)) {
                ytId = raw;
            } else if ((m = raw.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/|youtube-nocookie\.com\/embed\/)([A-Za-z0-9_\-]{11})/i))) {
                ytId = m[1];
            }
            if (!ytId) return '';
            return renderPreviewPlayerFrame(
                'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(ytId) + '?rel=0&modestbranding=1',
                'YouTube-Video',
                'YouTube',
                'https://www.youtube.com/watch?v=' + encodeURIComponent(ytId)
            );
        }

        if (tagLower === 'vimeo') {
            var vmId = '';
            if (/^\d{4,15}$/.test(raw)) {
                vmId = raw;
            } else if ((m = raw.match(/vimeo\.com\/(?:video\/)?(\d{4,15})/i))) {
                vmId = m[1];
            }
            if (!vmId) return '';
            return renderPreviewPlayerFrame(
                'https://player.vimeo.com/video/' + encodeURIComponent(vmId),
                'Vimeo-Video',
                'Vimeo',
                'https://vimeo.com/' + encodeURIComponent(vmId)
            );
        }

        if (tagLower === 'dailymotion') {
            var dmId = '';
            if (/^[A-Za-z0-9]{4,20}$/.test(raw)) {
                dmId = raw;
            } else if ((m = raw.match(/(?:dailymotion\.com\/(?:embed\/)?video\/|dai\.ly\/)([A-Za-z0-9]{4,20})/i))) {
                dmId = m[1];
            }
            if (!dmId) return '';
            return renderPreviewPlayerFrame(
                'https://www.dailymotion.com/embed/video/' + encodeURIComponent(dmId),
                'Dailymotion-Video',
                'Dailymotion',
                'https://www.dailymotion.com/video/' + encodeURIComponent(dmId)
            );
        }

        if (tagLower === 'twitch') {
            var twId = '';
            if (/^\d{4,15}$/.test(raw)) {
                twId = raw;
            } else if ((m = raw.match(/twitch\.tv\/videos\/(\d{4,15})/i))) {
                twId = m[1];
            }
            if (!twId) return '';
            var host = (window.location.hostname || 'localhost').replace(/[^a-z0-9.\-]/gi, '') || 'localhost';
            return renderPreviewPlayerFrame(
                'https://player.twitch.tv/?video=' + encodeURIComponent(twId) + '&parent=' + encodeURIComponent(host) + '&autoplay=false',
                'Twitch VOD',
                'Twitch',
                'https://www.twitch.tv/videos/' + encodeURIComponent(twId)
            );
        }

        if (tagLower === 'streammp4' || tagLower === 'streamwebm') {
            var vidSrc = resolveLocalMediaPreviewUrl(raw, 'uploads/videos/media/');
            if (!vidSrc) return '';
            var mimeV = (tagLower === 'streamwebm' || /\.webm(?:$|\?)/i.test(raw)) ? 'video/webm' : 'video/mp4';
            var titleV = raw.replace(/^.*[/\\]/, '');
            return '<div class="mnc-bb-yt-player" style="max-width:560px;">'
                + '<div class="mnc-bb-yt-frame">'
                + '<video controls preload="metadata" playsinline style="position:absolute;inset:0;width:100%;height:100%;background:#000;">'
                + '<source src="' + escapeHtml(vidSrc) + '" type="' + mimeV + '"></video>'
                + '</div>'
                + '<div class="mnc-bb-yt-bar"><span>' + escapeHtml(titleV) + '</span>'
                + '<a href="' + escapeHtml(vidSrc) + '" target="_blank" rel="noopener">Direkt öffnen &#8599;</a></div></div>';
        }

        if (tagLower === 'streammp3' || tagLower === 'streamm4a') {
            var audSrc = resolveLocalMediaPreviewUrl(raw, 'uploads/videos/music/');
            if (!audSrc) return '';
            var mimeA = (tagLower === 'streamm4a' || /\.m4a(?:$|\?)/i.test(raw)) ? 'audio/mp4' : 'audio/mpeg';
            var titleA = raw.replace(/^.*[/\\]/, '');
            return '<div class="mnc-bb-yt-player" style="max-width:560px;background:#f8fafc;">'
                + '<div style="padding:10px 12px;">'
                + '<div style="font-weight:700;font-size:0.84rem;margin-bottom:6px;color:#1e293b;">' + escapeHtml(titleA) + '</div>'
                + '<audio controls preload="metadata" style="width:100%;display:block;"><source src="' + escapeHtml(audSrc) + '" type="' + mimeA + '"></audio>'
                + '</div>'
                + '<div class="mnc-bb-yt-bar"><span>Audio</span>'
                + '<a href="' + escapeHtml(audSrc) + '" target="_blank" rel="noopener">Direkt öffnen &#8599;</a></div></div>';
        }

        if (tagLower === 'plfile') {
            var plId = parseInt(raw, 10) || 1;
            var plUrl = SITE_ROOT + 'index.php?route=videos&mode=playlists&pl=' + plId;
            return '<div class="mnc-bb-yt-player" style="max-width:560px;background:#f8fafc;">'
                + '<div class="mnc-bb-yt-bar"><span>Video-Playlist #' + plId + '</span>'
                + '<a href="' + escapeHtml(plUrl) + '" target="_blank" rel="noopener">Playlist öffnen &#8599;</a></div></div>';
        }

        if (tagLower === 'video' || tagLower === 'mvs') {
            if (/^\d+$/.test(raw)) {
                var vUrl = SITE_ROOT + 'index.php?route=videos&id=' + raw;
                return '<div class="mnc-bb-yt-player" style="max-width:560px;background:#f8fafc;">'
                    + '<div class="mnc-bb-yt-bar"><span>Mediathek-Video #' + escapeHtml(raw) + '</span>'
                    + '<a href="' + escapeHtml(vUrl) + '" target="_blank" rel="noopener">Video öffnen &#8599;</a></div></div>';
            }
            if (/youtube\.com|youtu\.be|^[A-Za-z0-9_\-]{11}$/i.test(raw)) return renderPreviewMediaTag('youtube', innerEsc);
            if (/vimeo\.com/i.test(raw)) return renderPreviewMediaTag('vimeo', innerEsc);
            if (/dailymotion\.com|dai\.ly/i.test(raw)) return renderPreviewMediaTag('dailymotion', innerEsc);
            if (/twitch\.tv/i.test(raw)) return renderPreviewMediaTag('twitch', innerEsc);
            if (/\.webm(?:$|\?)/i.test(raw)) return renderPreviewMediaTag('streamwebm', innerEsc);
            if (/\.(?:mp4|m4v)(?:$|\?)/i.test(raw)) return renderPreviewMediaTag('streammp4', innerEsc);
            if (/\.m4a(?:$|\?)/i.test(raw)) return renderPreviewMediaTag('streamm4a', innerEsc);
            if (/\.mp3(?:$|\?)/i.test(raw)) return renderPreviewMediaTag('streammp3', innerEsc);
        }

        return '';
    }

    function replacePreviewSmiliesSafe(html) {
        var allSm = PRIMARY_SMILIES.concat(EXTRA_SMILIES).filter(function (sm) { return sm && sm.code; });
        if (!allSm.length) return html;
        allSm.sort(function (a, b) { return (b.code || '').length - (a.code || '').length; });
        var parts = html.split(/(<[^>]+>)/);
        for (var i = 0; i < parts.length; i++) {
            var p = parts[i];
            if (!p || p.charAt(0) === '<') continue;
            for (var j = 0; j < allSm.length; j++) {
                var sm = allSm[j];
                if (p.indexOf(sm.code) === -1) continue;
                var repl = sm.img
                    ? '<img class="mnc-smilie-img" src="' + escapeHtml(resolveSmilieUrl(sm.img)) + '" alt="' + escapeHtml(sm.title || sm.code) + '">'
                    : (sm.glyph || sm.code);
                p = p.split(sm.code).join(repl);
            }
            parts[i] = p;
        }
        return parts.join('');
    }

    var NAMED_COLORS = {
        red: '#dc2626', blue: '#2563eb', green: '#16a34a', yellow: '#ca8a04', orange: '#ea580c',
        purple: '#9333ea', violet: '#7c3aed', pink: '#db2777', cyan: '#0891b2', teal: '#0d9488',
        white: '#ffffff', black: '#111827', gray: '#64748b', grey: '#64748b', silver: '#94a3b8',
        gold: '#d97706', brown: '#92400e', lime: '#65a30d', navy: '#1e3a8a', maroon: '#881337',
        olive: '#4d7c0f', aqua: '#06b6d4', fuchsia: '#c026d3'
    };

    function sanitizeColor(raw) {
        var c = unescapeBasic(raw).trim().replace(/^["']|["']$/g, '').toLowerCase();
        if (/^#?(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(c)) {
            return c.charAt(0) === '#' ? c : ('#' + c);
        }
        return NAMED_COLORS[c] || '';
    }

    function sanitizeLinkHref(raw) {
        var u = unescapeBasic(raw).trim().replace(/^["']|["']$/g, '');
        if (!u || /^(?:javascript|vbscript|data):/i.test(u)) return '';
        if (/^https?:\/\//i.test(u) || u.charAt(0) === '/' || u.charAt(0) === '#') return u;
        if (/^www\./i.test(u)) return 'https://' + u;
        if (u.indexOf('..') !== -1) return '';
        return SITE_ROOT + u.replace(/^\.\//, '');
    }

    function quickPreviewHtml(raw) {
        var blocks = [];
        function stash(html) {
            if (!html) return '';
            var key = '%%MNC_PREV_' + blocks.length + '%%';
            blocks.push(html);
            return key;
        }

        var s = escapeHtml(raw || '').replace(/\r\n?/g, '\n');
        s = s.replace(/\[code(?:=([^\]]{1,24}))?\]([\s\S]*?)\[\/code\]/gi, function (_, lang, code) {
            var lAttr = lang ? ' data-lang="' + escapeHtml(unescapeBasic(lang).trim().toLowerCase()) + '"' : '';
            return stash('<pre class="mnc-bb-code"' + lAttr + '><code>' + code.replace(/^\n+|\n+$/g, '') + '</code></pre>');
        });

        // Mehrere Durchläufe für sauber verschachtelte Formatierungs-, Farb-, Größen-, Zitat- & Spoiler-Tags
        for (var pass = 0; pass < 3; pass++) {
            s = s.replace(/\[b\]([\s\S]*?)\[\/b\]/gi, '<strong>$1</strong>');
            s = s.replace(/\[i\]([\s\S]*?)\[\/i\]/gi, '<em>$1</em>');
            s = s.replace(/\[u\]([\s\S]*?)\[\/u\]/gi, '<span class="mnc-bb-u" style="text-decoration:underline">$1</span>');
            s = s.replace(/\[s\]([\s\S]*?)\[\/s\]/gi, '<del>$1</del>');
            s = s.replace(/\[sub\]([\s\S]*?)\[\/sub\]/gi, '<sub>$1</sub>');
            s = s.replace(/\[sup\]([\s\S]*?)\[\/sup\]/gi, '<sup>$1</sup>');
            s = s.replace(/\[h([1-6])\]([\s\S]*?)\[\/h\1\]/gi, '<h$1 style="margin:0.35rem 0;">$2</h$1>');
            s = s.replace(/\[(left|center|right|justify)\]([\s\S]*?)\[\/\1\]/gi, '<div style="text-align:$1;">$2</div>');
            s = s.replace(/\[color=([^\]]+)\]([\s\S]*?)\[\/color\]/gi, function (m, col, body) {
                var safeCol = sanitizeColor(col);
                return safeCol ? '<span style="color:' + safeCol + ';">' + body + '</span>' : body;
            });
            s = s.replace(/\[font=(?:&quot;|")?(\d{1,2})(?:&quot;|")?=#?([0-9a-f]{3}|[0-9a-f]{6})(?:=[^\]]*)?\]([\s\S]*?)\[\/font\]/gi, function (_, px, hex, body) {
                var sz = Math.max(10, Math.min(36, parseInt(px, 10) || 14));
                return '<span style="font-size:' + sz + 'px;color:#' + hex.toLowerCase() + ';">' + body + '</span>';
            });
            s = s.replace(/\[(?:size|font)=(?:&quot;|")?(\d{1,2})(?:px)?(?:&quot;|")?\]([\s\S]*?)\[\/(?:size|font)\]/gi, function (_, px, body) {
                var sz = Math.max(10, Math.min(36, parseInt(px, 10) || 14));
                return '<span style="font-size:' + sz + 'px;">' + body + '</span>';
            });
            s = s.replace(/\[font=#?([0-9a-f]{6})\]([\s\S]*?)\[\/font\]/gi, '<span style="color:#$1;">$2</span>');
            s = s.replace(/\[quote(?:=([^\]]*))?\]((?:(?!\[quote\b|\[\/quote\]).)*?)\[\/quote\]/gis, function (_, author, body) {
                var cite = author && author.trim() !== '' ? '<cite class="mnc-bb-quote-author">' + author.trim() + ' schrieb:</cite>' : '';
                return '<blockquote class="mnc-bb-quote">' + cite + '<div>' + body.trim() + '</div></blockquote>';
            });
            s = s.replace(/\[spoiler(?:=([^\]]*))?\]((?:(?!\[spoiler\b|\[\/spoiler\]).)*?)\[\/spoiler\]/gis, function (_, lbl, body) {
                return '<details class="mnc-bb-spoiler" open><summary>' + (lbl && lbl.trim() !== '' ? lbl.trim() : 'Spoiler anzeigen') + '</summary><div>' + body.trim() + '</div></details>';
            });
        }
        s = s.replace(/\[font=[a-z0-9 ,\-_]{1,40}\]([\s\S]*?)\[\/font\]/gi, '$1');
        s = s.replace(/\[info\]([\s\S]*?)\[\/info\]/gi, '<div class="mnc-alert mnc-alert-warning" style="margin:0.4rem 0;">$1</div>');
        s = s.replace(/\[hr\]/gi, '<hr class="mnc-divider">');
        s = s.replace(/\[list(?:=(1))?\]([\s\S]*?)\[\/list\]/gi, function (_, ord, inner) {
            var tag = ord === '1' ? 'ol' : 'ul';
            var items = inner.split(/\[\*\]/i).map(function (p) { return p.trim(); }).filter(Boolean);
            return items.length ? '<' + tag + ' class="mnc-bb-list"><li>' + items.join('</li><li>') + '</li></' + tag + '>' : '';
        });
        s = s.replace(/\[table\]([\s\S]*?)\[\/table\]/gi, function (_, inner) {
            var t = inner
                .replace(/\[tr\]([\s\S]*?)\[\/tr\]/gi, '<tr>$1</tr>')
                .replace(/\[th\]([\s\S]*?)\[\/th\]/gi, '<th>$1</th>')
                .replace(/\[td\]([\s\S]*?)\[\/td\]/gi, '<td>$1</td>')
                .replace(/\s*(<\/?(?:tr|th|td)>)\s*/gi, '$1');
            return '<table class="mnc-table mnc-bb-table"><tbody>' + t.trim() + '</tbody></table>';
        });
        s = s.replace(/\[email=([^\]]+)\]([\s\S]*?)\[\/email\]/gi, function (_, addr, lbl) {
            var mail = unescapeBasic(addr).trim().replace(/^["']|["']$/g, '');
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail)) return lbl || addr;
            var esc = escapeHtml(mail);
            return '<a href="mailto:' + esc + '">' + (lbl && lbl.trim() !== '' ? lbl : esc) + '</a>';
        });
        s = s.replace(/\[email\]([^\s\[\]<>]{3,160})\[\/email\]/gi, function (_, addr) {
            var mail = unescapeBasic(addr).trim();
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail)) return addr;
            var esc = escapeHtml(mail);
            return '<a href="mailto:' + esc + '">' + esc + '</a>';
        });
        s = s.replace(/\[lightbox=([^\]]+)\]([\s\S]*?)\[\/lightbox\]/gi, function (_, fullU, thumbU) {
            return stash(renderPreviewImage(fullU, thumbU, ''));
        });
        s = s.replace(/\[imglight=([^\]]+)\]([\s\S]*?)\[\/imglight\]/gi, function (_, fullU, thumbU) {
            return stash(renderPreviewImage(fullU, thumbU, ''));
        });
        s = s.replace(/\[imglight\]([\s\S]*?)\[\/imglight\]/gi, function (_, u) {
            return stash(renderPreviewImage(u, u, ''));
        });
        s = s.replace(/\[imgc\]([\s\S]*?)\[\/imgc\]/gi, function (_, u) {
            return stash(renderPreviewImage(u, u, 'center'));
        });
        s = s.replace(/\[imgl\]([\s\S]*?)\[\/imgl\]/gi, function (_, u) {
            return stash(renderPreviewImage(u, u, 'left'));
        });
        s = s.replace(/\[imgr\]([\s\S]*?)\[\/imgr\]/gi, function (_, u) {
            return stash(renderPreviewImage(u, u, 'right'));
        });
        s = s.replace(/\[img\]([\s\S]*?)\[\/img\]/gi, function (_, u) {
            return stash(renderPreviewImage(u, u, ''));
        });
        s = s.replace(/\[url=([^\]]+)\]([\s\S]*?)\[\/url\]/gi, function (_, rawU, lbl) {
            var href = sanitizeLinkHref(rawU);
            if (!href) return lbl || rawU;
            var isExt = /^https?:\/\//i.test(href);
            var attrs = isExt ? ' target="_blank" rel="noopener noreferrer"' : '';
            var text = (lbl && lbl.trim() !== '') ? lbl : escapeHtml(href);
            return '<a href="' + escapeHtml(href) + '"' + attrs + '>' + text + '</a>';
        });
        s = s.replace(/\[url\]([\s\S]*?)\[\/url\]/gi, function (_, rawU) {
            var href = sanitizeLinkHref(rawU);
            if (!href) return rawU;
            var isExt = /^https?:\/\//i.test(href);
            var attrs = isExt ? ' target="_blank" rel="noopener noreferrer"' : '';
            var esc = escapeHtml(href);
            return '<a href="' + esc + '"' + attrs + '>' + esc + '</a>';
        });
        s = s.replace(/\[(youtube|vimeo|dailymotion|twitch|streammp4|streamwebm|streammp3|streamm4a|plfile|video|mvs)(?:=([^\]]*))?\]([\s\S]*?)\[\/\1\]/gi, function (_, tag, arg, inner) {
            return stash(renderPreviewMediaTag(String(tag).toLowerCase(), (inner || '').trim() || (arg || '').trim()));
        });
        s = replacePreviewSmiliesSafe(s);
        s = s.replace(/\n/g, '<br>');
        s = s.replace(/(<\/(?:div|h[1-6]|blockquote|table|ul|ol|details)>|<hr[^>]*>)\s*<br>/gi, '$1');
        s = s.replace(/(<br>\s*){3,}/gi, '<br><br>');
        for (var bi = 0; bi < blocks.length; bi++) {
            s = s.split('%%MNC_PREV_' + bi + '%%').join(blocks[bi]);
        }
        return s || '<span class="mnc-muted">Noch kein Text eingegeben…</span>';
    }
    window.MNC_BBCODE_PREVIEW = quickPreviewHtml;

    function makeBtn(cfg, ta, previewCtrl) {
        if (cfg.sep) {
            var sep = document.createElement('span');
            sep.className = 'mnc-ed-sep';
            return sep;
        }
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = cfg.plain ? 'mnc-ed-btn is-plain' : 'mnc-ed-btn';
        btn.innerHTML = cfg.html;
        btn.title = cfg.title;
        if (cfg.action === 'preview' && previewCtrl) {
            previewCtrl.eyeBtn = btn;
        }
        btn.addEventListener('click', function () {
            if (cfg.action === 'strip') {
                var start = ta.selectionStart || 0;
                var end = ta.selectionEnd || 0;
                if (end > start) {
                    var clean = ta.value.substring(start, end).replace(/\[\/?[a-z0-9]+(?:=[^\]]*)?\]/gi, '');
                    ta.value = ta.value.substring(0, start) + clean + ta.value.substring(end);
                    ta.focus();
                    ta.dispatchEvent(new Event('input'));
                }
            } else if (cfg.action === 'preview' && previewCtrl) {
                previewCtrl.toggle();
            } else if (cfg.action === 'open_help') {
                var isAcpHelp = window.location.pathname.indexOf('/admin') !== -1;
                window.open((isAcpHelp ? '../' : '') + 'index.php?route=help', '_blank', 'noopener');
            } else if (cfg.action === 'prompt_url') {
                var url = window.prompt('Ziel-URL eingeben (z. B. https://mynextcms.de):', 'https://');
                if (url && url.trim() !== '' && url.trim() !== 'https://') {
                    var cleanUrl = url.trim();
                    var s0 = ta.selectionStart || 0;
                    var e0 = ta.selectionEnd || 0;
                    if (e0 > s0) {
                        wrapSelection(ta, '[url=' + cleanUrl + ']', '[/url]');
                    } else {
                        var tagOpen = '[url=' + cleanUrl + ']';
                        var tagClose = '[/url]';
                        ta.value = ta.value.substring(0, s0) + tagOpen + cleanUrl + tagClose + ta.value.substring(e0);
                        ta.focus();
                        ta.setSelectionRange(s0 + tagOpen.length, s0 + tagOpen.length + cleanUrl.length);
                        ta.dispatchEvent(new Event('input'));
                    }
                }
            } else if (cfg.action === 'prompt_email') {
                var sE = ta.selectionStart || 0;
                var eE = ta.selectionEnd || 0;
                if (eE > sE) {
                    wrapSelection(ta, '[email]', '[/email]');
                } else {
                    var mail = window.prompt('E-Mail-Adresse eingeben (z. B. info@mynextcms.de):', '');
                    if (mail && mail.trim() !== '') {
                        insertText(ta, '[email]' + mail.trim() + '[/email]');
                    }
                }
            } else if (cfg.action === 'prompt_img' || cfg.action === 'prompt_imgl' || cfg.action === 'prompt_imgr' || cfg.action === 'prompt_imglight') {
                var tagImg = cfg.action.replace('prompt_', '');
                var img = window.prompt('Bild-URL oder Pfad eingeben (z. B. uploads/media/bild.webp):', 'https://');
                if (img && img.trim() !== '' && img.trim() !== 'https://') {
                    insertText(ta, '[' + tagImg + ']' + img.trim() + '[/' + tagImg + ']');
                }
            } else if (cfg.prompt) {
                var selStart = ta.selectionStart || 0;
                var selEnd = ta.selectionEnd || 0;
                if (selEnd > selStart) {
                    wrapSelection(ta, cfg.open, cfg.close);
                } else {
                    var val = window.prompt(cfg.prompt, cfg.placeholder || '');
                    if (val !== null && val.trim() !== '') {
                        insertText(ta, cfg.open + val.trim() + cfg.close);
                    }
                }
            } else if (cfg.insert !== undefined) {
                insertText(ta, cfg.insert);
            } else {
                wrapSelection(ta, cfg.open, cfg.close);
            }
            if (previewCtrl && previewCtrl.isOpen()) {
                previewCtrl.refresh();
            }
        });
        return btn;
    }

    function makeSmilieBtn(sm, ta, lazy) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'mnc-ed-smilie';
        b.title = (sm.title || sm.code) + ' (' + sm.code + ')';
        b.setAttribute('data-sm-search', ((sm.code || '') + ' ' + (sm.title || '')).toLowerCase());
        if (sm.img) {
            var img = document.createElement('img');
            img.src = resolveSmilieUrl(sm.img);
            img.alt = sm.title || sm.code;
            if (lazy) {
                img.loading = 'lazy';
            }
            b.appendChild(img);
        } else {
            b.textContent = sm.glyph || sm.code;
        }
        b.addEventListener('click', function () {
            insertText(ta, sm.code);
        });
        return b;
    }

    var registeredEditors = {};
    window.__mncInsertSmilie = function (edKey, code) {
        var targetTa = registeredEditors[edKey];
        if (targetTa && typeof code === 'string') {
            insertText(targetTa, code);
        }
    };

    function openSmiliePopup(edKey) {
        var all = PRIMARY_SMILIES.concat(EXTRA_SMILIES);
        var win = window.open('', 'mncSmiliePopup', 'width=560,height=520,scrollbars=yes,resizable=yes');
        if (!win) {
            return;
        }
        var itemsHtml = '';
        all.forEach(function (sm) {
            if (!sm || !sm.code) {
                return;
            }
            var label = sm.img
                ? '<img src="' + escapeHtml(resolveSmilieUrl(sm.img)) + '" alt="' + escapeHtml(sm.title || sm.code) + '">'
                : escapeHtml(sm.glyph || sm.code);
            var safeCode = escapeHtml(sm.code);
            var safeTitle = escapeHtml((sm.title || sm.code) + ' (' + sm.code + ')');
            var safeSearch = escapeHtml(((sm.code || '') + ' ' + (sm.title || '')).toLowerCase());
            itemsHtml += '<button type="button" class="sm" data-code="' + safeCode + '" data-q="' + safeSearch + '" title="' + safeTitle + '">' + label + '</button>';
        });
        var docHtml = '<!doctype html><html lang="de"><head><meta charset="utf-8"><title>Smilies – MyNextCMS</title>'
            + '<style>body{margin:0;font:12px/1.4 system-ui,-apple-system,Segoe UI,sans-serif;background:#f4f8f5;color:#1e293b;}'
            + '.top{position:sticky;top:0;background:linear-gradient(180deg,#e4f1e7,#d2e5d6);padding:8px 12px;border-bottom:1px solid #b9d0bf;display:flex;gap:8px;align-items:center;}'
            + '.top input{flex:1;padding:5px 8px;border:1px solid #b5cab9;border-radius:4px;font-size:12px;}'
            + '.grid{display:flex;flex-wrap:wrap;gap:4px;padding:10px;}'
            + '.sm{min-width:32px;min-height:30px;padding:3px 5px;border:1px solid transparent;border-radius:4px;background:#fff;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;}'
            + '.sm:hover{border-color:#2b8a3e;background:#e8f5ec;}.sm img{max-height:36px;max-width:80px;display:block;}</style></head><body>'
            + '<div class="top"><strong>Smilies (' + all.length + ')</strong><input id="q" type="search" placeholder="Smilie suchen…" autofocus></div>'
            + '<div class="grid" id="g">' + itemsHtml + '</div>'
            + '<script>(function(){var k=' + JSON.stringify(edKey) + ';'
            + 'document.getElementById("g").addEventListener("click",function(ev){var b=ev.target.closest(".sm");if(!b)return;if(window.opener&&window.opener.__mncInsertSmilie){window.opener.__mncInsertSmilie(k,b.getAttribute("data-code"));}});'
            + 'document.getElementById("q").addEventListener("input",function(ev){var v=(ev.target.value||"").trim().toLowerCase();document.querySelectorAll(".sm").forEach(function(b){b.style.display=(!v||(b.getAttribute("data-q")||"").indexOf(v)!==-1)?"":"none";});});'
            + '})();<\/script></body></html>';
        win.document.open();
        win.document.write(docHtml);
        win.document.close();
        win.focus();
    }

    var edSeq = 0;
    document.querySelectorAll('textarea[data-mnc-bbcode="1"]').forEach(function (ta) {
        if (ta.dataset.mncEditorInit === '1') {
            return;
        }
        ta.dataset.mncEditorInit = '1';
        var edKey = ta.id || ('mnc_ed_' + (++edSeq));
        registeredEditors[edKey] = ta;

        var shell = document.createElement('div');
        shell.className = 'mnc-ed-shell';

        var head = document.createElement('div');
        head.className = 'mnc-ed-head';

        var preview = document.createElement('div');
        preview.className = 'mnc-ed-preview-card';
        preview.style.display = 'none';
        var previewHead = document.createElement('div');
        previewHead.className = 'mnc-ed-preview-head';
        previewHead.innerHTML = '<span>Vorschau</span>';
        var previewClose = document.createElement('button');
        previewClose.type = 'button';
        previewClose.className = 'mnc-ed-preview-close';
        previewClose.title = 'Vorschau schließen';
        previewClose.innerHTML = '&times;';
        previewHead.appendChild(previewClose);
        var previewBody = document.createElement('div');
        previewBody.className = 'mnc-ed-preview-body';
        preview.appendChild(previewHead);
        preview.appendChild(previewBody);

        var previewCtrl = {
            isOpen: function () { return preview.style.display !== 'none'; },
            refresh: function () {
                previewBody.innerHTML = quickPreviewHtml(ta.value);
            },
            open: function (scroll) {
                previewBody.innerHTML = quickPreviewHtml(ta.value);
                preview.style.display = 'block';
                if (scroll) { preview.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
            },
            close: function () {
                preview.style.display = 'none';
                previewBody.innerHTML = '';
            },
            toggle: function (scroll) {
                if (previewCtrl.isOpen()) {
                    previewCtrl.close();
                } else {
                    previewCtrl.open(scroll);
                }
            }
        };
        previewClose.addEventListener('click', function () {
            previewCtrl.close();
        });

        // Zeile 1: Textformatierung, Überschriften, Ausrichtung, Blöcke & Vorschau-Auge
        var row1 = document.createElement('div');
        row1.className = 'mnc-ed-row';
        row1.setAttribute('role', 'toolbar');
        row1.setAttribute('aria-label', 'Formatierung Zeile 1');
        ROW1.forEach(function (cfg) {
            row1.appendChild(makeBtn(cfg, ta, previewCtrl));
        });

        // Zeile 2: Links, Bilder, Tabelle, Farbpalette, Größe, Sonderzeichen & Video-/Medien-AddOn-Buttons kompakt auf 1 Zeile
        var row2 = document.createElement('div');
        row2.className = 'mnc-ed-row';
        row2.setAttribute('role', 'toolbar');
        row2.setAttribute('aria-label', 'Formatierung Zeile 2');

        ROW2_LEFT.forEach(function (cfg) {
            row2.appendChild(makeBtn(cfg, ta, previewCtrl));
        });

        var sep1 = document.createElement('span');
        sep1.className = 'mnc-ed-sep';
        row2.appendChild(sep1);

        var colorWrap = document.createElement('span');
        colorWrap.className = 'mnc-ed-colorwrap';
        var colorGridBtn = document.createElement('button');
        colorGridBtn.type = 'button';
        colorGridBtn.className = 'mnc-ed-btn';
        colorGridBtn.title = 'Eigene Textfarbe wählen';
        colorGridBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true">'
            + '<rect x="1" y="1" width="3.5" height="3.5" rx="0.5" fill="#f43f5e"/>'
            + '<rect x="6.25" y="1" width="3.5" height="3.5" rx="0.5" fill="#f59e0b"/>'
            + '<rect x="11.5" y="1" width="3.5" height="3.5" rx="0.5" fill="#22c55e"/>'
            + '<rect x="1" y="6.25" width="3.5" height="3.5" rx="0.5" fill="#ec4899"/>'
            + '<rect x="6.25" y="6.25" width="3.5" height="3.5" rx="0.5" fill="#38bdf8"/>'
            + '<rect x="11.5" y="6.25" width="3.5" height="3.5" rx="0.5" fill="#6366f1"/>'
            + '<rect x="1" y="11.5" width="3.5" height="3.5" rx="0.5" fill="#a855f7"/>'
            + '<rect x="6.25" y="11.5" width="3.5" height="3.5" rx="0.5" fill="#14b8a6"/>'
            + '<rect x="11.5" y="11.5" width="3.5" height="3.5" rx="0.5" fill="#334155"/>'
            + '</svg>';
        var customColor = document.createElement('input');
        customColor.type = 'color';
        customColor.className = 'mnc-ed-colorpick-hidden';
        customColor.value = '#1d4ed8';
        customColor.tabIndex = -1;
        customColor.setAttribute('aria-label', 'Eigene Textfarbe');
        colorGridBtn.addEventListener('click', function () {
            customColor.click();
        });
        customColor.addEventListener('change', function () {
            wrapSelection(ta, '[color=' + customColor.value + ']', '[/color]');
            if (previewCtrl.isOpen()) { previewCtrl.refresh(); }
        });
        colorWrap.appendChild(colorGridBtn);
        colorWrap.appendChild(customColor);
        row2.appendChild(colorWrap);

        var palette = document.createElement('span');
        palette.className = 'mnc-ed-swatches';
        SWATCHES.forEach(function (hex) {
            var sw = document.createElement('button');
            sw.type = 'button';
            sw.className = 'mnc-ed-swatch';
            sw.style.background = hex;
            sw.title = 'Textfarbe ' + hex;
            sw.addEventListener('click', function () {
                wrapSelection(ta, '[color=' + hex + ']', '[/color]');
                if (previewCtrl.isOpen()) { previewCtrl.refresh(); }
            });
            palette.appendChild(sw);
        });
        row2.appendChild(palette);

        ROW2_RIGHT.forEach(function (cfg) {
            row2.appendChild(makeBtn(cfg, ta, previewCtrl));
        });

        // Medien-/Plugin-Buttons (z. B. Video-Mediathek-Cores) kompakt rechts auf Zeile 2 einbinden
        var mediaList = PLUGIN_BUTTONS.filter(function (cfg) { return cfg && cfg.open && cfg.close; });
        if (mediaList.length > 0) {
            var sep4 = document.createElement('span');
            sep4.className = 'mnc-ed-sep';
            row2.appendChild(sep4);
            mediaList.forEach(function (cfg) {
                var b = makeBtn(cfg, ta, previewCtrl);
                b.classList.add('mnc-ed-media-btn');
                row2.appendChild(b);
            });
        } else {
            var sep4f = document.createElement('span');
            sep4f.className = 'mnc-ed-sep';
            row2.appendChild(sep4f);
            row2.appendChild(makeBtn(FALLBACK_YT_BTN, ta, previewCtrl));
        }

        head.appendChild(row1);
        head.appendChild(row2);

        // Schutz gegen HTML5-<label>-Klickumleitung: falls Textarea in <label> steckt, Shell sauber in <div class="mnc-field"> umbetten
        var origParent = ta.parentNode;
        if (origParent && origParent.tagName === 'LABEL') {
            var fieldDiv = document.createElement('div');
            fieldDiv.className = origParent.className || 'mnc-field';
            if (origParent.id) { fieldDiv.id = origParent.id; }
            if (origParent.getAttribute('style')) { fieldDiv.setAttribute('style', origParent.getAttribute('style')); }
            var captionLbl = document.createElement('label');
            if (!ta.id) { ta.id = edKey; }
            captionLbl.setAttribute('for', ta.id);
            while (origParent.firstChild) {
                var ch = origParent.firstChild;
                if (ch === ta) {
                    origParent.removeChild(ch);
                    continue;
                }
                captionLbl.appendChild(ch);
            }
            if (captionLbl.childNodes.length > 0) {
                fieldDiv.appendChild(captionLbl);
            }
            fieldDiv.appendChild(shell);
            origParent.parentNode.replaceChild(fieldDiv, origParent);
        } else {
            origParent.insertBefore(shell, ta);
        }
        shell.appendChild(head);

        // Eigenständige Vorschau-Karte oberhalb der Formular-Karte bzw. direkt über dem Editor platzieren
        var cardAnchor = shell.closest ? shell.closest('.mnc-cmt-write-card, section.mnc-f3-compose, section.mnc-uc-panel') : null;
        if (cardAnchor && cardAnchor.parentNode) {
            cardAnchor.parentNode.insertBefore(preview, cardAnchor);
        } else if (shell.parentNode) {
            shell.parentNode.insertBefore(preview, shell);
        }

        var taWrap = document.createElement('div');
        taWrap.className = 'mnc-ed-textarea-wrap';
        ta.classList.add('mnc-ed-textarea');
        taWrap.appendChild(ta);

        var counter = document.createElement('div');
        counter.className = 'mnc-ed-counter';
        var prevTimer = null;
        function updateCounter() {
            var len = (ta.value || '').length;
            var max = ta.getAttribute('maxlength');
            counter.textContent = max ? (len + ' / ' + max + ' Zeichen') : (len + ' Zeichen');
            if (previewCtrl.isOpen()) {
                if (prevTimer) { window.clearTimeout(prevTimer); }
                prevTimer = window.setTimeout(function () {
                    if (previewCtrl.isOpen()) {
                        previewCtrl.refresh();
                    }
                }, 150);
            }
        }
        ta.addEventListener('input', updateCounter);
        if (ta.form) {
            ta.form.addEventListener('reset', function () {
                window.setTimeout(function () {
                    previewCtrl.close();
                    updateCounter();
                }, 0);
            });
        }
        updateCounter();
        taWrap.appendChild(counter);
        shell.appendChild(taWrap);

        // Tab-Panel direkt UNTER der Textarea (Smilies + optionale Tabs Optionen & Dateianhang!)
        var smPanel = document.createElement('div');
        smPanel.className = 'mnc-ed-smilies-panel';

        var smTabBar = document.createElement('div');
        smTabBar.className = 'mnc-ed-smilies-tabbar';
        var smTabBtn = document.createElement('button');
        smTabBtn.type = 'button';
        smTabBtn.className = 'mnc-ed-smilies-tab is-active';
        smTabBtn.textContent = 'Smilies';
        smTabBar.appendChild(smTabBtn);
        smPanel.appendChild(smTabBar);

        var smPaneWrap = document.createElement('div');
        smPaneWrap.className = 'mnc-ed-tab-pane';

        var smGrid = document.createElement('div');
        smGrid.className = 'mnc-ed-smilies-grid';
        PRIMARY_SMILIES.forEach(function (sm) {
            smGrid.appendChild(makeSmilieBtn(sm, ta, false));
        });
        smPaneWrap.appendChild(smGrid);

        var smExtraWrap = document.createElement('div');
        smExtraWrap.className = 'mnc-ed-smilies-extra-wrap';
        smExtraWrap.style.display = 'none';

        if (EXTRA_SMILIES.length > 24) {
            var smFilter = document.createElement('input');
            smFilter.type = 'search';
            smFilter.className = 'mnc-ed-smilie-search';
            smFilter.placeholder = 'Smilie suchen (Name oder Code)…';
            smFilter.addEventListener('input', function () {
                var q = (smFilter.value || '').trim().toLowerCase();
                smExtra.querySelectorAll('.mnc-ed-smilie').forEach(function (btn) {
                    var hay = btn.getAttribute('data-sm-search') || '';
                    btn.style.display = (q === '' || hay.indexOf(q) !== -1) ? '' : 'none';
                });
            });
            smExtraWrap.appendChild(smFilter);
        }

        var smExtra = document.createElement('div');
        smExtra.className = 'mnc-ed-smilies-grid mnc-ed-smilies-extra';
        var extraRendered = false;
        function ensureExtraRendered() {
            if (extraRendered) {
                return;
            }
            extraRendered = true;
            EXTRA_SMILIES.forEach(function (sm) {
                smExtra.appendChild(makeSmilieBtn(sm, ta, true));
            });
        }
        smExtraWrap.appendChild(smExtra);
        smPaneWrap.appendChild(smExtraWrap);

        var smFoot = document.createElement('div');
        smFoot.className = 'mnc-ed-smilies-foot';

        if (EXTRA_SMILIES.length > 0) {
            var moreBtn = document.createElement('button');
            moreBtn.type = 'button';
            moreBtn.className = 'mnc-ed-mini-btn';
            moreBtn.textContent = 'Mehr Smilies (+' + EXTRA_SMILIES.length + ') \u25BE';
            moreBtn.addEventListener('click', function () {
                ensureExtraRendered();
                var open = smExtraWrap.style.display === 'none';
                smExtraWrap.style.display = open ? 'block' : 'none';
                moreBtn.textContent = open
                    ? 'Weniger Smilies \u25B4'
                    : 'Mehr Smilies (+' + EXTRA_SMILIES.length + ') \u25BE';
            });
            smFoot.appendChild(moreBtn);
        }

        var popupBtn = document.createElement('button');
        popupBtn.type = 'button';
        popupBtn.className = 'mnc-ed-mini-btn';
        popupBtn.textContent = 'Im Fenster öffnen';
        popupBtn.addEventListener('click', function () {
            openSmiliePopup(edKey);
        });
        smFoot.appendChild(popupBtn);

        var helpLink = document.createElement('a');
        helpLink.className = 'mnc-ed-help-link';
        var isAcp = window.location.pathname.indexOf('/admin') !== -1;
        helpLink.href = (isAcp ? '../' : '') + 'index.php?route=help';
        helpLink.target = '_blank';
        helpLink.rel = 'noopener';
        helpLink.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" style="vertical-align:-2px;margin-right:3px;" aria-hidden="true"><circle cx="12" cy="12" r="9.5" fill="#2563eb" stroke="#1e3a8a" stroke-width="1.4"/><path d="M9.4 9.5a2.7 2.7 0 0 1 5.2.9c0 1.8-2.6 2.1-2.6 3.7" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/><circle cx="12" cy="17.4" r="1.25" fill="#fff"/></svg>Smilie-Hilfe';
        smFoot.appendChild(helpLink);

        smPaneWrap.appendChild(smFoot);
        smPanel.appendChild(smPaneWrap);

        // Optionale Zusatz-Tabs aus dem umgebenden Formular (data-mnc-ed-tab-for="<ta-id>") einbetten
        var tabItems = [{ btn: smTabBtn, pane: smPaneWrap }];
        if (ta.id) {
            document.querySelectorAll('[data-mnc-ed-tab-for="' + ta.id + '"]').forEach(function (slot) {
                var label = slot.getAttribute('data-mnc-ed-tab-label') || 'Optionen';
                var tBtn = document.createElement('button');
                tBtn.type = 'button';
                tBtn.className = 'mnc-ed-smilies-tab';
                tBtn.textContent = label;
                smTabBar.appendChild(tBtn);

                slot.classList.add('mnc-ed-tab-pane');
                slot.style.display = 'none';
                smPanel.appendChild(slot);
                tabItems.push({ btn: tBtn, pane: slot });
            });
        }
        tabItems.forEach(function (item) {
            item.btn.addEventListener('click', function () {
                tabItems.forEach(function (other) {
                    var active = other === item;
                    other.btn.classList.toggle('is-active', active);
                    other.pane.style.display = active ? '' : 'none';
                });
            });
        });

        shell.appendChild(smPanel);

        // Externe "Vorschau"-Buttons mit data-mnc-preview-for="<textarea-id>" direkt verdrahten
        if (ta.id) {
            document.querySelectorAll('[data-mnc-preview-for="' + ta.id + '"]').forEach(function (pBtn) {
                pBtn.addEventListener('click', function () {
                    previewCtrl.toggle(true);
                });
            });
        }
    });

    // 2-Klick-DSGVO-YouTube-Loader im Frontend
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest ? ev.target.closest('.mnc-yt-load-btn') : null;
        if (!btn) {
            return;
        }
        var box = btn.closest('.mnc-bb-yt');
        if (!box) {
            return;
        }
        var embed = box.getAttribute('data-yt-embed');
        if (!embed || embed.indexOf('https://www.youtube-nocookie.com/embed/') !== 0) {
            return;
        }
        var frameWrap = document.createElement('div');
        frameWrap.style.cssText = 'position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:8px;';
        var ifr = document.createElement('iframe');
        ifr.src = embed;
        ifr.allowFullscreen = true;
        ifr.loading = 'lazy';
        ifr.referrerPolicy = 'strict-origin-when-cross-origin';
        ifr.style.cssText = 'position:absolute;top:0;left:0;width:100%;height:100%;border:0;';
        frameWrap.appendChild(ifr);
        box.innerHTML = '';
        box.appendChild(frameWrap);
    });
})();
