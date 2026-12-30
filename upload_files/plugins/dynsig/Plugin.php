<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Dynsig;

require_once __DIR__ . '/DynSigService.php';
require_once __DIR__ . '/DynSigAdminRenderer.php';

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Services\Bbcode;

/**
 * 1-Klick-AddOn #22: Dynamische Signatur (DynSig 2.0) – 100 % Clean-Room, 0 Core-Patches.
 * - ACP direkt unter „Benutzer → Dynamische Signatur“ (4-Tab Live-Editor inkl. Klick-Platzierung & Raster)
 * - Dynamischer PNG-Endpunkt (?route=dynsig&id=<uid>) & BBCode [DYNSIG=id]
 * - Profil-Tab „Dynamische Signatur“ mit Live-Grafik & 1-Klick-Kopiercodes (URL, BBCode, HTML)
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.dynsig', 'Dynamische Signatur (DynSig) verwalten');
        // 1:1 wie auf mynextgaming.de direkt unter „Benutzer“ eingehängt (0 Core-Patches)
        $manager->registerAdminMenu('users', 'dynsig-admin', 'Dynamische Signatur', 'image', 'plugin.dynsig', 95);

        $manager->adminRouter()->add('dynsig-admin', static fn(Request $r, AdminApp $admin): Response => DynSigAdminRenderer::handle($r, $admin), ['GET', 'POST'], 'plugin.dynsig');

        // BBCode [DYNSIG=1] / [dynsig]1[/dynsig] generisch registrieren (0 Core-Patches)
        Bbcode::registerTag('dynsig', static function (string $inner, string $attr): string {
            $uid = max(0, (int)($attr !== '' ? $attr : trim($inner)));
            if ($uid <= 0) {
                return '';
            }
            return '<a href="index.php?route=profile&amp;id=' . $uid . '" class="mnc-dynsig-link">'
                . '<img src="index.php?route=dynsig&amp;id=' . $uid . '" alt="Dynamische Signatur" style="max-width:100%;height:auto;vertical-align:middle;" loading="lazy">'
                . '</a>';
        });

        // Öffentlicher PNG-Signatur-Endpunkt (?route=dynsig&id=<uid>)
        $manager->frontendRouter()->add('dynsig', static function (Request $r, App $app): Response {
            $uid = max(0, $r->getInt('id', 0));
            $bin = DynSigService::renderPng($app, $uid);
            return new Response($bin, 200, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=120',
            ]);
        }, ['GET']);

        // Profil-Tab „Dynamische Signatur“
        $manager->registerProfileTab('dynsig', 'Dynamische Signatur', static function (array $profileUser, App $app): string {
            $e = static fn(mixed $v): string => Security::escape($v);
            $uid = (int)($profileUser['id'] ?? 0);
            $cfg = DynSigService::getConfig($app->config());
            $baseUrl = rtrim($app->config()->getString('site_url', ''), '/');
            $relImg = 'index.php?route=dynsig&id=' . $uid;
            $absImg = $baseUrl !== ''
                ? (!empty($cfg['use_rewrite_url']) ? ($baseUrl . '/dynsig?id=' . $uid) : ($baseUrl . '/' . $relImg))
                : $relImg;
            $absProf = ($baseUrl !== '' ? $baseUrl . '/' : '') . 'index.php?route=profile&id=' . $uid;
            $bbCode = '[URL=' . $absProf . '][IMG]' . $absImg . '[/IMG][/URL]';
            $htmlCode = '<a href="' . $absProf . '"><img src="' . $absImg . '" alt="Dynamische Signatur von ' . (string)($profileUser['username'] ?? '') . '"></a>';

            return '<div style="display:flex;flex-direction:column;gap:12px;padding:6px 2px;">'
                . '<div style="text-align:center;padding:10px;background:var(--mnc-surface-alt,#f8faf9);border:1px dashed var(--mnc-border,#cbd5e1);border-radius:8px;">'
                . '<img src="' . $e($relImg) . '" alt="Dynamische Signatur" style="max-width:100%;height:auto;border-radius:4px;">'
                . '</div>'
                . '<div style="display:grid;gap:8px;font-size:12px;">'
                . '<label><strong>Direkt-URL (PNG):</strong><input type="text" readonly value="' . $e($absImg) . '" onclick="this.select();" style="width:100%;margin-top:3px;padding:6px 8px;border:1px solid var(--mnc-border,#cbd5e1);border-radius:5px;"></label>'
                . '<label><strong>BBCode (für Foren):</strong><input type="text" readonly value="' . $e($bbCode) . '" onclick="this.select();" style="width:100%;margin-top:3px;padding:6px 8px;border:1px solid var(--mnc-border,#cbd5e1);border-radius:5px;"></label>'
                . '<label><strong>HTML-Code:</strong><input type="text" readonly value="' . $e($htmlCode) . '" onclick="this.select();" style="width:100%;margin-top:3px;padding:6px 8px;border:1px solid var(--mnc-border,#cbd5e1);border-radius:5px;"></label>'
                . '</div></div>';
        }, 'image');

        // 1:1 Persönlicher Bereich → Signatur bearbeiten: Einfüge-Link [ Dynamische Signatur einfügen ]
        $manager->events()->listen('account.signature_insert_links', static function (string $html): string {
            return $html . ' <a href="#mncSigTextarea" data-mnc-insert-sig="[DYNSIG]">[ Dynamische Signatur einfügen ]</a>';
        }, 20);

        // 1:1 Persönlicher Bereich → Signatur bearbeiten: Legende [DYNSIG], Live-Grafik & Kopierbox (Screenshot 13-01-07)
        $manager->events()->listen('account.signature_extra', static function (string $html, mixed $freshUser, mixed $app): string {
            if (!is_array($freshUser) || !$app instanceof App) {
                return $html;
            }
            $e = static fn(mixed $v): string => Security::escape($v);
            $uid = (int)($freshUser['id'] ?? 0);
            if ($uid <= 0) {
                return $html;
            }
            $cfg = DynSigService::getConfig($app->config());
            $siteName = $app->config()->getString('site_name', 'MyNextCMS');
            $baseUrl = rtrim($app->config()->getString('site_url', ''), '/');
            $relImg = 'index.php?route=dynsig&id=' . $uid;
            $absImg = $baseUrl !== ''
                ? (!empty($cfg['use_rewrite_url']) ? ($baseUrl . '/dynsig?id=' . $uid) : ($baseUrl . '/' . $relImg))
                : $relImg;
            $absProf = ($baseUrl !== '' ? $baseUrl . '/' : '') . 'index.php?route=profile&id=' . $uid;
            $bbCode = '[URL=' . $absProf . '][IMG]' . $absImg . '[/IMG][/URL]';

            return $html
                . '<div class="mnc-uc-rows" data-mnc-dynsig-uid="' . $uid . '">'
                . '<div class="mnc-uc-row">'
                . '<div class="mnc-uc-label"><strong>[DYNSIG]</strong></div>'
                . '<div class="mnc-uc-val" style="font-size:0.78rem;">An dieser Stelle wird Ihre dynamische ' . $e($siteName) . '-Signatur angezeigt.</div>'
                . '</div>'
                . '</div>'
                . '<div style="background:linear-gradient(90deg,rgba(20,122,66,.12),rgba(20,122,66,.05));border-top:1px solid var(--mnc-border);border-bottom:1px solid var(--mnc-border);padding:7px 12px;text-align:center;font-weight:800;font-size:12.5px;color:var(--mnc-primary,#14532d);">'
                . 'Ihre dynamische ' . $e($siteName) . '-Signatur</div>'
                . '<div style="padding:12px;text-align:center;background:var(--mnc-surface,#fff);">'
                . '<img src="' . $e($relImg) . '&amp;t=' . time() . '" alt="Ihre dynamische ' . $e($siteName) . '-Signatur" style="max-width:100%;height:auto;border-radius:3px;">'
                . '</div>'
                . '<div style="background:linear-gradient(90deg,rgba(20,122,66,.12),rgba(20,122,66,.05));border-top:1px solid var(--mnc-border);border-bottom:1px solid var(--mnc-border);padding:7px 12px;text-align:center;font-weight:800;font-size:12.5px;color:var(--mnc-primary,#14532d);">'
                . 'Ihre dynamische ' . $e($siteName) . '-Signatur auf anderen Seiten verwenden</div>'
                . '<div style="padding:12px 14px;text-align:center;background:var(--mnc-surface,#fff);display:flex;flex-direction:column;align-items:center;gap:8px;">'
                . '<input type="text" id="mncDynSigShareCode" readonly value="' . $e($bbCode) . '" onclick="this.select();" style="width:100%;max-width:540px;padding:5px 8px;border:1px solid #cbd5e1;border-radius:4px;font-size:11.5px;font-family:ui-monospace,Consolas,monospace;background:var(--mnc-surface-alt,#f8faf9);color:var(--mnc-text,#1e293b);">'
                . '<button type="button" class="mnc-btn mnc-btn-sm" onclick="var i=document.getElementById(\'mncDynSigShareCode\');if(i){i.select();i.setSelectionRange(0,99999);try{navigator.clipboard.writeText(i.value);}catch(e){document.execCommand(\'copy\');}var o=this.textContent;this.textContent=\'Kopiert!\';var b=this;setTimeout(function(){b.textContent=o;},1500);}">Code markieren &amp; kopieren</button>'
                . '</div>';
        }, 20);

        // [DYNSIG] & [DYNSIG=id] automatisch in Aktueller Signatur, Vorschau, Profil & Forum-Signaturen rendern (0 Core-Patches)
        $manager->events()->listen('layout.after_footer', static function (string $html): string {
            return $html . '<script>(function(){'
                . 'function mkImg(uid){return "<a href=\"/index.php?route=profile&amp;id="+uid+"\" class=\"mnc-dynsig-link\"><img src=\"/index.php?route=dynsig&amp;id="+uid+"\" alt=\"Dynamische Signatur\" style=\"max-width:100%;height:auto;vertical-align:middle;\" loading=\"lazy\"></a>";}'
                . 'function findUid(el){'
                . 'var ds=document.querySelector("[data-mnc-dynsig-uid]");if(ds&&el.closest(".mnc-uc-rows,.mnc-uc-val,.mnc-bb-preview,.mnc-card")){var u=parseInt(ds.getAttribute("data-mnc-dynsig-uid")||"0",10);if(u>0)return u;}'
                . 'var post=el.closest("article,tr,.mnc-f3-post,.mnc-post");if(post){var a=post.querySelector("a[href*=\"route=profile\"],a[href*=\"/profile/\"]");if(a){var m=(a.getAttribute("href")||"").match(/(?:[?&]id=|\/profile\/)(\d+)/);if(m)return parseInt(m[1],10);}}'
                . 'var um=location.href.match(/(?:[?&]id=|\/profile\/)(\d+)/);if(um)return parseInt(um[1],10);'
                . 'return 0;}'
                . 'function run(root){(root||document).querySelectorAll(".mnc-forum-sig,.mnc-profile-sig,.mnc-uc-val,.mnc-bb-preview").forEach(function(box){'
                . 'if(!box||box.querySelector("textarea,input[name=signature]")||!/\[dynsig(?:=\d+)?\]/i.test(box.innerHTML))return;'
                . 'if(box.closest("[data-mnc-dynsig-uid]"))return;'
                . 'var defUid=findUid(box);'
                . 'box.innerHTML=box.innerHTML.replace(/\[dynsig(?:=(\d+))?\]/gi,function(full,id){var u=id?parseInt(id,10):defUid;return u>0?mkImg(u):full;});'
                . '});}'
                . 'run(document);'
                . 'document.addEventListener("mnc:sig-preview",function(){run(document);});'
                . 'document.addEventListener("click",function(ev){if(ev.target.closest("[data-mnc-preview-for],#mncSigPreviewBtn")){setTimeout(function(){run(document);},60);}});'
                . '})();</script>';
        }, 30);
    }

    public function install(Database $db, Config $config): void
    {
        DynSigService::ensureDefaultBanners();
        if ($config->get(DynSigService::CONFIG_KEY, null) === null) {
            DynSigService::saveConfig($db, $config, DynSigService::defaultConfig());
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        // Konfiguration & hochgeladene Banner bleiben sicher erhalten
    }
}
