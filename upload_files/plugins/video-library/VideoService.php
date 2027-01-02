<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\VideoLibrary;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use PDO;

/**
 * Zentrale Geschäftslogik für AddOn #9 „Video-Mediathek 2.0“ (100 % Clean-Room, 0 Core-Patches).
 * Unterstützt MySQL (InnoDB utf8mb4) & SQLite (Tests), YouTube/Vimeo/Dailymotion/Twitch + lokale HTML5-MP4/WebM,
 * 3-fach 1–5-Sterne-Bewertung (Allgemein/Video/Audio), Playlisten, Kommentare, Defekt-Meldungen & Video-Upload.
 */
final class VideoService
{
    public const string TABLE_VIDEOS = 'plug_videos';
    public const string TABLE_CATS = 'plug_video_cats';
    public const string TABLE_COMMENTS = 'plug_video_comments';
    public const string TABLE_VOTES = 'plug_video_votes';
    public const string TABLE_PLAYLISTS = 'plug_video_playlists';
    public const string TABLE_PL_ITEMS = 'plug_video_playlist_items';
    public const string TABLE_CORES = 'plug_video_cores';

    public const string CONFIG_GROUP = 'plugin_video_library';
    public const string CONFIG_KEY = 'plug_video_library_config';

    /** @var \WeakMap<Database, bool>|null */
    private static ?\WeakMap $schemaEnsured = null;

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_video_library')) {
            return;
        }
        if (self::$schemaEnsured === null) {
            self::$schemaEnsured = new \WeakMap();
        }
        if (isset(self::$schemaEnsured[$db])) {
            return;
        }
        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_videos` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                category TEXT NOT NULL DEFAULT 'Allgemein',
                provider TEXT NOT NULL DEFAULT 'youtube',
                video_ref TEXT NOT NULL,
                thumb_file TEXT NOT NULL DEFAULT '',
                description TEXT NOT NULL DEFAULT '',
                keywords TEXT NOT NULL DEFAULT '',
                author_id INTEGER NOT NULL DEFAULT 0,
                views INTEGER NOT NULL DEFAULT 0,
                downloads INTEGER NOT NULL DEFAULT 0,
                comments_count INTEGER NOT NULL DEFAULT 0,
                sorting INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                is_submitted INTEGER NOT NULL DEFAULT 0,
                is_broken INTEGER NOT NULL DEFAULT 0,
                broken_text TEXT NOT NULL DEFAULT '',
                fsk INTEGER NOT NULL DEFAULT 0,
                allow_embed INTEGER NOT NULL DEFAULT 1,
                submit_email TEXT NOT NULL DEFAULT '',
                submit_ip TEXT NOT NULL DEFAULT '',
                vote_all_sum INTEGER NOT NULL DEFAULT 0,
                vote_all_cnt INTEGER NOT NULL DEFAULT 0,
                vote_vid_sum INTEGER NOT NULL DEFAULT 0,
                vote_vid_cnt INTEGER NOT NULL DEFAULT 0,
                vote_aud_sum INTEGER NOT NULL DEFAULT 0,
                vote_aud_cnt INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL DEFAULT 0,
                publish_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_video_cats` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                min_role TEXT NOT NULL DEFAULT 'guest',
                sorting INTEGER NOT NULL DEFAULT 0,
                teaser_image TEXT NOT NULL DEFAULT '',
                allow_submit INTEGER NOT NULL DEFAULT 1
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_video_comments` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                video_id INTEGER NOT NULL DEFAULT 0,
                user_id INTEGER NOT NULL DEFAULT 0,
                author_name TEXT NOT NULL DEFAULT 'Gast',
                body TEXT NOT NULL DEFAULT '',
                edit_info TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_video_votes` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                video_id INTEGER NOT NULL DEFAULT 0,
                aspect TEXT NOT NULL DEFAULT 'all',
                user_id INTEGER NOT NULL DEFAULT 0,
                ip_address TEXT NOT NULL DEFAULT '',
                score INTEGER NOT NULL DEFAULT 5,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_video_playlists` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL DEFAULT ''
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_video_playlist_items` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                playlist_id INTEGER NOT NULL DEFAULT 0,
                video_id INTEGER NOT NULL DEFAULT 0,
                sorting INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_video_cores` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                core_key TEXT NOT NULL UNIQUE,
                label TEXT NOT NULL DEFAULT '',
                provider_type TEXT NOT NULL DEFAULT 'youtube',
                embed_tpl TEXT NOT NULL DEFAULT '',
                portal_url TEXT NOT NULL DEFAULT '',
                bbcode_tag TEXT NOT NULL DEFAULT '',
                is_protected INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                sorting INTEGER NOT NULL DEFAULT 0,
                extra_json TEXT NOT NULL DEFAULT ''
            )");
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_videos` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(255) NOT NULL,
                `category` VARCHAR(80) NOT NULL DEFAULT 'Allgemein',
                `provider` VARCHAR(24) NOT NULL DEFAULT 'youtube',
                `video_ref` VARCHAR(255) NOT NULL,
                `thumb_file` VARCHAR(255) NOT NULL DEFAULT '',
                `description` TEXT NOT NULL,
                `keywords` VARCHAR(255) NOT NULL DEFAULT '',
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `views` INT UNSIGNED NOT NULL DEFAULT 0,
                `downloads` INT UNSIGNED NOT NULL DEFAULT 0,
                `comments_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `sorting` INT UNSIGNED NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `is_submitted` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_broken` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `broken_text` TEXT NOT NULL,
                `fsk` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `allow_embed` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `submit_email` VARCHAR(180) NOT NULL DEFAULT '',
                `submit_ip` VARCHAR(45) NOT NULL DEFAULT '',
                `vote_all_sum` INT UNSIGNED NOT NULL DEFAULT 0,
                `vote_all_cnt` INT UNSIGNED NOT NULL DEFAULT 0,
                `vote_vid_sum` INT UNSIGNED NOT NULL DEFAULT 0,
                `vote_vid_cnt` INT UNSIGNED NOT NULL DEFAULT 0,
                `vote_aud_sum` INT UNSIGNED NOT NULL DEFAULT 0,
                `vote_aud_cnt` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `publish_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_cat_active` (`category`, `is_active`, `created_at`),
                KEY `idx_active_views` (`is_active`, `views`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_video_cats` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(80) NOT NULL,
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `sorting` INT UNSIGNED NOT NULL DEFAULT 0,
                `teaser_image` VARCHAR(255) NOT NULL DEFAULT '',
                `allow_submit` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_name` (`name`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_video_comments` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `video_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `author_name` VARCHAR(80) NOT NULL DEFAULT 'Gast',
                `body` TEXT NOT NULL,
                `edit_info` VARCHAR(160) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_vid_date` (`video_id`, `created_at`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_video_votes` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `video_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `aspect` VARCHAR(12) NOT NULL DEFAULT 'all',
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
                `score` TINYINT UNSIGNED NOT NULL DEFAULT 5,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_vid_aspect` (`video_id`, `aspect`, `user_id`, `ip_address`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_video_playlists` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(120) NOT NULL DEFAULT '',
                PRIMARY KEY (`id`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_video_playlist_items` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `playlist_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `video_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `sorting` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_pl_sort` (`playlist_id`, `sorting`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_video_cores` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `core_key` VARCHAR(48) NOT NULL,
                `label` VARCHAR(80) NOT NULL DEFAULT '',
                `provider_type` VARCHAR(24) NOT NULL DEFAULT 'youtube',
                `embed_tpl` TEXT NOT NULL,
                `portal_url` VARCHAR(255) NOT NULL DEFAULT '',
                `bbcode_tag` VARCHAR(48) NOT NULL DEFAULT '',
                `is_protected` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `sorting` INT UNSIGNED NOT NULL DEFAULT 0,
                `extra_json` TEXT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_core_key` (`core_key`)
            ) {$eng};");
        }

        self::ensureCoreExtraColumn($db, $driver);
        self::$schemaEnsured[$db] = true;
        self::seedDefaultCoresIfEmpty($db);
        $db->markSchemaChecked('plug_video_library');
    }

    /**
     * Ergänzt die Spalte extra_json idempotent bei bestehenden Installationen (SQLite & MySQL).
     */
    private static function ensureCoreExtraColumn(Database $db, string $driver): void
    {
        $tCores = $db->table(self::TABLE_CORES);
        try {
            if ($driver === 'sqlite') {
                $cols = $db->fetchAll("PRAGMA table_info({$tCores})");
                foreach ($cols as $c) {
                    if (strtolower((string)($c['name'] ?? '')) === 'extra_json') {
                        return;
                    }
                }
                $db->pdo()->exec("ALTER TABLE {$tCores} ADD COLUMN extra_json TEXT NOT NULL DEFAULT ''");
            } else {
                $col = $db->fetchOne("SHOW COLUMNS FROM {$tCores} LIKE 'extra_json'");
                if ($col === null) {
                    $db->pdo()->exec("ALTER TABLE {$tCores} ADD COLUMN `extra_json` TEXT NULL");
                }
            }
        } catch (\Throwable) {
            // Bereits vorhanden
        }
    }

    /**
     * Dekodiert die erweiterten Core-Detailfelder (Logo, BBCode-Mini-Icon, Darstellungs-Modus).
     *
     * @param array<string, mixed> $core
     * @return array<string, string>
     */
    public static function parseCoreExtra(array $core): array
    {
        $prov = strtolower((string)($core['provider_type'] ?? 'youtube'));
        $defMode = in_array($prov, ['local', 'audio', 'playlist'], true) ? 'html5' : 'iframe';
        $defaults = [
            'logo_path'    => '',
            'bb_mini_icon' => '',
            'render_mode'  => $defMode,
        ];
        $raw = (string)($core['extra_json'] ?? '');
        if ($raw !== '') {
            $dec = json_decode($raw, true);
            if (is_array($dec)) {
                foreach ($defaults as $k => $dv) {
                    if (isset($dec[$k]) && is_string($dec[$k])) {
                        $defaults[$k] = $dec[$k];
                    }
                }
            }
        }
        return $defaults;
    }

    /**
     * Führt einen umfassenden Live-Systemcheck der Video-Mediathek (Tabellen, Ordner, Schreibrechte, Cores, PHP-Limits) aus.
     *
     * @param array<string, mixed> $cfg
     * @return array{ok: bool, tables: list<array{name: string, ok: bool, count: int}>, dirs: list<array{label: string, path: string, exists: bool, writable: bool, files: int}>, cores_active: int, cores_total: int, skins_count: int, upload_max: string, post_max: string}
     */
    public static function runSystemCheck(Database $db, array $cfg): array
    {
        self::ensureSchema($db);
        $allOk = true;
        $tablesOut = [];
        foreach ([
            self::TABLE_VIDEOS,
            self::TABLE_CATS,
            self::TABLE_COMMENTS,
            self::TABLE_VOTES,
            self::TABLE_PLAYLISTS,
            self::TABLE_PL_ITEMS,
            self::TABLE_CORES,
        ] as $tbl) {
            $full = $db->table($tbl);
            try {
                $cnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$full}") ?? 0);
                $tablesOut[] = ['name' => $full, 'ok' => true, 'count' => $cnt];
            } catch (\Throwable) {
                $tablesOut[] = ['name' => $full, 'ok' => false, 'count' => 0];
                $allOk = false;
            }
        }

        $dirsDef = [
            'Video-Speicher (media)'      => ['key' => 'media_path',  'exts' => ['mp4', 'webm'], 'need_write' => true],
            'Musik-Speicher (music)'      => ['key' => 'music_path',  'exts' => ['mp3', 'm4a'], 'need_write' => false],
            'Vorschaubilder (thumbs)'     => ['key' => 'thumbs_path', 'exts' => ['jpg', 'jpeg', 'png', 'gif', 'webp'], 'need_write' => true],
            'Kategorie-Teaser (cats)'     => ['key' => 'cats_path',   'exts' => ['jpg', 'jpeg', 'png', 'gif', 'webp'], 'need_write' => false],
            'Player-Skins (skins)'        => ['key' => 'skins_path',  'exts' => ['css'], 'need_write' => false],
        ];
        $dirsOut = [];
        foreach ($dirsDef as $lbl => $meta) {
            $rel = (string)($cfg[$meta['key']] ?? '');
            $abs = self::rootDir() . trim($rel, '/');
            $ex = is_dir($abs);
            $wr = $ex && @is_writable($abs);
            $files = $ex ? count(self::listServerFiles($rel, $meta['exts'])) : 0;
            if (!$ex || ($meta['need_write'] && !$wr)) {
                $allOk = false;
            }
            $dirsOut[] = [
                'label'    => $lbl,
                'path'     => $rel,
                'exists'   => $ex,
                'writable' => $wr,
                'files'    => $files,
            ];
        }

        $cores = self::allCores($db);
        $coresActive = count(array_filter($cores, static fn(array $c): bool => !empty($c['is_active'])));
        $skinsCount = count(self::availableSkins()) + count(self::listServerFiles((string)($cfg['skins_path'] ?? 'uploads/videos/skins/'), ['css']));

        return [
            'ok'           => $allOk,
            'tables'       => $tablesOut,
            'dirs'         => $dirsOut,
            'cores_active' => $coresActive,
            'cores_total'  => count($cores),
            'skins_count'  => $skinsCount,
            'upload_max'   => (string)(ini_get('upload_max_filesize') ?: '?'),
            'post_max'     => (string)(ini_get('post_max_size') ?: '?'),
        ];
    }

    public static function dropSchema(Database $db): void
    {
        foreach ([self::TABLE_CORES, self::TABLE_PL_ITEMS, self::TABLE_PLAYLISTS, self::TABLE_VOTES, self::TABLE_COMMENTS, self::TABLE_CATS, self::TABLE_VIDEOS] as $t) {
            $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table($t));
        }
        if (self::$schemaEnsured !== null) {
            unset(self::$schemaEnsured[$db]);
        }
    }

    /** @return list<array<string, mixed>> */
    public static function defaultCores(): array
    {
        return [
            ['core_key' => 'Youtube',     'label' => 'YouTube (HTML5)',                 'provider_type' => 'youtube',     'embed_tpl' => 'https://www.youtube-nocookie.com/embed/{LINK}?rel=0', 'portal_url' => 'https://www.youtube.com/watch?v={LINK}', 'bbcode_tag' => 'Youtube',     'is_protected' => 1, 'is_active' => 1, 'sorting' => 1],
            ['core_key' => 'Vimeo',       'label' => 'Vimeo (HTML5)',                   'provider_type' => 'vimeo',       'embed_tpl' => 'https://player.vimeo.com/video/{LINK}',               'portal_url' => 'https://vimeo.com/{LINK}',               'bbcode_tag' => 'Vimeo',       'is_protected' => 0, 'is_active' => 1, 'sorting' => 2],
            ['core_key' => 'Dailymotion', 'label' => 'Dailymotion (HTML5)',             'provider_type' => 'dailymotion', 'embed_tpl' => 'https://www.dailymotion.com/embed/video/{LINK}',      'portal_url' => 'https://www.dailymotion.com/video/{LINK}','bbcode_tag' => 'Dailymotion', 'is_protected' => 0, 'is_active' => 1, 'sorting' => 3],
            ['core_key' => 'Twitch',      'label' => 'Twitch VOD',                      'provider_type' => 'twitch',      'embed_tpl' => 'https://www.twitch.tv/videos/{LINK}',                 'portal_url' => 'https://www.twitch.tv/videos/{LINK}',    'bbcode_tag' => 'Twitch',      'is_protected' => 0, 'is_active' => 1, 'sorting' => 4],
            ['core_key' => 'StreamMP4',   'label' => 'HTML5 Video MP4 (Lokal)',         'provider_type' => 'local',       'embed_tpl' => '{SITE}/{VIDEOSPACE}/{LINK}',                          'portal_url' => 'index.php?route=videos&id={ID}',         'bbcode_tag' => 'StreamMP4',   'is_protected' => 1, 'is_active' => 1, 'sorting' => 5],
            ['core_key' => 'StreamWebM',  'label' => 'HTML5 Video WebM (Lokal)',        'provider_type' => 'local',       'embed_tpl' => '{SITE}/{VIDEOSPACE}/{LINK}',                          'portal_url' => 'index.php?route=videos&id={ID}',         'bbcode_tag' => 'StreamWebM',  'is_protected' => 0, 'is_active' => 1, 'sorting' => 6],
            ['core_key' => 'StreamMP3',   'label' => 'HTML5 Audio MP3 (Lokal)',         'provider_type' => 'audio',       'embed_tpl' => '{SITE}/{MUSIKSPACE}/{LINK}',                          'portal_url' => 'index.php?route=videos&id={ID}',         'bbcode_tag' => 'StreamMP3',   'is_protected' => 0, 'is_active' => 1, 'sorting' => 7],
            ['core_key' => 'StreamM4A',   'label' => 'HTML5 Audio M4A (Lokal)',         'provider_type' => 'audio',       'embed_tpl' => '{SITE}/{MUSIKSPACE}/{LINK}',                          'portal_url' => 'index.php?route=videos&id={ID}',         'bbcode_tag' => 'StreamM4A',   'is_protected' => 0, 'is_active' => 1, 'sorting' => 8],
            ['core_key' => 'PLFile',      'label' => 'Playlist-Verknüpfung',            'provider_type' => 'playlist',    'embed_tpl' => 'index.php?route=videos&mode=playlists&pl={LINK}',     'portal_url' => 'index.php?route=videos&mode=playlists&pl={LINK}', 'bbcode_tag' => 'PLFile', 'is_protected' => 1, 'is_active' => 1, 'sorting' => 9],
        ];
    }

    public static function seedDefaultCoresIfEmpty(Database $db): void
    {
        $t = $db->table(self::TABLE_CORES);
        $cnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$t}") ?? 0);
        if ($cnt === 0) {
            self::resetDefaultCores($db);
        }
    }

    public static function resetDefaultCores(Database $db): void
    {
        $t = $db->table(self::TABLE_CORES);
        foreach (self::defaultCores() as $c) {
            $ex = $db->fetchOne("SELECT id FROM {$t} WHERE core_key = ? LIMIT 1", [$c['core_key']]);
            if ($ex === null) {
                $db->execute(
                    "INSERT INTO {$t} (core_key, label, provider_type, embed_tpl, portal_url, bbcode_tag, is_protected, is_active, sorting) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$c['core_key'], $c['label'], $c['provider_type'], $c['embed_tpl'], $c['portal_url'], $c['bbcode_tag'], $c['is_protected'], $c['is_active'], $c['sorting']]
                );
            } else {
                $db->execute(
                    "UPDATE {$t} SET label = ?, provider_type = ?, embed_tpl = ?, portal_url = ?, bbcode_tag = ?, is_protected = ?, is_active = ?, sorting = ? WHERE id = ?",
                    [$c['label'], $c['provider_type'], $c['embed_tpl'], $c['portal_url'], $c['bbcode_tag'], $c['is_protected'], $c['is_active'], $c['sorting'], (int)$ex['id']]
                );
            }
        }
    }

    /** @return list<array<string, mixed>> */
    public static function allCores(Database $db): array
    {
        self::ensureSchema($db);
        return $db->fetchAll('SELECT * FROM ' . $db->table(self::TABLE_CORES) . ' ORDER BY sorting ASC, id ASC');
    }

    /** @return array<string, mixed> */
    public static function defaultConfig(): array
    {
        return [
            // 1. Entwickler Modus
            'devmode'               => 0,
            'debugmode'             => 0,
            // 2. Globale Einstellungen
            'href_to_detail'        => 1,
            'allow_embed'           => 1,
            'title_prefix'          => '',
            'title'                 => 'Videoecke',
            'title_suffix'          => '',
            'hide_navigation'       => 0, // 0=Keine, 1=Links, 2=Rechts, 3=Alle
            'notify_pm_ids'         => '1',
            // 3. Video Übersicht Darstellung
            'gallery_heading'       => 'Videoecke',
            'cols'                  => 2,
            'max_per_page'          => 12,
            'show_desc'             => 1,
            'cut_title'             => 42,
            'cut_desc'              => 110,
            'overview_width'        => 320,
            'overview_height'       => 180,
            'menu_color'            => '1f6e38',
            'standby_logo'          => '',
            'show_plugin_info'      => 0,
            'sort_overview'         => 0, // 0=Neueste, 1=Zufall, 2=Sortierungsnummer, 3=Veröffentlichung, 4=Meistgesehen
            // 4. Speicherverwaltung
            'media_path'            => 'uploads/videos/media/',
            'music_path'            => 'uploads/videos/music/',
            'thumbs_path'           => 'uploads/videos/thumbs/',
            'cats_path'             => 'uploads/videos/cats/',
            'skins_path'            => 'uploads/videos/skins/',
            // 5. HTML5 Player Einstellungen
            'player_skin'           => 'mynextgaming',
            'support_video_formats' => 'mp4,webm',
            'support_audio_formats' => 'mp3,m4a',
            'support_skin_formats'  => 'css',
            'player_scale'          => 'uniform', // none, exactfit, uniform, fill
            'player_controlbar'     => 'bottom',  // bottom, over, none, top
            'player_volume'         => 80,
            'player_loop'           => 0,
            'playlist_bar'          => 'right',   // bottom, right, none
            'playlist_size'         => 260,
            'extra_plugins'         => '',
            // 6. HD Einstellungen
            'hd_plugin'             => 1,
            'hd_state'              => 'true',    // true=Höchste Qualität, false=System entscheidet
            'hd_download'           => 1,
            // 7. Rechte Verwaltung
            'rights_submit'         => 'user',
            'allow_upload'          => 1,
            'rights_upload'         => 'member',
            'rights_dl'             => 'member',
            'rights_dlown'          => 'member',
            'rights_vote'           => 'user',
            'rights_comment'        => 'user',
            // 8. Kategorie Einstellungen
            'cat_cuttitle'          => 35,
            'cat_picheight'         => 64,
            'cat_picwidth'          => 64,
            // 9. Zoom-Einstellungen
            'zoom_enable'           => 1,
            'zoom_width'            => 960,
            'zoom_height'           => 540,
            'zoom_fadetime'         => 300,
            // 10. Video Detailübersicht Darstellung
            'detail_width'          => 640,
            'detail_height'         => 385,
            // 11. Ähnliche Videos Darstellung
            'show_similar'          => 1,
            'similar_cuttitle'      => 28,
            'similar_width'         => 160,
            'similar_height'        => 96,
            'similar_cols'          => 4,
            'similar_count'         => 4,
            // 12. Video Navbox Einstellungen
            'navbox_tablewidth'     => 170,
            'navbox_highlight'      => 1,
            'navbox_highlight_cat'  => 'Alle',
            'navbox_coms'           => 1,
            'navbox_order_coms'     => 0, // 0=Neueste, 1=Zufall
            'navbox_order'          => 1, // 0=Neueste, 1=Zufall
            'navbox_com_entries'    => 5,
            'navbox_entries'        => 5,
            'navbox_cut'            => 15,
            'navbox_cut_coms'       => 15,
            'navbox_width'          => 140,
            'navbox_height'         => 140,
            // 13. Video BB-Code Darstellung
            'bbcode_width'          => 380,
            'bbcode_height'         => 350,
            // 14. Video RSS-2.0-Feed
            'rss_enabled'           => 1,
            'rss_limit'             => 15,
            'rss_title'             => 'Video-Feed',
        ];
    }

    /** @return array<string, mixed> */
    public static function getConfig(Config $config): array
    {
        $def = self::defaultConfig();
        $raw = $config->get(self::CONFIG_KEY, null);
        $stored = [];
        if (is_array($raw)) {
            $stored = $raw;
        } elseif (is_string($raw) && $raw !== '') {
            $dec = json_decode($raw, true);
            if (is_array($dec)) {
                $stored = $dec;
            }
        }
        $merged = array_merge($def, $stored);
        foreach (['media_path', 'music_path', 'thumbs_path', 'cats_path', 'skins_path'] as $pk) {
            $v = trim(str_replace('\\', '/', (string)$merged[$pk]), '/');
            if ($v === '' || str_contains($v, '..')) {
                $v = trim((string)$def[$pk], '/');
            }
            $merged[$pk] = $v . '/';
        }
        $vol = (int)($merged['player_volume'] ?? 80);
        if ($vol < 1 || $vol > 100) {
            $merged['player_volume'] = 80;
        }
        $mc = preg_replace('/[^0-9a-fA-F]/', '', (string)($merged['menu_color'] ?? '1f6e38')) ?? '1f6e38';
        $merged['menu_color'] = strlen($mc) === 6 ? $mc : '1f6e38';
        return $merged;
    }

    /** @param array<string, mixed> $cfg */
    public static function saveConfig(Database $db, Config $config, array $cfg): void
    {
        $config->save($db, self::CONFIG_KEY, array_merge(self::defaultConfig(), $cfg), self::CONFIG_GROUP);
    }

    public static function csrfInput(): string
    {
        return '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . Security::escape(Security::csrfToken()) . '">';
    }

    /**
     * Liefert alle 13 eingebauten Clean-Room HTML5-Player-Skins (inkl. Farben für Vorschau & Frontend).
     *
     * @return array<string, array{label: string, border: string, glow: string, bar: string, accent: string, text: string}>
     */
    public static function availableSkins(): array
    {
        return [
            'beelden'      => ['label' => 'beelden (Rubinrot / Dunkel)',      'border' => '#991b1b', 'glow' => 'rgba(185,28,28,0.55)',   'bar' => '#1c1010', 'accent' => '#ef4444', 'text' => '#fef2f2'],
            'bekle'        => ['label' => 'bekle (Ozeanblau / Klar)',         'border' => '#0284c7', 'glow' => 'rgba(14,165,233,0.55)',  'bar' => '#0c1f2e', 'accent' => '#38bdf8', 'text' => '#f0f9ff'],
            'cinema'       => ['label' => 'cinema (Kino-Karmesin / Gold)',    'border' => '#7f1d1d', 'glow' => 'rgba(153,27,27,0.58)',   'bar' => '#160b0b', 'accent' => '#f59e0b', 'text' => '#fef3c7'],
            'five'         => ['label' => 'five (Schiefer / Minimal)',        'border' => '#475569', 'glow' => 'rgba(71,85,105,0.52)',   'bar' => '#1e293b', 'accent' => '#e2e8f0', 'text' => '#f8fafc'],
            'glow'         => ['label' => 'glow (Bernstein / Goldglanz)',     'border' => '#b45309', 'glow' => 'rgba(245,158,11,0.58)',  'bar' => '#1c1408', 'accent' => '#fbbf24', 'text' => '#fffbeb'],
            'griffel'      => ['label' => 'griffel (Kupfer / Anthrazit)',     'border' => '#c2410c', 'glow' => 'rgba(234,88,12,0.55)',   'bar' => '#1f1612', 'accent' => '#fb923c', 'text' => '#fff7ed'],
            'mynextgaming' => ['label' => 'mynextgaming (Smaragd / E-Sport)', 'border' => '#15803d', 'glow' => 'rgba(34,197,94,0.62)',   'bar' => '#0d1f14', 'accent' => '#4ade80', 'text' => '#f0fdf4'],
            'roundster'    => ['label' => 'roundster (Magenta / Modern)',     'border' => '#9d174d', 'glow' => 'rgba(219,39,119,0.55)',  'bar' => '#210f1a', 'accent' => '#f472b6', 'text' => '#fdf2f8'],
            'seven'        => ['label' => 'seven (Bordeaux / Klassisch)',     'border' => '#881337', 'glow' => 'rgba(190,18,60,0.52)',   'bar' => '#1f0d14', 'accent' => '#fb7185', 'text' => '#fff1f2'],
            'six'          => ['label' => 'six (Stahlblau / Kompakt)',        'border' => '#1d4ed8', 'glow' => 'rgba(59,130,246,0.55)',  'bar' => '#0f172a', 'accent' => '#60a5fa', 'text' => '#eff6ff'],
            'stormtrooper' => ['label' => 'stormtrooper (Weiß / Kontrast)',   'border' => '#cbd5e1', 'glow' => 'rgba(148,163,184,0.55)', 'bar' => '#f8fafc', 'accent' => '#0f172a', 'text' => '#0f172a'],
            'vapor'        => ['label' => 'vapor (Violett / Neon)',           'border' => '#7e22ce', 'glow' => 'rgba(168,85,247,0.58)',  'bar' => '#1a1026', 'accent' => '#c084fc', 'text' => '#faf5ff'],
            'standard'     => ['label' => 'standard (Theme-Standard)',        'border' => '#334155', 'glow' => 'rgba(51,65,85,0.40)',    'bar' => '#0f172a', 'accent' => '#22c55e', 'text' => '#ffffff'],
        ];
    }

    /**
     * Listet alle Mediendateien eines relativen Verzeichnisses inkl. Unterordnern auf (Path-Guard geschützt).
     *
     * @param list<string> $exts
     * @return list<string>
     */
    public static function listServerFiles(string $relDir, array $exts): array
    {
        $cleanRel = trim(str_replace('\\', '/', $relDir), '/');
        if ($cleanRel === '' || str_contains($cleanRel, '..')) {
            return [];
        }
        $absBase = self::rootDir() . $cleanRel;
        if (!is_dir($absBase)) {
            return [];
        }
        $out = [];
        try {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($absBase, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $fi) {
                if (!$fi->isFile()) {
                    continue;
                }
                $ext = strtolower($fi->getExtension());
                if (!in_array($ext, $exts, true)) {
                    continue;
                }
                $rel = ltrim(str_replace('\\', '/', substr($fi->getPathname(), strlen($absBase))), '/');
                if ($rel !== '' && !str_contains($rel, '..')) {
                    $out[] = $rel;
                }
            }
        } catch (\Throwable) {
            return [];
        }
        sort($out, SORT_NATURAL | SORT_FLAG_CASE);
        return $out;
    }

    public static function rootDir(): string
    {
        if (defined('MNC_ROOT')) {
            return rtrim(str_replace('\\', '/', (string)MNC_ROOT), '/') . '/';
        }
        return rtrim(str_replace('\\', '/', dirname(__DIR__, 2)), '/') . '/';
    }

    /**
     * Extrahiert Provider & bereinigte Video-ID bzw. lokalen relativen Medienpfad.
     *
     * @return array{provider: string, ref: string}|null
     */
    public static function parseVideoSource(string $input, string $hintProvider = ''): ?array
    {
        $input = trim($input);
        if ($input === '' || preg_match('/^\s*(javascript|data|vbscript):/i', $input) === 1) {
            return null;
        }

        // YouTube URL oder 11-stellige ID
        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/|youtube-nocookie\.com/embed/|youtube\.com/shorts/)([A-Za-z0-9_\-]{11})#', $input, $m) === 1) {
            return ['provider' => 'youtube', 'ref' => $m[1]];
        }
        // Vimeo
        if (preg_match('#vimeo\.com/(?:video/)?(\d{4,15})#', $input, $m) === 1) {
            return ['provider' => 'vimeo', 'ref' => $m[1]];
        }
        // Dailymotion
        if (preg_match('#(?:dailymotion\.com/(?:embed/)?video/|dai\.ly/)([A-Za-z0-9]{4,20})#i', $input, $m) === 1) {
            return ['provider' => 'dailymotion', 'ref' => $m[1]];
        }
        // Twitch VOD
        if (preg_match('#twitch\.tv/videos/(\d{4,15})#', $input, $m) === 1) {
            return ['provider' => 'twitch', 'ref' => $m[1]];
        }
        // Lokales HTML5-Video unter uploads/
        if (preg_match('#^uploads/[A-Za-z0-9_\-./ ]+\.(mp4|webm|m4v)$#i', $input) === 1 && !str_contains($input, '..')) {
            return ['provider' => 'local', 'ref' => $input];
        }
        // Lokales HTML5-Audio unter uploads/ oder Dateiname (.mp3 / .m4a)
        if (preg_match('#^(?:uploads/[A-Za-z0-9_\-./ ]+|[A-Za-z0-9_\-\.\(\) ]+)\.(mp3|m4a)$#i', $input) === 1 && !str_contains($input, '..')) {
            return ['provider' => 'audio', 'ref' => str_starts_with($input, 'uploads/') ? $input : basename($input)];
        }
        // Reiner lokaler Dateiname (.mp4 / .webm / .m4v)
        if (preg_match('/^[A-Za-z0-9_\-\.\(\) ]+\.(mp4|webm|m4v)$/i', $input) === 1 && !str_contains($input, '..')) {
            return ['provider' => 'local', 'ref' => basename($input)];
        }
        // Reine YouTube-ID (11 Zeichen)
        if (preg_match('/^[A-Za-z0-9_\-]{11}$/', $input) === 1 && ($hintProvider === '' || strtolower($hintProvider) === 'youtube')) {
            return ['provider' => 'youtube', 'ref' => $input];
        }
        if (strtolower($hintProvider) === 'vimeo' && preg_match('/^\d{4,15}$/', $input) === 1) {
            return ['provider' => 'vimeo', 'ref' => $input];
        }
        if (strtolower($hintProvider) === 'dailymotion' && preg_match('/^[A-Za-z0-9]{4,20}$/', $input) === 1) {
            return ['provider' => 'dailymotion', 'ref' => $input];
        }

        return null;
    }

    public static function hasRole(App $app, string $minRole): bool
    {
        $r = strtolower(trim($minRole));
        if ($r === '' || $r === 'guest') {
            return true;
        }
        return $app->auth()->hasMinRole($r);
    }

    /** @return list<array{slug: string, label: string}> */
    public static function roleChoices(App $app): array
    {
        $choices = [['slug' => 'guest', 'label' => 'Gäste (alle)']];
        try {
            $roles = $app->roles()->all();
            usort($roles, static fn(array $a, array $b): int => (int)($a['rank_order'] ?? 0) <=> (int)($b['rank_order'] ?? 0));
            foreach ($roles as $r) {
                $slug = strtolower(trim((string)($r['slug'] ?? '')));
                if ($slug === '' || $slug === 'guest' || $slug === 'banned') {
                    continue;
                }
                $choices[] = ['slug' => $slug, 'label' => (string)($r['label'] ?? $r['name'] ?? $slug)];
            }
        } catch (\Throwable) {
            foreach (['user' => 'Benutzer', 'member' => 'Mitglied', 'vip' => 'V.I.P.', 'mod' => 'Moderator', 'admin' => 'Administrator'] as $s => $l) {
                $choices[] = ['slug' => $s, 'label' => $l];
            }
        }
        return $choices;
    }

    public static function renderRoleOptions(App $app, string $selected): string
    {
        $sel = strtolower(trim($selected)) ?: 'guest';
        $out = '';
        foreach (self::roleChoices($app) as $rc) {
            $out .= '<option value="' . Security::escape($rc['slug']) . '"' . ($rc['slug'] === $sel ? ' selected' : '') . '>'
                . Security::escape($rc['label']) . '</option>';
        }
        return $out;
    }

    public static function roleLabel(App $app, string $slug): string
    {
        $s = strtolower(trim($slug));
        foreach (self::roleChoices($app) as $rc) {
            if ($rc['slug'] === $s) {
                return $rc['label'];
            }
        }
        return $s !== '' ? $s : 'Gäste';
    }

    /**
     * Stellt sicher, dass eine Kategorie in mnc_plug_video_cats existiert (Abwärtskompatibilität für Tests/Admin).
     */
    public static function ensureCategory(Database $db, string $name, string $minRole = 'guest'): int
    {
        self::ensureSchema($db);
        $name = trim($name) ?: 'Allgemein';
        $tCats = $db->table(self::TABLE_CATS);
        $ex = $db->fetchOne("SELECT id FROM {$tCats} WHERE name = ? LIMIT 1", [$name]);
        if ($ex !== null) {
            return (int)$ex['id'];
        }
        $nextSort = (int)($db->fetchValue("SELECT COALESCE(MAX(sorting), 0) FROM {$tCats}") ?? 0) + 1;
        $db->execute(
            "INSERT INTO {$tCats} (name, min_role, sorting, teaser_image, allow_submit) VALUES (?, ?, ?, '', 1)",
            [substr($name, 0, 80), $minRole, $nextSort]
        );
        return (int)$db->pdo()->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public static function allCategories(Database $db): array
    {
        self::ensureSchema($db);
        return $db->fetchAll('SELECT * FROM ' . $db->table(self::TABLE_CATS) . ' ORDER BY sorting ASC, id ASC');
    }

    /**
     * Lädt sichtbare Kategorien für den aktuellen Benutzer.
     *
     * @return array<string, array<string, mixed>> Keyed by category name
     */
    public static function visibleCategories(App $app): array
    {
        $out = [];
        foreach (self::allCategories($app->db()) as $c) {
            if (self::hasRole($app, (string)$c['min_role'])) {
                $out[(string)$c['name']] = $c;
            }
        }
        return $out;
    }

    /**
     * Lädt Benutzerinfos inkl. dynamischer Statusfarbe & Online-Status.
     *
     * @param list<int> $userIds
     * @return array<int, array{id: int, username: string, color: string, online: bool}>
     */
    public static function loadUserMap(App $app, array $userIds): array
    {
        $clean = [];
        foreach ($userIds as $u) {
            $iv = (int)$u;
            if ($iv > 0 && !in_array($iv, $clean, true)) {
                $clean[] = $iv;
            }
        }
        if ($clean === []) {
            return [];
        }
        $uTbl = $app->db()->table('users');
        $ph = implode(',', array_fill(0, count($clean), '?'));
        $rows = $app->db()->fetchAll("SELECT id, username, role_slug, is_main_admin, last_activity_at FROM {$uTbl} WHERE id IN ({$ph})", $clean);
        $cutoff = time() - 900;
        $map = [];
        foreach ($rows as $r) {
            $uid = (int)$r['id'];
            $role = (string)($r['role_slug'] ?? 'user');
            $isMain = !empty($r['is_main_admin']);
            $map[$uid] = [
                'id'       => $uid,
                'username' => (string)($r['username'] ?? ('User #' . $uid)),
                'color'    => $app->statusColors()->colorFor($role, $isMain),
                'online'   => ((int)($r['last_activity_at'] ?? 0)) >= $cutoff,
            ];
        }
        return $map;
    }

    /** @param array<int, array{id: int, username: string, color: string, online: bool}> $uMap */
    public static function userLinkHtml(array $uMap, int $uid, string $fallback = 'Gast', string $hrefOverride = ''): string
    {
        if ($uid > 0 && isset($uMap[$uid])) {
            $u = $uMap[$uid];
            $href = $hrefOverride !== '' ? $hrefOverride : ('index.php?route=profile&amp;id=' . $uid);
            $style = $u['color'] !== '' ? ('color:' . Security::escape($u['color']) . ';font-weight:700;') : 'font-weight:700;';
            return '<a href="' . $href . '" style="' . $style . '">' . Security::escape($u['username']) . '</a>';
        }
        return '<span>' . Security::escape($fallback !== '' ? $fallback : 'Gast') . '</span>';
    }

    /**
     * Löst die abspielbare Medien-URL für ein lokales Video auf.
     *
     * @param array<string, mixed> $video
     * @param array<string, mixed> $cfg
     */
    public static function resolveLocalMediaUrl(array $video, array $cfg, string $prefix = ''): string
    {
        $ref = trim((string)($video['video_ref'] ?? ''));
        if ($ref === '') {
            return '';
        }
        if (str_starts_with($ref, 'uploads/')) {
            return $prefix . str_replace(' ', '%20', $ref);
        }
        $basePath = ((string)($video['provider'] ?? '') === 'audio')
            ? (string)($cfg['music_path'] ?? 'uploads/videos/music/')
            : (string)($cfg['media_path'] ?? 'uploads/videos/media/');
        return $prefix . $basePath . rawurlencode(basename($ref));
    }

    /**
     * Prüft, ob eine zusätzliche _HD-Datei neben einer lokalen MP4 existiert.
     *
     * @param array<string, mixed> $video
     * @param array<string, mixed> $cfg
     */
    public static function resolveHdMediaUrl(array $video, array $cfg, string $prefix = ''): string
    {
        if (empty($cfg['hd_plugin']) || (string)($video['provider'] ?? '') !== 'local') {
            return '';
        }
        $fn = basename(str_replace('\\', '/', trim((string)($video['video_ref'] ?? ''))));
        if ($fn === '') {
            return '';
        }
        $stem = pathinfo($fn, PATHINFO_FILENAME);
        $ext = pathinfo($fn, PATHINFO_EXTENSION) ?: 'mp4';
        $hdFn = $stem . '_HD.' . $ext;
        $dir = (string)($cfg['media_path'] ?? 'uploads/videos/media/');
        if (is_file(self::rootDir() . $dir . $hdFn)) {
            return $prefix . $dir . rawurlencode($hdFn);
        }
        return '';
    }

    /**
     * Sendet eine Eingangsbestätigungs-E-Mail direkt nach dem Einsenden eines Videos an den Einsender.
     */
    public static function sendSubmitReceiptMail(App $app, string $email, string $videoTitle, string $category): bool
    {
        $email = trim($email);
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        $site = trim($app->config()->getString('site_name', 'MyNextCMS')) ?: 'MyNextCMS';
        $subj = 'Ihre Video-Einsendung auf ' . $site . ' ist eingegangen: ' . $videoTitle;
        $body = "Vielen Dank für Ihre Video-Einsendung „{$videoTitle}“ (Kategorie: {$category}).\n\n"
            . "Ihre Einsendung wird vor der Veröffentlichung von unserem Team geprüft.\n"
            . "Über unsere Entscheidung (Freischaltung oder Ablehnung) werden Sie automatisch per E-Mail informiert.\n\n"
            . "Ihr {$site}-Team";
        try {
            return $app->mailer()->send($email, $subj, $body);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Sendet eine Benachrichtigungs-E-Mail an den Einsender bei Freigabe oder Ablehnung.
     */
    public static function sendSubmitDecisionMail(App $app, string $email, string $videoTitle, bool $approved): bool
    {
        $email = trim($email);
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        $site = trim($app->config()->getString('site_name', 'MyNextCMS')) ?: 'MyNextCMS';
        $subj = 'Ihre Video-Einsendung auf ' . $site . ': ' . $videoTitle;
        $body = $approved
            ? "Vielen Dank für Ihre Video-Einsendung „{$videoTitle}“.\n\nWir haben Ihr Video soeben in unserer Video-Mediathek freigeschaltet.\n\nIhr {$site}-Team"
            : "Vielen Dank für Ihre Video-Einsendung „{$videoTitle}“.\n\nLeider konnte Ihr eingesendetes Video nicht in unsere Video-Mediathek aufgenommen werden.\n\nIhr {$site}-Team";
        try {
            return $app->mailer()->send($email, $subj, $body);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Löst das Vorschaubild (lokales Thumb oder YouTube-Thumbnail) auf.
     *
     * @param array<string, mixed> $video
     * @param array<string, mixed> $cfg
     */
    public static function resolveThumbUrl(array $video, array $cfg, string $prefix = ''): string
    {
        $th = basename(str_replace('\\', '/', trim((string)($video['thumb_file'] ?? ''))));
        if ($th !== '' && is_file(self::rootDir() . (string)$cfg['thumbs_path'] . $th)) {
            return $prefix . (string)$cfg['thumbs_path'] . rawurlencode($th);
        }
        // Fallback: gleichnamige .jpg zu lokalem .mp4 im Thumbs-Ordner
        if ((string)($video['provider'] ?? '') === 'local') {
            $stem = pathinfo(basename((string)($video['video_ref'] ?? '')), PATHINFO_FILENAME);
            foreach (['.jpg', '.jpeg', '.png', '.webp'] as $ext) {
                if ($stem !== '' && is_file(self::rootDir() . (string)$cfg['thumbs_path'] . $stem . $ext)) {
                    return $prefix . (string)$cfg['thumbs_path'] . rawurlencode($stem . $ext);
                }
            }
        }
        // YouTube-Vorschaubild direkt verwenden, falls kein lokales Thumb existiert
        if ((string)($video['provider'] ?? '') === 'youtube') {
            return 'https://i.ytimg.com/vi/' . rawurlencode((string)$video['video_ref']) . '/mqdefault.jpg';
        }
        return '';
    }

    public static function renderStars5(int $sum, int $cnt): string
    {
        $avg = $cnt > 0 ? round($sum / $cnt, 2) : 0.0;
        $full = (int)round($avg);
        $s = str_repeat('&#9733;', max(0, min(5, $full))) . str_repeat('&#9734;', max(0, 5 - min(5, $full)));
        $txt = number_format($avg, 1, ',', '.');
        return '<span class="mnc-vid-stars' . ($cnt === 0 ? ' is-empty' : '') . '" title="' . $txt . ' / 5 (' . $cnt . ' Stimmen)">'
            . $s . '</span> <span class="mnc-muted" style="font-size:0.74rem;">(&Oslash; ' . $txt . ' / ' . $cnt . ')</span>';
    }

    /**
     * 3-teilige 1–5-Sterne-Bewertung (all / video / audio) mit Doppel-Vote-Schutz.
     *
     * @return array{ok: bool, message: string}
     */
    public static function voteVideo(Database $db, int $videoId, string $aspect, int $score, int $userId, string $ip): array
    {
        self::ensureSchema($db);
        $aspectMap = [
            'all'   => ['vote_all_sum', 'vote_all_cnt', 'Allgemein'],
            'video' => ['vote_vid_sum', 'vote_vid_cnt', 'Video-Qualität'],
            'audio' => ['vote_aud_sum', 'vote_aud_cnt', 'Audio-Qualität'],
        ];
        if (!isset($aspectMap[$aspect])) {
            return ['ok' => false, 'message' => 'Ungültige Bewertungskategorie.'];
        }
        $score = max(1, min(5, $score));
        $tVotes = $db->table(self::TABLE_VOTES);
        $tVids = $db->table(self::TABLE_VIDEOS);

        if ($userId > 0) {
            $ex = $db->fetchOne("SELECT id FROM {$tVotes} WHERE video_id = ? AND aspect = ? AND user_id = ? LIMIT 1", [$videoId, $aspect, $userId]);
        } else {
            $ex = $db->fetchOne("SELECT id FROM {$tVotes} WHERE video_id = ? AND aspect = ? AND user_id = 0 AND ip_address = ? LIMIT 1", [$videoId, $aspect, $ip]);
        }
        if ($ex !== null) {
            return ['ok' => false, 'message' => 'Sie haben „' . $aspectMap[$aspect][2] . '“ für dieses Video bereits bewertet.'];
        }

        $db->execute(
            "INSERT INTO {$tVotes} (video_id, aspect, user_id, ip_address, score, created_at) VALUES (?, ?, ?, ?, ?, ?)",
            [$videoId, $aspect, max(0, $userId), substr($ip, 0, 45), $score, time()]
        );
        [$colSum, $colCnt, $lbl] = $aspectMap[$aspect];
        $db->execute("UPDATE {$tVids} SET {$colSum} = {$colSum} + ?, {$colCnt} = {$colCnt} + 1 WHERE id = ?", [$score, $videoId]);
        return ['ok' => true, 'message' => 'Vielen Dank für Ihre Bewertung (' . $lbl . ': ' . $score . ' / 5)!'];
    }

    public static function parseIniBytes(string $raw): int
    {
        $s = trim($raw);
        if ($s === '') {
            return 0;
        }
        $num = (float)$s;
        $unit = strtolower(substr($s, -1));
        return match ($unit) {
            'g'     => (int)round($num * 1024 * 1024 * 1024),
            'm'     => (int)round($num * 1024 * 1024),
            'k'     => (int)round($num * 1024),
            default => (int)round($num),
        };
    }

    public static function maxUploadBytes(): int
    {
        $u = self::parseIniBytes((string)(ini_get('upload_max_filesize') ?: '2M'));
        $p = self::parseIniBytes((string)(ini_get('post_max_size') ?: '8M'));
        if ($u > 0 && $p > 0) {
            return min($u, $p);
        }
        return max($u, $p, 2 * 1024 * 1024);
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024 * 1024) {
            return number_format($bytes / (1024 * 1024 * 1024), 1, ',', '.') . ' GB';
        }
        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 0, ',', '.') . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, ',', '.') . ' KB';
        }
        return $bytes . ' Bytes';
    }

    public static function uploadErrorMessage(int $errorCode): string
    {
        $lim = self::formatBytes(self::maxUploadBytes());
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Die gewählte Video-Datei ist zu groß (Server-Limit: ' . $lim . ').',
            UPLOAD_ERR_PARTIAL                        => 'Der Video-Upload wurde unterbrochen und nur teilweise übertragen.',
            UPLOAD_ERR_NO_TMP_DIR                     => 'Temporäres Upload-Verzeichnis auf dem Server fehlt.',
            UPLOAD_ERR_CANT_WRITE                     => 'Video konnte nicht auf den Server geschrieben werden.',
            UPLOAD_ERR_EXTENSION                      => 'Upload wurde durch eine Server-Erweiterung gestoppt.',
            default                                   => 'Video-Upload fehlgeschlagen (Fehlercode ' . $errorCode . ').',
        };
    }

    /**
     * Lädt eine lokale MP4-/WebM-/M4V-Datei sicher in uploads/videos/media/ hoch.
     *
     * @param array<string, mixed> $file
     * @param array<string, mixed> $cfg
     * @return array{ok: bool, filename: string, error: string}
     */
    public static function handleLocalVideoUpload(array $file, array $cfg): array
    {
        $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'filename' => '', 'error' => self::uploadErrorMessage($err)];
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        $orig = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, ['mp4', 'webm', 'm4v'], true)) {
            return ['ok' => false, 'filename' => '', 'error' => 'Nur MP4-, WebM- oder M4V-Videos sind erlaubt.'];
        }
        if ($tmp === '' || !is_file($tmp)) {
            return ['ok' => false, 'filename' => '', 'error' => 'Temporäre Upload-Datei nicht gefunden.'];
        }
        $base = pathinfo($orig, PATHINFO_FILENAME);
        $base = trim((string)preg_replace('/[^a-zA-Z0-9_\-]+/', '_', $base), '_-') ?: ('video_' . date('Ymd_His'));
        $fn = substr($base, 0, 100) . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $ext;
        $dstDir = self::rootDir() . (string)$cfg['media_path'];
        if (!is_dir($dstDir)) {
            @mkdir($dstDir, 0755, true);
        }
        if (!@move_uploaded_file($tmp, $dstDir . $fn) && !@copy($tmp, $dstDir . $fn)) {
            return ['ok' => false, 'filename' => '', 'error' => 'Video konnte nicht im Zielverzeichnis gespeichert werden.'];
        }
        return ['ok' => true, 'filename' => $fn, 'error' => ''];
    }

    /**
     * Löscht ein Video inkl. Kommentaren, Votes, Playlist-Zuordnungen (und optional lokaler Datei nur bei explizitem Wunsch).
     */
    public static function deleteVideo(Database $db, int $videoId): bool
    {
        self::ensureSchema($db);
        if ($videoId <= 0) {
            return false;
        }
        $db->execute('DELETE FROM ' . $db->table(self::TABLE_COMMENTS) . ' WHERE video_id = ?', [$videoId]);
        $db->execute('DELETE FROM ' . $db->table(self::TABLE_VOTES) . ' WHERE video_id = ?', [$videoId]);
        $db->execute('DELETE FROM ' . $db->table(self::TABLE_PL_ITEMS) . ' WHERE video_id = ?', [$videoId]);
        $db->execute('DELETE FROM ' . $db->table(self::TABLE_VIDEOS) . ' WHERE id = ?', [$videoId]);
        return true;
    }

    public static function syncCommentCount(Database $db, int $videoId): void
    {
        $cnt = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table(self::TABLE_COMMENTS) . ' WHERE video_id = ?', [$videoId]) ?? 0);
        $db->execute('UPDATE ' . $db->table(self::TABLE_VIDEOS) . ' SET comments_count = ? WHERE id = ?', [$cnt, $videoId]);
    }

    /**
     * Benachrichtigt alle konfigurierten Admin-Empfänger (notify_pm_ids) per PN UND per E-Mail.
     *
     * @param array<string, mixed> $cfg
     */
    public static function notifyAdmins(App $app, array $cfg, string $title, string $body, int $senderId = 0): void
    {
        $raw = trim((string)($cfg['notify_pm_ids'] ?? '1'));
        $ids = [];
        if ($raw !== '') {
            foreach (preg_split('/[\r\n,;\s]+/', $raw) ?: [] as $tok) {
                $iv = (int)trim((string)$tok);
                if ($iv > 0 && !in_array($iv, $ids, true)) {
                    $ids[] = $iv;
                }
            }
        }
        $fromId = $senderId > 0 ? $senderId : $app->auth()->id();
        if ($fromId <= 0) {
            $fromId = (int)($app->db()->fetchValue('SELECT id FROM ' . $app->db()->table('users') . ' WHERE is_main_admin = 1 ORDER BY id ASC LIMIT 1') ?? 0);
        }

        $notifiedEmails = [];
        foreach ($ids as $rid) {
            if ($rid <= 0) {
                continue;
            }
            // 1) Private Nachricht (auch bei Selbst-Test durch Admin als System-PN mit sender_id=0 in den Posteingang!)
            try {
                if ($fromId > 0 && $fromId !== $rid) {
                    $app->pm()->send($fromId, $rid, mb_substr($title, 0, 175), $body);
                } else {
                    $app->db()->insert('private_messages', [
                        'sender_id'            => 0,
                        'recipient_id'         => $rid,
                        'subject'              => mb_substr($title, 0, 175),
                        'body'                 => $body,
                        'is_read'              => 0,
                        'read_at'              => 0,
                        'deleted_by_sender'    => 1,
                        'deleted_by_recipient' => 0,
                        'created_at'           => time(),
                    ]);
                }
            } catch (\Throwable) {
                // Ignorieren
            }
            // 2) E-Mail an den jeweiligen Admin-Empfänger
            try {
                $uMail = trim((string)($app->db()->fetchValue('SELECT email FROM ' . $app->db()->table('users') . ' WHERE id = ? AND status = 1', [$rid]) ?? ''));
                if ($uMail !== '' && filter_var($uMail, FILTER_VALIDATE_EMAIL) !== false && !in_array(strtolower($uMail), $notifiedEmails, true)) {
                    $notifiedEmails[] = strtolower($uMail);
                    $app->mailer()->send($uMail, $title, $body);
                }
            } catch (\Throwable) {
                // Ignorieren
            }
        }

        // Fallback: wenn keine Admin-User-E-Mail gefunden wurde, an site_email senden
        if ($notifiedEmails === []) {
            $siteMail = trim($app->config()->getString('site_email', ''));
            if ($siteMail !== '' && filter_var($siteMail, FILTER_VALIDATE_EMAIL) !== false) {
                try {
                    $app->mailer()->send($siteMail, $title, $body);
                } catch (\Throwable) {
                    // Ignorieren
                }
            }
        }
    }

    // =========================================================================
    // BBCODE-EDITOR-BUTTONS & BBCODE-TAG-RENDERING (0 CORE-PATCHES)
    // =========================================================================

    /**
     * Erzeugt die 100 % Clean-Room SVG-Icons für die BBCode-Toolbar-Buttons der Video-Mediathek.
     */
    public static function coreButtonIconSvg(string $coreKey, string $providerType): string
    {
        $k = strtolower(trim($coreKey));
        $p = strtolower(trim($providerType));

        if ($k === 'youtube' || $p === 'youtube') {
            return '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="1" y="3" width="22" height="18" rx="4.5" fill="#dc2626" stroke="#991b1b" stroke-width="1"/>'
                . '<rect x="2.2" y="4.2" width="19.6" height="6" rx="3" fill="rgba(255,255,255,0.2)"/>'
                . '<polygon points="9.5,8.2 16.8,12 9.5,15.8" fill="#ffffff"/>'
                . '</svg>';
        }
        if ($k === 'vimeo' || $p === 'vimeo') {
            return '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="1.5" y="1.5" width="21" height="21" rx="5" fill="#0ea5e9" stroke="#0369a1" stroke-width="1"/>'
                . '<rect x="2.5" y="2.5" width="19" height="7" rx="3.5" fill="rgba(255,255,255,0.24)"/>'
                . '<text x="12" y="16.8" text-anchor="middle" font-family="Georgia,serif" font-style="italic" font-weight="900" font-size="14.5" fill="#ffffff">v</text>'
                . '</svg>';
        }
        if ($k === 'dailymotion' || $p === 'dailymotion') {
            return '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="1.5" y="1.5" width="21" height="21" rx="4.5" fill="#f59e0b" stroke="#b45309" stroke-width="1"/>'
                . '<polygon points="12,4 18,18.5 6,18.5" fill="#fef08a" stroke="#b45309" stroke-width="1" stroke-linejoin="round"/>'
                . '<polygon points="12,7.5 15.2,16.5 8.8,16.5" fill="#d97706"/>'
                . '</svg>';
        }
        if ($k === 'twitch' || $p === 'twitch') {
            return '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="1.5" y="1.5" width="21" height="21" rx="4.5" fill="#7c3aed" stroke="#4c1d95" stroke-width="1"/>'
                . '<path d="M5.5 5h13v9.2l-3.2 3.3h-2.8l-2 2v-2H7.2V14.2L5.5 12.5z" fill="#ffffff"/>'
                . '<rect x="10.2" y="8" width="1.7" height="4.2" fill="#7c3aed"/>'
                . '<rect x="14.1" y="8" width="1.7" height="4.2" fill="#7c3aed"/>'
                . '</svg>';
        }
        if ($k === 'streammp3' || ($p === 'audio' && str_contains($k, 'mp3'))) {
            return '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="1.5" y="1.5" width="21" height="21" rx="3" fill="#0f172a" stroke="#334155" stroke-width="1"/>'
                . '<circle cx="12" cy="9.2" r="5.3" fill="#2563eb" stroke="#93c5fd" stroke-width="1"/>'
                . '<polygon points="10.5,6.8 14.8,9.2 10.5,11.6" fill="#ffffff"/>'
                . '<text x="12" y="20.4" text-anchor="middle" font-family="Arial,sans-serif" font-weight="800" font-size="6.1" fill="#e2e8f0">MP3</text>'
                . '</svg>';
        }
        if ($k === 'streamm4a' || $p === 'audio') {
            return '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="1.5" y="1.5" width="21" height="21" rx="3" fill="#0f172a" stroke="#334155" stroke-width="1"/>'
                . '<circle cx="12" cy="9.2" r="5.3" fill="#0891b2" stroke="#67e8f9" stroke-width="1"/>'
                . '<polygon points="10.5,6.8 14.8,9.2 10.5,11.6" fill="#ffffff"/>'
                . '<text x="12" y="20.4" text-anchor="middle" font-family="Arial,sans-serif" font-weight="800" font-size="6.1" fill="#cffafe">M4A</text>'
                . '</svg>';
        }
        if ($k === 'streammp4' || ($p === 'local' && str_contains($k, 'mp4'))) {
            return '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="1.5" y="1.5" width="21" height="21" rx="3" fill="#1e293b" stroke="#475569" stroke-width="1"/>'
                . '<rect x="4" y="3.5" width="16" height="11" rx="1.6" fill="#0284c7" stroke="#38bdf8" stroke-width="0.9"/>'
                . '<polygon points="10,6.1 15.2,9 10,11.9" fill="#fb923c" stroke="#ffffff" stroke-width="0.6"/>'
                . '<text x="12" y="20.4" text-anchor="middle" font-family="Arial,sans-serif" font-weight="800" font-size="6.2" fill="#f8fafc">MP4</text>'
                . '</svg>';
        }
        if ($k === 'streamwebm' || $p === 'local') {
            return '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="1.5" y="1.5" width="21" height="21" rx="3" fill="#14532d" stroke="#166534" stroke-width="1"/>'
                . '<rect x="4" y="3.5" width="16" height="11" rx="1.6" fill="#16a34a" stroke="#86efac" stroke-width="0.9"/>'
                . '<polygon points="10,6.1 15.2,9 10,11.9" fill="#fef08a"/>'
                . '<text x="12" y="20.4" text-anchor="middle" font-family="Arial,sans-serif" font-weight="800" font-size="5.4" fill="#dcfce7">WEBM</text>'
                . '</svg>';
        }
        if ($k === 'plfile' || $p === 'playlist') {
            return '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="2" y="2.5" width="20" height="19" rx="2.5" fill="#f8fafc" stroke="#475569" stroke-width="1.2"/>'
                . '<rect x="2" y="2.5" width="20" height="4.8" rx="1.5" fill="#16a34a"/>'
                . '<line x1="5.5" y1="10.5" x2="18.5" y2="10.5" stroke="#334155" stroke-width="1.6" stroke-linecap="round"/>'
                . '<line x1="5.5" y1="14.2" x2="18.5" y2="14.2" stroke="#64748b" stroke-width="1.6" stroke-linecap="round"/>'
                . '<line x1="5.5" y1="17.9" x2="14.5" y2="17.9" stroke="#94a3b8" stroke-width="1.6" stroke-linecap="round"/>'
                . '</svg>';
        }
        return '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">'
            . '<rect x="1.5" y="1.5" width="21" height="21" rx="3.5" fill="#0f766e" stroke="#115e59" stroke-width="1"/>'
            . '<polygon points="9.5,7 16.5,11 9.5,15" fill="#ffffff"/>'
            . '<text x="12" y="20.5" text-anchor="middle" font-family="Arial,sans-serif" font-weight="800" font-size="5.4" fill="#ccfbf1">VID</text>'
            . '</svg>';
    }

    /**
     * Liefert alle aktiven Video-Mediathek-BBCode-Buttons für den BBCode-Editor (Frontend & ACP).
     *
     * @return list<array<string, mixed>>
     */
    public static function editorButtons(App $app): array
    {
        $db = $app->db();
        self::ensureSchema($db);
        $cores = $db->fetchAll(
            'SELECT core_key, label, provider_type, bbcode_tag FROM ' . $db->table(self::TABLE_CORES) . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC'
        );
        if ($cores === []) {
            $cores = self::defaultCores();
        }

        $buttons = [];
        foreach ($cores as $c) {
            $tag = preg_replace('/[^A-Za-z0-9_\-]/', '', trim((string)($c['bbcode_tag'] ?? $c['core_key'] ?? '')));
            if ($tag === '') {
                continue;
            }
            $prov = strtolower(trim((string)($c['provider_type'] ?? 'local')));
            $lbl = trim((string)($c['label'] ?? $tag));
            $prompt = match ($prov) {
                'youtube'     => 'YouTube Video-ID oder vollständige URL eingeben (z. B. dQw4w9WgXcQ):',
                'vimeo'       => 'Vimeo Video-ID oder URL eingeben (z. B. 123456789):',
                'dailymotion' => 'Dailymotion Video-ID oder URL eingeben (z. B. x8abcde):',
                'twitch'      => 'Twitch VOD-ID oder URL eingeben (z. B. 1234567890):',
                'audio'       => 'Audio-Dateiname aus der Mediathek oder URL eingeben (z. B. song.mp3):',
                'playlist'    => 'Playlist-ID aus der Video-Mediathek eingeben (z. B. 1):',
                default       => 'Video-Dateiname aus der Mediathek oder URL eingeben (z. B. video.mp4):',
            };
            $buttons[] = [
                'tag'         => strtolower($tag),
                'html'        => self::coreButtonIconSvg((string)($c['core_key'] ?? $tag), $prov),
                'title'       => $lbl . ' [' . $tag . ']…[/' . $tag . ']',
                'open'        => '[' . $tag . ']',
                'close'       => '[/' . $tag . ']',
                'prompt'      => $prompt,
                'placeholder' => '',
            ];
        }
        return $buttons;
    }

    /**
     * Registriert alle aktiven Video-Mediathek-BBCode-Tags am generischen Core-BBCode-Parser.
     */
    public static function registerBbcodeTags(App $app): void
    {
        $db = $app->db();
        self::ensureSchema($db);
        $cores = $db->fetchAll(
            'SELECT core_key, label, provider_type, embed_tpl, portal_url, bbcode_tag FROM ' . $db->table(self::TABLE_CORES) . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC'
        );
        if ($cores === []) {
            $cores = self::defaultCores();
        }

        foreach ($cores as $core) {
            $tag = preg_replace('/[^A-Za-z0-9_\-]/', '', trim((string)($core['bbcode_tag'] ?? $core['core_key'] ?? '')));
            if ($tag === '') {
                continue;
            }
            \MyNextCMS\Services\Bbcode::registerTag(
                $tag,
                static fn(string $inner, string $arg): string => self::renderBbcodeTag($app, $core, $inner, $arg)
            );
        }

        // Zusätzlicher generischer Kurz-Tag [video]ID_ODER_URL[/video] & [mvs]ID[/mvs]
        $videoIdRenderer = static fn(string $inner, string $arg): string => self::renderVideoIdBbcode($app, $inner, $arg);
        \MyNextCMS\Services\Bbcode::registerTag('video', $videoIdRenderer);
        \MyNextCMS\Services\Bbcode::registerTag('mvs', $videoIdRenderer);
    }

    /**
     * Rendert einen einzelnen Video-Mediathek-BBCode-Tag XSS-sicher als HTML5-Player oder Playlist-Karte.
     *
     * @param array<string, mixed> $core
     */
    public static function renderBbcodeTag(App $app, array $core, string $innerRaw, string $argRaw = ''): string
    {
        $raw = trim($innerRaw !== '' ? $innerRaw : $argRaw);
        if ($raw === '' || preg_match('/^\s*(javascript|data|vbscript):/i', $raw) === 1) {
            return '';
        }

        $cfg = self::getConfig($app->config());
        $w = max(160, min(1280, (int)($cfg['bbcode_width'] ?? 380)));
        $h = max(120, min(760, (int)($cfg['bbcode_height'] ?? 350)));
        $frameStyle = ' style="aspect-ratio:auto;height:' . $h . 'px;"';
        $prov = strtolower(trim((string)($core['provider_type'] ?? 'local')));
        $lbl = trim((string)($core['label'] ?? $core['core_key'] ?? 'Video'));
        $e = static fn(mixed $v): string => Security::escape($v);

        if ($prov === 'youtube') {
            $id = '';
            if (preg_match('/^[A-Za-z0-9_\-]{11}$/', $raw) === 1) {
                $id = $raw;
            } elseif (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/|youtube\.com/shorts/|youtube-nocookie\.com/embed/)([A-Za-z0-9_\-]{11})#', $raw, $m) === 1) {
                $id = $m[1];
            }
            if ($id === '') {
                return '';
            }
            $watchUrl = 'https://www.youtube.com/watch?v=' . rawurlencode($id);
            $baseEmbed = 'https://www.youtube-nocookie.com/embed/' . rawurlencode($id);
            if (\MyNextCMS\Services\Bbcode::isYoutubeTwoClick()) {
                return '<div class="mnc-bb-yt" data-yt-embed="' . $e($baseEmbed) . '">'
                    . '<div class="mnc-bb-yt-notice"><strong>YouTube-Video (DSGVO 2-Klick-Schutz)</strong><br>'
                    . '<span class="mnc-muted" style="font-size:0.82rem;">Erst nach deinem Klick wird der Player von youtube-nocookie.com geladen.</span></div>'
                    . '<div style="display:flex;gap:0.45rem;flex-wrap:wrap;justify-content:center;">'
                    . '<button type="button" class="mnc-btn mnc-btn-primary mnc-btn-sm mnc-yt-load-btn">Video hier laden</button>'
                    . '<a class="mnc-btn mnc-btn-sm" href="' . $e($watchUrl) . '" target="_blank" rel="noopener noreferrer">Auf YouTube öffnen</a>'
                    . '</div></div>';
            }
            $embedUrl = $baseEmbed . '?rel=0&modestbranding=1';
            return '<div class="mnc-bb-yt-player" style="max-width:' . $w . 'px;">'
                . '<div class="mnc-bb-yt-frame"' . $frameStyle . '>'
                . '<iframe src="' . $e($embedUrl) . '" title="YouTube-Video" loading="lazy"'
                . ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"'
                . ' referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>'
                . '</div>'
                . '<div class="mnc-bb-yt-bar"><span>' . $e($lbl) . '</span>'
                . '<a href="' . $e($watchUrl) . '" target="_blank" rel="noopener noreferrer">Auf YouTube ansehen &nearr;</a></div></div>';
        }

        if ($prov === 'vimeo') {
            $id = '';
            if (preg_match('/^\d{4,15}$/', $raw) === 1) {
                $id = $raw;
            } elseif (preg_match('#vimeo\.com/(?:video/)?(\d{4,15})#', $raw, $m) === 1) {
                $id = $m[1];
            }
            if ($id === '') {
                return '';
            }
            $watchUrl = 'https://vimeo.com/' . $id;
            $embedUrl = 'https://player.vimeo.com/video/' . $id;
            return '<div class="mnc-bb-yt-player" style="max-width:' . $w . 'px;">'
                . '<div class="mnc-bb-yt-frame"' . $frameStyle . '>'
                . '<iframe src="' . $e($embedUrl) . '" title="Vimeo-Video" loading="lazy" allowfullscreen></iframe>'
                . '</div>'
                . '<div class="mnc-bb-yt-bar"><span>Vimeo</span>'
                . '<a href="' . $e($watchUrl) . '" target="_blank" rel="noopener noreferrer">Auf Vimeo ansehen &nearr;</a></div></div>';
        }

        if ($prov === 'dailymotion') {
            $id = '';
            if (preg_match('/^[A-Za-z0-9]{4,20}$/', $raw) === 1) {
                $id = $raw;
            } elseif (preg_match('#(?:dailymotion\.com/(?:embed/)?video/|dai\.ly/)([A-Za-z0-9]{4,20})#i', $raw, $m) === 1) {
                $id = $m[1];
            }
            if ($id === '') {
                return '';
            }
            $watchUrl = 'https://www.dailymotion.com/video/' . rawurlencode($id);
            $embedUrl = 'https://www.dailymotion.com/embed/video/' . rawurlencode($id);
            return '<div class="mnc-bb-yt-player" style="max-width:' . $w . 'px;">'
                . '<div class="mnc-bb-yt-frame"' . $frameStyle . '>'
                . '<iframe src="' . $e($embedUrl) . '" title="Dailymotion-Video" loading="lazy" allowfullscreen></iframe>'
                . '</div>'
                . '<div class="mnc-bb-yt-bar"><span>Dailymotion</span>'
                . '<a href="' . $e($watchUrl) . '" target="_blank" rel="noopener noreferrer">Auf Dailymotion ansehen &nearr;</a></div></div>';
        }

        if ($prov === 'twitch') {
            $id = '';
            if (preg_match('/^\d{4,15}$/', $raw) === 1) {
                $id = $raw;
            } elseif (preg_match('#twitch\.tv/videos/(\d{4,15})#', $raw, $m) === 1) {
                $id = $m[1];
            }
            if ($id === '') {
                return '';
            }
            $watchUrl = 'https://www.twitch.tv/videos/' . $id;
            $host = preg_replace('/[^a-z0-9.\-]/i', '', (string)explode(':', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'))[0]) ?: 'localhost';
            $embedUrl = 'https://player.twitch.tv/?video=' . $id . '&parent=' . rawurlencode($host) . '&autoplay=false';
            return '<div class="mnc-bb-yt-player" style="max-width:' . $w . 'px;">'
                . '<div class="mnc-bb-yt-frame"' . $frameStyle . '>'
                . '<iframe src="' . $e($embedUrl) . '" title="Twitch VOD" loading="lazy" allowfullscreen></iframe>'
                . '</div>'
                . '<div class="mnc-bb-yt-bar"><span>Twitch VOD</span>'
                . '<a href="' . $e($watchUrl) . '" target="_blank" rel="noopener noreferrer">Auf Twitch ansehen &nearr;</a></div></div>';
        }

        if ($prov === 'audio') {
            if (str_contains($raw, '..')) {
                return '';
            }
            $isExt = preg_match('#^https?://#i', $raw) === 1;
            if ($isExt) {
                $src = Security::sanitizeUrl($raw, false);
                $titleTxt = basename((string)parse_url($src, PHP_URL_PATH)) ?: 'Audio';
            } else {
                $src = self::resolveLocalMediaUrl(['provider' => 'audio', 'video_ref' => $raw], $cfg, '');
                $titleTxt = basename($raw);
            }
            if ($src === '') {
                return '';
            }
            $ext = strtolower(pathinfo($titleTxt, PATHINFO_EXTENSION));
            $mime = $ext === 'm4a' ? 'audio/mp4' : 'audio/mpeg';
            return '<div class="mnc-bb-yt-player" style="max-width:' . $w . 'px;background:var(--mnc-surface-alt,#f8fafc);">'
                . '<div style="padding:10px 12px;">'
                . '<div style="font-weight:700;font-size:0.84rem;margin-bottom:6px;color:var(--mnc-text,#1e293b);">' . $e($titleTxt) . '</div>'
                . '<audio controls preload="metadata" style="width:100%;display:block;">'
                . '<source src="' . $e($src) . '" type="' . $mime . '">'
                . 'Ihr Browser unterstützt den HTML5-Audio-Player nicht.</audio>'
                . '</div>'
                . '<div class="mnc-bb-yt-bar"><span>' . $e($lbl) . '</span>'
                . '<a href="' . $e($src) . '" target="_blank" rel="noopener">Direkt öffnen &nearr;</a></div></div>';
        }

        if ($prov === 'playlist') {
            $plId = (int)$raw;
            $db = $app->db();
            $tPl = $db->table(self::TABLE_PLAYLISTS);
            $tPlI = $db->table(self::TABLE_PL_ITEMS);
            $tVids = $db->table(self::TABLE_VIDEOS);
            $pl = $plId > 0
                ? $db->fetchOne("SELECT * FROM {$tPl} WHERE id = ? LIMIT 1", [$plId])
                : $db->fetchOne("SELECT * FROM {$tPl} WHERE title = ? LIMIT 1", [$raw]);
            if ($pl === null) {
                $safeId = max(1, $plId);
                return '<div class="mnc-bb-yt-player" style="max-width:' . $w . 'px;background:var(--mnc-surface-alt,#f8fafc);">'
                    . '<div class="mnc-bb-yt-bar"><span>Video-Playlist #' . $safeId . '</span>'
                    . '<a href="index.php?route=videos&amp;mode=playlists&amp;pl=' . $safeId . '">Playlist öffnen &nearr;</a></div></div>';
            }
            $pid = (int)$pl['id'];
            $items = $db->fetchAll(
                "SELECT v.id, v.title, v.provider FROM {$tPlI} pi INNER JOIN {$tVids} v ON v.id = pi.video_id AND v.is_active = 1 WHERE pi.playlist_id = ? ORDER BY pi.sorting ASC, pi.id ASC LIMIT 12",
                [$pid]
            );
            $listHtml = '';
            foreach ($items as $idx => $it) {
                $listHtml .= '<li style="padding:3px 0;border-bottom:1px dashed var(--mnc-border,#cbd5e1);font-size:0.82rem;">'
                    . '<a href="index.php?route=videos&amp;id=' . (int)$it['id'] . '&amp;pl=' . $pid . '" style="text-decoration:none;font-weight:600;">'
                    . ($idx + 1) . '. ' . $e((string)$it['title']) . '</a></li>';
            }
            if ($listHtml === '') {
                $listHtml = '<li class="mnc-muted" style="font-size:0.8rem;">Keine Videos in dieser Playlist.</li>';
            }
            return '<div class="mnc-bb-yt-player" style="max-width:' . $w . 'px;background:var(--mnc-surface-alt,#f8fafc);">'
                . '<div style="padding:10px 12px;">'
                . '<div style="font-weight:800;font-size:0.88rem;margin-bottom:6px;color:var(--mnc-text,#1e293b);">Playlist: ' . $e((string)$pl['title']) . ' (' . count($items) . ')</div>'
                . '<ol style="margin:0;padding:0;list-style:none;">' . $listHtml . '</ol>'
                . '</div>'
                . '<div class="mnc-bb-yt-bar"><span>Video-Mediathek Playlist</span>'
                . '<a href="index.php?route=videos&amp;mode=playlists&amp;pl=' . $pid . '">Playlist abspielen &nearr;</a></div></div>';
        }

        // Standard: lokales HTML5-Video (StreamMP4 / StreamWebM) oder direkte sichere Video-URL
        if (str_contains($raw, '..')) {
            return '';
        }
        $db = $app->db();
        $vidRow = $db->fetchOne(
            'SELECT id, title, provider, video_ref, thumb_file FROM ' . $db->table(self::TABLE_VIDEOS) . ' WHERE video_ref = ? OR video_ref = ? LIMIT 1',
            [$raw, basename($raw)]
        );
        $isExt = preg_match('#^https?://#i', $raw) === 1;
        $src = $isExt
            ? Security::sanitizeUrl($raw, false)
            : self::resolveLocalMediaUrl(['provider' => 'local', 'video_ref' => $raw], $cfg, '');
        if ($src === '') {
            return '';
        }
        $poster = $vidRow !== null ? self::resolveThumbUrl($vidRow, $cfg, '') : '';
        $ext = strtolower(pathinfo((string)parse_url($src, PHP_URL_PATH), PATHINFO_EXTENSION));
        $mime = $ext === 'webm' ? 'video/webm' : 'video/mp4';
        $titleTxt = $vidRow !== null ? (string)$vidRow['title'] : basename($raw);
        $linkHtml = $vidRow !== null
            ? '<a href="index.php?route=videos&amp;id=' . (int)$vidRow['id'] . '">In Mediathek öffnen &nearr;</a>'
            : '<a href="index.php?route=videos">Zur Video-Mediathek &nearr;</a>';

        return '<div class="mnc-bb-yt-player" style="max-width:' . $w . 'px;">'
            . '<div class="mnc-bb-yt-frame"' . $frameStyle . '>'
            . '<video controls preload="metadata" playsinline' . ($poster !== '' ? (' poster="' . $e($poster) . '"') : '') . ' style="position:absolute;inset:0;width:100%;height:100%;background:#000;">'
            . '<source src="' . $e($src) . '" type="' . $mime . '">'
            . 'Ihr Browser unterstützt den HTML5-Video-Player nicht.</video>'
            . '</div>'
            . '<div class="mnc-bb-yt-bar"><span>' . $e($titleTxt) . '</span>' . $linkHtml . '</div></div>';
    }

    /**
     * Rendert [video]ID_ODER_URL[/video] bzw. [mvs]ID[/mvs].
     */
    private static function renderVideoIdBbcode(App $app, string $innerRaw, string $argRaw = ''): string
    {
        $raw = trim($innerRaw !== '' ? $innerRaw : $argRaw);
        if ($raw === '') {
            return '';
        }
        if (ctype_digit($raw)) {
            $vid = $app->db()->fetchOne(
                'SELECT * FROM ' . $app->db()->table(self::TABLE_VIDEOS) . ' WHERE id = ? AND is_active = 1 LIMIT 1',
                [(int)$raw]
            );
            if ($vid !== null) {
                return self::renderBbcodeTag($app, [
                    'core_key' => ucfirst((string)$vid['provider']),
                    'label' => (string)$vid['title'],
                    'provider_type' => (string)$vid['provider'],
                ], (string)$vid['video_ref']);
            }
            return '';
        }
        $parsed = self::parseVideoSource($raw);
        if ($parsed === null) {
            return '';
        }
        return self::renderBbcodeTag($app, [
            'core_key' => ucfirst($parsed['provider']),
            'label' => strtoupper($parsed['provider']),
            'provider_type' => $parsed['provider'],
        ], $parsed['ref']);
    }
}
