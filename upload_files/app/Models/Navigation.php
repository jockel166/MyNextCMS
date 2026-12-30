<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Permissions;
use MyNextCMS\Core\Security;

/**
 * 3-Ebenen-Navigationsbaum (mnc_nav_items) & Seitenboxen/Widgets (mnc_widgets).
 */
final class Navigation
{
    /** @var array<string, string> */
    public const array CORE_WIDGETS = [
        'nav_link' => 'keine Navigationsbox verwenden',
        'nav_main' => 'Hauptmenü (vertikale Box)',
        'nav_contact' => 'Kontakt & Rechtliches (Box)',
        'nav_interactive' => 'Interaktiv-Menü (Forum, GB, Umfragen…)',
        'login_box' => 'Mitglieder- & Login-Box',
        'newsflash' => 'Newsflash (aktuellster Kurzbericht)',
        'design_switcher' => '… Ihr Design! (Theme-Umschalter)',
        'latest_news' => 'Aktuelle News',
        'latest_forum_posts' => 'Letzte Forenthemen',
        'forum_categories_box' => 'Foren-Schnellnavigation',
        'latest_downloads' => 'Neueste Downloads',
        'top_downloads' => 'Top-Downloads (meistgeladen)',
        'top_articles' => 'Meistgelesene Artikel',
        'random_article' => 'Zufälliger Artikel (Lesetipp)',
        'latest_links' => 'Neueste Weblinks',
        'top_links' => 'Beliebteste Weblinks',
        'search_box' => 'Schnellsuche-Box',
        'who_is_online' => 'Status / Wer ist online?',
        'last_users_online' => 'Zuletzt online (Mitglieder)',
        'upcoming_birthdays' => 'Geburtstage (Heute & nächste 14 Tage)',
        'portal_stats' => 'Community-Statistik',
        'active_poll' => 'Ihre Meinung (Aktuelle Umfrage)',
        'shoutbox' => 'Shoutbox (Live-Chatbox)',
        'upcoming_events' => 'Nächste Termine',
        'mini_calendar' => 'Mini-Monatskalender',
        'headline_ticker' => 'Schlagzeilen / Ticker-Box',
        'suggest_box' => 'Seite weiterempfehlen (Box)',
        'social_links' => 'Soziale Netzwerke',
        'banner_box' => 'Partner- & Werbebanner',
        'custom_text' => 'Eigene Text-/BBCode-Box',
    ];

    /** @var list<string> */
    public const array WIDGET_ZONES = ['left', 'right', 'top', 'bottom'];

    public function __construct(
        private readonly Database $db
    ) {
    }

    /**
     * Liefert alle Navigationseinträge einer Zone als verschachtelten Baum (bis zu 3 Ebenen).
     *
     * @param array<string, mixed>|null $viewer
     * @return list<array<string, mixed>>
     */
    public function getMenuTree(string $zone = 'top', ?Permissions $permissions = null, ?array $viewer = null, bool $onlyActive = true): array
    {
        $table = $this->db->table('nav_items');
        $where = 'menu_zone = ?';
        if ($onlyActive) {
            $where .= ' AND is_active = 1';
        }

        $rows = $this->db->fetchAll(
            "SELECT * FROM {$table} WHERE {$where} ORDER BY sorting ASC, id ASC",
            [$zone]
        );

        $byParent = [];
        foreach ($rows as $r) {
            if ($permissions !== null && !$permissions->hasMinRole($viewer, (string)$r['min_role'])) {
                continue;
            }
            $pid = (int)$r['parent_id'];
            $byParent[$pid][] = $r;
        }

        $build = static function (int $parentId, int $depth) use (&$build, $byParent): array {
            if ($depth > 3 || !isset($byParent[$parentId])) {
                return [];
            }
            $result = [];
            foreach ($byParent[$parentId] as $node) {
                $node['children'] = $depth < 3 ? $build((int)$node['id'], $depth + 1) : [];
                $result[] = $node;
            }
            return $result;
        };

        return $build(0, 1);
    }

    /** @return list<array<string, mixed>> */
    public function listAllNavItems(): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('nav_items') . ' ORDER BY menu_zone ASC, parent_id ASC, sorting ASC, id ASC'
        );
    }

    public function createNavItem(
        string $title,
        string $url,
        int $parentId = 0,
        string $zone = 'top',
        int $sorting = 0,
        string $minRole = 'guest',
        bool $openNewTab = false,
        bool $isActive = true
    ): int {
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 100) {
            throw new InvalidArgumentException('Ungültiger Menü-Titel.');
        }
        $safeUrl = $url === '#' ? '#' : Security::sanitizeUrl($url, true);
        if ($safeUrl === '') {
            $safeUrl = 'index.php?route=home';
        }

        return $this->db->insert('nav_items', [
            'parent_id' => max(0, $parentId),
            'menu_zone' => in_array($zone, ['top', 'footer'], true) ? $zone : 'top',
            'title' => $cleanTitle,
            'url' => $safeUrl,
            'open_new_tab' => $openNewTab ? 1 : 0,
            'min_role' => $minRole,
            'is_active' => $isActive ? 1 : 0,
            'sorting' => $sorting,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function findNavItem(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('nav_items') . ' WHERE id = ? LIMIT 1', [$id]);
    }

    public function updateNavItem(
        int $id,
        string $title,
        string $url,
        int $parentId = 0,
        string $zone = 'top',
        int $sorting = 0,
        string $minRole = 'guest',
        bool $openNewTab = false,
        bool $isActive = true
    ): bool {
        if ($this->findNavItem($id) === null) {
            return false;
        }
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 100) {
            throw new InvalidArgumentException('Ungültiger Menü-Titel.');
        }
        $safeUrl = $url === '#' ? '#' : Security::sanitizeUrl($url, true);
        if ($safeUrl === '') {
            $safeUrl = 'index.php?route=home';
        }
        if ($parentId === $id) {
            $parentId = 0;
        }

        $this->db->update('nav_items', [
            'parent_id' => max(0, $parentId),
            'menu_zone' => in_array($zone, ['top', 'footer'], true) ? $zone : 'top',
            'title' => $cleanTitle,
            'url' => $safeUrl,
            'open_new_tab' => $openNewTab ? 1 : 0,
            'min_role' => $minRole,
            'is_active' => $isActive ? 1 : 0,
            'sorting' => $sorting,
        ], ['id' => $id]);
        return true;
    }

    public function moveNavItem(int $id, string $dir): bool
    {
        $item = $this->findNavItem($id);
        if ($item === null) {
            return false;
        }
        $curSort = (int)$item['sorting'];
        $newSort = $dir === 'up' ? max(0, $curSort - 1) : ($curSort + 1);
        if ($newSort === $curSort) {
            return true;
        }

        // Nachbarn auf der Ziel-Position in derselben Zone & Ebene auf die alte Position tauschen
        $tbl = $this->db->table('nav_items');
        $sibling = $this->db->fetchOne(
            "SELECT id FROM {$tbl} WHERE menu_zone = ? AND parent_id = ? AND sorting = ? AND id != ? ORDER BY id ASC LIMIT 1",
            [(string)$item['menu_zone'], (int)$item['parent_id'], $newSort, $id]
        );
        if ($sibling !== null) {
            $this->db->update('nav_items', ['sorting' => $curSort], ['id' => (int)$sibling['id']]);
        }

        return $this->db->update('nav_items', ['sorting' => $newSort], ['id' => $id]) > 0;
    }

    public function deleteNavItem(int $id): bool
    {
        $this->db->update('nav_items', ['parent_id' => 0], ['parent_id' => $id]);
        return $this->db->delete('nav_items', ['id' => $id]) > 0;
    }

    // --- Widgets / Seitenboxen ---

    /**
     * @param array<string, mixed>|null $viewer
     * @return list<array<string, mixed>>
     */
    public function listWidgets(?string $zone = null, ?Permissions $permissions = null, ?array $viewer = null, bool $onlyActive = true): array
    {
        $table = $this->db->table('widgets');
        $where = ['1 = 1'];
        $params = [];

        if ($zone !== null && $zone !== '') {
            $where[] = 'zone = ?';
            $params[] = $zone;
        }
        if ($onlyActive) {
            $where[] = 'is_active = 1';
        }

        $rows = $this->db->fetchAll(
            "SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . ' ORDER BY zone ASC, sorting ASC, id ASC',
            $params
        );

        $out = [];
        foreach ($rows as $r) {
            if ($permissions !== null && !$permissions->hasMinRole($viewer, (string)$r['min_role'])) {
                continue;
            }
            $decoded = json_decode((string)($r['config_json'] ?? '{}'), true);
            $r['config'] = is_array($decoded) ? $decoded : [];
            $out[] = $r;
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $config
     */
    public function createWidget(
        string $zone,
        string $widgetKey,
        string $title,
        array $config = [],
        int $sorting = 0,
        string $minRole = 'guest',
        bool $isActive = true
    ): int {
        $cleanZone = in_array($zone, self::WIDGET_ZONES, true) ? $zone : 'left';
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 120) {
            throw new InvalidArgumentException('Ungültiger Widget-Titel.');
        }

        return $this->db->insert('widgets', [
            'zone' => $cleanZone,
            'widget_key' => mb_substr(trim($widgetKey), 0, 64),
            'title' => $cleanTitle,
            'config_json' => (string)json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'min_role' => $minRole,
            'is_active' => $isActive ? 1 : 0,
            'sorting' => $sorting,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function findWidget(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $row = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('widgets') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($row === null) {
            return null;
        }
        $decoded = json_decode((string)($row['config_json'] ?? '{}'), true);
        $row['config'] = is_array($decoded) ? $decoded : [];
        return $row;
    }

    /**
     * @param array<string, mixed> $config
     */
    public function updateWidget(
        int $id,
        string $zone,
        string $widgetKey,
        string $title,
        array $config = [],
        int $sorting = 0,
        string $minRole = 'guest',
        bool $isActive = true
    ): bool {
        if ($this->findWidget($id) === null) {
            return false;
        }
        $cleanZone = in_array($zone, self::WIDGET_ZONES, true) ? $zone : 'left';
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 120) {
            throw new InvalidArgumentException('Ungültiger Widget-Titel.');
        }

        $this->db->update('widgets', [
            'zone' => $cleanZone,
            'widget_key' => mb_substr(trim($widgetKey), 0, 64),
            'title' => $cleanTitle,
            'config_json' => (string)json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'min_role' => $minRole,
            'is_active' => $isActive ? 1 : 0,
            'sorting' => $sorting,
        ], ['id' => $id]);
        return true;
    }

    public function moveWidget(int $id, string $dir): bool
    {
        $w = $this->findWidget($id);
        if ($w === null) {
            return false;
        }
        $curSort = (int)$w['sorting'];
        $newSort = $dir === 'up' ? max(0, $curSort - 1) : ($curSort + 1);
        if ($newSort === $curSort) {
            return true;
        }

        // Falls in derselben Zone bereits eine Navbox auf der Ziel-Position steht, Positionen sauber tauschen (1er-Schritt)
        $tbl = $this->db->table('widgets');
        $sibling = $this->db->fetchOne(
            "SELECT id FROM {$tbl} WHERE zone = ? AND sorting = ? AND id != ? ORDER BY id ASC LIMIT 1",
            [(string)$w['zone'], $newSort, $id]
        );
        if ($sibling !== null) {
            $this->db->update('widgets', ['sorting' => $curSort], ['id' => (int)$sibling['id']]);
        }

        return $this->db->update('widgets', ['sorting' => $newSort], ['id' => $id]) > 0;
    }

    public function toggleWidget(int $id): bool
    {
        $row = $this->db->fetchOne('SELECT is_active FROM ' . $this->db->table('widgets') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($row === null) {
            return false;
        }
        $next = empty($row['is_active']) ? 1 : 0;
        return $this->db->update('widgets', ['is_active' => $next], ['id' => $id]) > 0;
    }

    public function setWidgetZone(int $id, string $zone): bool
    {
        if (!in_array($zone, self::WIDGET_ZONES, true) || $this->findWidget($id) === null) {
            return false;
        }
        return $this->db->update('widgets', ['zone' => $zone], ['id' => $id]) > 0;
    }

    public function deleteWidget(int $id): bool
    {
        return $this->db->delete('widgets', ['id' => $id]) > 0;
    }

    /**
     * Legt Standard-Navigation & Standard-Seitenboxen bei Neuinstallation an.
     */
    public function seedDefaults(): void
    {
        $navCount = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('nav_items')) ?? 0);
        if ($navCount === 0) {
            $this->createNavItem('Startseite', 'index.php?route=home', 0, 'top', 10);
            $this->createNavItem('News', 'index.php?route=news', 0, 'top', 20);
            $this->createNavItem('Artikel', 'index.php?route=articles', 0, 'top', 30);
            $this->createNavItem('Downloads', 'index.php?route=downloads', 0, 'top', 40);
            $this->createNavItem('Weblinks', 'index.php?route=links', 0, 'top', 42);
            $this->createNavItem('Forum', 'index.php?route=forum', 0, 'top', 45);
            $commId = $this->createNavItem('Community', '#', 0, 'top', 50);
            $this->createNavItem('Mitglieder', 'index.php?route=members', $commId, 'top', 10);
            $this->createNavItem('Team-Übersicht', 'index.php?route=team', $commId, 'top', 12);
            $this->createNavItem('Gästebuch', 'index.php?route=guestbook', $commId, 'top', 15);
            $this->createNavItem('Umfragen', 'index.php?route=polls', $commId, 'top', 18);
            $this->createNavItem('Inhalts-Archiv', 'index.php?route=archive', $commId, 'top', 23);
            $this->createNavItem('Inhalt einreichen', 'index.php?route=submit', $commId, 'top', 24);
            $this->createNavItem('FAQ & Hilfe', 'index.php?route=faq', $commId, 'top', 25);
            $this->createNavItem('Kontakt', 'index.php?route=contact', 0, 'top', 60);
        }

        $widgetCount = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('widgets')) ?? 0);
        if ($widgetCount === 0) {
            // Linke Portal-Spalte (klassisches Grundpaket)
            $this->createWidget('left', 'nav_main', 'Hauptmenü', [], 10);
            $this->createWidget('left', 'nav_interactive', 'Interaktiv', [], 20);
            $this->createWidget('left', 'nav_contact', 'Kontakt & Info', [], 30);
            $this->createWidget('left', 'social_links', 'Soziale Netzwerke', [], 40);

            // Rechte Portal-Spalte (klassisches Grundpaket: Persönlicher Bereich direkt ganz oben!)
            $this->createWidget('right', 'login_box', 'Persönlicher Bereich', [], 5);
            $this->createWidget('right', 'newsflash', 'Newsflash', [], 10);
            $this->createWidget('right', 'design_switcher', '… Ihr Design!', [], 20);
            $this->createWidget('right', 'active_poll', 'Ihre Meinung', [], 30);
            $this->createWidget('right', 'who_is_online', 'Status', [], 40);
        }

        $this->seedTopBottomDefaults();
    }

    /**
     * Ergänzt idempotent die Standard-Einträge für die Zonen „Oben“ (Header-Leiste) & „Unten“ (Footer-Leiste).
     *
     * @return array{top_added: int, bottom_added: int}
     */
    public function seedTopBottomDefaults(): array
    {
        $wTbl = $this->db->table('widgets');
        $topAdded = 0;
        $bottomAdded = 0;

        $topCount = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$wTbl} WHERE zone = 'top'") ?? 0);
        if ($topCount === 0) {
            $topDefaults = [
                [1, 'Home', 'index.php?route=home'],
                [2, 'News', 'index.php?route=news'],
                [3, 'Artikel', 'index.php?route=articles'],
                [4, 'Downloads', 'index.php?route=downloads'],
                [5, 'Weblinks', 'index.php?route=links'],
                [6, 'Forum', 'index.php?route=forum'],
                [7, 'Gästebuch', 'index.php?route=guestbook'],
                [8, 'FAQ', 'index.php?route=faq'],
                [9, 'Kontakt', 'index.php?route=contact'],
            ];
            foreach ($topDefaults as [$sort, $label, $url]) {
                $this->createWidget('top', 'nav_link', $label, [
                    'show_title' => true,
                    'title_url' => $url,
                    'title_new_tab' => false,
                ], $sort);
                $topAdded++;
            }
        }

        $bottomCount = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$wTbl} WHERE zone = 'bottom'") ?? 0);
        if ($bottomCount === 0) {
            $bottomDefaults = [
                [1, 'RSS', 'index.php?route=rss&view=list'],
                [2, 'Impressum', 'index.php?route=imprint'],
                [3, 'Datenschutz', 'index.php?route=privacy'],
                [4, 'Regeln', 'index.php?route=rules'],
                [5, 'Sitemap', 'index.php?route=sitemap'],
                [6, 'Suche', 'index.php?route=search'],
            ];
            foreach ($bottomDefaults as [$sort, $label, $url]) {
                $this->createWidget('bottom', 'nav_link', $label, [
                    'show_title' => true,
                    'title_url' => $url,
                    'title_new_tab' => false,
                ], $sort);
                $bottomAdded++;
            }
        }

        return ['top_added' => $topAdded, 'bottom_added' => $bottomAdded];
    }
}
