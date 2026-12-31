<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ExtendedStatus;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use Throwable;

/**
 * Clean-Room Daten- & Statistik-Service für AddOn #25 „Erweiterte Status-Navbox 2.0“.
 * 100 % Prepared Statements, DSGVO-konform (0 Klartext-IPs), SQLite- & MySQL/MariaDB-kompatibel.
 */
final class StatusService
{
    public const string CFG_KEY = 'extended_status_settings';

    /** @return array<string, mixed> */
    public static function defaultConfig(): array
    {
        return [
            'active' => true,
            'online_window_min' => 15,
            'show_empty_roles' => true,
            'last_online_days' => 2,
            'last_online_per_day' => 8,
            'online_since' => date('d.m.Y'),
            'offset_visitors' => 0,
            'offset_pageviews' => 0,
            'base_record_visitors' => 0,
            'base_record_date' => '',
            'details_min_role' => 'guest',
            // Sichtbare Sektionen
            'show_now_online' => true,
            'show_last_online' => true,
            'show_visitors' => true,
            'show_pageviews' => true,
            'show_content_stats' => true,
            // Standardmäßig aufgeklappte Sektionen
            'open_now_online' => true,
            'open_last_online' => false,
            'open_visitors' => false,
            'open_pageviews' => false,
            'open_content_stats' => false,
            // Content-Stats-Blöcke
            'cs_forum' => true,
            'cs_videos' => true,
            'cs_articles' => true,
            'cs_news' => true,
            'cs_links' => true,
            'cs_downloads' => true,
            'cs_guestbook' => true,
            'cs_gallery' => false,
            'cs_games' => false,
        ];
    }

    /** @return array<string, mixed> */
    public static function loadConfig(Config $config): array
    {
        $def = self::defaultConfig();
        $raw = $config->get(self::CFG_KEY, []);
        if (is_string($raw) && $raw !== '') {
            $dec = json_decode($raw, true);
            $raw = is_array($dec) ? $dec : [];
        }
        if (!is_array($raw)) {
            $raw = [];
        }
        $m = array_merge($def, $raw);
        foreach ([
            'active', 'show_empty_roles', 'show_now_online', 'show_last_online', 'show_visitors',
            'show_pageviews', 'show_content_stats', 'open_now_online', 'open_last_online',
            'open_visitors', 'open_pageviews', 'open_content_stats',
            'cs_forum', 'cs_videos', 'cs_articles', 'cs_news', 'cs_links', 'cs_downloads',
            'cs_guestbook', 'cs_gallery', 'cs_games',
        ] as $bk) {
            $m[$bk] = !empty($m[$bk]);
        }
        $m['online_window_min'] = max(1, min(120, (int)$m['online_window_min']));
        $m['last_online_days'] = max(1, min(7, (int)$m['last_online_days']));
        $m['last_online_per_day'] = max(1, min(30, (int)$m['last_online_per_day']));
        $m['offset_visitors'] = max(0, (int)$m['offset_visitors']);
        $m['offset_pageviews'] = max(0, (int)$m['offset_pageviews']);
        $m['base_record_visitors'] = max(0, (int)$m['base_record_visitors']);
        $m['base_record_date'] = trim((string)($m['base_record_date'] ?? ''));
        $m['online_since'] = trim((string)($m['online_since'] ?? '')) ?: date('d.m.Y');
        $m['details_min_role'] = trim((string)($m['details_min_role'] ?? 'guest')) ?: 'guest';
        return $m;
    }

    /** @param array<string, mixed> $data */
    public static function saveConfig(Database $db, Config $config, array $data): void
    {
        $cur = self::loadConfig($config);
        $next = array_merge($cur, $data);
        $config->save($db, self::CFG_KEY, $next, 'extended_status');
    }

    /**
     * Ersetzt eine vorhandene Core-`who_is_online`-Navbox per 1 Klick durch `extended_status_box`
     * oder legt sie neu in der linken Zone an.
     */
    public static function activateAsStatusNavbox(App $app): string
    {
        $db = $app->db();
        $wTbl = $db->table('widgets');
        $already = $db->fetchOne("SELECT id FROM {$wTbl} WHERE widget_key = 'extended_status_box' LIMIT 1");
        if ($already !== null) {
            $db->update('widgets', ['is_active' => 1], ['id' => (int)$already['id']]);
            return 'Die Erweiterte Status-Navbox ist bereits eingerichtet und aktiviert.';
        }
        $coreStatus = $db->fetchOne("SELECT id, title FROM {$wTbl} WHERE widget_key = 'who_is_online' ORDER BY sorting ASC LIMIT 1");
        if ($coreStatus !== null) {
            $db->update('widgets', [
                'widget_key' => 'extended_status_box',
                'is_active' => 1,
            ], ['id' => (int)$coreStatus['id']]);
            return 'Bestehende Status-Navbox („' . (string)$coreStatus['title'] . '“) wurde nahtlos auf die Erweiterte Status-Navbox umgestellt.';
        }
        $app->navigation()->createWidget('left', 'extended_status_box', 'Status', ['collapsible' => 'always'], 90);
        return 'Neue Seitenbox „Status“ (Erweiterte Status-Navbox) wurde in der linken Zone angelegt.';
    }

    /**
     * Sammelt alle Live-Daten für Navbox & Detailseite (100 % Prepared Statements).
     *
     * @param array<string, mixed> $cfg
     * @return array<string, mixed>
     */
    public static function collectData(App $app, array $cfg): array
    {
        $db = $app->db();
        $uTbl = $db->table('users');
        $rTbl = $db->table('roles');
        $sTbl = $db->table('sessions');
        $stTbl = $db->table('stats_daily');
        $now = time();
        $cutoff = $now - ((int)$cfg['online_window_min'] * 60);

        // 1) Rollen-Hierarchie für „Jetzt Online“ (ohne Gast)
        $roles = [];
        try {
            $roles = $db->fetchAll(
                "SELECT slug, label, level FROM {$rTbl} WHERE slug NOT IN ('guest', 'banned', 'locked') AND LOWER(label) NOT LIKE '%gesperrt%' ORDER BY level DESC, id ASC"
            );
        } catch (Throwable) {
            $roles = [];
        }
        $roleGroups = [];
        foreach ($roles as $r) {
            $slug = (string)$r['slug'];
            $roleGroups[$slug] = [
                'slug' => $slug,
                'label' => self::roleOnlineHeading($slug, (string)$r['label']),
                'level' => (int)$r['level'],
                'users' => [],
            ];
        }

        // Aktuell eingeloggte Benutzer (Session ODER last_activity_at innerhalb Zeitfenster, keine Ghosts)
        $onlineUsers = [];
        try {
            $onlineUsers = $db->fetchAll(
                "SELECT DISTINCT u.id, u.username, u.role_slug, u.is_main_admin, u.last_activity_at
                 FROM {$uTbl} u
                 LEFT JOIN {$sTbl} s ON s.user_id = u.id AND s.updated_at >= ?
                 WHERE u.status = 1 AND u.is_ghost = 0
                   AND (u.last_activity_at >= ? OR s.user_id IS NOT NULL)
                 ORDER BY u.username ASC
                 LIMIT 100",
                [$cutoff, $cutoff]
            );
        } catch (Throwable) {
            $onlineUsers = [];
        }

        foreach ($onlineUsers as $ou) {
            $rKey = !empty($ou['is_main_admin']) ? 'mainadmin' : (string)($ou['role_slug'] ?? 'user');
            if (!isset($roleGroups[$rKey])) {
                $rKey = isset($roleGroups['user']) ? 'user' : (string)array_key_first($roleGroups);
            }
            if ($rKey !== '' && isset($roleGroups[$rKey])) {
                $roleGroups[$rKey]['users'][] = $ou;
            }
        }

        $guestsOnline = 0;
        try {
            $guestsOnline = (int)($db->fetchValue(
                "SELECT COUNT(*) FROM {$sTbl} WHERE updated_at >= ? AND user_id = 0 AND is_bot = 0",
                [$cutoff]
            ) ?? 0);
        } catch (Throwable) {
            $guestsOnline = 0;
        }

        // 2) Zuletzt Online (Heute / Gestern / bis N Tage)
        $daysBack = (int)$cfg['last_online_days'];
        $perDay = (int)$cfg['last_online_per_day'];
        $todayStart = strtotime('today 00:00:00') ?: ($now - 86400);
        $earliestTs = $todayStart - (($daysBack - 1) * 86400);
        $recentRaw = [];
        try {
            $recentRaw = $db->fetchAll(
                "SELECT id, username, role_slug, is_main_admin, last_activity_at
                 FROM {$uTbl}
                 WHERE status = 1 AND is_ghost = 0 AND last_activity_at >= ?
                 ORDER BY last_activity_at DESC, id ASC
                 LIMIT 200",
                [$earliestTs]
            );
        } catch (Throwable) {
            $recentRaw = [];
        }

        $lastOnlineDays = [];
        $lastOnlineCount = 0;
        for ($d = 0; $d < $daysBack; $d++) {
            $dayStart = $todayStart - ($d * 86400);
            $dayEnd = $dayStart + 86399;
            $prefix = match ($d) {
                0 => 'Heute',
                1 => 'Gestern',
                default => date('D', $dayStart),
            };
            $bucket = [];
            foreach ($recentRaw as $ru) {
                $ts = (int)$ru['last_activity_at'];
                if ($ts >= $dayStart && $ts <= $dayEnd) {
                    $bucket[] = $ru;
                    if (count($bucket) >= $perDay) {
                        break;
                    }
                }
            }
            if ($bucket !== []) {
                $lastOnlineCount += count($bucket);
                $lastOnlineDays[] = [
                    'heading' => $prefix . ' ' . date('d.m.Y', $dayStart),
                    'users' => $bucket,
                ];
            }
        }

        // 3) Besucher, Rekord, Seitenzugriffe & Mitglieder
        $sum = ['today_visitors' => 0, 'today_pageviews' => 0, 'yesterday_visitors' => 0, 'yesterday_pageviews' => 0, 'month_visitors' => 0, 'total_visitors' => 0, 'total_pageviews' => 0];
        $recordVisitors = (int)$cfg['base_record_visitors'];
        $recordDate = (string)$cfg['base_record_date'];
        try {
            $sum = $app->statsAndBanners()->summary();
            $recRow = $db->fetchOne("SELECT stat_date, visitors FROM {$stTbl} ORDER BY visitors DESC, stat_date DESC LIMIT 1");
            if ($recRow !== null && (int)$recRow['visitors'] > $recordVisitors) {
                $recordVisitors = (int)$recRow['visitors'];
                $dTs = strtotime((string)$recRow['stat_date']);
                $recordDate = $dTs ? date('d.m.Y', $dTs) : (string)$recRow['stat_date'];
            }
        } catch (Throwable) {
            // Optional
        }

        $totalVisitors = (int)$sum['total_visitors'] + (int)$cfg['offset_visitors'];
        $totalPageviews = (int)$sum['total_pageviews'] + (int)$cfg['offset_pageviews'];
        if ($recordVisitors < (int)$sum['today_visitors']) {
            $recordVisitors = (int)$sum['today_visitors'];
            $recordDate = date('d.m.Y');
        }

        $allUsersCount = $app->users()->countActive();
        $newestUser = $db->fetchOne(
            "SELECT id, username, role_slug, is_main_admin, created_at
             FROM {$uTbl} WHERE status = 1 ORDER BY created_at DESC, id DESC LIMIT 1"
        );

        // Neuestes Mitglied ab Rolle „member“ (level >= member-Level)
        $memberLevel = 20;
        try {
            $ml = $db->fetchValue("SELECT level FROM {$rTbl} WHERE slug = 'member' LIMIT 1");
            if ($ml !== null && $ml !== false) {
                $memberLevel = (int)$ml;
            }
        } catch (Throwable) {
            $memberLevel = 20;
        }
        $newestMember = null;
        try {
            $newestMember = $db->fetchOne(
                "SELECT u.id, u.username, u.role_slug, u.is_main_admin, u.created_at
                 FROM {$uTbl} u
                 LEFT JOIN {$rTbl} r ON r.slug = u.role_slug
                 WHERE u.status = 1 AND (u.is_main_admin = 1 OR COALESCE(r.level, 0) >= ?)
                 ORDER BY u.created_at DESC, u.id DESC LIMIT 1",
                [$memberLevel]
            );
        } catch (Throwable) {
            $newestMember = null;
        }

        // 4) Content-Stats
        $contentStats = self::collectContentStats($app, $cfg);

        return [
            'online_users_count' => count($onlineUsers),
            'guests_online' => $guestsOnline,
            'role_groups' => array_values($roleGroups),
            'last_online_count' => $lastOnlineCount,
            'last_online_days' => $lastOnlineDays,
            'visitors' => [
                'today' => (int)$sum['today_visitors'],
                'yesterday' => (int)$sum['yesterday_visitors'],
                'record' => $recordVisitors,
                'record_date' => $recordDate,
                'total' => $totalVisitors,
                'month' => (int)$sum['month_visitors'],
            ],
            'pageviews' => [
                'today' => (int)$sum['today_pageviews'],
                'yesterday' => (int)$sum['yesterday_pageviews'],
                'total' => $totalPageviews,
                'online_since' => (string)$cfg['online_since'],
            ],
            'users' => [
                'total' => $allUsersCount,
                'newest_user' => $newestUser,
                'newest_member' => $newestMember,
            ],
            'content_stats' => $contentStats,
        ];
    }

    /**
     * @param array<string, mixed> $cfg
     * @return list<array{key: string, title: string, url: string, rows: list<array{label: string, value: string}>}>
     */
    private static function collectContentStats(App $app, array $cfg): array
    {
        $db = $app->db();
        $out = [];

        if (!empty($cfg['cs_forum'])) {
            try {
                $ft = $db->table('forum_topics');
                $fp = $db->table('forum_posts');
                $rowT = $db->fetchOne("SELECT COUNT(*) AS cnt, COALESCE(SUM(views_count), 0) AS views FROM {$ft}");
                $posts = (int)($db->fetchValue("SELECT COUNT(*) FROM {$fp}") ?? 0);
                $out[] = [
                    'key' => 'forum',
                    'title' => 'Forum',
                    'url' => 'index.php?route=forum',
                    'rows' => [
                        ['label' => 'Themen:', 'value' => self::fmt((int)($rowT['cnt'] ?? 0))],
                        ['label' => 'Beiträge:', 'value' => self::fmt($posts)],
                        ['label' => 'Aufrufe ges.:', 'value' => self::fmt((int)($rowT['views'] ?? 0))],
                    ],
                ];
            } catch (Throwable) {
                // Optional
            }
        }

        if (!empty($cfg['cs_videos'])) {
            try {
                $vt = $db->table('plug_videos');
                $vRow = $db->fetchOne("SELECT COUNT(*) AS cnt, COALESCE(SUM(views), 0) AS views FROM {$vt} WHERE is_active = 1");
                if ($vRow !== null) {
                    $out[] = [
                        'key' => 'videos',
                        'title' => 'Videos',
                        'url' => 'index.php?route=videos',
                        'rows' => [
                            ['label' => 'Videos:', 'value' => self::fmt((int)($vRow['cnt'] ?? 0))],
                            ['label' => 'angesehen:', 'value' => self::fmt((int)($vRow['views'] ?? 0))],
                        ],
                    ];
                }
            } catch (Throwable) {
                // Video-Mediathek nicht installiert
            }
        }

        // Inhalte (Artikel, News, Links, Downloads) in einer aggregierten Abfrage
        $cAgg = [];
        try {
            $ct = $db->table('contents');
            $rows = $db->fetchAll(
                "SELECT content_type, COUNT(*) AS cnt, COALESCE(SUM(views_count), 0) AS views, COALESCE(SUM(downloads_count), 0) AS dls
                 FROM {$ct} WHERE status = 'published' GROUP BY content_type"
            );
            foreach ($rows as $r) {
                $cAgg[(string)$r['content_type']] = [
                    'cnt' => (int)$r['cnt'],
                    'views' => (int)$r['views'],
                    'dls' => (int)$r['dls'],
                ];
            }
        } catch (Throwable) {
            $cAgg = [];
        }

        if (!empty($cfg['cs_articles'])) {
            $a = $cAgg['article'] ?? ['cnt' => 0, 'views' => 0];
            $out[] = [
                'key' => 'articles',
                'title' => 'Artikel',
                'url' => 'index.php?route=articles',
                'rows' => [
                    ['label' => 'Artikel:', 'value' => self::fmt($a['cnt'])],
                    ['label' => 'Gelesen:', 'value' => self::fmt($a['views'])],
                ],
            ];
        }

        if (!empty($cfg['cs_news'])) {
            $n = $cAgg['news'] ?? ['cnt' => 0, 'views' => 0];
            $out[] = [
                'key' => 'news',
                'title' => 'News',
                'url' => 'index.php?route=news',
                'rows' => [
                    ['label' => 'News:', 'value' => self::fmt($n['cnt'])],
                    ['label' => 'Gelesen:', 'value' => self::fmt($n['views'])],
                ],
            ];
        }

        if (!empty($cfg['cs_links'])) {
            $l = $cAgg['link'] ?? ['cnt' => 0, 'views' => 0];
            $out[] = [
                'key' => 'links',
                'title' => 'Links',
                'url' => 'index.php?route=links',
                'rows' => [
                    ['label' => 'Links:', 'value' => self::fmt($l['cnt'])],
                    ['label' => 'Klicks:', 'value' => self::fmt($l['views'])],
                ],
            ];
        }

        if (!empty($cfg['cs_downloads'])) {
            $d = $cAgg['download'] ?? ['cnt' => 0, 'dls' => 0];
            $out[] = [
                'key' => 'downloads',
                'title' => 'Downloads',
                'url' => 'index.php?route=downloads',
                'rows' => [
                    ['label' => 'Downloads:', 'value' => self::fmt($d['cnt'])],
                    ['label' => 'Geladen:', 'value' => self::fmt($d['dls'])],
                ],
            ];
        }

        if (!empty($cfg['cs_guestbook'])) {
            try {
                $gb = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('guestbook_entries') . " WHERE status = 'approved'") ?? 0);
                $out[] = [
                    'key' => 'guestbook',
                    'title' => 'Gästebuch',
                    'url' => 'index.php?route=guestbook',
                    'rows' => [
                        ['label' => 'Einträge:', 'value' => self::fmt($gb)],
                    ],
                ];
            } catch (Throwable) {
                // Optional
            }
        }

        if (!empty($cfg['cs_gallery'])) {
            try {
                $gi = $db->table('gallery_images');
                $gRow = $db->fetchOne("SELECT COUNT(*) AS cnt, COALESCE(SUM(views_count), 0) AS views FROM {$gi}");
                if ($gRow !== null) {
                    $out[] = [
                        'key' => 'gallery',
                        'title' => 'Bildergalerie',
                        'url' => 'index.php?route=gallery',
                        'rows' => [
                            ['label' => 'Bilder:', 'value' => self::fmt((int)($gRow['cnt'] ?? 0))],
                            ['label' => 'Aufrufe:', 'value' => self::fmt((int)($gRow['views'] ?? 0))],
                        ],
                    ];
                }
            } catch (Throwable) {
                // Optional
            }
        }

        if (!empty($cfg['cs_games'])) {
            try {
                $kt = $db->table('plug_dicepoker_games');
                $kCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$kt} WHERE is_active = 0 AND is_deleted = 0 AND total_score > 0") ?? 0);
                $out[] = [
                    'key' => 'games',
                    'title' => 'Spiele (Würfelpoker)',
                    'url' => 'index.php?route=dicepoker',
                    'rows' => [
                        ['label' => 'Spiele:', 'value' => self::fmt($kCnt)],
                    ],
                ];
            } catch (Throwable) {
                // Würfelpoker nicht installiert
            }
        }

        return $out;
    }

    public static function fmt(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    private static function roleOnlineHeading(string $slug, string $label): string
    {
        return match ($slug) {
            'mainadmin' => 'Haupt-Admin Online',
            'admin' => 'Admin Online',
            'supermod' => 'Super-Mod Online',
            'moderator' => 'Moderator Online',
            'vip' => 'VIP Online',
            'member' => 'Member Online',
            'junior', 'juniormember' => 'Junior Mitglied Online',
            'user' => 'User Online',
            default => $label . ' Online',
        };
    }
}
