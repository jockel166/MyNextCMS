<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\LinkUs;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Icons;
use MyNextCMS\Services\Pagination;
use PDO;

/**
 * 1-Klick-AddOn #5: Link Us – Werbe- & Partner-Banner mit Format-Tabs, Textlink & 1-Klick-Kopieren (0 Core-Patches).
 */
final class Plugin implements PluginInterface
{
    private const string TABLE = 'plug_linkus_banners';
    private const string CONFIG_GROUP = 'plugin_link_us';

    /** @var array<int, bool> */
    private static array $schemaEnsuredFor = [];

    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.link_us', 'Link-Us-Banner verwalten');
        $manager->registerAdminMenuGroup('link_us', 'LinkUs', 'link', 110);
        $manager->registerAdminMenu('link_us', 'link-us-admin', 'Banner verwalten', 'link', 'plugin.link_us', 10);
        $manager->registerAdminMenu('link_us', 'link-us-admin&tab=new', 'Neuen Banner anlegen', 'plus', 'plugin.link_us', 20);

        $manager->frontendRouter()->add('link-us', fn(Request $r, App $app): Response => $this->renderFrontend($r, $app), ['GET']);
        $manager->adminRouter()->add('link-us-admin', fn(Request $r, AdminApp $admin): Response => $this->handleAdmin($r, $admin), ['GET', 'POST'], 'plugin.link_us');

        $manager->registerWidget('link_us_box', 'Link Us', static function (array $wCfg, string $zone, ?App $app = null): string {
            if (!$app instanceof App) {
                return '<a class="mnc-btn mnc-btn-sm" href="index.php?route=link-us">Banner &amp; Codes</a>';
            }
            self::ensureTable($app->db());
            $e = static fn(mixed $v): string => Security::escape($v);
            $cnt = (int)($app->db()->fetchValue('SELECT COUNT(*) FROM ' . $app->db()->table(self::TABLE) . ' WHERE is_active = 1') ?? 0);
            $b = $app->db()->fetchOne(
                'SELECT * FROM ' . $app->db()->table(self::TABLE) . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC LIMIT 1'
            );
            $preview = '';
            if ($b !== null && trim((string)$b['image_url']) !== '') {
                $preview = '<div style="margin-bottom:0.45rem;text-align:center;"><a href="index.php?route=link-us"><img src="' . $e((string)$b['image_url']) . '" alt="' . $e((string)$b['title']) . '" style="max-width:100%;height:auto;border-radius:4px;"></a></div>';
            }
            $lbl = $cnt > 0 ? 'Alle ' . $cnt . ' Banner &amp; Codes' : 'Banner &amp; Codes';
            return $preview
                . '<div style="font-size:11.5px;margin-bottom:0.5rem;text-align:center;" class="mnc-muted">Verlinke unsere Community auf deiner Website oder im Forum!</div>'
                . '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=link-us" style="width:100%;justify-content:center;">' . Icons::svg('globe', 13) . ' ' . $lbl . '</a>';
        }, 'right');

        $manager->events()->listen('layout.after_footer', static function (string $html, array $ctx): string {
            $app = $ctx['app'] ?? null;
            if (!$app instanceof App || !$app->config()->getBool('plug_linkus_footer_bar', false)) {
                return $html;
            }
            return $html . '<div class="mnc-addon-linkus-foot" style="text-align:center;padding:0.35rem 0.75rem;font-size:11.5px;background:rgba(0,0,0,0.16);color:#d8e6ea;">'
                . '<a href="index.php?route=link-us" style="color:inherit;text-decoration:none;">' . Icons::svg('globe', 12) . ' Link Us &ndash; Banner &amp; Einbettungscodes</a>'
                . '</div>';
        }, 15);
    }

    public function install(Database $db, Config $config): void
    {
        self::ensureTable($db);
        if ($config->get('plug_linkus_footer_bar', null) === null) {
            $config->save($db, 'plug_linkus_footer_bar', true, self::CONFIG_GROUP);
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        try {
            $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table(self::TABLE));
        } catch (\Throwable) {
            // Ignorieren
        }
        $db->delete('config', ['group_name' => self::CONFIG_GROUP]);
    }

    private static function ensureTable(Database $db): void
    {
        $id = spl_object_id($db);
        if (!empty(self::$schemaEnsuredFor[$id])) {
            return;
        }
        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_linkus_banners` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                image_url TEXT NOT NULL DEFAULT '',
                target_url TEXT NOT NULL DEFAULT '',
                target_attr TEXT NOT NULL DEFAULT '_blank',
                alt_text TEXT NOT NULL DEFAULT '',
                width_px INTEGER NOT NULL DEFAULT 468,
                height_px INTEGER NOT NULL DEFAULT 60,
                sorting INTEGER NOT NULL DEFAULT 10,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $cols = array_map(static fn(array $r): string => (string)($r['name'] ?? ''), $db->fetchAll("PRAGMA table_info(`{$p}plug_linkus_banners`)"));
            if (!in_array('target_attr', $cols, true)) {
                $db->pdo()->exec("ALTER TABLE `{$p}plug_linkus_banners` ADD COLUMN target_attr TEXT NOT NULL DEFAULT '_blank'");
            }
            if (!in_array('alt_text', $cols, true)) {
                $db->pdo()->exec("ALTER TABLE `{$p}plug_linkus_banners` ADD COLUMN alt_text TEXT NOT NULL DEFAULT ''");
            }
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_linkus_banners` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(160) NOT NULL,
                `image_url` VARCHAR(255) NOT NULL DEFAULT '',
                `target_url` VARCHAR(500) NOT NULL DEFAULT '',
                `target_attr` VARCHAR(16) NOT NULL DEFAULT '_blank',
                `alt_text` VARCHAR(255) NOT NULL DEFAULT '',
                `width_px` SMALLINT UNSIGNED NOT NULL DEFAULT 468,
                `height_px` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                `sorting` INT NOT NULL DEFAULT 10,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_active_sort` (`is_active`, `sorting`)
            ) {$eng};");
            $cols = array_map(static fn(array $r): string => (string)($r['Field'] ?? ''), $db->fetchAll("SHOW COLUMNS FROM `{$p}plug_linkus_banners`"));
            if (!in_array('target_attr', $cols, true)) {
                $db->pdo()->exec("ALTER TABLE `{$p}plug_linkus_banners` ADD COLUMN `target_attr` VARCHAR(16) NOT NULL DEFAULT '_blank' AFTER `target_url`");
            }
            if (!in_array('alt_text', $cols, true)) {
                $db->pdo()->exec("ALTER TABLE `{$p}plug_linkus_banners` ADD COLUMN `alt_text` VARCHAR(255) NOT NULL DEFAULT '' AFTER `target_attr`");
            }
        }
        self::$schemaEnsuredFor[$id] = true;
    }

    /**
     * Ermittelt echte Bildabmessungen, Dateigröße und Intern/Extern-Status für einen Bannerpfad.
     *
     * @return array{is_external: bool, valid: bool, width: int, height: int, size_label: string}
     */
    private static function inspectImage(string $imageUrl, int $fallbackW, int $fallbackH): array
    {
        $raw = trim($imageUrl);
        if ($raw === '') {
            return ['is_external' => false, 'valid' => false, 'width' => $fallbackW, 'height' => $fallbackH, 'size_label' => ''];
        }
        if (preg_match('#^https?://#i', $raw)) {
            return ['is_external' => true, 'valid' => true, 'width' => $fallbackW, 'height' => $fallbackH, 'size_label' => ''];
        }
        $rel = ltrim(str_replace('\\', '/', $raw), '/');
        if (str_contains($rel, '..')) {
            return ['is_external' => false, 'valid' => false, 'width' => $fallbackW, 'height' => $fallbackH, 'size_label' => ''];
        }
        $abs = MNC_ROOT . '/' . $rel;
        if (!is_file($abs)) {
            return ['is_external' => false, 'valid' => false, 'width' => $fallbackW, 'height' => $fallbackH, 'size_label' => ''];
        }
        $w = $fallbackW;
        $h = $fallbackH;
        $info = @getimagesize($abs);
        if (is_array($info) && !empty($info[0]) && !empty($info[1])) {
            $w = (int)$info[0];
            $h = (int)$info[1];
        }
        $bytes = (int)@filesize($abs);
        $sizeLabel = $bytes >= 1024 ? (number_format($bytes / 1024, 1, ',', '.') . ' KB') : ($bytes . ' B');
        return ['is_external' => false, 'valid' => true, 'width' => $w, 'height' => $h, 'size_label' => $sizeLabel];
    }

    private function renderFrontend(Request $request, App $app): Response
    {
        self::ensureTable($app->db());
        $e = static fn(mixed $v): string => Security::escape($v);
        $siteName = $app->config()->getString('site_name', 'MyNextCMS');
        $baseUrl = rtrim($app->baseUrl($request), '/');
        $rows = $app->db()->fetchAll(
            'SELECT * FROM ' . $app->db()->table(self::TABLE) . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC'
        );

        $tabsHtml = '';
        $panelsHtml = '';
        $idx = 1;
        $icoCopy = Icons::svg('file-text', 13);

        foreach ($rows as $b) {
            $bid = (int)$b['id'];
            $title = trim((string)$b['title']) !== '' ? trim((string)$b['title']) : $siteName;
            $tgt = trim((string)$b['target_url']) !== '' ? trim((string)$b['target_url']) : ($baseUrl . '/');
            $tgtAttr = ((string)($b['target_attr'] ?? '_blank')) === '_self' ? '_self' : '_blank';
            $alt = trim((string)($b['alt_text'] ?? '')) !== '' ? trim((string)$b['alt_text']) : $title;
            $img = trim((string)$b['image_url']);
            $meta = self::inspectImage($img, (int)$b['width_px'], (int)$b['height_px']);
            $w = max(0, (int)$meta['width']);
            $h = max(0, (int)$meta['height']);
            $dimText = ($w > 0 && $h > 0) ? ($w . ' × ' . $h . ' px') : $title;
            $sizeSuffix = $meta['size_label'] !== '' ? ' (' . $meta['size_label'] . ')' : '';

            $absImg = $img === '' ? '' : (preg_match('#^https?://#i', $img) ? $img : ($baseUrl . '/' . ltrim($img, '/')));
            $dimHtmlAttr = ($w > 0 && $h > 0) ? ' width="' . $w . '" height="' . $h . '"' : '';
            $htmlCode = $absImg !== ''
                ? '<a target="' . $tgtAttr . '" href="' . $tgt . '"><img border="0" src="' . $absImg . '"' . $dimHtmlAttr . ' alt="' . $alt . '" title="' . $alt . '" /></a>'
                : '<a target="' . $tgtAttr . '" href="' . $tgt . '">' . $title . '</a>';
            $bbCode = $absImg !== ''
                ? '[url=' . $tgt . '][img]' . $absImg . '[/img][/url]'
                : '[url=' . $tgt . ']' . $title . '[/url]';

            $isFirst = ($idx === 1);
            $tabsHtml .= '<button type="button" class="mnc-lu-tab' . ($isFirst ? ' is-active' : '') . '" role="tab" aria-selected="' . ($isFirst ? 'true' : 'false') . '" data-lu-tab="' . $idx . '">' . $e($dimText) . '</button>';

            $stageHtml = $img !== ''
                ? '<div class="mnc-lu-stage"><a href="' . $e($tgt) . '" target="' . $e($tgtAttr) . '" rel="noopener noreferrer"><img src="' . $e($img) . '" alt="' . $e($alt) . '" title="' . $e($alt) . '" style="max-width:100%;height:auto;display:block;"></a></div>'
                : '';

            $panelsHtml .= '<div class="mnc-lu-panel' . ($isFirst ? ' is-active' : '') . '" role="tabpanel" data-lu-panel="' . $idx . '">'
                . '<div class="mnc-lu-panel-hd"><strong style="font-size:14.5px;color:var(--mnc-text,#14532d);">' . $e($title) . '</strong>'
                . '<span class="mnc-lu-dim-pill">' . $e($dimText . $sizeSuffix) . '</span></div>'
                . $stageHtml
                . '<div class="mnc-lu-codes">'
                . '<div class="mnc-lu-code-box"><div class="mnc-lu-code-lbl"><span>HTML-Code (Webseiten)</span><button type="button" class="mnc-lu-copy" data-copy-id="mnc_lu_html_' . $bid . '">' . $icoCopy . ' Kopieren</button></div>'
                . '<textarea id="mnc_lu_html_' . $bid . '" rows="3" readonly onclick="this.select();">' . $e($htmlCode) . '</textarea></div>'
                . '<div class="mnc-lu-code-box"><div class="mnc-lu-code-lbl"><span>BBCode (Foren &amp; Signaturen)</span><button type="button" class="mnc-lu-copy" data-copy-id="mnc_lu_bb_' . $bid . '">' . $icoCopy . ' Kopieren</button></div>'
                . '<textarea id="mnc_lu_bb_' . $bid . '" rows="3" readonly onclick="this.select();">' . $e($bbCode) . '</textarea></div>'
                . '</div></div>';
            $idx++;
        }

        // Eigener Textlink-Tab (immer verfuegbar, 1:1 wie mylinkus_text.htm)
        $textIdx = $idx;
        $textActive = ($rows === []);
        $textHtmlCode = '<a target="_blank" href="' . $baseUrl . '/">' . $siteName . '</a>';
        $textBbCode = '[url=' . $baseUrl . '/]' . $siteName . '[/url]';
        $tabsHtml .= '<button type="button" class="mnc-lu-tab' . ($textActive ? ' is-active' : '') . '" role="tab" aria-selected="' . ($textActive ? 'true' : 'false') . '" data-lu-tab="' . $textIdx . '">Textlink</button>';
        $panelsHtml .= '<div class="mnc-lu-panel' . ($textActive ? ' is-active' : '') . '" role="tabpanel" data-lu-panel="' . $textIdx . '">'
            . '<div class="mnc-lu-panel-hd"><strong style="font-size:14.5px;color:var(--mnc-text,#14532d);">Textlink – ' . $e($siteName) . '</strong>'
            . '<span class="mnc-lu-dim-pill">Reiner Textlink</span></div>'
            . '<div class="mnc-lu-stage"><a href="' . $e($baseUrl . '/') . '" target="_blank" rel="noopener noreferrer" style="font-weight:700;font-size:15px;">' . $e($siteName) . '</a></div>'
            . '<div class="mnc-lu-codes">'
            . '<div class="mnc-lu-code-box"><div class="mnc-lu-code-lbl"><span>HTML-Code (Webseiten)</span><button type="button" class="mnc-lu-copy" data-copy-id="mnc_lu_text_html">' . $icoCopy . ' Kopieren</button></div>'
            . '<textarea id="mnc_lu_text_html" rows="2" readonly onclick="this.select();">' . $e($textHtmlCode) . '</textarea></div>'
            . '<div class="mnc-lu-code-box"><div class="mnc-lu-code-lbl"><span>BBCode (Foren &amp; Signaturen)</span><button type="button" class="mnc-lu-copy" data-copy-id="mnc_lu_text_bb">' . $icoCopy . ' Kopieren</button></div>'
            . '<textarea id="mnc_lu_text_bb" rows="2" readonly onclick="this.select();">' . $e($textBbCode) . '</textarea></div>'
            . '</div></div>';

        $css = '<style id="mnc-lu-styles">'
            . '.mnc-lu-tabs{display:flex;flex-wrap:wrap;gap:6px;padding:10px 14px;background:var(--mnc-surface-alt,#f1f5f9);border-bottom:1px solid var(--mnc-border,#cbd5e1);}'
            . '.mnc-lu-tab{display:inline-flex;align-items:center;padding:5px 11px;border-radius:999px;border:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface,#ffffff);color:var(--mnc-text,#334155);font:inherit;font-size:12px;font-weight:700;cursor:pointer;transition:all .14s ease;}'
            . '.mnc-lu-tab:hover{border-color:var(--mnc-primary,#15803d);color:var(--mnc-primary,#15803d);}'
            . '.mnc-lu-tab.is-active{background:var(--mnc-primary,#15803d);border-color:var(--mnc-primary,#14532d);color:#ffffff;}'
            . '.mnc-lu-panel{display:none;padding:15px;}'
            . '.mnc-lu-panel.is-active{display:block;}'
            . '.mnc-lu-panel-hd{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:11px;}'
            . '.mnc-lu-dim-pill{padding:2px 10px;border-radius:999px;background:var(--mnc-primary-soft,#e8f5ec);color:var(--mnc-primary,#166534);border:1px solid var(--mnc-border,#bbf7d0);font-size:11.5px;font-weight:700;}'
            . '.mnc-lu-stage{padding:16px;border-radius:7px;background:var(--mnc-surface-alt,#f8fafc);border:1px dashed var(--mnc-border,#cbd5e1);display:flex;align-items:center;justify-content:center;margin-bottom:13px;overflow-x:auto;}'
            . '.mnc-lu-codes{display:grid;grid-template-columns:1fr 1fr;gap:12px;}'
            . '@media (max-width:720px){.mnc-lu-codes{grid-template-columns:1fr;}}'
            . '.mnc-lu-code-box{background:var(--mnc-surface-alt,#f8fafc);border:1px solid var(--mnc-border,#cbd5e1);border-radius:7px;padding:9px 10px;}'
            . '.mnc-lu-code-lbl{font-size:11.5px;font-weight:700;color:var(--mnc-text,#334155);margin-bottom:6px;display:flex;justify-content:space-between;align-items:center;gap:6px;}'
            . '.mnc-lu-code-box textarea{width:100%;box-sizing:border-box;font-family:Consolas,monospace;font-size:11.5px;padding:6px 8px;border-radius:5px;border:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface,#ffffff);color:var(--mnc-text,#1e293b);resize:vertical;}'
            . '.mnc-lu-copy{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:5px;border:1px solid var(--mnc-primary,#16a34a);background:var(--mnc-primary-soft,#dcfce7);color:var(--mnc-primary,#166534);font:inherit;font-size:11px;font-weight:700;cursor:pointer;}'
            . '.mnc-lu-copy.is-ok{background:#16a34a;color:#ffffff;border-color:#15803d;}'
            . '</style>';

        $js = '<script>(function(){var wrap=document.getElementById("mncLinkUsApp");if(!wrap)return;'
            . 'wrap.addEventListener("click",function(ev){'
            . 'var tb=ev.target.closest("[data-lu-tab]");'
            . 'if(tb){var tid=tb.getAttribute("data-lu-tab");'
            . 'wrap.querySelectorAll("[data-lu-tab]").forEach(function(b){var on=b.getAttribute("data-lu-tab")===tid;b.classList.toggle("is-active",on);b.setAttribute("aria-selected",on?"true":"false");});'
            . 'wrap.querySelectorAll("[data-lu-panel]").forEach(function(p){p.classList.toggle("is-active",p.getAttribute("data-lu-panel")===tid);});return;}'
            . 'var cp=ev.target.closest("[data-copy-id]");'
            . 'if(cp){var ta=document.getElementById(cp.getAttribute("data-copy-id"));if(!ta)return;ta.focus();ta.select();'
            . 'var done=function(){var old=cp.innerHTML;cp.classList.add("is-ok");cp.textContent="✓ Kopiert!";setTimeout(function(){cp.classList.remove("is-ok");cp.innerHTML=old;},1800);};'
            . 'if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(ta.value).then(done,function(){try{document.execCommand("copy");}catch(e){}done();});}else{try{document.execCommand("copy");}catch(e){}done();}}});})();</script>';

        $cntText = count($rows) === 1 ? '1 aktiver Banner' : (count($rows) . ' aktive Banner');
        $body = $css
            . '<section class="mnc-card" id="mncLinkUsApp" style="padding:0;overflow:hidden;">'
            . '<div style="background:var(--mnc-header-bg,linear-gradient(135deg,#1b6b28 0%,#10451a 100%));color:#ffffff;padding:14px 18px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">'
            . '<div><h1 style="margin:0;font-size:18px;display:flex;align-items:center;gap:7px;color:#ffffff;">' . Icons::svg('globe', 18) . ' Link Us &ndash; ' . $e($siteName) . ' verlinken</h1>'
            . '<div style="opacity:0.88;font-size:12px;margin-top:2px;">Wähle ein Banner-Format oder den Textlink und kopiere HTML- oder BBCode mit einem Klick.</div></div>'
            . '<span style="padding:4px 11px;border-radius:999px;background:rgba(255,255,255,0.16);border:1px solid rgba(255,255,255,0.28);font-size:11.5px;font-weight:700;">' . $e($cntText) . '</span>'
            . '</div>'
            . '<div class="mnc-lu-tabs" role="tablist">' . $tabsHtml . '</div>'
            . $panelsHtml
            . '</section>'
            . $js;

        return Response::html($app->view()->render('layout', ['pageTitle' => 'Link Us', 'content' => $body]));
    }

    private function handleAdmin(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $cfg = $app->config();
        $e = static fn(mixed $v): string => Security::escape($v);

        self::ensureTable($db);

        if ($request->isPost()) {
            $action = $request->postString('lu_action');

            if ($action === 'add' || $action === 'save_edit') {
                $editId = $action === 'save_edit' ? $request->postInt('id', 0) : 0;
                $title = mb_substr(trim($request->postString('title')), 0, 160);
                $img = Security::sanitizeUrl(trim($request->postString('image_url')), true);
                $tgt = Security::sanitizeUrl(trim($request->postString('target_url')), false);
                $tgtAttr = $request->postString('target_attr', '_blank') === '_self' ? '_self' : '_blank';
                $altText = mb_substr(trim($request->postString('alt_text')), 0, 255);
                $wPx = max(16, min(1600, $request->postInt('width_px', 468)));
                $hPx = max(16, min(1200, $request->postInt('height_px', 60)));
                $sorting = $request->postInt('sorting', 10);
                $isActive = $request->postBool('is_active') ? 1 : 0;
                if ($action === 'add' && $request->post('is_active', null) === null) {
                    $isActive = 1; // Abwaertskompatibel zu alten Tests ohne is_active-Feld
                }

                $upFile = $request->file('banner_file');
                if ($upFile !== null && (int)($upFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $up = $app->uploader()->uploadImage($upFile, 'banners', 2 * 1024 * 1024, 1200, 800, 'linkus');
                    if (!empty($up['ok']) && !empty($up['relative_path'])) {
                        $img = (string)$up['relative_path'];
                    }
                }

                // Lokale Abmessungen automatisch auslesen, falls Datei lokal existiert
                if ($img !== '' && !preg_match('#^https?://#i', $img)) {
                    $meta = self::inspectImage($img, $wPx, $hPx);
                    if ($meta['valid'] && $meta['width'] > 0 && $meta['height'] > 0) {
                        $wPx = $meta['width'];
                        $hPx = $meta['height'];
                    }
                }

                if ($title === '') {
                    Session::flash('danger', 'Bitte einen Bannernamen angeben.');
                    return Response::redirect('index.php?route=link-us-admin' . ($editId > 0 ? '&edit=' . $editId : '&new=1'));
                }

                $payload = [
                    'title' => $title,
                    'image_url' => $img,
                    'target_url' => $tgt,
                    'target_attr' => $tgtAttr,
                    'alt_text' => $altText,
                    'width_px' => $wPx,
                    'height_px' => $hPx,
                    'sorting' => $sorting,
                    'is_active' => $isActive,
                ];

                if ($editId > 0) {
                    $db->update(self::TABLE, $payload, ['id' => $editId]);
                    Session::flash('success', 'Link-Us-Banner „' . $title . '“ wurde aktualisiert.');
                } else {
                    $payload['created_at'] = time();
                    $db->insert(self::TABLE, $payload);
                    Session::flash('success', 'Link-Us-Banner „' . $title . '“ wurde angelegt.');
                }
            } elseif ($action === 'toggle') {
                $tid = $request->postInt('id', 0);
                $cur = $tid > 0 ? $db->fetchOne('SELECT is_active FROM ' . $db->table(self::TABLE) . ' WHERE id = ? LIMIT 1', [$tid]) : null;
                if ($cur !== null) {
                    $next = !empty($cur['is_active']) ? 0 : 1;
                    $db->update(self::TABLE, ['is_active' => $next], ['id' => $tid]);
                    Session::flash('success', $next ? 'Banner wurde aktiviert.' : 'Banner wurde deaktiviert.');
                }
            } elseif ($action === 'delete') {
                $db->delete(self::TABLE, ['id' => $request->postInt('id', 0)]);
                Session::flash('warning', 'Link-Us-Banner wurde gelöscht.');
            } elseif ($action === 'bulk_delete') {
                $rawIds = $request->post('selected_ids', []);
                $cnt = 0;
                if (is_array($rawIds)) {
                    foreach ($rawIds as $rid) {
                        $idInt = (int)$rid;
                        if ($idInt > 0) {
                            $cnt += $db->delete(self::TABLE, ['id' => $idInt]);
                        }
                    }
                }
                Session::flash($cnt > 0 ? 'warning' : 'info', $cnt > 0 ? ($cnt . ' markierte Banner wurden gelöscht.') : 'Keine Banner ausgewählt.');
            } elseif ($action === 'settings') {
                $cfg->save($db, 'plug_linkus_footer_bar', $request->postBool('plug_linkus_footer_bar'), self::CONFIG_GROUP);
                Session::flash('success', 'Link-Us-Einstellungen wurden gespeichert.');
            }
            return Response::redirect('index.php?route=link-us-admin');
        }

        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
        $editId = $request->getInt('edit', 0);
        $showNew = $request->getInt('new', 0) === 1 || $request->getString('tab') === 'new';
        $editRow = $editId > 0 ? $db->fetchOne('SELECT * FROM ' . $db->table(self::TABLE) . ' WHERE id = ? LIMIT 1', [$editId]) : null;

        // Formular (Neu anlegen oder Bearbeiten)
        $formHtml = '';
        if ($showNew || $editRow !== null) {
            $isEdit = ($editRow !== null);
            $fTitle = $isEdit ? (string)$editRow['title'] : '';
            $fImg = $isEdit ? (string)$editRow['image_url'] : '';
            $fTgt = $isEdit ? (string)$editRow['target_url'] : '';
            $fTgtAttr = $isEdit ? (string)($editRow['target_attr'] ?? '_blank') : '_blank';
            $fAlt = $isEdit ? (string)($editRow['alt_text'] ?? '') : '';
            $fW = $isEdit ? (int)$editRow['width_px'] : 468;
            $fH = $isEdit ? (int)$editRow['height_px'] : 60;
            $fSort = $isEdit ? (int)$editRow['sorting'] : 10;
            $fAct = $isEdit ? !empty($editRow['is_active']) : true;

            $formHtml = '<section class="mnc-card" style="padding:0;margin-bottom:14px;">'
                . '<h2 style="margin:0;">' . Icons::svg($isEdit ? 'edit' : 'plus', 15) . ' ' . ($isEdit ? ('Banner bearbeiten: ' . $e($fTitle)) : 'Neuen Link-Us-Banner anlegen') . '</h2>'
                . '<form method="post" action="index.php?route=link-us-admin" enctype="multipart/form-data" style="margin:0;">' . $csrf
                . '<input type="hidden" name="lu_action" value="' . ($isEdit ? 'save_edit' : 'add') . '">'
                . ($isEdit ? '<input type="hidden" name="id" value="' . (int)$editRow['id'] . '">' : '')
                . '<div class="mnc-edit-table">'
                . '<div class="mnc-edit-row"><div class="mnc-edit-label"><strong>Bannername *</strong></div><div class="mnc-edit-ctrl"><input type="text" name="title" value="' . $e($fTitle) . '" required maxlength="160" placeholder="z. B. my Next Gaming 468x60"></div></div>'
                . '<div class="mnc-edit-row"><div class="mnc-edit-label"><strong>Banner-Bild hochladen</strong><div class="mnc-muted">Optional (JPG, PNG, GIF, WebP bis 2 MB)</div></div><div class="mnc-edit-ctrl"><input type="file" name="banner_file" accept="image/jpeg,image/png,image/webp,image/gif"></div></div>'
                . '<div class="mnc-edit-row"><div class="mnc-edit-label"><strong>Oder Bild-URL / Pfad</strong><div class="mnc-muted">z. B. <code>uploads/banners/Link_us_1.jpg</code></div></div><div class="mnc-edit-ctrl"><input type="text" name="image_url" value="' . $e($fImg) . '" maxlength="255"></div></div>'
                . '<div class="mnc-edit-row"><div class="mnc-edit-label"><strong>Ziel-URL &amp; Fenster</strong><div class="mnc-muted">Leer = automatische Portal-URL</div></div><div class="mnc-edit-ctrl" style="display:flex;flex-wrap:wrap;gap:8px;"><input type="text" name="target_url" value="' . $e($fTgt) . '" maxlength="500" style="flex:1 1 260px;" placeholder="https://www.mynextgaming.de"><select name="target_attr" style="width:auto;"><option value="_blank"' . ($fTgtAttr !== '_self' ? ' selected' : '') . '>Neues Fenster (_blank)</option><option value="_self"' . ($fTgtAttr === '_self' ? ' selected' : '') . '>Selbes Fenster (_self)</option></select></div></div>'
                . '<div class="mnc-edit-row"><div class="mnc-edit-label"><strong>Alt- / Title-Text</strong></div><div class="mnc-edit-ctrl"><input type="text" name="alt_text" value="' . $e($fAlt) . '" maxlength="255" placeholder="z. B. MULTIGAMINGCLAN SINCE 2008"></div></div>'
                . '<div class="mnc-edit-row"><div class="mnc-edit-label"><strong>Größe, Sortierung &amp; Status</strong><div class="mnc-muted">Bei lokalem Bild wird die Größe automatisch erkannt</div></div><div class="mnc-edit-ctrl" style="display:flex;flex-wrap:wrap;gap:10px 14px;align-items:center;">'
                . '<span>B: <input type="number" name="width_px" value="' . $fW . '" min="16" max="1600" style="width:74px;"> px</span>'
                . '<span>H: <input type="number" name="height_px" value="' . $fH . '" min="16" max="1200" style="width:74px;"> px</span>'
                . '<span>Pos.: <input type="number" name="sorting" value="' . $fSort . '" style="width:68px;"></span>'
                . '<label class="mnc-checkbox"><input type="checkbox" name="is_active" value="1"' . ($fAct ? ' checked' : '') . '><span>Aktiv im Frontend</span></label>'
                . '</div></div></div>'
                . '<div class="mnc-edit-footbar" style="display:flex;gap:8px;justify-content:center;">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary">' . ($isEdit ? 'Änderungen speichern' : 'Banner anlegen') . '</button>'
                . '<a href="index.php?route=link-us-admin" class="mnc-btn">Abbrechen</a>'
                . '</div></form></section>';
        }

        // Paginierte Übersicht (10 Banner pro Seite)
        $total = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table(self::TABLE)) ?? 0);
        $page = max(1, $request->getInt('page', 1));
        $perPage = 10;
        $pagination = new Pagination($total, $perPage, $page);
        $rows = $db->fetchAll(
            'SELECT * FROM ' . $db->table(self::TABLE) . " ORDER BY sorting ASC, id ASC LIMIT {$perPage} OFFSET {$pagination->offset}"
        );

        $tr = '';
        foreach ($rows as $r) {
            $id = (int)$r['id'];
            $img = trim((string)$r['image_url']);
            $meta = self::inspectImage($img, (int)$r['width_px'], (int)$r['height_px']);
            $srcBadge = $meta['is_external']
                ? '<span style="color:#dc2626;font-weight:700;">Extern</span>'
                : '<span style="color:#16a34a;font-weight:700;">Intern</span>';
            $isAct = !empty($r['is_active']);
            $stBadge = $isAct
                ? '<span style="display:inline-flex;align-items:center;gap:3px;padding:2px 7px;border-radius:999px;background:#dcfce7;color:#166534;font-size:11px;font-weight:700;">' . Icons::svg('check', 12) . ' Aktiv</span>'
                : '<span style="display:inline-flex;align-items:center;gap:3px;padding:2px 7px;border-radius:999px;background:#fee2e2;color:#991b1b;font-size:11px;font-weight:700;">' . Icons::svg('lock', 12) . ' Inaktiv</span>';

            $sizePlain = $meta['width'] . ' × ' . $meta['height'] . ' px' . ($meta['size_label'] !== '' ? ' · ' . $meta['size_label'] : '');
            $thumbUrl = $meta['is_external'] ? $img : ('../' . ltrim($img, '/'));
            $thumbHtml = $img !== '' && $meta['valid']
                ? '<div style="margin-top:4px;"><button type="button" class="mnc-lu-thumb-btn" data-lu-src="' . $e($thumbUrl) . '" data-lu-title="' . $e((string)$r['title']) . '" data-lu-dim="' . $e($sizePlain) . '" title="Klicken für Vorschau in Originalgröße (' . $e($sizePlain) . ')" style="padding:0;border:0;background:transparent;cursor:zoom-in;display:inline-block;">'
                    . '<img src="' . $e($thumbUrl) . '" alt="" style="max-width:190px;max-height:46px;height:auto;border:1px solid #cbd5e1;border-radius:3px;display:block;">'
                    . '</button></div>'
                : ($img !== '' ? '<div style="color:#dc2626;font-size:11px;">Grafik nicht gefunden: <code>' . $e($img) . '</code></div>' : '');

            $sizeTxt = $meta['width'] . '&times;' . $meta['height'] . ' px' . ($meta['size_label'] !== '' ? ' &middot; ' . $e($meta['size_label']) : '');
            $tgtDisp = trim((string)$r['target_url']) !== '' ? $e(mb_substr((string)$r['target_url'], 0, 36)) : '<span class="mnc-muted">(Portal-URL)</span>';

            $actBtns = '<span style="display:inline-flex;gap:4px;flex-wrap:nowrap;">'
                . '<button type="submit" form="mncLuToggle_' . $id . '" class="mnc-acp-icobtn" title="' . ($isAct ? 'Deaktivieren' : 'Aktivieren') . '">' . Icons::svg($isAct ? 'lock' : 'check', 13) . '</button>'
                . '<a href="index.php?route=link-us-admin&amp;edit=' . $id . '" class="mnc-acp-icobtn" title="Bearbeiten">' . Icons::svg('edit', 14) . '</a>'
                . '<button type="submit" form="mncLuDel_' . $id . '" class="mnc-acp-icobtn is-del" title="Löschen" onclick="return confirm(\'Diesen Banner wirklich löschen?\');">' . Icons::svg('trash', 14) . '</button>'
                . '</span>';

            $tr .= '<tr>'
                . '<td><input type="checkbox" name="selected_ids[]" value="' . $id . '"></td>'
                . '<td><strong>' . $e((string)$r['title']) . '</strong>' . $thumbHtml . '</td>'
                . '<td style="white-space:nowrap;">' . $sizeTxt . '</td>'
                . '<td>' . $srcBadge . '</td>'
                . '<td>' . $tgtDisp . ' <span class="mnc-muted">(' . $e((string)($r['target_attr'] ?? '_blank')) . ')</span></td>'
                . '<td style="white-space:nowrap;">' . $stBadge . '</td>'
                . '<td style="text-align:center;">' . (int)$r['sorting'] . '</td>'
                . '<td style="text-align:right;white-space:nowrap;">' . $actBtns . '</td>'
                . '</tr>';
        }
        if ($tr === '') {
            $tr = '<tr><td colspan="8" style="text-align:center;padding:16px;" class="mnc-muted">Noch keine Banner angelegt.</td></tr>';
        }

        // Separate Mini-Formulare für Einzel-Toggle & Einzel-Löschen (sauber außerhalb des Sammel-Formulars!)
        $auxForms = '';
        foreach ($rows as $r) {
            $id = (int)$r['id'];
            $auxForms .= '<form id="mncLuToggle_' . $id . '" method="post" action="index.php?route=link-us-admin" style="display:none;">' . $csrf . '<input type="hidden" name="lu_action" value="toggle"><input type="hidden" name="id" value="' . $id . '"></form>'
                . '<form id="mncLuDel_' . $id . '" method="post" action="index.php?route=link-us-admin" style="display:none;">' . $csrf . '<input type="hidden" name="lu_action" value="delete"><input type="hidden" name="id" value="' . $id . '"></form>';
        }

        $pagerHtml = $pagination->totalPages > 1 ? '<div style="padding:8px 14px;">' . $pagination->render('index.php?route=link-us-admin') . '</div>' : '';

        $html = '<div class="mnc-acp-page-head">'
            . '<h1>' . Icons::svg('globe', 18) . ' AddOn: Link Us (Banner &amp; Einbettungscodes)</h1>'
            . '<p class="mnc-muted">Verwalte eigene Werbe-Banner mit automatischer Größen-/Dateigrößen-Erkennung, Format-Tabs, Textlink &amp; 1-Klick-Kopieren.</p>'
            . '</div>'
            . $formHtml
            . '<section class="mnc-card" style="padding:0;overflow:hidden;">'
            . '<h2 style="margin:0;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;">'
            . '<span style="display:inline-flex;align-items:center;gap:6px;">' . Icons::svg('globe', 16) . ' Banner-Übersicht (' . $total . ')</span>'
            . '<span style="display:inline-flex;gap:6px;flex-wrap:wrap;">'
            . '<a href="index.php?route=link-us-admin&amp;new=1" class="mnc-btn mnc-btn-primary mnc-btn-sm">' . Icons::svg('plus', 13) . ' Neuen Banner anlegen</a>'
            . '<a href="../index.php?route=link-us" target="_blank" rel="noopener" class="mnc-btn mnc-btn-sm" style="background:rgba(255,255,255,0.16);border-color:rgba(255,255,255,0.32);color:#ffffff;">Frontend ansehen &rarr;</a>'
            . '</span></h2>'
            . '<form method="post" action="index.php?route=link-us-admin" style="margin:0;">' . $csrf
            . '<input type="hidden" name="lu_action" value="bulk_delete">'
            . '<div style="overflow-x:auto;"><table class="mnc-table" style="margin:0;font-size:12.5px;">'
            . '<thead><tr><th style="width:28px;"><input type="checkbox" onclick="this.form.querySelectorAll(\'input[name=\\\'selected_ids[]\\\']\').forEach(function(c){c.checked=this.checked;}.bind(this));"></th><th>Banner &amp; Name</th><th>Format / Größe</th><th>Quelle</th><th>Ziel &amp; Target</th><th>Status</th><th style="text-align:center;">Pos.</th><th style="text-align:right;">Aktionen</th></tr></thead>'
            . '<tbody>' . $tr . '</tbody></table></div>'
            . $pagerHtml
            . '<div class="mnc-edit-footbar" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;padding:8px 14px;">'
            . '<button type="submit" class="mnc-btn mnc-btn-sm" style="color:#991b1b;border-color:#fca5a5;" onclick="return confirm(\'Alle markierten Banner wirklich löschen?\');">' . Icons::svg('trash', 13) . ' Markierte löschen</button>'
            . '<span class="mnc-muted" style="color:#e2e8f0;font-size:11.5px;">Seitenbox-Widget <code>link_us_box</code> unter Navigation &rarr; Seitenboxen verfügbar</span>'
            . '</div></form>'
            . '<form method="post" action="index.php?route=link-us-admin" style="margin:0;padding:10px 14px;background:#f8fafc;border-top:1px solid #e2e8f0;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;">'
            . $csrf . '<input type="hidden" name="lu_action" value="settings">'
            . '<label class="mnc-checkbox"><input type="checkbox" name="plug_linkus_footer_bar" value="1"' . ($cfg->getBool('plug_linkus_footer_bar', false) ? ' checked' : '') . '><span>Optionalen Link-Us-Hinweis direkt unter dem Footer einblenden (Hook <code>after_footer</code>)</span></label>'
            . '<button type="submit" class="mnc-btn mnc-btn-sm">Option speichern</button>'
            . '</form>'
            . '</section>'
            . $auxForms
            . '<div id="mncLuModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,0.78);align-items:center;justify-content:center;padding:20px;" onclick="if(event.target===this)this.style.display=\'none\';">'
            . '<div style="background:#ffffff;border-radius:9px;max-width:95vw;max-height:92vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 50px rgba(0,0,0,0.45);">'
            . '<div style="display:flex;align-items:center;justify-content:space-between;gap:14px;padding:9px 14px;background:var(--mnc-acp-accent,#1b6b28);color:#ffffff;">'
            . '<div><strong id="mncLuModalTitle" style="font-size:13.5px;"></strong> <span id="mncLuModalDim" style="opacity:0.88;font-size:12px;margin-left:6px;"></span></div>'
            . '<button type="button" aria-label="Schließen" onclick="document.getElementById(\'mncLuModal\').style.display=\'none\';" style="border:0;background:rgba(255,255,255,0.2);color:#ffffff;border-radius:4px;width:26px;height:26px;font-size:18px;line-height:1;cursor:pointer;">&times;</button>'
            . '</div>'
            . '<div style="padding:18px;overflow:auto;background:#f8fafc;display:flex;align-items:center;justify-content:center;">'
            . '<img id="mncLuModalImg" src="" alt="" style="max-width:none;height:auto;display:block;border:1px solid #cbd5e1;background:#ffffff;">'
            . '</div></div></div>'
            . '<script>(function(){var m=document.getElementById("mncLuModal");if(!m)return;'
            . 'document.addEventListener("click",function(ev){var btn=ev.target.closest(".mnc-lu-thumb-btn");if(!btn)return;'
            . 'document.getElementById("mncLuModalImg").src=btn.getAttribute("data-lu-src")||"";'
            . 'document.getElementById("mncLuModalTitle").textContent=btn.getAttribute("data-lu-title")||"Banner-Vorschau";'
            . 'document.getElementById("mncLuModalDim").textContent="("+(btn.getAttribute("data-lu-dim")||"Originalgröße")+")";'
            . 'm.style.display="flex";});'
            . 'document.addEventListener("keydown",function(ev){if(ev.key==="Escape"&&m.style.display==="flex"){m.style.display="none";}});})();</script>';

        return Response::html($admin->view()->render('layout', ['pageTitle' => 'Link Us', 'content' => $html]));
    }
}
