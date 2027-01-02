<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Autoloader;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;

/**
 * 1-Klick-Plugin-Manager im ACP (Discovery, 1:1-Übersicht mit Sortierung/Notizen, ZIP-Upload, Aktivieren/Deaktivieren/Deinstallieren).
 */
final class PluginsController
{
    /** @var array<string, string> */
    private const array CATEGORIES = [
        'gallery' => 'Community',
        'calendar' => 'Community',
        'shoutbox' => 'Community',
        'usermap-osm' => 'Community',
        'user-awards' => 'Community',
        'birthday-bots' => 'Community',
        'dynsig' => 'Community',
        'forum-thanks' => 'Forum',
        'forum-fusion-split' => 'Forum',
        'clan-squads' => 'Gaming / Clan',
        'clan-wars-treasury' => 'Gaming / Clan',
        'clan-tournaments' => 'Gaming / Clan',
        'gameserver-control' => 'Gaming / Clan',
        'ts3-discord-viewer' => 'Gaming / Clan',
        'donation-bar' => 'Gaming / Clan',
        'games-dicepoker' => 'Gaming / Clan',
        'video-library' => 'Medien',
        'top-login-bar' => 'Layout / UI',
        'dropdown-menu' => 'Layout / UI',
        'site-ticker' => 'Layout / UI',
        'teaser-slider' => 'Layout / UI',
        'popup-generator' => 'Layout / UI',
        'link-us' => 'Layout / UI',
        'extended-status' => 'Layout / UI',
        'legacy-importer' => 'System',
    ];

    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function index(Request $request): Response
    {
        $app = $this->admin->app();
        $db = $app->db();
        $cfg = $app->config();
        $pm = $app->plugins();

        if ($request->isPost()) {
            $action = $request->postString('plugin_action');

            if ($action === 'upload_zip') {
                $zipFile = $request->file('plugin_zip');
                $res = $this->installFromZip($zipFile, MNC_PLUGINS);
                if ($res['ok']) {
                    \MyNextCMS\Core\Database::invalidateSchemaCache();
                    $app->auth()->audit($app->auth()->id(), 'acp.plugin_uploaded', ['slug' => $res['slug']], $request->clientIp());
                    Session::flash('success', 'Plugin-Paket "' . $res['slug'] . '" wurde hochgeladen und entpackt. Du kannst es jetzt unten per 1 Klick aktivieren!');
                } else {
                    Session::flash('danger', (string)($res['error'] ?? 'Plugin-ZIP konnte nicht installiert werden.'));
                }
                return Response::redirect('index.php?route=plugins');
            }

            if ($action === 'save_note') {
                $slug = trim($request->postString('slug'));
                $manifests = $pm->discover();
                if (isset($manifests[$slug])) {
                    $notes = $cfg->get('plugin_notes', []);
                    if (!is_array($notes)) {
                        $notes = [];
                    }
                    $notes[$slug] = [
                        'note' => mb_substr(trim((string)$request->post('note', '')), 0, 1000),
                        'support_url' => Security::sanitizeUrl($request->postString('support_url'), false),
                        'download_url' => Security::sanitizeUrl($request->postString('download_url'), false),
                    ];
                    $cfg->save($db, 'plugin_notes', $notes, 'plugins');
                    Session::flash('success', 'Notiz & Zusatzinfos für "' . $manifests[$slug]['name'] . '" wurden gespeichert.');
                }
                return Response::redirect('index.php?route=plugins');
            }

            if ($action === 'bulk_deactivate') {
                $rawSlugs = $request->post('selected_slugs', []);
                $cnt = 0;
                if (is_array($rawSlugs)) {
                    foreach ($rawSlugs as $s) {
                        $cleanSlug = trim((string)$s);
                        if ($cleanSlug !== '') {
                            $cnt += $db->update('plugins', ['is_active' => 0, 'updated_at' => time()], ['slug' => $cleanSlug]);
                        }
                    }
                }
                Session::flash($cnt > 0 ? 'warning' : 'info', $cnt > 0 ? ($cnt . ' markierte AddOns wurden deaktiviert.') : 'Keine aktiven AddOns ausgewählt.');
                return Response::redirect('index.php?route=plugins');
            }

            $slug = $request->postString('slug');
            $manifests = $pm->discover();

            if (!isset($manifests[$slug])) {
                Session::flash('danger', 'Plugin "' . $slug . '" wurde nicht gefunden.');
                return Response::redirect('index.php?route=plugins');
            }

            $manifest = $manifests[$slug];
            $existing = $db->fetchOne('SELECT * FROM ' . $db->table('plugins') . ' WHERE slug = ? LIMIT 1', [$slug]);

            try {
                if ($action === 'activate') {
                    \MyNextCMS\Core\Database::invalidateSchemaCache();
                    $instance = $this->instantiatePlugin($manifest);
                    if ($existing === null) {
                        $instance?->install($db, $app->config());
                        $db->insert('plugins', [
                            'slug' => $slug,
                            'version' => (string)$manifest['version'],
                            'is_active' => 1,
                            'installed_at' => time(),
                            'updated_at' => time(),
                        ]);
                    } else {
                        $db->update('plugins', [
                            'version' => (string)$manifest['version'],
                            'is_active' => 1,
                            'updated_at' => time(),
                        ], ['slug' => $slug]);
                    }
                    $app->auth()->audit($app->auth()->id(), 'acp.plugin_activated', ['slug' => $slug], $request->clientIp());
                    Session::flash('success', 'Plugin "' . $manifest['name'] . '" wurde aktiviert.');
                } elseif ($action === 'deactivate' && $existing !== null) {
                    $db->update('plugins', ['is_active' => 0, 'updated_at' => time()], ['slug' => $slug]);
                    $app->auth()->audit($app->auth()->id(), 'acp.plugin_deactivated', ['slug' => $slug], $request->clientIp());
                    Session::flash('warning', 'Plugin "' . $manifest['name'] . '" wurde deaktiviert.');
                } elseif ($action === 'uninstall' && $existing !== null) {
                    $instance = $this->instantiatePlugin($manifest);
                    $instance?->uninstall($db, $app->config());
                    $db->delete('plugins', ['slug' => $slug]);
                    $app->auth()->audit($app->auth()->id(), 'acp.plugin_uninstalled', ['slug' => $slug], $request->clientIp());
                    Session::flash('success', 'Plugin "' . $manifest['name'] . '" wurde sauber deinstalliert.');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', 'Plugin-Aktion fehlgeschlagen: ' . $ex->getMessage());
            }

            return Response::redirect('index.php?route=plugins');
        }

        $manifests = $pm->discover();
        $dbRows = $db->fetchAll('SELECT slug, version, is_active, installed_at, updated_at FROM ' . $db->table('plugins'));
        $installed = [];
        foreach ($dbRows as $r) {
            $installed[(string)$r['slug']] = $r;
        }
        $notesMap = $cfg->get('plugin_notes', []);
        if (!is_array($notesMap)) {
            $notesMap = [];
        }

        $tab = $request->getString('tab', 'list');
        if (!in_array($tab, ['list', 'add', 'note'], true)) {
            $tab = 'list';
        }
        $noteSlug = $request->getString('slug');
        if ($tab === 'note' && !isset($manifests[$noteSlug])) {
            $tab = 'list';
        }

        $sort = $request->getString('sort', 'name');
        if (!in_array($sort, ['name', 'installed', 'category', 'author', 'status'], true)) {
            $sort = 'name';
        }
        $dir = strtolower($request->getString('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $perPage = $request->getInt('per_page', 25) === 50 ? 50 : 25;
        $page = max(1, $request->getInt('page', 1));

        $rows = [];
        foreach ($manifests as $slug => $m) {
            $instRow = $installed[$slug] ?? null;
            $isActive = $instRow !== null && !empty($instRow['is_active']);
            $cat = (string)($m['meta']['category'] ?? self::CATEGORIES[$slug] ?? 'Erweiterung');
            $rows[] = [
                'slug' => $slug,
                'name' => (string)$m['name'],
                'version' => (string)$m['version'],
                'description' => (string)($m['description'] ?? ''),
                'author' => (string)($m['author'] ?? 'MyNextCMS'),
                'category' => $cat,
                'installed_at' => $instRow !== null ? (int)($instRow['installed_at'] ?? 0) : 0,
                'is_installed' => $instRow !== null,
                'is_active' => $isActive,
                'note_data' => is_array($notesMap[$slug] ?? null) ? $notesMap[$slug] : ['note' => '', 'support_url' => '', 'download_url' => ''],
            ];
        }

        usort($rows, static function (array $a, array $b) use ($sort, $dir): int {
            $cmp = match ($sort) {
                'installed' => $a['installed_at'] <=> $b['installed_at'],
                'category' => strcasecmp($a['category'], $b['category']),
                'author' => strcasecmp($a['author'], $b['author']),
                'status' => ((int)$b['is_active'] * 2 + (int)$b['is_installed']) <=> ((int)$a['is_active'] * 2 + (int)$a['is_installed']),
                default => strcasecmp($a['name'], $b['name']),
            };
            return $dir === 'desc' ? -$cmp : $cmp;
        });

        $totalRows = count($rows);
        $totalPages = max(1, (int)ceil($totalRows / $perPage));
        $page = min($page, $totalPages);
        $pagedRows = array_slice($rows, ($page - 1) * $perPage, $perPage);

        return $this->admin->render('plugins/index', [
            'pageTitle' => 'AddOn Manager',
            'tab' => $tab,
            'noteSlug' => $noteSlug,
            'noteManifest' => $noteSlug !== '' ? ($manifests[$noteSlug] ?? null) : null,
            'noteData' => ($noteSlug !== '' && is_array($notesMap[$noteSlug] ?? null))
                ? $notesMap[$noteSlug]
                : ['note' => '', 'support_url' => '', 'download_url' => ''],
            'manifests' => $manifests,
            'installed' => $installed,
            'rows' => $pagedRows,
            'totalRows' => $totalRows,
            'page' => $page,
            'totalPages' => $totalPages,
            'perPage' => $perPage,
            'offset' => ($page - 1) * $perPage,
            'sort' => $sort,
            'dir' => $dir,
            'canUploadZip' => class_exists('ZipArchive'),
        ]);
    }

    /**
     * Entpackt ein hochgeladenes Plugin-ZIP sicher (mit striktem Zip-Slip- & Manifest-Guard).
     *
     * @param array<string, mixed>|null $file
     * @return array{ok: bool, slug?: string, error?: string}
     */
    public function installFromZip(?array $file, string $pluginsDir): array
    {
        if (!class_exists('ZipArchive')) {
            return ['ok' => false, 'error' => 'Die PHP-Erweiterung ZipArchive ist auf diesem Server nicht aktiviert.'];
        }
        if ($file === null || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Bitte eine gültige .zip-Datei auswählen.'];
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'Plugin-ZIP darf maximal 5 MB groß sein.'];
        }
        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Temporäre Upload-Datei nicht gefunden.'];
        }

        $zip = new \ZipArchive();
        if ($zip->open($tmpPath) !== true) {
            return ['ok' => false, 'error' => 'Datei ist kein gültiges ZIP-Archiv.'];
        }

        try {
            $slug = '';
            $stripPrefix = '';
            $entries = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $rawName = (string)$zip->getNameIndex($i);
                $norm = str_replace('\\', '/', $rawName);
                if ($norm === '' || str_starts_with($norm, '/') || str_contains($norm, '..') || str_contains($norm, "\0")) {
                    return ['ok' => false, 'error' => 'Unsicherer Dateipfad im ZIP-Archiv (Zip-Slip blockiert).'];
                }
                if (str_ends_with($norm, '/')) {
                    continue;
                }
                $entries[] = $norm;

                if (preg_match('#^(?:plugins/)?([a-z0-9\-]{2,48})/plugin\.json$#', $norm, $m)) {
                    $slug = $m[1];
                    $stripPrefix = str_starts_with($norm, 'plugins/') ? 'plugins/' . $slug . '/' : $slug . '/';
                }
            }

            if ($slug === '' || $stripPrefix === '') {
                return ['ok' => false, 'error' => 'Keine gültige plugin.json unter <slug>/plugin.json oder plugins/<slug>/plugin.json gefunden.'];
            }

            $manifestRaw = $zip->getFromName($stripPrefix . 'plugin.json');
            $manifestJson = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
            if (!is_array($manifestJson) || empty($manifestJson['name']) || empty($manifestJson['entry'])) {
                return ['ok' => false, 'error' => 'plugin.json ist ungültig (name/entry fehlen).'];
            }

            $targetRoot = rtrim(str_replace('\\', '/', $pluginsDir), '/') . '/' . $slug;
            if (!is_dir($targetRoot) && !@mkdir($targetRoot, 0755, true)) {
                return ['ok' => false, 'error' => 'Zielverzeichnis konnte nicht angelegt werden.'];
            }

            foreach ($entries as $entry) {
                if (!str_starts_with($entry, $stripPrefix)) {
                    continue;
                }
                $relPath = substr($entry, strlen($stripPrefix));
                if ($relPath === '' || str_contains($relPath, '..')) {
                    continue;
                }
                $dest = $targetRoot . '/' . $relPath;
                $destDir = dirname($dest);
                if (!is_dir($destDir)) {
                    @mkdir($destDir, 0755, true);
                }
                $data = $zip->getFromName($entry);
                if (is_string($data)) {
                    file_put_contents($dest, $data);
                }
            }

            return ['ok' => true, 'slug' => $slug];
        } finally {
            $zip->close();
        }
    }

    /**
     * @param array{slug: string, name: string, version: string, entry: string, path: string, meta: array<string, mixed>} $manifest
     */
    private function instantiatePlugin(array $manifest): ?PluginInterface
    {
        $slug = $manifest['slug'];
        $studly = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $slug)));
        Autoloader::addNamespace('MyNextCMS\\Plugins\\' . $studly . '\\', $manifest['path']);

        $entryFile = $manifest['path'] . '/Plugin.php';
        if (is_file($entryFile)) {
            require_once $entryFile;
        }

        $class = $manifest['entry'];
        if (!class_exists($class)) {
            return null;
        }
        $instance = new $class();
        return $instance instanceof PluginInterface ? $instance : null;
    }
}
