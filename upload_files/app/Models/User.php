<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;

/**
 * Benutzer- & Freundschafts-Model (mnc_users, mnc_user_friends).
 */
final class User
{
    public const int STATUS_PENDING = 0;
    public const int STATUS_ACTIVE = 1;
    public const int STATUS_BANNED = 2;

    /** @var list<string> */
    public const array PHOTO_VISIBILITIES = ['all', 'users', 'friends', 'private'];

    /** @var array<string, string> */
    public const array COUNTRIES = [
        'DE' => 'Deutschland',
        'AT' => 'Österreich',
        'CH' => 'Schweiz',
        'LU' => 'Luxemburg',
        'LI' => 'Liechtenstein',
        'BE' => 'Belgien',
        'NL' => 'Niederlande',
        'FR' => 'Frankreich',
        'IT' => 'Italien',
        'PL' => 'Polen',
        'CZ' => 'Tschechien',
        'DK' => 'Dänemark',
        'SE' => 'Schweden',
        'NO' => 'Norwegen',
        'ES' => 'Spanien',
        'GB' => 'Vereinigtes Königreich',
        'US' => 'USA',
        'CA' => 'Kanada',
        'INT' => 'Sonstiges Land',
    ];

    /** @var array<string, list<string>> */
    public const array REGIONS = [
        'DE' => [
            'Baden-Württemberg', 'Bayern', 'Berlin', 'Brandenburg', 'Bremen', 'Hamburg',
            'Hessen', 'Mecklenburg-Vorpommern', 'Niedersachsen', 'Nordrhein-Westfalen',
            'Rheinland-Pfalz', 'Saarland', 'Sachsen', 'Sachsen-Anhalt',
            'Schleswig-Holstein', 'Thüringen',
        ],
        'AT' => [
            'Burgenland', 'Kärnten', 'Niederösterreich', 'Oberösterreich',
            'Salzburg', 'Steiermark', 'Tirol', 'Vorarlberg', 'Wien',
        ],
        'CH' => [
            'Aargau', 'Appenzell', 'Basel', 'Bern', 'Freiburg', 'Genf', 'Glarus',
            'Graubünden', 'Jura', 'Luzern', 'Neuenburg', 'Nidwalden', 'Obwalden',
            'Schaffhausen', 'Schwyz', 'Solothurn', 'St. Gallen', 'Tessin', 'Thurgau',
            'Uri', 'Waadt', 'Wallis', 'Zug', 'Zürich',
        ],
    ];

    /** @return list<string> */
    public static function allRegionsFlat(): array
    {
        $out = [];
        foreach (self::REGIONS as $list) {
            foreach ($list as $reg) {
                $out[] = $reg;
            }
        }
        return $out;
    }

    public function __construct(
        private readonly Database $db
    ) {
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('users') . ' WHERE id = ? LIMIT 1',
            [$id]
        );
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $clean = strtolower(trim($email));
        if ($clean === '') {
            return null;
        }
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('users') . ' WHERE LOWER(email) = ? LIMIT 1',
            [$clean]
        );
    }

    /** @return array<string, mixed>|null */
    public function findByUsername(string $username): ?array
    {
        $clean = trim($username);
        if ($clean === '') {
            return null;
        }
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('users') . ' WHERE LOWER(username) = LOWER(?) LIMIT 1',
            [$clean]
        );
    }

    /** @return array<string, mixed>|null */
    public function findByActivationToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('users') . ' WHERE activation_token = ? LIMIT 1',
            [$token]
        );
    }

    /** @return array<string, mixed>|null */
    public function findByResetToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('users') . ' WHERE reset_token = ? LIMIT 1',
            [$token]
        );
    }

    /** @return array<string, mixed>|null */
    public function findByEmailConfirmToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('users') . ' WHERE email_confirm_token = ? LIMIT 1',
            [$token]
        );
    }

    /**
     * Legt einen neuen Benutzer an.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $now = time();
        $insert = [
            'email' => strtolower(trim((string)($data['email'] ?? ''))),
            'username' => trim((string)($data['username'] ?? '')),
            'nickname' => mb_substr(trim((string)($data['nickname'] ?? '')), 0, 64),
            'password_hash' => (string)($data['password_hash'] ?? ''),
            'role_slug' => (string)($data['role_slug'] ?? 'user'),
            'group_id' => (int)($data['group_id'] ?? 0),
            'status' => (int)($data['status'] ?? self::STATUS_ACTIVE),
            'is_main_admin' => !empty($data['is_main_admin']) ? 1 : 0,
            'avatar_path' => (string)($data['avatar_path'] ?? ''),
            'photo_path' => (string)($data['photo_path'] ?? ''),
            'photo_visibility' => (string)($data['photo_visibility'] ?? 'users'),
            'signature' => (string)($data['signature'] ?? ''),
            'sig_image_path' => (string)($data['sig_image_path'] ?? ''),
            'bio' => (string)($data['bio'] ?? ''),
            'quote' => mb_substr(trim((string)($data['quote'] ?? '')), 0, 255),
            'hobbies' => (string)($data['hobbies'] ?? ''),
            'homepage' => (string)($data['homepage'] ?? ''),
            'country_code' => strtoupper(substr((string)($data['country_code'] ?? ''), 0, 3)),
            'region' => mb_substr(trim((string)($data['region'] ?? '')), 0, 64),
            'city' => mb_substr(trim((string)($data['city'] ?? '')), 0, 80),
            'birthday' => ($data['birthday'] ?? null) ?: null,
            'gender' => (string)($data['gender'] ?? ''),
            'discord' => (string)($data['discord'] ?? ''),
            'messenger' => (string)($data['messenger'] ?? ''),
            'whatsapp' => (string)($data['whatsapp'] ?? ''),
            'steam_id' => mb_substr(trim((string)($data['steam_id'] ?? '')), 0, 80),
            'battlenet_id' => mb_substr(trim((string)($data['battlenet_id'] ?? '')), 0, 80),
            'xbox_id' => mb_substr(trim((string)($data['xbox_id'] ?? '')), 0, 80),
            'psn_id' => mb_substr(trim((string)($data['psn_id'] ?? '')), 0, 80),
            'ea_id' => mb_substr(trim((string)($data['ea_id'] ?? '')), 0, 80),
            'theme_override' => (string)($data['theme_override'] ?? ''),
            'is_ghost' => !empty($data['is_ghost']) ? 1 : 0,
            'ghost_locked' => !empty($data['ghost_locked']) ? 1 : 0,
            'newsletter_optin' => !empty($data['newsletter_optin']) ? 1 : 0,
            'pn_sound' => (int)($data['pn_sound'] ?? 1),
            'profile_gb_enabled' => array_key_exists('profile_gb_enabled', $data) ? (!empty($data['profile_gb_enabled']) ? 1 : 0) : 1,
            'profile_edit_locked' => !empty($data['profile_edit_locked']) ? 1 : 0,
            'pm_locked' => !empty($data['pm_locked']) ? 1 : 0,
            'forum_posts_offset' => (int)($data['forum_posts_offset'] ?? 0),
            'activation_token' => (string)($data['activation_token'] ?? ''),
            'reset_token' => '',
            'reset_expires_at' => 0,
            'pending_email' => '',
            'email_confirm_token' => '',
            'profile_views' => 0,
            'last_login_at' => (int)($data['last_login_at'] ?? 0),
            'last_activity_at' => (int)($data['last_activity_at'] ?? 0),
            'created_at' => (int)($data['created_at'] ?? $now),
        ];

        return $this->db->insert('users', $insert);
    }

    /**
     * Aktualisiert freigegebene Profildaten eines Benutzers im Persönlichen Bereich.
     *
     * @param array<string, mixed> $input
     */
    public function updateProfile(int $userId, array $input): bool
    {
        $vis = (string)($input['photo_visibility'] ?? 'users');
        if (!in_array($vis, self::PHOTO_VISIBILITIES, true)) {
            $vis = 'users';
        }

        $birthday = trim((string)($input['birthday'] ?? ''));
        if ($birthday !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday)) {
            $birthday = '';
        }

        $gender = (string)($input['gender'] ?? '');
        if (!in_array($gender, ['', 'm', 'w', 'd'], true)) {
            $gender = '';
        }

        $country = strtoupper((string)preg_replace('/[^A-Za-z]/', '', (string)($input['country_code'] ?? '')));
        $country = substr($country, 0, 3);

        $existing = $this->findById($userId);
        $data = [
            'bio' => mb_substr(trim((string)($input['bio'] ?? '')), 0, 2000),
            'signature' => mb_substr(trim((string)($input['signature'] ?? '')), 0, 600),
            'homepage' => Security::sanitizeUrl((string)($input['homepage'] ?? ''), false),
            'country_code' => $country,
            'birthday' => $birthday !== '' ? $birthday : null,
            'gender' => $gender,
            'discord' => mb_substr(trim((string)($input['discord'] ?? '')), 0, 64),
            'messenger' => mb_substr(trim((string)($input['messenger'] ?? '')), 0, 100),
            'whatsapp' => mb_substr(trim((string)($input['whatsapp'] ?? '')), 0, 32),
            'photo_visibility' => $vis,
            'newsletter_optin' => !empty($input['newsletter_optin']) ? 1 : 0,
            'pn_sound' => max(0, min(5, (int)($input['pn_sound'] ?? 1))),
            'profile_gb_enabled' => array_key_exists('profile_gb_enabled', $input) ? (!empty($input['profile_gb_enabled']) ? 1 : 0) : 1,
        ];
        if (array_key_exists('theme_override', $input)) {
            $themeOverride = (string)preg_replace('/[^a-z0-9_\-:]/i', '', (string)$input['theme_override']);
            $data['theme_override'] = mb_substr($themeOverride, 0, 48);
        }
        if (empty($existing['ghost_locked'])) {
            $data['is_ghost'] = !empty($input['is_ghost']) ? 1 : 0;
        }
        if (array_key_exists('nickname', $input)) {
            $data['nickname'] = mb_substr(trim((string)$input['nickname']), 0, 64);
        }
        if (array_key_exists('region', $input)) {
            $data['region'] = mb_substr(trim((string)$input['region']), 0, 64);
        }
        if (array_key_exists('city', $input)) {
            $data['city'] = mb_substr(trim((string)$input['city']), 0, 80);
        }
        if (array_key_exists('quote', $input)) {
            $data['quote'] = mb_substr(trim((string)$input['quote']), 0, 255);
        }
        if (array_key_exists('hobbies', $input)) {
            $data['hobbies'] = mb_substr(trim((string)$input['hobbies']), 0, 2000);
        }
        foreach (['steam_id', 'battlenet_id', 'xbox_id', 'psn_id', 'ea_id'] as $gidKey) {
            if (array_key_exists($gidKey, $input)) {
                $data[$gidKey] = mb_substr(trim((string)$input[$gidKey]), 0, 80);
            }
        }

        $this->db->update('users', $data, ['id' => $userId]);
        return true;
    }

    /**
     * Aktualisiert erweiterte Kontoeinstellungen (Privatsphäre, Benachrichtigungen, Zeitzone, Forum-Ansicht).
     * Respektiert ACP-Benutzerauswahl-Sperren (pm_locked, ghost_locked).
     *
     * @param array<string, mixed> $input
     */
    public function updatePreferences(int $userId, array $input): bool
    {
        $existing = $this->findById($userId);
        $vis = (string)($input['photo_visibility'] ?? 'users');
        if (!in_array($vis, self::PHOTO_VISIBILITIES, true)) {
            $vis = 'users';
        }
        $pmAllow = (string)($input['pm_allow'] ?? 'all');
        if (!in_array($pmAllow, ['all', 'friends', 'none'], true)) {
            $pmAllow = 'all';
        }
        $tz = trim((string)($input['timezone'] ?? 'Europe/Berlin'));
        if ($tz === '' || !in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
            $tz = 'Europe/Berlin';
        }
        $themeOverride = (string)preg_replace('/[^a-z0-9_\-:]/i', '', (string)($input['theme_override'] ?? ''));

        $payload = [
            'photo_visibility' => $vis,
            'theme_override' => mb_substr($themeOverride, 0, 48),
            'newsletter_optin' => !empty($input['newsletter_optin']) ? 1 : 0,
            'pn_sound' => max(0, min(5, (int)($input['pn_sound'] ?? 1))),
            'profile_gb_enabled' => !empty($input['profile_gb_enabled']) ? 1 : 0,
            'timezone' => $tz,
            'email_visible' => !empty($input['email_visible']) ? 1 : 0,
            'pm_notify_email' => !empty($input['pm_notify_email']) ? 1 : 0,
            'forum_notify_email' => !empty($input['forum_notify_email']) ? 1 : 0,
            'show_signatures' => !empty($input['show_signatures']) ? 1 : 0,
            'show_avatars' => !empty($input['show_avatars']) ? 1 : 0,
            'posts_per_page_pref' => max(0, min(100, (int)($input['posts_per_page_pref'] ?? 0))),
        ];
        if (empty($existing['ghost_locked'])) {
            $payload['is_ghost'] = !empty($input['is_ghost']) ? 1 : 0;
        }
        if (empty($existing['pm_locked'])) {
            $payload['pm_allow'] = $pmAllow;
        }

        $this->db->update('users', $payload, ['id' => $userId]);
        return true;
    }

    /** @return list<array{file: string, path: string, label: string}> */
    public static function galleryAvatars(): array
    {
        $dir = defined('MNC_ROOT') ? MNC_ROOT . '/assets/avatars' : '';
        if ($dir === '' || !is_dir($dir)) {
            return [];
        }
        $files = scandir($dir) ?: [];
        sort($files);
        $out = [];
        foreach ($files as $f) {
            if ($f === '.' || $f === '..' || !preg_match('/^[a-z0-9_\-]+\.(svg|png|webp|jpg|jpeg|gif)$/i', $f)) {
                continue;
            }
            $out[] = [
                'file' => $f,
                'path' => 'assets/avatars/' . $f,
                'label' => strtoupper(pathinfo($f, PATHINFO_FILENAME)),
            ];
        }
        return $out;
    }

    public function updatePasswordHash(int $userId, string $newHash): void
    {
        $this->db->update('users', [
            'password_hash' => $newHash,
            'reset_token' => '',
            'reset_expires_at' => 0,
        ], ['id' => $userId]);
    }

    public function updateMedia(int $userId, ?string $avatarPath = null, ?string $photoPath = null, ?string $sigImagePath = null): void
    {
        $data = [];
        if ($avatarPath !== null) {
            $data['avatar_path'] = $avatarPath;
        }
        if ($photoPath !== null) {
            $data['photo_path'] = $photoPath;
        }
        if ($sigImagePath !== null) {
            $data['sig_image_path'] = $sigImagePath;
        }
        if ($data !== []) {
            $this->db->update('users', $data, ['id' => $userId]);
        }
    }

    public function incrementProfileViews(int $userId): void
    {
        $this->db->execute(
            'UPDATE ' . $this->db->table('users') . ' SET profile_views = profile_views + 1 WHERE id = ?',
            [$userId]
        );
    }

    public function touchActivity(int $userId, bool $alsoLogin = false): void
    {
        $now = time();
        $data = ['last_activity_at' => $now];
        if ($alsoLogin) {
            $data['last_login_at'] = $now;
        }
        $this->db->update('users', $data, ['id' => $userId]);
    }

    /**
     * Listet aktive Mitglieder mit optionaler Suche, A-Z, Geschlecht, Region, Rollenfilter, Sortierung & Paginierung.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function listMembers(
        string $search = '',
        string $roleFilter = '',
        int $page = 1,
        int $perPage = 24,
        string $letter = '',
        string $gender = '',
        string $region = '',
        string $sort = 'username',
        string $dir = 'asc'
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['status = ?'];
        $params = [self::STATUS_ACTIVE];

        $cleanSearch = trim($search);
        if ($cleanSearch !== '') {
            $where[] = 'LOWER(username) LIKE LOWER(?)';
            $params[] = '%' . $cleanSearch . '%';
        }

        $cleanLetter = strtoupper(trim($letter));
        if ($cleanLetter !== '' && preg_match('/^[A-Z]$/', $cleanLetter)) {
            $where[] = 'LOWER(username) LIKE LOWER(?)';
            $params[] = $cleanLetter . '%';
        }

        $cleanGender = strtolower(trim($gender));
        if (in_array($cleanGender, ['m', 'w', 'd'], true)) {
            $where[] = 'gender = ?';
            $params[] = $cleanGender;
        }

        $cleanRegion = trim($region);
        if ($cleanRegion !== '') {
            $where[] = '(region = ? OR country_code = ?)';
            $params[] = $cleanRegion;
            $params[] = $cleanRegion;
        }

        $cleanRole = trim($roleFilter);
        if ($cleanRole !== '' && preg_match('/^[a-z0-9_\-]{2,32}$/i', $cleanRole)) {
            if ($cleanRole === 'mainadmin') {
                $where[] = "(role_slug = 'mainadmin' OR is_main_admin = 1)";
            } else {
                $where[] = 'role_slug = ?';
                $params[] = $cleanRole;
            }
        }

        $whereSql = implode(' AND ', $where);
        $table = $this->db->table('users');

        $total = (int)($this->db->fetchValue(
            "SELECT COUNT(*) FROM {$table} WHERE {$whereSql}",
            $params
        ) ?? 0);

        $dirSql = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';
        $orderSql = match ($sort) {
            'joined' => "created_at {$dirSql}, LOWER(username) ASC",
            'online' => "CASE WHEN is_ghost = 0 THEN last_activity_at ELSE 0 END {$dirSql}, LOWER(username) ASC",
            default => "LOWER(username) {$dirSql}",
        };

        $listParams = array_merge($params, [$perPage, $offset]);
        $items = $this->db->fetchAll(
            "SELECT id, username, email, email_visible, role_slug, is_main_admin, avatar_path,
                    country_code, region, gender, pm_allow, profile_gb_enabled,
                    homepage, discord, messenger, whatsapp,
                    profile_views, last_activity_at, is_ghost, created_at
             FROM {$table}
             WHERE {$whereSql}
             ORDER BY {$orderSql}
             LIMIT ? OFFSET ?",
            $listParams
        );

        return ['items' => $items, 'total' => $total];
    }

    /** @return list<string> */
    public function listMemberRegions(): array
    {
        $table = $this->db->table('users');
        try {
            $rows = $this->db->fetchAll(
                "SELECT DISTINCT region, country_code FROM {$table} WHERE status = ?",
                [self::STATUS_ACTIVE]
            );
            $set = [];
            foreach ($rows as $r) {
                $reg = trim((string)($r['region'] ?? ''));
                $cc = trim((string)($r['country_code'] ?? ''));
                if ($reg !== '') {
                    $set[$reg] = $reg;
                } elseif ($cc !== '') {
                    $set[$cc] = $cc;
                }
            }
            asort($set, SORT_NATURAL | SORT_FLAG_CASE);
            return array_values($set);
        } catch (\Throwable) {
            return [];
        }
    }

    public function countActive(): int
    {
        return (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('users') . ' WHERE status = ?',
            [self::STATUS_ACTIVE]
        ) ?? 0);
    }

    // --- Freundschaftssystem ---

    /**
     * Ermittelt den Freundschaftsstatus zwischen $viewerId und $targetId:
     * 'none' | 'friends' | 'outgoing_pending' | 'incoming_pending'
     */
    public function friendshipStatus(int $viewerId, int $targetId): string
    {
        if ($viewerId <= 0 || $targetId <= 0 || $viewerId === $targetId) {
            return 'none';
        }

        $row = $this->db->fetchOne(
            'SELECT user_id, friend_id, status FROM ' . $this->db->table('user_friends')
            . ' WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?) LIMIT 1',
            [$viewerId, $targetId, $targetId, $viewerId]
        );

        if ($row === null) {
            return 'none';
        }
        if ((string)$row['status'] === 'accepted') {
            return 'friends';
        }

        return ((int)$row['user_id'] === $viewerId) ? 'outgoing_pending' : 'incoming_pending';
    }

    public function sendFriendRequest(int $fromUserId, int $toUserId): bool
    {
        if ($fromUserId <= 0 || $toUserId <= 0 || $fromUserId === $toUserId) {
            return false;
        }
        if ($this->findById($toUserId) === null) {
            return false;
        }

        $status = $this->friendshipStatus($fromUserId, $toUserId);
        if ($status === 'friends' || $status === 'outgoing_pending') {
            return false;
        }
        if ($status === 'incoming_pending') {
            return $this->acceptFriendRequest($fromUserId, $toUserId);
        }

        $this->db->insert('user_friends', [
            'user_id' => $fromUserId,
            'friend_id' => $toUserId,
            'status' => 'pending',
            'created_at' => time(),
        ]);

        return true;
    }

    public function acceptFriendRequest(int $receiverUserId, int $requesterUserId): bool
    {
        $affected = $this->db->execute(
            'UPDATE ' . $this->db->table('user_friends')
            . ' SET status = ? WHERE user_id = ? AND friend_id = ? AND status = ?',
            ['accepted', $requesterUserId, $receiverUserId, 'pending']
        );
        return $affected > 0;
    }

    public function removeFriend(int $userId, int $otherUserId): bool
    {
        $affected = $this->db->execute(
            'DELETE FROM ' . $this->db->table('user_friends')
            . ' WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)',
            [$userId, $otherUserId, $otherUserId, $userId]
        );
        return $affected > 0;
    }

    /** @return list<array<string, mixed>> */
    public function listFriends(int $userId): array
    {
        $uf = $this->db->table('user_friends');
        $u = $this->db->table('users');

        return $this->db->fetchAll(
            "SELECT DISTINCT u.id, u.username, u.role_slug, u.is_main_admin, u.avatar_path, u.last_activity_at, u.is_ghost,
                    u.email, u.email_visible, u.gender, u.pm_allow, u.profile_gb_enabled,
                    u.homepage, u.discord, u.messenger, u.whatsapp
             FROM {$uf} f
             INNER JOIN {$u} u ON (
                (f.user_id = ? AND u.id = f.friend_id)
                OR (f.friend_id = ? AND u.id = f.user_id)
             )
             WHERE f.status = 'accepted' AND u.status = ?
             ORDER BY u.username ASC",
            [$userId, $userId, self::STATUS_ACTIVE]
        );
    }

    /** @return list<array<string, mixed>> */
    public function listIncomingFriendRequests(int $userId): array
    {
        $uf = $this->db->table('user_friends');
        $u = $this->db->table('users');

        return $this->db->fetchAll(
            "SELECT u.id, u.username, u.role_slug, u.is_main_admin, u.avatar_path, f.created_at
             FROM {$uf} f
             INNER JOIN {$u} u ON u.id = f.user_id
             WHERE f.friend_id = ? AND f.status = 'pending' AND u.status = ?
             ORDER BY f.created_at DESC",
            [$userId, self::STATUS_ACTIVE]
        );
    }

    /**
     * Prüft, ob der Betrachter ($viewer) das Benutzerfoto von $profileUser sehen darf.
     *
     * @param array<string, mixed> $profileUser
     * @param array<string, mixed>|null $viewer
     */
    public function canViewPhoto(array $profileUser, ?array $viewer): bool
    {
        if ((string)($profileUser['photo_path'] ?? '') === '') {
            return false;
        }

        $targetId = (int)($profileUser['id'] ?? 0);
        $viewerId = (int)($viewer['id'] ?? 0);
        if ($viewerId > 0 && ($viewerId === $targetId || !empty($viewer['is_main_admin']) || ($viewer['role_slug'] ?? '') === 'admin')) {
            return true;
        }

        $vis = (string)($profileUser['photo_visibility'] ?? 'users');
        return match ($vis) {
            'all' => true,
            'users' => $viewerId > 0,
            'friends' => $viewerId > 0 && $this->friendshipStatus($viewerId, $targetId) === 'friends',
            default => false,
        };
    }

    /** @return list<array<string, mixed>> */
    public function listIgnored(int $userId): array
    {
        $ui = $this->db->table('user_ignores');
        $u = $this->db->table('users');
        return $this->db->fetchAll(
            "SELECT u.id, u.username, u.role_slug, u.is_main_admin, ui.created_at
             FROM {$ui} ui
             INNER JOIN {$u} u ON u.id = ui.ignored_user_id
             WHERE ui.user_id = ?
             ORDER BY ui.created_at DESC",
            [$userId]
        );
    }

    public function addIgnore(int $userId, int $ignoredUserId): bool
    {
        if ($userId <= 0 || $ignoredUserId <= 0 || $userId === $ignoredUserId) {
            return false;
        }
        $exists = $this->db->fetchValue(
            'SELECT id FROM ' . $this->db->table('user_ignores') . ' WHERE user_id = ? AND ignored_user_id = ? LIMIT 1',
            [$userId, $ignoredUserId]
        );
        if ($exists !== null) {
            return true;
        }
        $this->db->insert('user_ignores', [
            'user_id' => $userId,
            'ignored_user_id' => $ignoredUserId,
            'created_at' => time(),
        ]);
        return true;
    }

    public function removeIgnore(int $userId, int $ignoredUserId): bool
    {
        return $this->db->delete('user_ignores', ['user_id' => $userId, 'ignored_user_id' => $ignoredUserId]) > 0;
    }

    public function isIgnoring(int $userId, int $otherUserId): bool
    {
        return $this->db->fetchValue(
            'SELECT 1 FROM ' . $this->db->table('user_ignores') . ' WHERE user_id = ? AND ignored_user_id = ? LIMIT 1',
            [$userId, $otherUserId]
        ) !== null;
    }

    /**
     * Löscht ein Benutzerkonto selbstständig (Hauptadministrator ist unveränderlich geschützt!).
     */
    public function deleteOwnAccount(int $userId): bool
    {
        $u = $this->findById($userId);
        if ($u === null || !empty($u['is_main_admin'])) {
            return false;
        }
        $this->db->delete('user_friends', ['user_id' => $userId]);
        $this->db->delete('user_friends', ['friend_id' => $userId]);
        $this->db->delete('user_ignores', ['user_id' => $userId]);
        $this->db->delete('user_ignores', ['ignored_user_id' => $userId]);
        $this->db->delete('user_field_values', ['user_id' => $userId]);
        $this->db->delete('forum_favorites', ['user_id' => $userId]);
        $this->db->delete('forum_reads', ['user_id' => $userId]);
        return $this->db->delete('users', ['id' => $userId]) > 0;
    }
}
