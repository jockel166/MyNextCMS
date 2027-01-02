<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\LegacyImporter;

require_once __DIR__ . '/LegacyAddonImporter.php';

use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use PDO;

/**
 * 100 % Clean-Room Daten-Migrations-Engine für eigene Altportal-Bestandsdaten.
 * Unterstützt Dry-Run-Vorschau, UTF-8-Normalisierung, 2-Ebenen-Kategoriebäume,
 * Weblinks, FAQs, Abstimmungen, Forum (inkl. Ränge & Präfixe), Gästebuch,
 * MD5->Argon2id-Rehash-Übernahme sowie idempotenten Duplikatschutz über `mnc_plug_import_map`.
 */
final class LegacyImporter
{
    private readonly string $prefix;
    private readonly string $sourceDriver;
    private bool $multiTypeContentSchema = false;

    public function __construct(
        private readonly PDO $sourcePdo,
        string $sourcePrefix,
        private readonly Database $targetDb
    ) {
        $clean = trim($sourcePrefix);
        if (preg_match('/^[a-zA-Z0-9_]{0,32}$/', $clean) !== 1) {
            throw new \InvalidArgumentException('Ungültiges Quell-Tabellenpräfix (nur a-z, 0-9 und _ erlaubt).');
        }
        $this->prefix = $clean;
        $this->sourceDriver = (string)$this->sourcePdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    /**
     * Analysiert die Quell-Datenbank lesend (Dry-Run) und ermittelt alle vorhandenen Datensätze.
     *
     * @return array<string, array{table: ?string, rows: int}>
     */
    public function inspectSource(): array
    {
        $defs = [
            'users' => ['user', 'users'],
            'user_gamingids' => ['user_gamingids'],
            'user_friends' => ['buddy', 'user_friends', 'friends'],
            'content_categories' => ['contentcat', 'content_categories'],
            'content_themes' => ['contenttheme'],
            'contents' => ['content', 'contents'],
            'comments' => ['comment', 'comments'],
            'faq_categories' => ['faqcat', 'faq_categories'],
            'faqs' => ['faq', 'faqs'],
            'forum_boards' => ['forumcat', 'forum_boards'],
            'forum_ranks' => ['forumrank', 'forum_ranks'],
            'forum_prefixes' => ['forumpraefix', 'forum_prefixes'],
            'forum_topics' => ['forumthread', 'forum_topics'],
            'forum_posts' => ['forumpost', 'forum_posts'],
            'forum_notices' => ['foruminfo', 'forum_notices'],
            'guestbook' => ['gbook', 'guestbook', 'guestbook_entries'],
            'polls' => ['votetheme', 'polls'],
            'poll_options' => ['vote', 'poll_options'],
            'smilies' => ['smilies'],
        ] + LegacyAddonImporter::sourceDefs();

        $addonTargets = LegacyAddonImporter::targetTables();
        $out = [];
        foreach ($defs as $key => $candidates) {
            $tbl = $this->resolveSourceTable($candidates);
            $cnt = 0;
            if ($tbl !== null) {
                $stmt = $this->sourcePdo->query('SELECT COUNT(*) FROM `' . $tbl . '`');
                $cnt = $stmt !== false ? (int)$stmt->fetchColumn() : 0;
            }
            $entry = ['table' => $tbl, 'rows' => $cnt];
            if (isset($addonTargets[$key])) {
                $entry['target_ready'] = $this->targetTableExists($addonTargets[$key]);
            }
            $out[$key] = $entry;
        }
        return $out;
    }

    /**
     * Führt die Migration (oder im Dry-Run-Modus nur die Analyse) für die gewählten Module aus.
     *
     * @param list<string> $modules Erlaubt: users, contents, comments, faqs, forum, guestbook, polls
     * @return array{
     *   dry_run: bool,
     *   detected: array<string, array{table: ?string, rows: int}>,
     *   imported: array<string, int>,
     *   skipped: array<string, int>,
     *   errors: list<string>
     * }
     */
    public function run(array $modules, bool $dryRun = false): array
    {
        $detected = $this->inspectSource();
        $imported = [
            'users' => 0,
            'user_friends' => 0,
            'content_categories' => 0,
            'content_themes' => 0,
            'contents' => 0,
            'links' => 0,
            'comments' => 0,
            'faq_categories' => 0,
            'faqs' => 0,
            'forum_boards' => 0,
            'forum_ranks' => 0,
            'forum_prefixes' => 0,
            'forum_topics' => 0,
            'forum_posts' => 0,
            'forum_notices' => 0,
            'guestbook' => 0,
            'polls' => 0,
            'poll_options' => 0,
            'smilies' => 0,
        ];
        foreach (array_keys(LegacyAddonImporter::sourceDefs()) as $ak) {
            $imported[$ak] = 0;
        }
        $skipped = $imported;
        $errors = [];

        if ($dryRun) {
            return [
                'dry_run' => true,
                'detected' => $detected,
                'imported' => $imported,
                'skipped' => $skipped,
                'errors' => $errors,
            ];
        }

        if (in_array('users', $modules, true)) {
            if ($detected['users']['table'] !== null) {
                $this->importUsers($detected['users']['table'], $detected['user_gamingids']['table'], $imported, $skipped, $errors);
            }
            if ($detected['user_friends']['table'] !== null) {
                $this->importUserFriends($detected['user_friends']['table'], $imported, $skipped);
            }
        }

        if (in_array('contents', $modules, true)) {
            if ($detected['content_categories']['table'] !== null) {
                $this->importContentCategories($detected['content_categories']['table'], $imported, $skipped);
            }
            if ($detected['content_themes']['table'] !== null) {
                $this->importContentThemes($detected['content_themes']['table'], $imported, $skipped);
            }
            if ($detected['contents']['table'] !== null) {
                $this->importContents($detected['contents']['table'], $imported, $skipped);
            }
        }

        if (in_array('faqs', $modules, true)) {
            if ($detected['faq_categories']['table'] !== null) {
                $this->importFaqCategories($detected['faq_categories']['table'], $imported, $skipped);
            }
            if ($detected['faqs']['table'] !== null) {
                $this->importFaqs($detected['faqs']['table'], $imported, $skipped);
            }
        }

        if (in_array('forum', $modules, true)) {
            if ($detected['forum_ranks']['table'] !== null) {
                $this->importForumRanks($detected['forum_ranks']['table'], $imported, $skipped);
            }
            if ($detected['forum_prefixes']['table'] !== null) {
                $this->importForumPrefixes($detected['forum_prefixes']['table'], $imported, $skipped);
            }
            if ($detected['forum_boards']['table'] !== null) {
                $this->importForumBoards($detected['forum_boards']['table'], $imported, $skipped);
            }
            if ($detected['forum_topics']['table'] !== null) {
                $this->importForumTopics($detected['forum_topics']['table'], $imported, $skipped);
            }
            if ($detected['forum_posts']['table'] !== null) {
                $this->importForumPosts($detected['forum_posts']['table'], $imported, $skipped);
            }
            if ($detected['forum_notices']['table'] !== null) {
                $this->importForumNotices($detected['forum_notices']['table'], $imported, $skipped);
            }
            if ($detected['smilies']['table'] !== null) {
                $this->importSmilies($detected['smilies']['table'], $imported, $skipped);
            }
            $this->recalculateForumCounters();
        }

        if (in_array('guestbook', $modules, true) && $detected['guestbook']['table'] !== null) {
            $this->importGuestbook($detected['guestbook']['table'], $imported, $skipped);
        }

        if (in_array('polls', $modules, true) && $detected['polls']['table'] !== null) {
            $this->importPolls($detected['polls']['table'], $detected['poll_options']['table'], $imported, $skipped);
        }

        if (in_array('comments', $modules, true) && $detected['comments']['table'] !== null) {
            $this->importComments($detected['comments']['table'], $imported, $skipped);
        }

        // AddOn- & PN-Module (v2.0.0) sauber über LegacyAddonImporter migrieren
        $addonImp = new LegacyAddonImporter($this->sourcePdo, $this->targetDb, $this);
        $addonImp->runModules($modules, $detected, $imported, $skipped, $errors);

        return [
            'dry_run' => false,
            'detected' => $detected,
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     * @param list<string> $errors
     */
    private function importUsers(string $table, ?string $gamingIdsTable, array &$imported, array &$skipped, array &$errors): void
    {
        $gamingMap = [];
        if ($gamingIdsTable !== null) {
            foreach ($this->fetchAllSource($gamingIdsTable) as $gr) {
                $gidUid = (int)self::pick($gr, ['userid', 'user_id'], 0);
                if ($gidUid > 0) {
                    $gamingMap[$gidUid] = $gr;
                }
            }
        }

        $rows = $this->fetchAllSource($table);
        foreach ($rows as $row) {
            $legacyId = (int)self::pick($row, ['user_id', 'id'], 0);
            if ($legacyId <= 0) {
                $skipped['users']++;
                continue;
            }
            if ($this->getMappedId('user', $legacyId) > 0) {
                $skipped['users']++;
                continue;
            }

            $username = mb_substr(trim(self::normalizeText((string)self::pick($row, ['user_nick', 'user_name', 'username'], ''))), 0, 64);
            $email = strtolower(trim(self::normalizeText((string)self::pick($row, ['user_email', 'email'], ''))));
            if ($username === '') {
                $username = 'legacy_user_' . $legacyId;
            }
            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $email = 'legacy_' . $legacyId . '@import.invalid';
            }

            $avatarPath = self::buildMediaTargetPath('uploads/avatars', (string)self::pick($row, ['user_avatar', 'avatar_path'], ''));
            $photoPath = self::buildMediaTargetPath('uploads/photos', (string)self::pick($row, ['user_photo', 'photo_path'], ''));
            $sigImgPath = self::buildMediaTargetPath('uploads/signatures', (string)self::pick($row, ['user_sigpic', 'sig_image_path'], ''));

            $existingId = $this->targetDb->fetchValue(
                'SELECT id FROM ' . $this->targetDb->table('users') . ' WHERE LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?) LIMIT 1',
                [$email, $username]
            );
            if ($existingId !== null) {
                $uid = (int)$existingId;
                $this->saveMap('user', $legacyId, $uid);
                // Fehlende Medienpfade bei bestehenden Nutzern (z. B. nach Medien-Upload) schonend nachpflegen
                $curMedia = $this->targetDb->fetchOne('SELECT avatar_path, photo_path, sig_image_path FROM ' . $this->targetDb->table('users') . ' WHERE id = ? LIMIT 1', [$uid]);
                if (is_array($curMedia)) {
                    $mediaPatch = [];
                    if ($avatarPath !== '' && trim((string)($curMedia['avatar_path'] ?? '')) === '') {
                        $mediaPatch['avatar_path'] = $avatarPath;
                    }
                    if ($photoPath !== '' && trim((string)($curMedia['photo_path'] ?? '')) === '') {
                        $mediaPatch['photo_path'] = $photoPath;
                    }
                    if ($sigImgPath !== '' && trim((string)($curMedia['sig_image_path'] ?? '')) === '') {
                        $mediaPatch['sig_image_path'] = $sigImgPath;
                    }
                    if ($mediaPatch !== []) {
                        $this->targetDb->update('users', $mediaPatch, ['id' => $uid]);
                    }
                }
                $skipped['users']++;
                continue;
            }

            // Passworthash übernehmen: Argon2id/Bcrypt ($...) oder 32-stelliges Legacy-MD5 (für automatisches Rehash beim Login)
            $rawPw = trim((string)self::pick($row, ['user_pw', 'password_hash', 'password'], ''));
            if (str_starts_with($rawPw, '$') && strlen($rawPw) >= 50) {
                $pwHash = $rawPw;
            } elseif (preg_match('/^[a-f0-9]{32}$/i', $rawPw) === 1) {
                $pwHash = strtolower($rawPw);
            } else {
                $pwHash = Security::hashPassword(Security::randomHex(24));
            }

            $role = self::mapLegacyRole((string)self::pick($row, ['user_status', 'role_slug', 'role'], 'user'));
            $isActive = (int)self::pick($row, ['user_activate', 'status'], 1) === 1 ? 1 : 0;
            $homepage = Security::sanitizeUrl(trim((string)self::pick($row, ['user_hpage', 'homepage'], '')));
            $createdAt = (int)self::pick($row, ['signin', 'user_signin', 'created_at'], time());
            if ($createdAt <= 0) {
                $createdAt = time();
            }
            $lastLogin = (int)self::pick($row, ['lastlog', 'logtime', 'user_logtime', 'last_login_at'], 0);

            $gender = strtolower(trim((string)self::pick($row, ['user_sex', 'gender'], '')));
            if (!in_array($gender, ['m', 'w', 'd'], true)) {
                $gender = '';
            }

            $birthday = null;
            $bdY = (int)self::pick($row, ['user_bd_year'], 0);
            $bdM = (int)self::pick($row, ['user_bd_month'], 0);
            $bdD = (int)self::pick($row, ['user_bd_day'], 0);
            if ($bdY >= 1900 && $bdY <= (int)date('Y') && $bdM >= 1 && $bdD >= 1 && checkdate($bdM, $bdD, $bdY)) {
                $birthday = sprintf('%04d-%02d-%02d', $bdY, $bdM, $bdD);
            }

            $country = self::mapCountryCode((string)self::pick($row, ['user_country', 'country_code'], ''));
            $gid = $gamingMap[$legacyId] ?? [];

            $payload = [
                'email' => $email,
                'username' => $username,
                'password_hash' => $pwHash,
                'role_slug' => $role,
                'group_id' => 0,
                'status' => $isActive,
                'is_main_admin' => 0,
                'avatar_path' => $avatarPath,
                'photo_path' => $photoPath,
                'sig_image_path' => $sigImgPath,
                'signature' => self::rewriteLegacyMedia(self::normalizeText((string)self::pick($row, ['user_sig', 'signature'], ''))),
                'homepage' => $homepage,
                'country_code' => $country,
                'gender' => $gender,
                'birthday' => $birthday,
                'discord' => mb_substr(trim(self::normalizeText((string)self::pick($row, ['user_aimid', 'discord'], ''))), 0, 64),
                'messenger' => mb_substr(trim(self::normalizeText((string)self::pick($row, ['user_yim', 'user_icqid', 'messenger'], ''))), 0, 100),
                'is_ghost' => (int)self::pick($row, ['user_ghost', 'is_ghost'], 0) === 1 ? 1 : 0,
                'profile_views' => max(0, (int)self::pick($row, ['user_look', 'profile_views'], 0)),
                'created_at' => $createdAt,
                'last_login_at' => $lastLogin,
                'last_activity_at' => max($lastLogin, (int)self::pick($row, ['logtime'], 0)),
            ];

            // Optionale neuere Spalten nur setzen, wenn sie im Ziel-Schema existieren
            foreach ([
                'quote' => mb_substr(trim(self::normalizeText((string)self::pick($row, ['user_qou', 'quote'], ''))), 0, 255),
                'hobbies' => self::normalizeText((string)self::pick($row, ['user_hobby', 'hobbies'], '')),
                'email_visible' => (int)self::pick($row, ['user_emailshow', 'email_visible'], 0) === 1 ? 1 : 0,
                'steam_id' => mb_substr(trim((string)($gid['steam_id'] ?? '')), 0, 80),
                'battlenet_id' => mb_substr(trim((string)($gid['battlenet_id'] ?? '')), 0, 80),
                'xbox_id' => mb_substr(trim((string)($gid['xbox_id'] ?? '')), 0, 80),
                'psn_id' => mb_substr(trim((string)($gid['psn_id'] ?? '')), 0, 80),
                'ea_id' => mb_substr(trim((string)($gid['ea_id'] ?? '')), 0, 80),
            ] as $optCol => $optVal) {
                if ($this->targetColumnExists('users', $optCol)) {
                    $payload[$optCol] = $optVal;
                }
            }

            try {
                $newId = $this->targetDb->insert('users', $payload);
                $this->saveMap('user', $legacyId, $newId);
                $imported['users']++;
            } catch (\Throwable $e) {
                $errors[] = 'User #' . $legacyId . ': ' . $e->getMessage();
                $skipped['users']++;
            }
        }
    }

    /**
     * Importiert Altportal-Freundeslisten (z. B. buddy / user_friends) symmetrisch, selbst-link-frei & 100 % idempotent.
     *
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importUserFriends(string $table, array &$imported, array &$skipped): void
    {
        if (!$this->targetTableExists('user_friends')) {
            return;
        }
        $ufTable = $this->targetDb->table('user_friends');
        foreach ($this->fetchAllSource($table) as $row) {
            $legacyUid = (int)self::pick($row, ['buddy_userid', 'user_id', 'userid'], 0);
            $legacyFid = (int)self::pick($row, ['buddy_friendid', 'friend_id', 'friendid'], 0);
            if ($legacyUid <= 0 || $legacyFid <= 0 || $legacyUid === $legacyFid) {
                $skipped['user_friends']++;
                continue;
            }

            $uid = $this->getMappedId('user', $legacyUid);
            $fid = $this->getMappedId('user', $legacyFid);
            if ($uid <= 0 || $fid <= 0 || $uid === $fid) {
                $skipped['user_friends']++;
                continue;
            }

            // Bidirektional prüfen, da MyNextCMS Freundschaften symmetrisch speichert
            $exists = $this->targetDb->fetchValue(
                "SELECT id FROM {$ufTable} WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?) LIMIT 1",
                [$uid, $fid, $fid, $uid]
            );
            if ($exists !== null) {
                $skipped['user_friends']++;
                continue;
            }

            $rawStatus = strtolower(trim((string)self::pick($row, ['status'], 'accepted')));
            $status = $rawStatus === 'pending' ? 'pending' : 'accepted';
            $storeUid = $status === 'accepted' ? min($uid, $fid) : $uid;
            $storeFid = $status === 'accepted' ? max($uid, $fid) : $fid;

            $rawTime = (int)self::pick($row, ['created_at', 'buddy_time', 'time'], 0);
            $createdAt = $rawTime >= 946684800 ? $rawTime : time();

            $newId = $this->targetDb->insert('user_friends', [
                'user_id'    => $storeUid,
                'friend_id'  => $storeFid,
                'status'     => $status,
                'created_at' => $createdAt,
            ]);

            $minLeg = min($legacyUid, $legacyFid);
            $maxLeg = max($legacyUid, $legacyFid);
            if ($minLeg <= 42949 && $maxLeg < 100000) {
                $pairKey = ($minLeg * 100000) + $maxLeg;
                if ($this->getMappedId('user_friend', $pairKey) === 0) {
                    $this->saveMap('user_friend', $pairKey, $newId);
                }
            }
            $imported['user_friends']++;
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importContentCategories(string $table, array &$imported, array &$skipped): void
    {
        $rows = $this->fetchAllSource($table);
        if ($rows === []) {
            return;
        }

        $this->multiTypeContentSchema = array_key_exists('contentcat_type0', $rows[0]) || array_key_exists('contentcat_type2', $rows[0]);
        $typeFlagMap = [
            'contentcat_type0' => 'page',
            'contentcat_type1' => 'article',
            'contentcat_type2' => 'news',
            'contentcat_type3' => 'link',
            'contentcat_type4' => 'download',
        ];

        foreach ($rows as $row) {
            $legacyId = (int)self::pick($row, ['contentcat_id', 'id'], 0);
            if ($legacyId <= 0) {
                $skipped['content_categories']++;
                continue;
            }

            $title = mb_substr(trim(self::normalizeText((string)self::pick($row, ['contentcat_name', 'title'], 'Kategorie ' . $legacyId))), 0, 120);
            $desc = self::rewriteLegacyMedia(self::normalizeText((string)self::pick($row, ['contentcat_description', 'description'], '')));
            $order = (int)self::pick($row, ['contentcat_order', 'sorting'], 10);
            $minRole = self::mapLegacyRoleOrGuest((string)self::pick($row, ['contentcat_rights', 'min_role'], 'guest'));
            $rawSymbol = trim((string)self::pick($row, ['contentcat_symbol', 'teaser_image'], ''));
            $catImage = ($rawSymbol !== '' && strtolower(basename($rawSymbol)) !== 'blank.gif')
                ? self::buildMediaTargetPath('uploads/catimages', $rawSymbol)
                : '';

            $targetTypes = [];
            if ($this->multiTypeContentSchema) {
                foreach ($typeFlagMap as $col => $mncType) {
                    if ((int)($row[$col] ?? 0) === 1) {
                        $targetTypes[] = $mncType;
                    }
                }
                if ($targetTypes === []) {
                    $targetTypes = ['news'];
                }
            } else {
                $targetTypes = [self::mapContentType(self::pick($row, ['contentcat_type', 'content_type'], 'news'))];
            }

            foreach ($targetTypes as $type) {
                $mapKey = 'content_cat:' . $type;
                if ($this->getMappedId($mapKey, $legacyId) > 0 || (!$this->multiTypeContentSchema && $this->getMappedId('content_cat', $legacyId) > 0)) {
                    $skipped['content_categories']++;
                    continue;
                }

                $slug = $this->uniqueSlug('content_categories', $title, 'content_type', $type);
                $catPayload = [
                    'parent_id' => 0,
                    'content_type' => $type,
                    'slug' => $slug,
                    'title' => $title,
                    'description' => $desc,
                    'min_role' => $minRole,
                    'sorting' => $order,
                    'created_at' => time(),
                ];
                if ($catImage !== '' && $this->targetColumnExists('content_categories', 'teaser_image')) {
                    $catPayload['teaser_image'] = $catImage;
                }
                $newId = $this->targetDb->insert('content_categories', $catPayload);
                $this->saveMap($mapKey, $legacyId, $newId);
                if ($this->getMappedId('content_cat', $legacyId) === 0) {
                    $this->saveMap('content_cat', $legacyId, $newId);
                }
                $imported['content_categories']++;
            }
        }
    }

    /**
     * Importiert Unterkategorien (Themen) unter den jeweiligen Hauptkategorien (parent_id).
     *
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importContentThemes(string $table, array &$imported, array &$skipped): void
    {
        $rows = $this->fetchAllSource($table);
        foreach ($rows as $row) {
            $legacyId = (int)self::pick($row, ['contenttheme_id', 'id'], 0);
            $legacyCatId = (int)self::pick($row, ['contenttheme_catid', 'parent_id'], 0);
            if ($legacyId <= 0 || $legacyCatId <= 0) {
                $skipped['content_themes']++;
                continue;
            }

            $title = mb_substr(trim(self::normalizeText((string)self::pick($row, ['contenttheme_name', 'title'], 'Thema ' . $legacyId))), 0, 120);
            $createdAny = false;

            foreach (['news', 'article', 'download', 'link', 'page'] as $type) {
                $parentTargetId = $this->getMappedId('content_cat:' . $type, $legacyCatId);
                if ($parentTargetId <= 0) {
                    continue;
                }
                $mapKey = 'content_theme:' . $type;
                if ($this->getMappedId($mapKey, $legacyId) > 0) {
                    $skipped['content_themes']++;
                    $createdAny = true;
                    continue;
                }

                $parentRow = $this->targetDb->fetchOne(
                    'SELECT min_role FROM ' . $this->targetDb->table('content_categories') . ' WHERE id = ? LIMIT 1',
                    [$parentTargetId]
                );
                $slug = $this->uniqueSlug('content_categories', $title, 'content_type', $type);
                $newId = $this->targetDb->insert('content_categories', [
                    'parent_id' => $parentTargetId,
                    'content_type' => $type,
                    'slug' => $slug,
                    'title' => $title,
                    'description' => '',
                    'min_role' => (string)($parentRow['min_role'] ?? 'guest'),
                    'sorting' => 10,
                    'created_at' => time(),
                ]);
                $this->saveMap($mapKey, $legacyId, $newId);
                $imported['content_themes']++;
                $createdAny = true;
            }

            if (!$createdAny) {
                $skipped['content_themes']++;
            }
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importContents(string $table, array &$imported, array &$skipped): void
    {
        $rows = $this->fetchAllSource($table);
        foreach ($rows as $row) {
            $legacyId = (int)self::pick($row, ['content_id', 'id'], 0);
            if ($legacyId <= 0) {
                $skipped['contents']++;
                continue;
            }

            $rawType = self::pick($row, ['content_option', 'content_type'], 'news');
            $type = $this->multiTypeContentSchema
                ? self::mapMultiContentOption($rawType)
                : self::mapContentType($rawType);

            $title = mb_substr(trim(self::normalizeText((string)self::pick($row, ['content_title', 'title'], 'Beitrag ' . $legacyId))), 0, 200);
            $body = self::rewriteLegacyMedia(self::normalizeText((string)self::pick($row, ['content_text', 'body'], '')));
            $rawTeaser = trim(self::normalizeText((string)self::pick($row, ['content_teaser', 'teaser'], '')));
            $teaserImage = '';
            if ($rawTeaser !== '' && preg_match('/\.(?:jpg|jpeg|png|gif|webp|svg)$/i', $rawTeaser) === 1 && !str_contains($rawTeaser, "\n")) {
                $teaserImage = self::mapLegacyMediaUrl($rawTeaser);
                $teaser = '';
            } else {
                $teaser = self::rewriteLegacyMedia($rawTeaser);
            }
            if ($teaserImage === '') {
                $rawPicTeaser = trim((string)self::pick($row, ['content_picteaser', 'teaser_image'], ''));
                if ($rawPicTeaser !== '' && preg_match('/\.(?:jpg|jpeg|png|gif|webp|svg)$/i', $rawPicTeaser) === 1) {
                    $teaserImage = self::mapLegacyMediaUrl($rawPicTeaser);
                }
            }
            $legacyCatId = (int)self::pick($row, ['content_cat', 'category_id'], 0);
            $legacyThemeId = (int)self::pick($row, ['content_themeid'], 0);

            $catId = 0;
            if ($legacyThemeId > 0) {
                $catId = $this->getMappedId('content_theme:' . $type, $legacyThemeId);
            }
            if ($catId <= 0 && $legacyCatId > 0) {
                $catId = $this->getMappedId('content_cat:' . $type, $legacyCatId);
                if ($catId <= 0) {
                    $catId = $this->getMappedId('content_cat', $legacyCatId);
                }
            }

            $legacyAuthorId = (int)self::pick($row, ['content_autorid', 'author_id'], 0);
            $authorId = $legacyAuthorId > 0 ? $this->getMappedId('user', $legacyAuthorId) : 0;
            $authorName = mb_substr(trim(self::normalizeText((string)self::pick($row, ['content_autor', 'author_name'], 'Import'))), 0, 64);

            $statusVal = (int)self::pick($row, ['content_status'], 1);
            $status = ($statusVal === 1 || (string)self::pick($row, ['status'], '') === 'published') ? 'published' : 'draft';
            $minRole = self::mapLegacyRoleOrGuest((string)self::pick($row, ['content_rechte', 'min_role'], 'guest'));
            $ts = (int)self::pick($row, ['content_time', 'published_at', 'created_at'], time());
            if ($ts <= 0) {
                $ts = time();
            }

            // Verweise / Weblinks -> vereint in mnc_contents (content_type='link')
            if ($type === 'link') {
                if ($this->getMappedId('link', $legacyId) > 0) {
                    $skipped['links']++;
                    continue;
                }
                $linkUrl = Security::sanitizeUrl(trim((string)self::pick($row, ['content_altdat', 'external_url'], '')));
                if ($linkUrl === '') {
                    $linkUrl = 'https://example.org';
                }
                $linkSlug = $this->uniqueSlug('contents', $title, 'content_type', 'link');
                $newLinkId = $this->targetDb->insert('contents', [
                    'category_id' => $catId,
                    'content_type' => 'link',
                    'slug' => $linkSlug,
                    'title' => $title,
                    'teaser' => '',
                    'body' => $body !== '' ? $body : $teaser,
                    'teaser_image' => $teaserImage,
                    'external_url' => $linkUrl,
                    'author_id' => $authorId,
                    'author_name' => $authorName !== '' ? $authorName : 'Import',
                    'min_role' => $minRole,
                    'status' => $status,
                    'allow_comments' => (int)self::pick($row, ['content_comment_status', 'allow_comments'], 1) === 1 ? 1 : 0,
                    'views_count' => max(0, (int)self::pick($row, ['content_views', 'clicks_count'], 0)),
                    'published_at' => $ts,
                    'updated_at' => $ts,
                    'created_at' => $ts,
                ]);
                $this->saveMap('link', $legacyId, $newLinkId);
                $imported['links']++;
                continue;
            }

            if ($this->getMappedId('content', $legacyId) > 0) {
                $skipped['contents']++;
                continue;
            }

            $slug = $this->uniqueSlug('contents', $title, 'content_type', $type);
            $rawAltdat = trim(self::normalizeText((string)self::pick($row, ['content_altdat', 'external_url'], '')));
            $externalUrl = '';
            $downloadFile = '';
            $sourceText = '';
            if ($type === 'download') {
                if (preg_match('#^https?://#i', $rawAltdat) === 1) {
                    $externalUrl = Security::sanitizeUrl($rawAltdat, false);
                } elseif ($rawAltdat !== '') {
                    $cleanDlName = basename(str_replace('\\', '/', $rawAltdat));
                    if ($cleanDlName !== '' && $cleanDlName !== '.' && $cleanDlName !== '..') {
                        $downloadFile = 'uploads/downloads/' . $cleanDlName;
                    }
                }
            } elseif ($rawAltdat !== '') {
                $sourceText = $rawAltdat;
            }
            $rawDlSizeKb = max(0, (int)self::pick($row, ['content_filesize', 'download_size'], 0));
            $dlSizeBytes = $type === 'download' && isset($row['content_filesize'])
                ? ($rawDlSizeKb * 1024)
                : $rawDlSizeKb;
            $contentPayload = [
                'category_id' => $catId,
                'content_type' => $type,
                'slug' => $slug,
                'title' => $title,
                'teaser' => $teaser,
                'body' => $body,
                'teaser_image' => $teaserImage,
                'download_file' => $downloadFile,
                'external_url' => $externalUrl,
                'download_size' => $dlSizeBytes,
                'author_id' => $authorId,
                'author_name' => $authorName !== '' ? $authorName : 'Import',
                'min_role' => $minRole,
                'status' => $status,
                'allow_comments' => (int)self::pick($row, ['content_comment_status', 'allow_comments'], 1) === 1 ? 1 : 0,
                'views_count' => max(0, (int)self::pick($row, ['content_views', 'views_count'], 0)),
                'downloads_count' => $type === 'download'
                    ? max(0, (int)self::pick($row, ['content_downloads', 'downloads_count', 'content_views'], 0))
                    : max(0, (int)self::pick($row, ['content_downloads', 'downloads_count'], 0)),
                'published_at' => $ts,
                'updated_at' => $ts,
                'created_at' => $ts,
            ];
            if ($sourceText !== '' && $this->targetColumnExists('contents', 'source_text')) {
                $contentPayload['source_text'] = $sourceText;
            }
            $newId = $this->targetDb->insert('contents', $contentPayload);
            $this->saveMap('content', $legacyId, $newId);
            $imported['contents']++;
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importFaqCategories(string $table, array &$imported, array &$skipped): void
    {
        foreach ($this->fetchAllSource($table) as $row) {
            $legacyId = (int)self::pick($row, ['faqcat_id', 'id'], 0);
            if ($legacyId <= 0 || $this->getMappedId('faq_cat', $legacyId) > 0) {
                $skipped['faq_categories']++;
                continue;
            }
            $title = mb_substr(trim(self::normalizeText((string)self::pick($row, ['faqcat_title', 'title'], 'FAQ ' . $legacyId))), 0, 140);
            $newId = $this->targetDb->insert('faq_categories', [
                'title' => $title !== '' ? $title : 'Allgemein',
                'description' => mb_substr(trim(self::normalizeText((string)self::pick($row, ['faqcat_description', 'description'], ''))), 0, 255),
                'min_role' => self::mapLegacyRoleOrGuest((string)self::pick($row, ['faqcat_right', 'min_role'], 'guest')),
                'sorting' => (int)self::pick($row, ['faqcat_order', 'sorting'], 0),
            ]);
            $this->saveMap('faq_cat', $legacyId, $newId);
            $imported['faq_categories']++;
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importFaqs(string $table, array &$imported, array &$skipped): void
    {
        foreach ($this->fetchAllSource($table) as $row) {
            $legacyId = (int)self::pick($row, ['faq_id', 'id'], 0);
            if ($legacyId <= 0 || $this->getMappedId('faq', $legacyId) > 0) {
                $skipped['faqs']++;
                continue;
            }
            $legacyCatId = (int)self::pick($row, ['faq_catid', 'category_id'], 0);
            $catId = $legacyCatId > 0 ? $this->getMappedId('faq_cat', $legacyCatId) : 0;
            $qTitle = trim(self::normalizeText((string)self::pick($row, ['faq_title', 'question'], '')));
            $qSub = trim(self::normalizeText((string)self::pick($row, ['faq_question', 'subtitle'], '')));
            if ($qTitle === '' && $qSub !== '') {
                $qTitle = $qSub;
                $qSub = '';
            }
            $answer = trim(self::rewriteLegacyMedia(self::normalizeText((string)self::pick($row, ['faq_answer', 'answer'], ''))));
            $ansLow = strtolower($answer);
            if ($ansLow === '{faq_incl_01}') {
                $answer = '{mnc_faq_bbcode_standard}';
                $qSub = '';
            } elseif ($ansLow === '{faq_incl_02}') {
                $answer = '{mnc_faq_bbcode_extended}';
                $qSub = '';
            } elseif ($ansLow === '{faq_incl_03}') {
                $answer = '{mnc_faq_bbcode_videos}';
                $qSub = '';
            }
            if ($qTitle === '' || $answer === '' || $catId <= 0) {
                $skipped['faqs']++;
                continue;
            }
            $ts = (int)self::pick($row, ['faq_time', 'created_at'], time());
            $payload = [
                'category_id' => $catId,
                'question' => mb_substr($qTitle, 0, 255),
                'answer' => $answer,
                'min_role' => 'guest',
                'is_active' => 1,
                'sorting' => (int)self::pick($row, ['faq_order', 'sorting'], 0),
                'created_at' => $ts > 0 ? $ts : time(),
            ];
            if ($this->targetColumnExists('faqs', 'subtitle')) {
                $payload['subtitle'] = mb_substr($qSub, 0, 255);
            }
            $newId = $this->targetDb->insert('faqs', $payload);
            $this->saveMap('faq', $legacyId, $newId);
            $imported['faqs']++;
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importForumRanks(string $table, array &$imported, array &$skipped): void
    {
        foreach ($this->fetchAllSource($table) as $row) {
            $legacyId = (int)self::pick($row, ['forumrank_id', 'id'], 0);
            if ($legacyId <= 0 || $this->getMappedId('forum_rank', $legacyId) > 0) {
                $skipped['forum_ranks']++;
                continue;
            }
            $rawTitle = trim(self::normalizeText((string)self::pick($row, ['forumrank_title', 'title'], '')));
            $rankImg = '';
            if (preg_match('/<img[^>]+src=["\']?([^"\'\s>]+)["\']?/i', $rawTitle, $rm) === 1) {
                $rankImg = self::buildMediaTargetPath('uploads/ranks', $rm[1]);
                $rawTitle = trim(strip_tags(str_replace(['<br />', '<br/>', '<br>'], ' ', $rawTitle)));
            }
            if ($rankImg === '') {
                $rankImg = self::buildMediaTargetPath('uploads/ranks', (string)self::pick($row, ['forumrank_img', 'image_path'], ''));
            }
            $title = mb_substr(trim((string)preg_replace('/\s+/', ' ', $rawTitle)), 0, 64);
            if ($title === '') {
                $skipped['forum_ranks']++;
                continue;
            }
            $rankPayload = [
                'title' => $title,
                'min_posts' => max(0, (int)self::pick($row, ['forumrank_post', 'min_posts'], 0)),
                'badge_color' => '147a42',
                'sorting' => $legacyId,
            ];
            if ($rankImg !== '' && $this->targetColumnExists('forum_ranks', 'image_path')) {
                $rankPayload['image_path'] = $rankImg;
            }
            $newId = $this->targetDb->insert('forum_ranks', $rankPayload);
            $this->saveMap('forum_rank', $legacyId, $newId);
            $imported['forum_ranks']++;
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importForumPrefixes(string $table, array &$imported, array &$skipped): void
    {
        foreach ($this->fetchAllSource($table) as $row) {
            $legacyId = (int)self::pick($row, ['id'], 0);
            if ($legacyId <= 0 || $this->getMappedId('forum_prefix', $legacyId) > 0) {
                $skipped['forum_prefixes']++;
                continue;
            }
            $label = mb_substr(trim(self::normalizeText((string)self::pick($row, ['praefix', 'label'], ''))), 0, 48);
            if ($label === '') {
                $skipped['forum_prefixes']++;
                continue;
            }
            $rawCol = ltrim(trim((string)self::pick($row, ['color', 'color_hex'], '147a42')), '#');
            $hex = preg_match('/^[0-9a-f]{6}$/i', $rawCol) === 1 ? strtolower($rawCol) : '147a42';
            $newId = $this->targetDb->insert('forum_prefixes', [
                'board_id' => 0,
                'label' => $label,
                'color_hex' => $hex,
                'sorting' => $legacyId,
            ]);
            $this->saveMap('forum_prefix', $legacyId, $newId);
            $imported['forum_prefixes']++;
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importComments(string $table, array &$imported, array &$skipped): void
    {
        $rows = $this->fetchAllSource($table);
        foreach ($rows as $row) {
            $legacyId = (int)self::pick($row, ['comment_id', 'id'], 0);
            if ($legacyId <= 0 || $this->getMappedId('comment', $legacyId) > 0) {
                $skipped['comments']++;
                continue;
            }

            $catTag = strtolower(trim((string)self::pick($row, ['comment_cat'], 'cont')));
            $legacySubId = (int)self::pick($row, ['comment_subid', 'target_id'], 0);
            $scope = 'content';
            $targetId = 0;

            if ($catTag === 'gb') {
                $scope = 'guestbook';
                $targetId = $legacySubId > 0 ? $this->getMappedId('guestbook', $legacySubId) : 0;
            } elseif ($catTag === 'vote') {
                $scope = 'poll';
                $targetId = $legacySubId > 0 ? $this->getMappedId('poll', $legacySubId) : 0;
            } else {
                $targetId = $legacySubId > 0 ? $this->getMappedId('content', $legacySubId) : 0;
            }

            if ($targetId <= 0) {
                $skipped['comments']++;
                continue;
            }

            $body = trim(self::rewriteLegacyMedia(self::normalizeText((string)self::pick($row, ['comment_text', 'body'], ''))));
            if ($body === '') {
                $skipped['comments']++;
                continue;
            }

            $legacyAuthorId = (int)self::pick($row, ['comment_userid', 'author_id'], 0);
            $authorId = $legacyAuthorId > 0 ? $this->getMappedId('user', $legacyAuthorId) : 0;
            $authorName = mb_substr(trim(self::normalizeText((string)self::pick($row, ['comment_autor', 'author_name'], 'Gast'))), 0, 64);
            $ts = (int)self::pick($row, ['comment_time', 'created_at'], time());
            if ($ts <= 0) {
                $ts = time();
            }

            $newId = $this->targetDb->insert('comments', [
                'scope' => $scope,
                'target_id' => $targetId,
                'author_id' => $authorId,
                'author_name' => $authorName !== '' ? $authorName : 'Gast',
                'ip_hash' => hash('sha256', (string)self::pick($row, ['comment_ip', 'ip_hash'], '')),
                'body' => $body,
                'status' => 'approved',
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);
            $this->saveMap('comment', $legacyId, $newId);
            $imported['comments']++;
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importForumBoards(string $table, array &$imported, array &$skipped): void
    {
        $rows = $this->fetchAllSource($table);
        $pendingParents = [];

        foreach ($rows as $row) {
            $legacyId = (int)self::pick($row, ['forumcat_id', 'id'], 0);
            if ($legacyId <= 0 || $this->getMappedId('forum_board', $legacyId) > 0) {
                $skipped['forum_boards']++;
                continue;
            }

            $title = mb_substr(trim(self::normalizeText((string)self::pick($row, ['forumcat_name', 'title'], 'Forum ' . $legacyId))), 0, 120);
            $legacyParent = (int)self::pick($row, ['forumcat_subcat', 'parent_id'], 0);
            $isCat = (int)self::pick($row, ['is_category'], $legacyParent === 0 ? 1 : 0) === 1 ? 1 : 0;
            $slug = $this->uniqueSlug('forum_boards', $title);

            $minRead = self::mapLegacyRoleOrGuest((string)self::pick($row, ['forumcat_rrights', 'min_role_read'], 'guest'));
            $minPost = self::mapLegacyRoleOrGuest((string)self::pick($row, ['forumcat_wrights', 'min_role_post'], 'user'));
            if ($minPost === 'guest') {
                $minPost = 'user';
            }

            $boardPayload = [
                'parent_id' => 0,
                'is_category' => $isCat,
                'slug' => $slug,
                'title' => $title,
                'description' => mb_substr(trim(self::normalizeText((string)self::pick($row, ['forumcat_description', 'description'], ''))), 0, 255),
                'min_role_read' => $minRead,
                'min_role_post' => $minPost,
                'is_locked' => (int)self::pick($row, ['forumcat_status'], 1) === 0 ? 1 : 0,
                'sorting' => (int)self::pick($row, ['forumcat_order', 'sorting'], 10),
            ];
            $boardTeaser = self::buildMediaTargetPath('uploads/catimages/forum', (string)self::pick($row, ['forumcat_picteaser', 'teaser_image'], ''));
            if ($boardTeaser !== '' && $this->targetColumnExists('forum_boards', 'teaser_image')) {
                $boardPayload['teaser_image'] = $boardTeaser;
            }
            $rawMods = trim((string)self::pick($row, ['forumcat_mods'], ''));
            if ($rawMods !== '' && $this->targetColumnExists('forum_boards', 'settings_json')) {
                $modIds = [];
                foreach (preg_split('/[^0-9]+/', $rawMods) ?: [] as $legacyUid) {
                    $lu = (int)$legacyUid;
                    if ($lu > 0) {
                        $mappedU = $this->getMappedId('user', $lu);
                        if ($mappedU > 0) {
                            $modIds[] = $mappedU;
                        }
                    }
                }
                if ($modIds !== []) {
                    $boardPayload['settings_json'] = (string)json_encode(['moderator_ids' => array_values(array_unique($modIds))], JSON_UNESCAPED_UNICODE);
                }
            }
            $newId = $this->targetDb->insert('forum_boards', $boardPayload);
            $this->saveMap('forum_board', $legacyId, $newId);
            if ($legacyParent > 0) {
                $pendingParents[$newId] = $legacyParent;
            }
            $imported['forum_boards']++;
        }

        foreach ($pendingParents as $targetBoardId => $legacyParentId) {
            $mappedParent = $this->getMappedId('forum_board', $legacyParentId);
            if ($mappedParent > 0) {
                $this->targetDb->update('forum_boards', ['parent_id' => $mappedParent, 'is_category' => 0], ['id' => $targetBoardId]);
            }
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importForumTopics(string $table, array &$imported, array &$skipped): void
    {
        $prefixByLabel = [];
        foreach ($this->targetDb->fetchAll('SELECT id, label FROM ' . $this->targetDb->table('forum_prefixes')) as $pr) {
            $prefixByLabel[mb_strtolower(trim((string)$pr['label']))] = (int)$pr['id'];
        }

        $rows = $this->fetchAllSource($table);
        foreach ($rows as $row) {
            $legacyId = (int)self::pick($row, ['forumthread_id', 'id'], 0);
            if ($legacyId <= 0 || $this->getMappedId('forum_topic', $legacyId) > 0) {
                $skipped['forum_topics']++;
                continue;
            }

            $legacyBoard = (int)self::pick($row, ['forumthread_catid', 'board_id'], 0);
            $boardId = $this->getMappedId('forum_board', $legacyBoard);
            if ($boardId <= 0) {
                $skipped['forum_topics']++;
                continue;
            }

            $title = mb_substr(trim(self::normalizeText((string)self::pick($row, ['forumthread_title', 'title'], 'Thema #' . $legacyId))), 0, 200);
            $legacyAuthor = (int)self::pick($row, ['forumthread_autorid', 'author_id'], 0);
            $authorId = $legacyAuthor > 0 ? $this->getMappedId('user', $legacyAuthor) : 0;
            $authorName = mb_substr(trim(self::normalizeText((string)self::pick($row, ['forumthread_autor', 'author_name'], 'Mitglied'))), 0, 64);
            $ts = (int)self::pick($row, ['forumthread_time', 'forumthread_lastreply_time', 'created_at'], time());
            if ($ts <= 0) {
                $ts = time();
            }

            $hasTopCol = array_key_exists('forumthread_top', $row) || array_key_exists('is_pinned', $row);
            $rawStatus = (int)self::pick($row, ['forumthread_status'], 1);
            if ($hasTopCol) {
                $isPinned = (int)self::pick($row, ['forumthread_top', 'is_pinned'], 0) === 1 ? 1 : 0;
                $isLocked = $rawStatus === 2 ? 1 : ((int)self::pick($row, ['is_locked'], 0) === 1 ? 1 : 0);
            } else {
                // Klassische Status-Codierung: 0=geschlossen, 1=offen, 2=angepinnt, 3=angepinnt+geschlossen
                $isPinned = in_array($rawStatus, [2, 3], true) ? 1 : 0;
                $isLocked = in_array($rawStatus, [0, 3], true) ? 1 : 0;
            }

            $rawPref = mb_strtolower(trim(self::normalizeText((string)self::pick($row, ['forumthread_praefix'], ''))));
            $prefixId = ($rawPref !== '' && isset($prefixByLabel[$rawPref])) ? $prefixByLabel[$rawPref] : 0;

            $payload = [
                'board_id' => $boardId,
                'prefix_id' => $prefixId,
                'title' => $title,
                'author_id' => $authorId,
                'author_name' => $authorName !== '' ? $authorName : 'Mitglied',
                'is_pinned' => $isPinned,
                'is_locked' => $isLocked,
                'views_count' => max(0, (int)self::pick($row, ['forumthread_viewcount', 'views_count'], 0)),
                'replies_count' => 0,
                'last_post_at' => $ts,
                'created_at' => $ts,
            ];
            if ($this->targetColumnExists('forum_topics', 'is_solved') && (int)self::pick($row, ['forumthread_finish'], 0) === 1) {
                $payload['is_solved'] = 1;
            }

            $newId = $this->targetDb->insert('forum_topics', $payload);
            $this->saveMap('forum_topic', $legacyId, $newId);
            $imported['forum_topics']++;
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importForumPosts(string $table, array &$imported, array &$skipped): void
    {
        $rows = $this->fetchAllSource($table);
        foreach ($rows as $row) {
            $legacyId = (int)self::pick($row, ['forumpost_id', 'id'], 0);
            if ($legacyId <= 0 || $this->getMappedId('forum_post', $legacyId) > 0) {
                $skipped['forum_posts']++;
                continue;
            }

            $legacyTopic = (int)self::pick($row, ['forumpost_threadid', 'topic_id'], 0);
            $topicId = $this->getMappedId('forum_topic', $legacyTopic);
            if ($topicId <= 0) {
                $skipped['forum_posts']++;
                continue;
            }

            $boardId = (int)$this->targetDb->fetchValue('SELECT board_id FROM ' . $this->targetDb->table('forum_topics') . ' WHERE id = ? LIMIT 1', [$topicId]);
            $body = trim(self::rewriteLegacyMedia(self::normalizeText((string)self::pick($row, ['forumpost_text', 'body'], ''))));
            if ($body === '' || $boardId <= 0) {
                $skipped['forum_posts']++;
                continue;
            }

            $legacyAuthor = (int)self::pick($row, ['forumpost_autorid', 'author_id'], 0);
            $authorId = $legacyAuthor > 0 ? $this->getMappedId('user', $legacyAuthor) : 0;
            $authorName = mb_substr(trim(self::normalizeText((string)self::pick($row, ['forumpost_autor', 'author_name'], 'Mitglied'))), 0, 64);
            $ts = (int)self::pick($row, ['forumpost_time', 'created_at'], time());
            if ($ts <= 0) {
                $ts = time();
            }

            $newId = $this->targetDb->insert('forum_posts', [
                'topic_id' => $topicId,
                'board_id' => $boardId,
                'author_id' => $authorId,
                'author_name' => $authorName !== '' ? $authorName : 'Mitglied',
                'ip_hash' => hash('sha256', (string)self::pick($row, ['forumpost_ipaddr', 'forumpost_ip', 'ip_hash'], '')),
                'body' => $body,
                'created_at' => $ts,
            ]);
            $this->saveMap('forum_post', $legacyId, $newId);
            $imported['forum_posts']++;
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importForumNotices(string $table, array &$imported, array &$skipped): void
    {
        if (!$this->targetTableExists('forum_notices')) {
            return;
        }
        $rows = $this->fetchAllSource($table);
        foreach ($rows as $row) {
            $legacyId = (int)self::pick($row, ['foruminfo_id', 'id'], 0);
            if ($legacyId <= 0 || $this->getMappedId('forum_notice', $legacyId) > 0) {
                $skipped['forum_notices']++;
                continue;
            }

            $title = mb_substr(trim(self::normalizeText((string)self::pick($row, ['foruminfo_title', 'title'], ''))), 0, 180);
            if ($title === '') {
                $skipped['forum_notices']++;
                continue;
            }

            $rawUrl = trim((string)self::pick($row, ['foruminfo_url', 'target_url'], ''));
            $targetUrl = '';
            if ($rawUrl !== '') {
                if (preg_match('/[?&]path=faq\b/i', $rawUrl) === 1) {
                    $ansId = 0;
                    $catId = 0;
                    if (preg_match('/[?&]answer=(\d+)/i', $rawUrl, $am) === 1) {
                        $ansId = $this->getMappedId('faq', (int)$am[1]);
                    }
                    if ($ansId > 0) {
                        $catId = (int)$this->targetDb->fetchValue(
                            'SELECT category_id FROM ' . $this->targetDb->table('faqs') . ' WHERE id = ? LIMIT 1',
                            [$ansId]
                        );
                    }
                    if ($catId <= 0 && preg_match('/[?&]catid=(\d+)/i', $rawUrl, $cm) === 1) {
                        $catId = $this->getMappedId('faq_cat', (int)$cm[1]);
                    }
                    $targetUrl = 'index.php?route=faq'
                        . ($catId > 0 ? '&cat=' . $catId : '')
                        . ($ansId > 0 ? '&id=' . $ansId : '');
                } elseif (preg_match('/^(?:index\.php\?|https?:\/\/)/i', $rawUrl) === 1) {
                    $targetUrl = mb_substr($rawUrl, 0, 255);
                }
            }

            $rawBody = trim(self::rewriteLegacyMedia(self::normalizeText((string)self::pick($row, ['foruminfo_text', 'body'], ''))));
            $body = $targetUrl !== '' ? '' : $rawBody;

            $boardId = 0;
            $rawCats = trim((string)self::pick($row, ['foruminfo_catids', 'board_id'], '0'));
            if (ctype_digit($rawCats) && (int)$rawCats > 0) {
                $mappedBoard = $this->getMappedId('forum_board', (int)$rawCats);
                if ($mappedBoard > 0) {
                    $boardId = $mappedBoard;
                }
            }

            $ts = max(1, (int)self::pick($row, ['foruminfo_time', 'created_at'], time()));
            $endsAt = max(0, (int)self::pick($row, ['foruminfo_expire', 'ends_at'], 0));
            $showIdx = (int)self::pick($row, ['foruminfo_front', 'show_on_index'], 0) === 1 ? 1 : 0;

            $payload = [
                'board_id' => $boardId,
                'title' => $title,
                'body' => $body,
                'style_type' => 'info',
                'is_active' => 1,
                'starts_at' => 0,
                'ends_at' => $endsAt,
                'created_at' => $ts,
            ];
            if ($this->targetColumnExists('forum_notices', 'target_url')) {
                $payload['target_url'] = $targetUrl;
            }
            if ($this->targetColumnExists('forum_notices', 'show_on_index')) {
                $payload['show_on_index'] = $showIdx;
            }

            $newId = $this->targetDb->insert('forum_notices', $payload);
            $this->saveMap('forum_notice', $legacyId, $newId);
            $imported['forum_notices']++;
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importGuestbook(string $table, array &$imported, array &$skipped): void
    {
        $rows = $this->fetchAllSource($table);
        foreach ($rows as $row) {
            $legacyId = (int)self::pick($row, ['gbook_id', 'id'], 0);
            if ($legacyId <= 0 || $this->getMappedId('guestbook', $legacyId) > 0) {
                $skipped['guestbook']++;
                continue;
            }

            $body = trim(self::rewriteLegacyMedia(self::normalizeText((string)self::pick($row, ['gbook_text', 'body'], ''))));
            if ($body === '') {
                $skipped['guestbook']++;
                continue;
            }

            $gbTitle = trim(self::normalizeText((string)self::pick($row, ['gbook_title'], '')));
            if ($gbTitle !== '' && !str_starts_with($body, '[gbtitle]')) {
                $body = '[gbtitle]' . mb_substr($gbTitle, 0, 120) . "[/gbtitle]\n" . $body;
            }

            $legacyAuthor = (int)self::pick($row, ['gbook_userid', 'author_id'], 0);
            $authorId = $legacyAuthor > 0 ? $this->getMappedId('user', $legacyAuthor) : 0;
            $authorName = mb_substr(trim(self::normalizeText((string)self::pick($row, ['gbook_autor', 'author_name'], 'Gast'))), 0, 64);
            $ts = (int)self::pick($row, ['gbook_time', 'created_at'], time());
            if ($ts <= 0) {
                $ts = time();
            }
            $activeFlag = (int)self::pick($row, ['gbook_activate'], 1);

            $newId = $this->targetDb->insert('guestbook_entries', [
                'author_id' => $authorId,
                'author_name' => $authorName !== '' ? $authorName : 'Gast',
                'author_email' => mb_substr(trim((string)self::pick($row, ['gbook_email', 'author_email'], '')), 0, 160),
                'homepage' => mb_substr(Security::sanitizeUrl(trim((string)self::pick($row, ['gbook_hpage', 'homepage'], ''))), 0, 255),
                'ip_hash' => hash('sha256', (string)self::pick($row, ['gbook_ip', 'ip_hash'], '')),
                'body' => $body,
                'admin_reply' => self::rewriteLegacyMedia(self::normalizeText((string)self::pick($row, ['gbook_comment', 'admin_reply'], ''))),
                'status' => $activeFlag === 1 ? 'approved' : 'pending',
                'created_at' => $ts,
            ]);
            $this->saveMap('guestbook', $legacyId, $newId);
            $imported['guestbook']++;
        }
    }

    /**
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importPolls(string $pollsTable, ?string $optionsTable, array &$imported, array &$skipped): void
    {
        foreach ($this->fetchAllSource($pollsTable) as $row) {
            $legacyId = (int)self::pick($row, ['votetheme_id', 'id'], 0);
            if ($legacyId <= 0 || $this->getMappedId('poll', $legacyId) > 0) {
                $skipped['polls']++;
                continue;
            }
            $question = mb_substr(trim(self::normalizeText((string)self::pick($row, ['votetheme_title', 'question'], ''))), 0, 255);
            if ($question === '') {
                $skipped['polls']++;
                continue;
            }
            $ts = (int)self::pick($row, ['votetheme_time', 'created_at'], time());
            $newId = $this->targetDb->insert('polls', [
                'question' => $question,
                'allow_multiple' => (int)self::pick($row, ['votetheme_multianswer', 'allow_multiple'], 0) === 1 ? 1 : 0,
                'min_role' => self::mapLegacyRoleOrGuest((string)self::pick($row, ['votetheme_rights', 'min_role'], 'guest')),
                'is_active' => (int)self::pick($row, ['votetheme_status', 'is_active'], 1) === 1 ? 1 : 0,
                'ends_at' => max(0, (int)self::pick($row, ['votetheme_expire', 'ends_at'], 0)),
                'created_at' => $ts > 0 ? $ts : time(),
            ]);
            $this->saveMap('poll', $legacyId, $newId);
            $imported['polls']++;
        }

        if ($optionsTable !== null) {
            foreach ($this->fetchAllSource($optionsTable) as $opt) {
                $legacyOptId = (int)self::pick($opt, ['vote_id', 'id'], 0);
                if ($legacyOptId <= 0 || $this->getMappedId('poll_opt', $legacyOptId) > 0) {
                    $skipped['poll_options']++;
                    continue;
                }
                $legacyPollId = (int)self::pick($opt, ['vote_themeid', 'poll_id'], 0);
                $pollId = $legacyPollId > 0 ? $this->getMappedId('poll', $legacyPollId) : 0;
                $label = mb_substr(trim(self::normalizeText((string)self::pick($opt, ['vote_text', 'label'], ''))), 0, 160);
                if ($pollId <= 0 || $label === '') {
                    $skipped['poll_options']++;
                    continue;
                }
                $newOptId = $this->targetDb->insert('poll_options', [
                    'poll_id' => $pollId,
                    'label' => $label,
                    'votes_count' => max(0, (int)self::pick($opt, ['vote_counter', 'votes_count'], 0)),
                    'sorting' => (int)self::pick($opt, ['vote_order', 'sorting'], 1),
                ]);
                $this->saveMap('poll_opt', $legacyOptId, $newOptId);
                $imported['poll_options']++;
            }
        }
    }

    private function recalculateForumCounters(): void
    {
        $topics = $this->targetDb->fetchAll('SELECT id, created_at FROM ' . $this->targetDb->table('forum_topics'));
        foreach ($topics as $t) {
            $tid = (int)$t['id'];
            $pCount = (int)$this->targetDb->fetchValue('SELECT COUNT(*) FROM ' . $this->targetDb->table('forum_posts') . ' WHERE topic_id = ?', [$tid]);
            $first = $this->targetDb->fetchOne('SELECT created_at FROM ' . $this->targetDb->table('forum_posts') . ' WHERE topic_id = ? ORDER BY created_at ASC, id ASC LIMIT 1', [$tid]);
            $last = $this->targetDb->fetchOne('SELECT id, author_id, author_name, created_at FROM ' . $this->targetDb->table('forum_posts') . ' WHERE topic_id = ? ORDER BY created_at DESC, id DESC LIMIT 1', [$tid]);
            $update = [
                'replies_count' => max(0, $pCount - 1),
                'last_post_id' => (int)($last['id'] ?? 0),
                'last_post_author_id' => (int)($last['author_id'] ?? 0),
                'last_post_author_name' => (string)($last['author_name'] ?? ''),
                'last_post_at' => (int)($last['created_at'] ?? 0),
            ];
            if ($first !== null && (int)$first['created_at'] > 0 && ((int)$t['created_at'] <= 0 || (int)$first['created_at'] < (int)$t['created_at'])) {
                $update['created_at'] = (int)$first['created_at'];
            }
            $this->targetDb->update('forum_topics', $update, ['id' => $tid]);
        }

        $boards = $this->targetDb->fetchAll('SELECT id FROM ' . $this->targetDb->table('forum_boards'));
        foreach ($boards as $b) {
            $bid = (int)$b['id'];
            $tCount = (int)$this->targetDb->fetchValue('SELECT COUNT(*) FROM ' . $this->targetDb->table('forum_topics') . ' WHERE board_id = ?', [$bid]);
            $pCount = (int)$this->targetDb->fetchValue('SELECT COUNT(*) FROM ' . $this->targetDb->table('forum_posts') . ' WHERE board_id = ?', [$bid]);
            $last = $this->targetDb->fetchOne('SELECT id, created_at FROM ' . $this->targetDb->table('forum_posts') . ' WHERE board_id = ? ORDER BY created_at DESC, id DESC LIMIT 1', [$bid]);
            $this->targetDb->update('forum_boards', [
                'topics_count' => $tCount,
                'posts_count' => $pCount,
                'last_post_id' => (int)($last['id'] ?? 0),
                'last_post_at' => (int)($last['created_at'] ?? 0),
            ], ['id' => $bid]);
        }
    }

    /** @var array<string, array<string, bool>> */
    private array $targetColCache = [];

    public function targetTableExists(string $baseTable): bool
    {
        $full = trim($this->targetDb->table($baseTable), '`');
        $drv = (string)$this->targetDb->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($drv === 'sqlite') {
            $val = $this->targetDb->fetchValue("SELECT name FROM sqlite_master WHERE type = 'table' AND name = ? LIMIT 1", [$full]);
            return $val !== null && $val !== false;
        }
        $val = $this->targetDb->fetchValue(
            'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1',
            [$full]
        );
        return $val !== null && $val !== false;
    }

    public function targetColumnExists(string $baseTable, string $col): bool
    {
        if (!isset($this->targetColCache[$baseTable])) {
            $cols = [];
            $full = $this->targetDb->table($baseTable);
            $drv = (string)$this->targetDb->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($drv === 'sqlite') {
                foreach ($this->targetDb->fetchAll('PRAGMA table_info(' . $full . ')') as $r) {
                    $cols[(string)($r['name'] ?? '')] = true;
                }
            } else {
                foreach ($this->targetDb->fetchAll('SHOW COLUMNS FROM ' . $full) as $r) {
                    $cols[(string)($r['Field'] ?? '')] = true;
                }
            }
            $this->targetColCache[$baseTable] = $cols;
        }
        return !empty($this->targetColCache[$baseTable][$col]);
    }

    /** @param list<string> $candidates */
    private function resolveSourceTable(array $candidates): ?string
    {
        foreach ($candidates as $suffix) {
            $name = $this->prefix . $suffix;
            if ($this->sourceTableExists($name)) {
                return $name;
            }
        }
        return null;
    }

    private function sourceTableExists(string $tableName): bool
    {
        if ($this->sourceDriver === 'sqlite') {
            $stmt = $this->sourcePdo->prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = ? LIMIT 1");
            $stmt->execute([$tableName]);
            return $stmt->fetchColumn() !== false;
        }
        $stmt = $this->sourcePdo->prepare(
            'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
        );
        $stmt->execute([$tableName]);
        return $stmt->fetchColumn() !== false;
    }

    /** @return list<array<string, mixed>> */
    private function fetchAllSource(string $tableName): array
    {
        $stmt = $this->sourcePdo->query('SELECT * FROM `' . $tableName . '`');
        return $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function getMappedId(string $entityType, int $legacyId): int
    {
        $val = $this->targetDb->fetchValue(
            'SELECT target_id FROM ' . $this->targetDb->table('plug_import_map') . ' WHERE entity_type = ? AND legacy_id = ? LIMIT 1',
            [$entityType, $legacyId]
        );
        return $val !== null ? (int)$val : 0;
    }

    public function saveMap(string $entityType, int $legacyId, int $targetId): void
    {
        $this->targetDb->insert('plug_import_map', [
            'entity_type' => $entityType,
            'legacy_id' => $legacyId,
            'target_id' => $targetId,
            'imported_at' => time(),
        ]);
    }

    private function uniqueSlug(string $table, string $title, ?string $scopeCol = null, ?string $scopeVal = null): string
    {
        $base = strtolower($title);
        $base = str_replace(['ä', 'ö', 'ü', 'ß'], ['ae', 'oe', 'ue', 'ss'], $base);
        $base = trim((string)preg_replace('/[^a-z0-9]+/', '-', $base), '-');
        if ($base === '') {
            $base = 'import';
        }
        $base = substr($base, 0, 90);
        $slug = $base;
        $i = 2;

        while (true) {
            if ($scopeCol !== null && $scopeVal !== null) {
                $exists = $this->targetDb->fetchValue(
                    'SELECT id FROM ' . $this->targetDb->table($table) . " WHERE {$scopeCol} = ? AND slug = ? LIMIT 1",
                    [$scopeVal, $slug]
                );
            } else {
                $exists = $this->targetDb->fetchValue(
                    'SELECT id FROM ' . $this->targetDb->table($table) . ' WHERE slug = ? LIMIT 1',
                    [$slug]
                );
            }
            if ($exists === null) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string> $keys
     */
    private static function pick(array $row, array $keys, mixed $default = null): mixed
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $row) && $row[$k] !== null) {
                return $row[$k];
            }
        }
        return $default;
    }

    public static function normalizeText(string $raw): string
    {
        if ($raw === '' || mb_check_encoding($raw, 'UTF-8')) {
            return $raw;
        }
        $converted = @mb_convert_encoding($raw, 'UTF-8', 'Windows-1252,ISO-8859-1');
        return is_string($converted) ? $converted : $raw;
    }

    public static function mapLegacyRole(string $raw): string
    {
        return match (strtolower(trim($raw))) {
            'mainadmin', 'superadmin' => 'mainadmin',
            'admin', 'administrator' => 'admin',
            'supermod', 'smod', 'ous1' => 'supermod',
            'mod', 'moderator' => 'mod',
            'vip', 'ous2' => 'vip',
            'member', 'clanmember' => 'member',
            'junior', 'trial', 'ous3' => 'junior',
            'banned', 'ban' => 'banned',
            default => 'user',
        };
    }

    public static function mapLegacyRoleOrGuest(string $raw): string
    {
        $v = strtolower(trim($raw));
        if ($v === '' || $v === 'guest' || $v === 'all') {
            return 'guest';
        }
        return self::mapLegacyRole($v);
    }

    public static function mapCountryCode(string $raw): string
    {
        $v = strtolower(trim($raw));
        if ($v === '' || $v === 'def' || $v === 'none') {
            return '';
        }
        return match ($v) {
            'ger', 'deu', 'de' => 'DE',
            'aut', 'at' => 'AT',
            'che', 'ch', 'sui' => 'CH',
            'lux', 'lu' => 'LU',
            'bel', 'be' => 'BE',
            'nld', 'nl' => 'NL',
            'fra', 'fr' => 'FR',
            'ita', 'it' => 'IT',
            'pol', 'pl' => 'PL',
            'gbr', 'uk', 'gb' => 'GB',
            'usa', 'us' => 'US',
            default => strtoupper(substr((string)preg_replace('/[^a-z]/', '', $v), 0, 2)),
        };
    }

    public static function mapContentType(mixed $raw): string
    {
        $val = strtolower(trim((string)$raw));
        return match ($val) {
            '1', 'news' => 'news',
            '2', 'article', 'artikel' => 'article',
            '3', 'page', 'seite', 'static' => 'page',
            '4', 'download', 'downloads' => 'download',
            'link', 'links' => 'link',
            default => 'news',
        };
    }

    /**
     * Importiert benutzerdefinierte Smilies aus der Quelltabelle in mnc_smilies.
     *
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     */
    private function importSmilies(string $table, array &$imported, array &$skipped): void
    {
        if (!$this->targetColumnExists('smilies', 'code')) {
            return;
        }
        $popupIds = [];
        $existingPopupRow = $this->targetDb->fetchOne('SELECT config_value FROM ' . $this->targetDb->table('config') . ' WHERE config_key = ? LIMIT 1', ['smilies_popup_ids']);
        if ($existingPopupRow !== null) {
            $decoded = json_decode((string)($existingPopupRow['config_value'] ?? '[]'), true);
            if (is_array($decoded)) {
                $popupIds = array_values(array_unique(array_map('intval', $decoded)));
            }
        }
        $popupChanged = false;
        $sort = 200;
        foreach ($this->fetchAllSource($table) as $row) {
            $legacyId = (int)self::pick($row, ['smilie_id', 'id'], 0);
            $code = mb_substr(trim(self::normalizeText((string)self::pick($row, ['smilie_code', 'code'], ''))), 0, 32);
            $rawPath = trim((string)self::pick($row, ['smilie_path', 'image_path'], ''));
            if ($code === '' || preg_match('/\s/', $code) === 1 || $rawPath === '') {
                $skipped['smilies']++;
                continue;
            }
            $imgPath = self::buildMediaTargetPath('uploads/smilies', $rawPath);
            if ($imgPath === '') {
                $skipped['smilies']++;
                continue;
            }
            $exists = $this->targetDb->fetchValue('SELECT id FROM ' . $this->targetDb->table('smilies') . ' WHERE code = ? LIMIT 1', [$code]);
            if ($exists !== null) {
                $skipped['smilies']++;
                continue;
            }
            $label = mb_substr(trim(self::normalizeText((string)self::pick($row, ['smilie_title', 'label'], trim($code, ':')))), 0, 64);
            $newId = $this->targetDb->insert('smilies', [
                'code' => $code,
                'symbol' => '',
                'label' => $label !== '' ? $label : trim($code, ':'),
                'image_path' => $imgPath,
                'sorting' => $sort++,
                'is_active' => 1,
            ]);
            if ($legacyId > 0) {
                $this->saveMap('smiley', $legacyId, $newId);
            }
            $smOpt = (int)self::pick($row, ['smilie_option'], 1);
            if ($smOpt === 0) {
                $popupIds[] = $newId;
                $popupChanged = true;
            }
            $imported['smilies']++;
        }
        if ($popupChanged) {
            $jsonVal = (string)json_encode(array_values(array_unique($popupIds)));
            if ($existingPopupRow !== null) {
                $this->targetDb->update('config', ['config_value' => $jsonVal, 'value_type' => 'json', 'updated_at' => time()], ['config_key' => 'smilies_popup_ids']);
            } else {
                $this->targetDb->insert('config', ['config_key' => 'smilies_popup_ids', 'config_value' => $jsonVal, 'value_type' => 'json', 'group_name' => 'forum', 'updated_at' => time()]);
            }
        }
    }

    /**
     * Baut einen sicheren relativen Zielpfad unter uploads/... aus einem Altportal-Dateinamen/-Pfad.
     */
    public static function buildMediaTargetPath(string $targetDir, string $rawValue): string
    {
        $val = trim(str_replace('\\', '/', $rawValue));
        if ($val === '' || $val === '0' || str_contains($val, '..')) {
            return '';
        }
        $base = basename($val);
        if ($base === '' || $base === '.' || $base === '..' || !preg_match('/^[a-zA-Z0-9._\-\s]+\.(?:jpg|jpeg|png|gif|webp|svg)$/i', $base)) {
            return '';
        }
        return rtrim($targetDir, '/') . '/' . $base;
    }

    /**
     * Schreibt lokale Altportal-Bildpfade (relativ oder absolut) auf die MyNextCMS-uploads/-Struktur um.
     */
    public static function mapLegacyMediaUrl(string $rawUrl): string
    {
        $url = trim(html_entity_decode($rawUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($url === '' || str_contains($url, '..')) {
            return '';
        }

        // Defekte Alt-URLs ohne Domain (z. B. https://content/images/... oder https://images/...) abfangen
        $rel = (string)preg_replace('#^https?://(?=content/images/|images/)#i', '', $url);
        // Eigene Domain bei bekannten lokalen Medienpfaden in saubere relative uploads/-Pfade überführen
        $rel = (string)preg_replace('#^https?://(?:www\.)?[^/]+/(?=(?:content/images|images)/)#i', '', $rel);
        $rel = ltrim(str_replace('\\', '/', $rel), './');

        $rules = [
            '#^content/images/(.+)$#i' => 'uploads/media/$1',
            '#^images/content_images/(.+)$#i' => 'uploads/media/content_images/$1',
            '#^images/guestbook_banner/(.+)$#i' => 'uploads/media/guestbook_banner/$1',
            '#^images/hosted/(.+)$#i' => 'uploads/media/hosted/$1',
            '#^images/smilies/(.+)$#i' => 'uploads/smilies/$1',
            '#^images/avatar/(.+)$#i' => 'uploads/avatars/$1',
            '#^images/photo/(.+)$#i' => 'uploads/photos/$1',
            '#^images/usersigs/(.+)$#i' => 'uploads/signatures/$1',
            '#^images/catimages/(.+)$#i' => 'uploads/catimages/$1',
            '#^images/forumcat_teaser/(.+)$#i' => 'uploads/catimages/forum/$1',
            '#^images/sterne/(.+)$#i' => 'uploads/ranks/$1',
        ];
        foreach ($rules as $pattern => $replacement) {
            if (preg_match($pattern, $rel) === 1) {
                return (string)preg_replace($pattern, $replacement, $rel);
            }
        }
        return $url;
    }

    /**
     * Konvertiert Alt-HTML-<img>-Tags sauber in [img]...[/img] und schreibt lokale Medienpfade auf uploads/... um.
     */
    public static function rewriteLegacyMedia(string $text): string
    {
        if ($text === '') {
            return '';
        }

        // 1) HTML <img ... src="..."> -> [img]...[/img]
        $text = (string)preg_replace_callback(
            '/<img\b[^>]*\bsrc\s*=\s*(?:"([^"]+)"|\'([^\']+)\'|([^\s>]+))[^>]*>/i',
            static function (array $m): string {
                $src = $m[1] !== '' ? $m[1] : ($m[2] !== '' ? $m[2] : ($m[3] ?? ''));
                $mapped = self::mapLegacyMediaUrl($src);
                return $mapped !== '' ? '[img]' . $mapped . '[/img]' : '';
            },
            $text
        );

        // 2) Bestehende [img]/[imgl]/[imgr]/[imglight]/[lightbox]-Pfade auf uploads/... umschreiben
        $text = (string)preg_replace_callback(
            '/\[(img|imgl|imgr|imglight|lightbox)(?:=([^\]]*))?\](.*?)\[\/\1\]/is',
            static function (array $m): string {
                $tag = $m[1];
                $arg = trim((string)($m[2] ?? ''));
                $inner = $m[3];
                $mappedInner = self::mapLegacyMediaUrl($inner);
                $mappedArg = $arg !== '' ? self::mapLegacyMediaUrl($arg) : '';
                if ($mappedInner === '' && $mappedArg === '') {
                    return $m[0];
                }
                $open = $mappedArg !== '' ? '[' . $tag . '=' . $mappedArg . ']' : '[' . $tag . ']';
                return $open . ($mappedInner !== '' ? $mappedInner : $inner) . '[/' . $tag . ']';
            },
            $text
        );

        return $text;
    }

    public static function mapMultiContentOption(mixed $raw): string
    {
        $val = strtolower(trim((string)$raw));
        return match ($val) {
            '0', 'page', 'seite', 'static' => 'page',
            '1', 'article', 'artikel' => 'article',
            '2', 'news' => 'news',
            '3', 'link', 'links' => 'link',
            '4', 'download', 'downloads' => 'download',
            default => 'news',
        };
    }
}
