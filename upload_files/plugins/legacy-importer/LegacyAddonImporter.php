<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\LegacyImporter;

use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use PDO;

/**
 * Modulare AddOn- & PN-Migrations-Engine für AddOn #18 „Daten-Migrationsassistent 2.0“.
 * Migriert 100 % Clean-Room & idempotent (mnc_plug_import_map) Private Nachrichten sowie
 * alle 12 AddOn-Bereiche (Laberecke, Galerie, Kalender, Video-Mediathek, User-Awards,
 * Spenden & Clankasse, LinkUs, Bedankomat, Site-Ticker, Memberliste/Squads, Warplaner & Turniere).
 */
final class LegacyAddonImporter
{
    public function __construct(
        private readonly PDO $sourcePdo,
        private readonly Database $targetDb,
        private readonly LegacyImporter $core
    ) {
    }

    /**
     * Quelltabelle-Kandidaten (Suffixe nach Quell-Präfix) für PNs & alle 12 AddOn-Module.
     *
     * @return array<string, list<string>>
     */
    public static function sourceDefs(): array
    {
        return [
            'private_messages'     => ['im', 'private_messages'],
            'shoutbox'             => ['laberbox', 'shoutbox'],
            'gallery_cats'         => ['gal_cat'],
            'gallery_images'       => ['gal_pics'],
            'gallery_comments'     => ['gal_comment'],
            'gallery_ecards'       => ['gal_ecard', 'gal_ecards'],
            'gallery_favorites'    => ['gal_favorites', 'gal_fav'],
            'gallery_ratings'      => ['gal_rate', 'gal_ratings'],
            'calendar_events'      => ['termine'],
            'calendar_rsvps'       => ['termine_zusage'],
            'video_cats'           => ['movies_cats'],
            'videos'               => ['movies'],
            'video_comments'       => ['movies_comments'],
            'video_playlists'      => ['movies_playlist'],
            'video_playlist_items' => ['movies_playlist_item'],
            'awards'               => ['user_award'],
            'user_awards'          => ['user_award_history'],
            'donation_costs'       => ['spend_out'],
            'donations'            => ['spend'],
            'treasury'             => ['war_cash'],
            'linkus'               => ['linkus'],
            'forum_thanks'         => ['forumthanks'],
            'ticker'               => ['crawler'],
            'squads'               => ['memberliste'],
            'squad_ranks'          => ['memberliste_grad'],
            'wars'                 => ['war_planer'],
            'war_results'          => ['war_result'],
            'tournaments'          => ['turnier'],
            'tournament_entries'   => ['turnier_team'],
            'tournament_matches'   => ['turnier_result'],
        ];
    }

    /**
     * Ziel-Basistabellen (ohne Präfix) zur automatischen Prüfung, ob das Ziel-AddOn installiert ist.
     *
     * @return array<string, string>
     */
    public static function targetTables(): array
    {
        return [
            'private_messages'     => 'private_messages',
            'shoutbox'             => 'plug_shoutbox_entries',
            'gallery_cats'         => 'plug_gallery_categories',
            'gallery_images'       => 'plug_gallery_images',
            'gallery_comments'     => 'plug_gallery_comments',
            'gallery_ecards'       => 'plug_gallery_ecards',
            'gallery_favorites'    => 'plug_gallery_favorites',
            'gallery_ratings'      => 'plug_gallery_ratings',
            'calendar_events'      => 'plug_calendar_events',
            'calendar_rsvps'       => 'plug_calendar_rsvps',
            'video_cats'           => 'plug_video_cats',
            'videos'               => 'plug_videos',
            'video_comments'       => 'plug_video_comments',
            'video_playlists'      => 'plug_video_playlists',
            'video_playlist_items' => 'plug_video_playlist_items',
            'awards'               => 'plug_awards',
            'user_awards'          => 'plug_user_awards',
            'donation_costs'       => 'plug_donation_costs',
            'donations'            => 'plug_donations',
            'treasury'             => 'plug_treasury',
            'linkus'               => 'plug_linkus_banners',
            'forum_thanks'         => 'forum_thanks',
            'ticker'               => 'site_crawler',
            'squads'               => 'plug_squads',
            'squad_ranks'          => 'plug_squad_ranks',
            'wars'                 => 'plug_wars',
            'war_results'          => 'plug_war_results',
            'tournaments'          => 'plug_tournaments',
            'tournament_entries'   => 'plug_tournament_entries',
            'tournament_matches'   => 'plug_tournament_matches',
        ];
    }

    /**
     * @param list<string> $modules
     * @param array<string, array{table: ?string, rows: int, target_ready?: bool}> $detected
     * @param array<string, int> $imported
     * @param array<string, int> $skipped
     * @param list<string> $errors
     */
    public function runModules(array $modules, array $detected, array &$imported, array &$skipped, array &$errors): void
    {
        if (in_array('pm', $modules, true) && !empty($detected['private_messages']['table'])) {
            $this->importPrivateMessages((string)$detected['private_messages']['table'], $imported, $skipped, $errors);
        }
        if (in_array('shoutbox', $modules, true) && !empty($detected['shoutbox']['table'])) {
            $this->importShoutbox((string)$detected['shoutbox']['table'], $imported, $skipped, $errors);
        }
        if (in_array('gallery', $modules, true)) {
            $this->importGallery($detected, $imported, $skipped, $errors);
        }
        if (in_array('calendar', $modules, true)) {
            $this->importCalendar($detected, $imported, $skipped, $errors);
        }
        if (in_array('videos', $modules, true)) {
            $this->importVideos($detected, $imported, $skipped, $errors);
        }
        if (in_array('awards', $modules, true)) {
            $this->importAwards($detected, $imported, $skipped, $errors);
        }
        if (in_array('donations', $modules, true)) {
            $this->importDonationsAndTreasury($detected, $imported, $skipped, $errors);
        }
        if (in_array('linkus', $modules, true) && !empty($detected['linkus']['table'])) {
            $this->importLinkUs((string)$detected['linkus']['table'], $imported, $skipped, $errors);
        }
        if (in_array('forum_thanks', $modules, true) && !empty($detected['forum_thanks']['table'])) {
            $this->importForumThanks((string)$detected['forum_thanks']['table'], $imported, $skipped, $errors);
        }
        if (in_array('ticker', $modules, true) && !empty($detected['ticker']['table'])) {
            $this->importTicker((string)$detected['ticker']['table'], $imported, $skipped, $errors);
        }
        if (in_array('squads', $modules, true)) {
            $this->importSquads($detected, $imported, $skipped, $errors);
        }
        if (in_array('wars', $modules, true)) {
            $this->importWars($detected, $imported, $skipped, $errors);
        }
        if (in_array('tournaments', $modules, true)) {
            $this->importTournaments($detected, $imported, $skipped, $errors);
        }
    }

    /** @param list<string> $errors */
    private function requireTarget(string $baseTable, string $label, array &$errors): bool
    {
        if ($this->core->targetTableExists($baseTable)) {
            return true;
        }
        $errors[] = "{$label}: Zieltabelle `{$baseTable}` fehlt (bitte zugehöriges AddOn zuerst aktivieren).";
        return false;
    }

    /** @return list<array<string, mixed>> */
    private function fetchAll(string $table): array
    {
        $stmt = $this->sourcePdo->query('SELECT * FROM `' . $table . '`');
        return $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    private function mapUser(int $legacyUid): int
    {
        return $legacyUid > 0 ? $this->core->getMappedId('user', $legacyUid) : 0;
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

    public static function parseEuroToCents(mixed $raw): int
    {
        $s = trim(str_replace(['€', 'EUR', ' '], '', (string)$raw));
        if ($s === '') {
            return 0;
        }
        if (str_contains($s, ',') && str_contains($s, '.')) {
            $s = str_replace('.', '', $s);
        }
        $s = str_replace(',', '.', $s);
        return (int)round(((float)$s) * 100);
    }

    // ==================== 1. PRIVATE NACHRICHTEN ====================

    /** @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importPrivateMessages(string $table, array &$imported, array &$skipped, array &$errors): void
    {
        if (!$this->requireTarget('private_messages', 'Private Nachrichten', $errors)) {
            return;
        }
        foreach ($this->fetchAll($table) as $row) {
            $lid = (int)self::pick($row, ['im_id', 'id'], 0);
            if ($lid <= 0 || $this->core->getMappedId('pm', $lid) > 0) {
                $skipped['private_messages']++;
                continue;
            }
            $toId = $this->mapUser((int)self::pick($row, ['im_to', 'recipient_id'], 0));
            $fromId = $this->mapUser((int)self::pick($row, ['im_autor', 'sender_id'], 0));
            if ($toId <= 0) {
                $skipped['private_messages']++;
                continue;
            }
            $subj = mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['im_title', 'subject'], 'Nachricht'))), 0, 180);
            $body = trim(LegacyImporter::rewriteLegacyMedia(LegacyImporter::normalizeText((string)self::pick($row, ['im_text', 'body'], ''))));
            $ts = max(1, (int)self::pick($row, ['im_time', 'created_at'], time()));
            $newId = $this->targetDb->insert('private_messages', [
                'sender_id'            => $fromId,
                'recipient_id'         => $toId,
                'subject'              => $subj !== '' ? $subj : 'Nachricht',
                'body'                 => $body,
                'is_read'              => (int)self::pick($row, ['im_view', 'is_read'], 0) === 1 ? 1 : 0,
                'read_at'              => max(0, (int)self::pick($row, ['im_viewtime', 'read_at'], 0)),
                'deleted_by_sender'    => (int)self::pick($row, ['im_delautor', 'deleted_by_sender'], 0) === 1 ? 1 : 0,
                'deleted_by_recipient' => (int)self::pick($row, ['im_del', 'deleted_by_recipient'], 0) === 1 ? 1 : 0,
                'created_at'           => $ts,
            ]);
            $this->core->saveMap('pm', $lid, $newId);
            $imported['private_messages']++;
        }
    }

    // ==================== 2. SHOUTBOX / LABERECKE ====================

    /** @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importShoutbox(string $table, array &$imported, array &$skipped, array &$errors): void
    {
        $usePluginTbl = $this->core->targetTableExists('plug_shoutbox_entries');
        if (!$usePluginTbl && !$this->requireTarget('shoutbox_messages', 'Laberecke / Shoutbox', $errors)) {
            return;
        }
        foreach ($this->fetchAll($table) as $row) {
            $lid = (int)self::pick($row, ['id'], 0);
            if ($lid <= 0 || $this->core->getMappedId('shoutbox', $lid) > 0) {
                $skipped['shoutbox']++;
                continue;
            }
            $body = trim(LegacyImporter::rewriteLegacyMedia(LegacyImporter::normalizeText((string)self::pick($row, ['text', 'body'], ''))));
            if ($body === '') {
                $skipped['shoutbox']++;
                continue;
            }
            $uid = $this->mapUser((int)self::pick($row, ['kit_id', 'author_id'], 0));
            $name = mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['name', 'author_name'], 'Gast'))), 0, 64) ?: 'Gast';
            $ts = max(1, (int)self::pick($row, ['time', 'created_at'], time()));

            if ($usePluginTbl) {
                $newId = $this->targetDb->insert('plug_shoutbox_entries', [
                    'author_id'    => $uid,
                    'author_name'  => $name,
                    'ip_address'   => mb_substr(trim((string)self::pick($row, ['ip'], '')), 0, 45),
                    'body'         => $body,
                    'homepage'     => Security::sanitizeUrl(trim((string)self::pick($row, ['homepage'], '')), false),
                    'email'        => mb_substr(trim((string)self::pick($row, ['email'], '')), 0, 120),
                    'is_valid'     => (int)self::pick($row, ['spam'], 0) === 1 ? 0 : 1,
                    'is_locked'    => (int)self::pick($row, ['lock'], 0) === 1 ? 1 : 0,
                    'edit_count'   => max(0, (int)self::pick($row, ['count'], 0)),
                    'edit_user_id' => $this->mapUser((int)self::pick($row, ['count_userid'], 0)),
                    'created_at'   => $ts,
                ]);
            } else {
                $newId = $this->targetDb->insert('shoutbox_messages', [
                    'author_id'   => $uid,
                    'author_name' => $name,
                    'ip_hash'     => hash('sha256', (string)self::pick($row, ['ip'], '')),
                    'body'        => mb_substr($body, 0, 500),
                    'created_at'  => $ts,
                ]);
            }
            $this->core->saveMap('shoutbox', $lid, $newId);
            $imported['shoutbox']++;
        }
    }

    // ==================== 3. BILDERGALERIE ====================

    /** @param array<string, mixed> $detected @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importGallery(array $detected, array &$imported, array &$skipped, array &$errors): void
    {
        if (!empty($detected['gallery_cats']['table']) && $this->requireTarget('plug_gallery_categories', 'Galerie-Kategorien', $errors)) {
            $pendingParents = [];
            foreach ($this->fetchAll((string)$detected['gallery_cats']['table']) as $row) {
                $lid = (int)self::pick($row, ['cat_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('gal_cat', $lid) > 0) {
                    $skipped['gallery_cats']++;
                    continue;
                }
                $newId = $this->targetDb->insert('plug_gallery_categories', [
                    'parent_id'         => 0,
                    'title'             => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['cat_name', 'title'], 'Album ' . $lid))), 0, 140),
                    'description'       => LegacyImporter::normalizeText((string)self::pick($row, ['cat_desc', 'description'], '')),
                    'sorting'           => (int)self::pick($row, ['cat_order', 'sorting'], 10),
                    'sub_show'          => (int)self::pick($row, ['cat_sub_show'], 1) === 1 ? 1 : 0,
                    'count_type'        => max(0, (int)self::pick($row, ['cat_count_type'], 1)),
                    'owner_moderate'    => (int)self::pick($row, ['cat_owner_moderate'], 0) === 1 ? 1 : 0,
                    'cover_type'        => max(0, (int)self::pick($row, ['cat_image_type'], 0)),
                    'cover_symbol'      => basename(trim((string)self::pick($row, ['cat_image_symbol'], ''))),
                    'cover_image_id'    => 0,
                    'role_upload'       => LegacyImporter::mapLegacyRoleOrGuest((string)self::pick($row, ['cat_rights_upload'], 'member')),
                    'role_view'         => LegacyImporter::mapLegacyRoleOrGuest((string)self::pick($row, ['cat_rights_view'], 'guest')),
                    'role_pics'         => LegacyImporter::mapLegacyRoleOrGuest((string)self::pick($row, ['cat_rights_pics'], 'guest')),
                    'role_comment_view' => LegacyImporter::mapLegacyRoleOrGuest((string)self::pick($row, ['cat_rights_comment_view'], 'guest')),
                    'role_comment_post' => LegacyImporter::mapLegacyRoleOrGuest((string)self::pick($row, ['cat_rights_comment_post'], 'user')),
                    'role_download'     => LegacyImporter::mapLegacyRoleOrGuest((string)self::pick($row, ['cat_rights_download'], 'guest')),
                    'role_ecard'        => LegacyImporter::mapLegacyRoleOrGuest((string)self::pick($row, ['cat_rights_ecard'], 'user')),
                    'role_vote'         => LegacyImporter::mapLegacyRoleOrGuest((string)self::pick($row, ['cat_rights_vote'], 'user')),
                    'role_report'       => LegacyImporter::mapLegacyRoleOrGuest((string)self::pick($row, ['cat_rights_report'], 'user')),
                    'display_flags_json' => '{}',
                ]);
                $this->core->saveMap('gal_cat', $lid, $newId);
                $lp = (int)self::pick($row, ['cat_sub', 'parent_id'], 0);
                if ($lp > 0) {
                    $pendingParents[$newId] = $lp;
                }
                $imported['gallery_cats']++;
            }
            foreach ($pendingParents as $tid => $lpid) {
                $mp = $this->core->getMappedId('gal_cat', $lpid);
                if ($mp > 0) {
                    $this->targetDb->update('plug_gallery_categories', ['parent_id' => $mp], ['id' => $tid]);
                }
            }
        }

        if (!empty($detected['gallery_images']['table']) && $this->requireTarget('plug_gallery_images', 'Galerie-Bilder', $errors)) {
            foreach ($this->fetchAll((string)$detected['gallery_images']['table']) as $row) {
                $lid = (int)self::pick($row, ['pics_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('gal_pic', $lid) > 0) {
                    $skipped['gallery_images']++;
                    continue;
                }
                $catId = $this->core->getMappedId('gal_cat', (int)self::pick($row, ['pics_cat', 'category_id'], 0));
                $fn = basename(trim((string)self::pick($row, ['pics_name', 'filename'], '')));
                if ($catId <= 0 || $fn === '') {
                    $skipped['gallery_images']++;
                    continue;
                }
                $newId = $this->targetDb->insert('plug_gallery_images', [
                    'category_id'  => $catId,
                    'filename'     => mb_substr($fn, 0, 200),
                    'title'        => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['pics_title', 'title'], $fn))), 0, 180),
                    'description'  => LegacyImporter::normalizeText((string)self::pick($row, ['pics_desc', 'description'], '')),
                    'tags'         => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['pics_tag', 'tags'], ''))), 0, 255),
                    'user_id'      => $this->mapUser((int)self::pick($row, ['pics_user', 'user_id'], 0)),
                    'views_count'  => max(0, (int)self::pick($row, ['pics_counter', 'views_count'], 0)),
                    'is_active'    => (int)self::pick($row, ['pics_active', 'is_active'], 1) === 1 ? 1 : 0,
                    'created_at'   => max(1, (int)self::pick($row, ['pics_date', 'created_at'], time())),
                    'rating_avg'   => (float)self::pick($row, ['pics_rating', 'rating_avg'], 0),
                    'rating_count' => max(0, (int)self::pick($row, ['pics_rating_total', 'rating_count'], 0)),
                    'exif_json'    => '{}',
                ]);
                $this->core->saveMap('gal_pic', $lid, $newId);
                $imported['gallery_images']++;
            }
        }

        if (!empty($detected['gallery_comments']['table']) && $this->requireTarget('plug_gallery_comments', 'Galerie-Kommentare', $errors)) {
            foreach ($this->fetchAll((string)$detected['gallery_comments']['table']) as $row) {
                $lid = (int)self::pick($row, ['comment_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('gal_comm', $lid) > 0) {
                    $skipped['gallery_comments']++;
                    continue;
                }
                $imgId = $this->core->getMappedId('gal_pic', (int)self::pick($row, ['comment_subid', 'image_id'], 0));
                $body = trim(LegacyImporter::normalizeText((string)self::pick($row, ['comment_text', 'body'], '')));
                if ($imgId <= 0 || $body === '') {
                    $skipped['gallery_comments']++;
                    continue;
                }
                $newId = $this->targetDb->insert('plug_gallery_comments', [
                    'image_id'    => $imgId,
                    'user_id'     => $this->mapUser((int)self::pick($row, ['comment_user', 'user_id'], 0)),
                    'author_name' => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['comment_autor', 'author_name'], 'Gast'))), 0, 80) ?: 'Gast',
                    'body'        => $body,
                    'ip_address'  => mb_substr(trim((string)self::pick($row, ['comment_ip'], '')), 0, 45),
                    'created_at'  => max(1, (int)self::pick($row, ['comment_date', 'created_at'], time())),
                ]);
                $this->core->saveMap('gal_comm', $lid, $newId);
                $imported['gallery_comments']++;
            }
        }

        if (!empty($detected['gallery_ecards']['table']) && $this->requireTarget('plug_gallery_ecards', 'Galerie-E-Cards', $errors)) {
            foreach ($this->fetchAll((string)$detected['gallery_ecards']['table']) as $row) {
                $lid = (int)self::pick($row, ['ecard_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('gal_ecard', $lid) > 0) {
                    $skipped['gallery_ecards']++;
                    continue;
                }
                $legacyPicId = (int)self::pick($row, ['ecard_pic_id', 'image_id'], 0);
                $imgId = $legacyPicId > 0 ? $this->core->getMappedId('gal_pic', $legacyPicId) : 0;
                if ($imgId <= 0 && $legacyPicId > 0) {
                    $imgId = (int)($this->targetDb->fetchValue(
                        'SELECT id FROM ' . $this->targetDb->table('plug_gallery_images') . ' WHERE id = ?',
                        [$legacyPicId]
                    ) ?? 0);
                }
                $token = mb_substr(trim((string)self::pick($row, ['ecard_url', 'token'], '')), 0, 64);
                if ($token === '') {
                    $token = bin2hex(random_bytes(16));
                }
                $tokExists = (int)($this->targetDb->fetchValue(
                    'SELECT id FROM ' . $this->targetDb->table('plug_gallery_ecards') . ' WHERE token = ?',
                    [$token]
                ) ?? 0);
                if ($tokExists > 0) {
                    $token = mb_substr($token, 0, 52) . '_' . $lid;
                }
                $newId = $this->targetDb->insert('plug_gallery_ecards', [
                    'image_id'       => $imgId,
                    'token'          => $token,
                    'sender_name'    => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['ecard_sender_name', 'sender_name'], ''))), 0, 120),
                    'sender_email'   => mb_substr(trim((string)self::pick($row, ['ecard_sender_email', 'sender_email'], '')), 0, 180),
                    'receiver_name'  => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['ecard_receiver_name', 'receiver_name'], ''))), 0, 120),
                    'receiver_email' => mb_substr(trim((string)self::pick($row, ['ecard_receiver_email', 'receiver_email'], '')), 0, 180),
                    'headline'       => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['ecard_headline', 'headline'], ''))), 0, 240),
                    'message'        => LegacyImporter::normalizeText((string)self::pick($row, ['ecard_text', 'message'], '')),
                    'created_at'     => max(1, (int)self::pick($row, ['ecard_date', 'created_at'], time())),
                ]);
                $this->core->saveMap('gal_ecard', $lid, $newId);
                $imported['gallery_ecards']++;
            }
        }

        if (!empty($detected['gallery_favorites']['table']) && $this->requireTarget('plug_gallery_favorites', 'Galerie-Favoriten', $errors)) {
            $tFav = $this->targetDb->table('plug_gallery_favorites');
            $tImg = $this->targetDb->table('plug_gallery_images');
            foreach ($this->fetchAll((string)$detected['gallery_favorites']['table']) as $row) {
                $lid = (int)self::pick($row, ['fav_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('gal_fav', $lid) > 0) {
                    $skipped['gallery_favorites']++;
                    continue;
                }
                $legacyPicId = (int)self::pick($row, ['fav_pic_id', 'image_id'], 0);
                $imgId = $legacyPicId > 0 ? $this->core->getMappedId('gal_pic', $legacyPicId) : 0;
                if ($imgId <= 0 && $legacyPicId > 0) {
                    $imgId = (int)($this->targetDb->fetchValue("SELECT id FROM {$tImg} WHERE id = ?", [$legacyPicId]) ?? 0);
                }
                $uid = $this->mapUser((int)self::pick($row, ['fav_user_id', 'user_id'], 0));
                if ($imgId <= 0 || $uid <= 0) {
                    $skipped['gallery_favorites']++;
                    continue;
                }
                $dupId = (int)($this->targetDb->fetchValue("SELECT id FROM {$tFav} WHERE image_id = ? AND user_id = ?", [$imgId, $uid]) ?? 0);
                if ($dupId > 0) {
                    $this->core->saveMap('gal_fav', $lid, $dupId);
                    $skipped['gallery_favorites']++;
                    continue;
                }
                $newId = $this->targetDb->insert('plug_gallery_favorites', [
                    'image_id'   => $imgId,
                    'user_id'    => $uid,
                    'created_at' => max(1, (int)self::pick($row, ['created_at'], time())),
                ]);
                $this->core->saveMap('gal_fav', $lid, $newId);
                $imported['gallery_favorites']++;
            }
        }

        if (!empty($detected['gallery_ratings']['table']) && $this->requireTarget('plug_gallery_ratings', 'Galerie-Bewertungen', $errors)) {
            $tImg = $this->targetDb->table('plug_gallery_images');
            foreach ($this->fetchAll((string)$detected['gallery_ratings']['table']) as $row) {
                $lid = (int)self::pick($row, ['rate_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('gal_rate', $lid) > 0) {
                    $skipped['gallery_ratings']++;
                    continue;
                }
                $legacyPicId = (int)self::pick($row, ['rate_pic', 'image_id'], 0);
                $imgId = $legacyPicId > 0 ? $this->core->getMappedId('gal_pic', $legacyPicId) : 0;
                if ($imgId <= 0 && $legacyPicId > 0) {
                    $imgId = (int)($this->targetDb->fetchValue("SELECT id FROM {$tImg} WHERE id = ?", [$legacyPicId]) ?? 0);
                }
                if ($imgId <= 0) {
                    $skipped['gallery_ratings']++;
                    continue;
                }
                $uid = $this->mapUser((int)self::pick($row, ['rate_user', 'user_id'], 0));
                $ip = mb_substr(trim((string)self::pick($row, ['rate_ip', 'ip_address'], '')), 0, 45);
                $score = max(1, min(10, (int)self::pick($row, ['rate_score', 'score'], 10)));
                $newId = $this->targetDb->insert('plug_gallery_ratings', [
                    'image_id'   => $imgId,
                    'user_id'    => $uid,
                    'ip_address' => $ip,
                    'score'      => $score,
                    'created_at' => max(1, (int)self::pick($row, ['rate_date', 'created_at'], time())),
                ]);
                $this->core->saveMap('gal_rate', $lid, $newId);
                $imported['gallery_ratings']++;
            }
        }
    }

    // ==================== 4. EVENTKALENDER ====================

    /** @param array<string, mixed> $detected @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importCalendar(array $detected, array &$imported, array &$skipped, array &$errors): void
    {
        if (!empty($detected['calendar_events']['table']) && $this->requireTarget('plug_calendar_events', 'Kalender-Termine', $errors)) {
            foreach ($this->fetchAll((string)$detected['calendar_events']['table']) as $row) {
                $lid = (int)self::pick($row, ['termin_ID', 'termin_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('cal_ev', $lid) > 0) {
                    $skipped['calendar_events']++;
                    continue;
                }
                $title = mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['termin_TEXT', 'title'], ''))), 0, 240);
                if ($title === '') {
                    $skipped['calendar_events']++;
                    continue;
                }
                $newId = $this->targetDb->insert('plug_calendar_events', [
                    'ev_day'       => max(1, min(31, (int)self::pick($row, ['termin_DAY', 'ev_day'], 1))),
                    'ev_month'     => max(1, min(12, (int)self::pick($row, ['termin_MONTH', 'ev_month'], 1))),
                    'ev_year'      => max(1970, (int)self::pick($row, ['termin_YEAR', 'ev_year'], (int)date('Y'))),
                    'title'        => $title,
                    'location'     => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['termin_ORT', 'location'], ''))), 0, 180),
                    'time_text'    => mb_substr(trim((string)self::pick($row, ['termin_ZEIT', 'time_text'], '')), 0, 40),
                    'repeat_type'  => mb_substr(strtolower(trim((string)self::pick($row, ['termin_REPEAT', 'repeat_type'], 'e'))), 0, 8) ?: 'e',
                    'repeat_key'   => max(0, (int)self::pick($row, ['termin_WEEKDAY', 'repeat_key'], 0)),
                    'ext_link'     => Security::sanitizeUrl(trim((string)self::pick($row, ['termin_LINK', 'ext_link'], '')), true),
                    'author_id'    => $this->mapUser((int)self::pick($row, ['termin_USERID', 'author_id'], 0)),
                    'rsvp_enabled' => (int)self::pick($row, ['termin_zusage', 'rsvp_enabled'], 0) === 1 ? 1 : 0,
                    'is_important' => (int)self::pick($row, ['termin_wichtig', 'is_important'], 0) === 1 ? 1 : 0,
                    'is_pending'   => (int)self::pick($row, ['termin_aktiv'], 0) === 1 ? 1 : 0,
                    'created_at'   => max(1, (int)self::pick($row, ['termin_TIME', 'created_at'], time())),
                    'edit_count'   => max(0, (int)self::pick($row, ['termin_EDIT'], 0)),
                    'edit_user_id' => $this->mapUser((int)self::pick($row, ['termin_EDIT_ID'], 0)),
                    'edited_at'    => max(0, (int)self::pick($row, ['termin_EDIT_TIME'], 0)),
                ]);
                $this->core->saveMap('cal_ev', $lid, $newId);
                $imported['calendar_events']++;
            }
        }

        if (!empty($detected['calendar_rsvps']['table']) && $this->requireTarget('plug_calendar_rsvps', 'Kalender-Zusagen', $errors)) {
            foreach ($this->fetchAll((string)$detected['calendar_rsvps']['table']) as $row) {
                $lid = (int)self::pick($row, ['id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('cal_rsvp', $lid) > 0) {
                    $skipped['calendar_rsvps']++;
                    continue;
                }
                $evId = $this->core->getMappedId('cal_ev', (int)self::pick($row, ['termin_id', 'event_id'], 0));
                if ($evId <= 0) {
                    $skipped['calendar_rsvps']++;
                    continue;
                }
                $newId = $this->targetDb->insert('plug_calendar_rsvps', [
                    'event_id'   => $evId,
                    'occ_day'    => max(1, min(31, (int)self::pick($row, ['termin_tag', 'occ_day'], 1))),
                    'occ_month'  => max(1, min(12, (int)self::pick($row, ['termin_monat', 'occ_month'], 1))),
                    'occ_year'   => max(1970, (int)self::pick($row, ['termin_jahr', 'occ_year'], (int)date('Y'))),
                    'user_id'    => $this->mapUser((int)self::pick($row, ['termin_user_id', 'user_id'], 0)),
                    'user_nick'  => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['termin_user_nick', 'user_nick'], 'Mitglied'))), 0, 80),
                    'status'     => (int)self::pick($row, ['termin_status', 'status'], 1),
                    'note'       => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['termin_text', 'note'], ''))), 0, 255),
                    'created_at' => max(1, (int)self::pick($row, ['termin_time', 'created_at'], time())),
                    'is_deleted' => (int)self::pick($row, ['termin_del', 'is_deleted'], 0) === 1 ? 1 : 0,
                ]);
                $this->core->saveMap('cal_rsvp', $lid, $newId);
                $imported['calendar_rsvps']++;
            }
        }
    }

    // ==================== 5. VIDEO-MEDIATHEK ====================

    /** @param array<string, mixed> $detected @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importVideos(array $detected, array &$imported, array &$skipped, array &$errors): void
    {
        if (!empty($detected['video_cats']['table']) && $this->requireTarget('plug_video_cats', 'Video-Kategorien', $errors)) {
            foreach ($this->fetchAll((string)$detected['video_cats']['table']) as $row) {
                $lid = (int)self::pick($row, ['c_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('vid_cat', $lid) > 0) {
                    $skipped['video_cats']++;
                    continue;
                }
                $name = mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['movie_cat_name', 'name'], 'Allgemein'))), 0, 80);
                $exists = $this->targetDb->fetchValue('SELECT id FROM ' . $this->targetDb->table('plug_video_cats') . ' WHERE name = ? LIMIT 1', [$name]);
                if ($exists !== null) {
                    $this->core->saveMap('vid_cat', $lid, (int)$exists);
                    $skipped['video_cats']++;
                    continue;
                }
                $newId = $this->targetDb->insert('plug_video_cats', [
                    'name'         => $name,
                    'min_role'     => LegacyImporter::mapLegacyRoleOrGuest((string)self::pick($row, ['movie_cat_rights', 'min_role'], 'guest')),
                    'sorting'      => (int)self::pick($row, ['s_id', 'sorting'], 10),
                    'teaser_image' => basename(trim((string)self::pick($row, ['c_picteaser', 'teaser_image'], ''))),
                    'allow_submit' => (int)self::pick($row, ['movie_cat_allow_submit', 'allow_submit'], 1) === 1 ? 1 : 0,
                ]);
                $this->core->saveMap('vid_cat', $lid, $newId);
                $imported['video_cats']++;
            }
        }

        if (!empty($detected['videos']['table']) && $this->requireTarget('plug_videos', 'Videos', $errors)) {
            foreach ($this->fetchAll((string)$detected['videos']['table']) as $row) {
                $lid = (int)self::pick($row, ['id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('video', $lid) > 0) {
                    $skipped['videos']++;
                    continue;
                }
                $title = mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['movie_name', 'title'], ''))), 0, 240);
                $ref = trim((string)self::pick($row, ['movie_link', 'video_ref'], ''));
                if ($title === '' || $ref === '') {
                    $skipped['videos']++;
                    continue;
                }
                $rawType = strtolower(trim((string)self::pick($row, ['movie_type', 'provider'], 'youtube')));
                $prov = match (true) {
                    str_contains($rawType, 'youtube') => 'youtube',
                    str_contains($rawType, 'vimeo') => 'vimeo',
                    str_contains($rawType, 'dailymotion') => 'dailymotion',
                    str_contains($rawType, 'twitch') => 'twitch',
                    str_contains($rawType, 'mp3'), str_contains($rawType, 'm4a'), str_contains($rawType, 'audio') => 'audio',
                    default => 'local',
                };
                $newId = $this->targetDb->insert('plug_videos', [
                    'title'          => $title,
                    'category'       => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['movie_cat', 'category'], 'Allgemein'))), 0, 80) ?: 'Allgemein',
                    'provider'       => $prov,
                    'video_ref'      => mb_substr($ref, 0, 255),
                    'thumb_file'     => basename(trim((string)self::pick($row, ['movie_thumb', 'thumb_file'], ''))),
                    'description'    => LegacyImporter::rewriteLegacyMedia(LegacyImporter::normalizeText((string)self::pick($row, ['movie_description', 'description'], ''))),
                    'keywords'       => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['movie_keywords', 'keywords'], ''))), 0, 240),
                    'author_id'      => $this->mapUser((int)self::pick($row, ['movie_autor', 'author_id'], 0)),
                    'views'          => max(0, (int)self::pick($row, ['movie_viewcount', 'views'], 0)),
                    'downloads'      => max(0, (int)self::pick($row, ['movie_dloads', 'downloads'], 0)),
                    'comments_count' => max(0, (int)self::pick($row, ['movie_comments', 'comments_count'], 0)),
                    'sorting'        => (int)self::pick($row, ['movie_sort', 'sorting'], 0),
                    'is_active'      => (int)self::pick($row, ['movie_active', 'is_active'], 1) === 1 ? 1 : 0,
                    'is_submitted'   => (int)self::pick($row, ['movie_submited', 'is_submitted'], 0) === 1 ? 1 : 0,
                    'is_broken'      => (int)self::pick($row, ['movie_broken', 'is_broken'], 0) === 1 ? 1 : 0,
                    'broken_text'    => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['movie_broken_text'], ''))), 0, 500),
                    'fsk'            => max(0, min(18, (int)self::pick($row, ['movie_fsk', 'fsk'], 0))),
                    'allow_embed'    => (int)self::pick($row, ['movie_allowembed', 'allow_embed'], 1) === 1 ? 1 : 0,
                    'submit_email'   => mb_substr(trim((string)self::pick($row, ['movie_submitemail'], '')), 0, 180),
                    'submit_ip'      => mb_substr(trim((string)self::pick($row, ['movie_submitip'], '')), 0, 45),
                    'vote_all_sum'   => max(0, (int)self::pick($row, ['movie_vote_allgemein'], 0)),
                    'vote_all_cnt'   => max(0, (int)self::pick($row, ['movie_votestotal_allgemein'], 0)),
                    'vote_vid_sum'   => max(0, (int)self::pick($row, ['movie_vote_video'], 0)),
                    'vote_vid_cnt'   => max(0, (int)self::pick($row, ['movie_votestotal_video'], 0)),
                    'vote_aud_sum'   => max(0, (int)self::pick($row, ['movie_vote_audio'], 0)),
                    'vote_aud_cnt'   => max(0, (int)self::pick($row, ['movie_votestotal_audio'], 0)),
                    'created_at'     => max(1, (int)self::pick($row, ['movie_time', 'created_at'], time())),
                    'publish_at'     => max(0, (int)self::pick($row, ['movie_timeview', 'publish_at'], 0)),
                ]);
                $this->core->saveMap('video', $lid, $newId);
                $imported['videos']++;
            }
        }

        if (!empty($detected['video_comments']['table']) && $this->requireTarget('plug_video_comments', 'Video-Kommentare', $errors)) {
            foreach ($this->fetchAll((string)$detected['video_comments']['table']) as $row) {
                $lid = (int)self::pick($row, ['id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('vid_comm', $lid) > 0) {
                    $skipped['video_comments']++;
                    continue;
                }
                $vidId = $this->core->getMappedId('video', (int)self::pick($row, ['movie_comment_sid', 'video_id'], 0));
                $body = trim(LegacyImporter::normalizeText((string)self::pick($row, ['movie_comment_text', 'body'], '')));
                if ($vidId <= 0 || $body === '') {
                    $skipped['video_comments']++;
                    continue;
                }
                $newId = $this->targetDb->insert('plug_video_comments', [
                    'video_id'    => $vidId,
                    'user_id'     => $this->mapUser((int)self::pick($row, ['movie_comment_autorid', 'user_id'], 0)),
                    'author_name' => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['movie_comment_autor', 'author_name'], 'Gast'))), 0, 80) ?: 'Gast',
                    'body'        => $body,
                    'edit_info'   => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['movie_comment_edit'], ''))), 0, 200),
                    'created_at'  => max(1, (int)self::pick($row, ['movie_comment_time', 'created_at'], time())),
                ]);
                $this->core->saveMap('vid_comm', $lid, $newId);
                $imported['video_comments']++;
            }
        }

        if (!empty($detected['video_playlists']['table']) && $this->requireTarget('plug_video_playlists', 'Video-Playlisten', $errors)) {
            foreach ($this->fetchAll((string)$detected['video_playlists']['table']) as $row) {
                $lid = (int)self::pick($row, ['movie_pl_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('vid_pl', $lid) > 0) {
                    $skipped['video_playlists']++;
                    continue;
                }
                $name = mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['movie_pl_name', 'name'], 'Playlist ' . $lid))), 0, 120);
                $newId = $this->targetDb->insert('plug_video_playlists', ['name' => $name]);
                $this->core->saveMap('vid_pl', $lid, $newId);
                $imported['video_playlists']++;
            }
        }

        if (!empty($detected['video_playlist_items']['table']) && $this->requireTarget('plug_video_playlist_items', 'Playlist-Einträge', $errors)) {
            $sort = 1;
            foreach ($this->fetchAll((string)$detected['video_playlist_items']['table']) as $row) {
                $lid = (int)self::pick($row, ['movie_plitem_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('vid_pli', $lid) > 0) {
                    $skipped['video_playlist_items']++;
                    continue;
                }
                $plId = $this->core->getMappedId('vid_pl', (int)self::pick($row, ['movie_plitem_subid', 'playlist_id'], 0));
                $vId = $this->core->getMappedId('video', (int)self::pick($row, ['movie_plitem_movieid', 'video_id'], 0));
                if ($plId <= 0 || $vId <= 0) {
                    $skipped['video_playlist_items']++;
                    continue;
                }
                $newId = $this->targetDb->insert('plug_video_playlist_items', [
                    'playlist_id' => $plId,
                    'video_id'    => $vId,
                    'sorting'     => $sort++,
                ]);
                $this->core->saveMap('vid_pli', $lid, $newId);
                $imported['video_playlist_items']++;
            }
        }
    }

    // ==================== 6. USER AWARDS ====================

    /** @param array<string, mixed> $detected @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importAwards(array $detected, array &$imported, array &$skipped, array &$errors): void
    {
        if (!empty($detected['awards']['table']) && $this->requireTarget('plug_awards', 'User Awards', $errors)) {
            foreach ($this->fetchAll((string)$detected['awards']['table']) as $row) {
                $lid = (int)self::pick($row, ['id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('award', $lid) > 0) {
                    $skipped['awards']++;
                    continue;
                }
                $title = mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['award_title', 'title'], 'Award ' . $lid))), 0, 120);
                $origFile = basename(trim((string)self::pick($row, ['award_pic'], '')));
                $diskFile = basename(trim((string)self::pick($row, ['award_pic_new', 'image_file'], '')));
                if ($diskFile === '') {
                    $diskFile = $origFile;
                }
                $newId = $this->targetDb->insert('plug_awards', [
                    'title'           => $title,
                    'description'     => LegacyImporter::normalizeText((string)self::pick($row, ['award_text', 'description'], '')),
                    'icon_name'       => 'award',
                    'badge_color'     => '16a34a',
                    'is_active'       => (int)self::pick($row, ['award_off', 'is_active'], 1) === 0 ? 0 : 1,
                    'sorting'         => (int)self::pick($row, ['award_sort', 'sorting'], 10),
                    'image_file'      => $diskFile,
                    'image_orig_name' => $origFile,
                    'image_width'     => max(0, (int)self::pick($row, ['award_width'], 0)),
                    'image_height'    => max(0, (int)self::pick($row, ['award_height'], 0)),
                    'image_size'      => max(0, (int)self::pick($row, ['award_size'], 0)),
                    'link_url'        => Security::sanitizeUrl(trim((string)self::pick($row, ['award_link'], '')), true),
                    'created_by'      => $this->mapUser((int)self::pick($row, ['award_id_new'], 0)),
                    'created_by_name' => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['award_nick_new'], ''))), 0, 80),
                    'updated_by'      => $this->mapUser((int)self::pick($row, ['award_editid'], 0)),
                    'updated_by_name' => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['award_editnick'], ''))), 0, 80),
                    'updated_at'      => max(0, (int)self::pick($row, ['award_edittime'], 0)),
                    'edit_count'      => max(0, (int)self::pick($row, ['award_edit_count'], 0)),
                    'created_at'      => max(1, (int)self::pick($row, ['award_time', 'created_at'], time())),
                ]);
                $this->core->saveMap('award', $lid, $newId);
                $imported['awards']++;
            }
        }

        if (!empty($detected['user_awards']['table']) && $this->requireTarget('plug_user_awards', 'Award-Verleihungen', $errors)) {
            foreach ($this->fetchAll((string)$detected['user_awards']['table']) as $row) {
                $legacyUid = (int)self::pick($row, ['award_history_id', 'user_id'], 0);
                $uid = $this->mapUser($legacyUid);
                if ($uid <= 0) {
                    $skipped['user_awards']++;
                    continue;
                }
                foreach ($row as $col => $val) {
                    if (preg_match('/^award_(\d+)$/', (string)$col, $m) !== 1) {
                        continue;
                    }
                    $ts = (int)$val;
                    if ($ts <= 0) {
                        continue;
                    }
                    $legacyAid = (int)$m[1];
                    $aid = $this->core->getMappedId('award', $legacyAid);
                    $pairKey = ($legacyUid * 10000) + $legacyAid;
                    if ($aid <= 0 || $this->core->getMappedId('user_award', $pairKey) > 0) {
                        $skipped['user_awards']++;
                        continue;
                    }
                    $newId = $this->targetDb->insert('plug_user_awards', [
                        'award_id'   => $aid,
                        'user_id'    => $uid,
                        'reason'     => 'Importiert',
                        'awarded_by' => 0,
                        'awarded_at' => $ts > 100000 ? $ts : time(),
                    ]);
                    $this->core->saveMap('user_award', $pairKey, $newId);
                    $imported['user_awards']++;
                }
            }
        }

        // Gewählten Forum-Award pro Benutzer (pk__user.user_award_forum -> mnc_plug_user_award_forum) übernehmen
        if (!empty($detected['users']['table']) && $this->core->targetTableExists('plug_user_award_forum')) {
            try {
                $uTbl = (string)$detected['users']['table'];
                $cols = array_column($this->sourcePdo->query('SHOW COLUMNS FROM `' . $uTbl . '`')->fetchAll(PDO::FETCH_ASSOC), 'Field');
                if (in_array('user_award_forum', $cols, true)) {
                    $uRows = $this->sourcePdo->query('SELECT user_id, user_award_forum FROM `' . $uTbl . '` WHERE user_award_forum > 0')->fetchAll(PDO::FETCH_ASSOC);
                    $fTbl = $this->targetDb->table('plug_user_award_forum');
                    foreach ($uRows as $ur) {
                        $uid = $this->mapUser((int)$ur['user_id']);
                        $aid = $this->core->getMappedId('award', (int)$ur['user_award_forum']);
                        if ($uid <= 0 || $aid <= 0) {
                            continue;
                        }
                        $ex = $this->targetDb->fetchOne("SELECT user_id FROM {$fTbl} WHERE user_id = ? LIMIT 1", [$uid]);
                        if ($ex === null) {
                            $this->targetDb->insert('plug_user_award_forum', [
                                'user_id'    => $uid,
                                'award_id'   => $aid,
                                'updated_at' => time(),
                            ]);
                        }
                    }
                }
            } catch (\Throwable) {
            }
        }
    }

    // ==================== 7. SPENDEN & CLANKASSE ====================

    /** @param array<string, mixed> $detected @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importDonationsAndTreasury(array $detected, array &$imported, array &$skipped, array &$errors): void
    {
        if (!empty($detected['donation_costs']['table']) && $this->requireTarget('plug_donation_costs', 'Monatliche Fixkosten', $errors)) {
            $sort = 10;
            foreach ($this->fetchAll((string)$detected['donation_costs']['table']) as $row) {
                $lid = (int)self::pick($row, ['sp_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('don_cost', $lid) > 0) {
                    $skipped['donation_costs']++;
                    continue;
                }
                $cents = abs(self::parseEuroToCents(self::pick($row, ['sp_payment', 'amount'], 0)));
                $title = mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['sp_text', 'title'], 'Fixkosten'))), 0, 160);
                $newId = $this->targetDb->insert('plug_donation_costs', [
                    'title'        => $title ?: 'Fixkosten',
                    'amount_cents' => $cents,
                    'sorting'      => $sort,
                    'is_active'    => 1,
                    'created_at'   => time(),
                ]);
                $sort += 10;
                $this->core->saveMap('don_cost', $lid, $newId);
                $imported['donation_costs']++;
            }
        }

        if (!empty($detected['donations']['table']) && $this->requireTarget('plug_donations', 'Spenden', $errors)) {
            foreach ($this->fetchAll((string)$detected['donations']['table']) as $row) {
                $lid = (int)self::pick($row, ['sp_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('donation', $lid) > 0) {
                    $skipped['donations']++;
                    continue;
                }
                $cents = abs(self::parseEuroToCents(self::pick($row, ['sp_payment', 'amount'], 0)));
                if ($cents <= 0) {
                    $skipped['donations']++;
                    continue;
                }
                $uid = $this->mapUser((int)self::pick($row, ['sp_userid', 'user_id'], 0));
                $donor = 'Spender';
                if ($uid > 0) {
                    $uName = (string)($this->targetDb->fetchValue('SELECT username FROM ' . $this->targetDb->table('users') . ' WHERE id = ? LIMIT 1', [$uid]) ?? '');
                    if ($uName !== '') {
                        $donor = $uName;
                    }
                }
                $payload = [
                    'donor_name'   => mb_substr($donor, 0, 80),
                    'amount_cents' => $cents,
                    'note'         => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['sp_text', 'note'], ''))), 0, 200),
                    'is_anonymous' => $uid <= 0 ? 1 : 0,
                    'donated_at'   => max(1, (int)self::pick($row, ['sp_time', 'donated_at'], time())),
                ];
                if ($this->core->targetColumnExists('plug_donations', 'user_id')) {
                    $payload['user_id'] = $uid;
                }
                $newId = $this->targetDb->insert('plug_donations', $payload);
                $this->core->saveMap('donation', $lid, $newId);
                $imported['donations']++;
            }
        }

        if (!empty($detected['treasury']['table']) && $this->requireTarget('plug_treasury', 'Clankasse', $errors)) {
            foreach ($this->fetchAll((string)$detected['treasury']['table']) as $row) {
                $lid = (int)self::pick($row, ['id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('treasury', $lid) > 0) {
                    $skipped['treasury']++;
                    continue;
                }
                $cents = abs(self::parseEuroToCents(self::pick($row, ['cash_money', 'amount'], 0)));
                $isExp = (int)self::pick($row, ['cash_minus'], 0) === 1;
                $ts = max(1, (int)self::pick($row, ['cash_booked', 'booked_at'], time()));
                $payload = [
                    'entry_type'   => $isExp ? 'expense' : 'income',
                    'amount_cents' => $cents,
                    'category'     => $isExp ? 'Ausgabe' : 'Beitrag',
                    'description'  => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['cash_desc', 'description'], ''))), 0, 255),
                    'user_id'      => $this->mapUser((int)self::pick($row, ['cash_id', 'user_id'], 0)),
                    'booked_at'    => $ts,
                    'created_at'   => $ts,
                ];
                if ($this->core->targetColumnExists('plug_treasury', 'user_nick')) {
                    $payload['user_nick'] = mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['cash_nick'], ''))), 0, 80);
                }
                if ($this->core->targetColumnExists('plug_treasury', 'is_active')) {
                    $payload['is_active'] = (int)self::pick($row, ['cash_aktiv'], 1) === 1 ? 1 : 0;
                }
                $newId = $this->targetDb->insert('plug_treasury', $payload);
                $this->core->saveMap('treasury', $lid, $newId);
                $imported['treasury']++;
            }
        }
    }

    // ==================== 8. LINK-US BANNER ====================

    /** @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importLinkUs(string $table, array &$imported, array &$skipped, array &$errors): void
    {
        if (!$this->requireTarget('plug_linkus_banners', 'LinkUs-Banner', $errors)) {
            return;
        }
        foreach ($this->fetchAll($table) as $row) {
            $lid = (int)self::pick($row, ['id'], 0);
            if ($lid <= 0 || $this->core->getMappedId('linkus', $lid) > 0) {
                $skipped['linkus']++;
                continue;
            }
            $img = LegacyImporter::mapLegacyMediaUrl(trim((string)self::pick($row, ['banner_image', 'image_url'], '')));
            if ($img === '') {
                $skipped['linkus']++;
                continue;
            }
            $newId = $this->targetDb->insert('plug_linkus_banners', [
                'title'       => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['banner_name', 'title'], 'Banner ' . $lid))), 0, 120),
                'image_url'   => mb_substr($img, 0, 255),
                'target_url'  => Security::sanitizeUrl(trim((string)self::pick($row, ['banner_url', 'target_url'], '')), true),
                'target_attr' => (string)self::pick($row, ['banner_target', 'target_attr'], '_blank') ?: '_blank',
                'alt_text'    => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['banner_alt', 'alt_text'], ''))), 0, 160),
                'width_px'    => 0,
                'height_px'   => 0,
                'sorting'     => (int)self::pick($row, ['banner_sorting', 'sorting'], 10),
                'is_active'   => (int)self::pick($row, ['banner_aktiv', 'is_active'], 1) === 1 ? 1 : 0,
                'created_at'  => max(1, (int)self::pick($row, ['banner_date', 'created_at'], time())),
            ]);
            $this->core->saveMap('linkus', $lid, $newId);
            $imported['linkus']++;
        }
    }

    // ==================== 9. BEDANKOMAT (FORUM THANKS) ====================

    /** @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importForumThanks(string $table, array &$imported, array &$skipped, array &$errors): void
    {
        if (!$this->requireTarget('forum_thanks', 'Bedankomat', $errors)) {
            return;
        }
        foreach ($this->fetchAll($table) as $row) {
            $lid = (int)self::pick($row, ['thank_id', 'id'], 0);
            if ($lid <= 0 || $this->core->getMappedId('thanks', $lid) > 0) {
                $skipped['forum_thanks']++;
                continue;
            }
            $postId = $this->core->getMappedId('forum_post', (int)self::pick($row, ['thank_postid', 'post_id'], 0));
            $rawUsers = trim((string)self::pick($row, ['thank_user', 'user_id'], ''));
            $tokens = preg_split('/[|,;\s]+/', $rawUsers, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $legacyUserIds = [];
            foreach ($tokens as $tok) {
                $luid = (int)$tok;
                if ($luid > 0) {
                    $legacyUserIds[$luid] = $luid;
                }
            }
            if ($postId <= 0 || $legacyUserIds === []) {
                $skipped['forum_thanks']++;
                continue;
            }

            // In Alt-Tabellen enthält thank_last oft die letzte User-ID (z. B. 1) statt eines Unix-Timestamps
            $rawTime = (int)self::pick($row, ['created_at', 'thank_time', 'thank_date', 'thank_last'], 0);
            $createdAt = $rawTime >= 946684800 ? $rawTime : time();

            $firstTargetId = 0;
            foreach ($legacyUserIds as $luid) {
                $uid = $this->mapUser($luid);
                if ($uid <= 0) {
                    $skipped['forum_thanks']++;
                    continue;
                }
                $exists = $this->targetDb->fetchValue(
                    'SELECT id FROM ' . $this->targetDb->table('forum_thanks') . ' WHERE post_id = ? AND user_id = ? LIMIT 1',
                    [$postId, $uid]
                );
                if ($exists !== null) {
                    if ($firstTargetId === 0) {
                        $firstTargetId = (int)$exists;
                    }
                    $skipped['forum_thanks']++;
                    continue;
                }
                $newId = $this->targetDb->insert('forum_thanks', [
                    'post_id'    => $postId,
                    'user_id'    => $uid,
                    'created_at' => $createdAt,
                ]);
                if ($firstTargetId === 0) {
                    $firstTargetId = $newId;
                }
                $imported['forum_thanks']++;
            }

            if ($firstTargetId > 0) {
                $this->core->saveMap('thanks', $lid, $firstTargetId);
            }
        }
    }

    // ==================== 10. SITE-TICKER / CRAWLER ====================

    /** @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importTicker(string $table, array &$imported, array &$skipped, array &$errors): void
    {
        if (!$this->requireTarget('site_crawler', 'Site-Ticker / Crawler', $errors)) {
            return;
        }
        foreach ($this->fetchAll($table) as $row) {
            $slotId = (int)self::pick($row, ['crawler_id', 'slot_id'], -1);
            if ($slotId < 0 || $slotId > 3 || $this->core->getMappedId('ticker', $slotId + 1) > 0) {
                $skipped['ticker']++;
                continue;
            }
            $data = [
                'is_active'      => (int)self::pick($row, ['crawler_active', 'is_active'], 0) === 1 ? 1 : 0,
                'position'       => max(0, min(3, (int)self::pick($row, ['crawler_position', 'position'], 1))),
                'direction'      => max(0, min(4, (int)self::pick($row, ['crawler_direction', 'direction'], 0))),
                'width_val'      => max(10, (int)self::pick($row, ['crawler_width', 'width_val'], 100)),
                'width_unit'     => trim((string)self::pick($row, ['crawler_widthtyp', 'width_unit'], '%')) === 'px' ? 'px' : '%',
                'height_px'      => max(16, (int)self::pick($row, ['crawler_height', 'height_px'], 34)),
                'speed_sec'      => max(5, min(120, (int)self::pick($row, ['crawler_speed', 'speed_sec'], 28))),
                'pause_on_hover' => (int)self::pick($row, ['crawler_mouseover', 'pause_on_hover'], 1) === 1 ? 1 : 0,
                'content'        => LegacyImporter::rewriteLegacyMedia(LegacyImporter::normalizeText((string)self::pick($row, ['crawler_content', 'content'], ''))),
                'updated_at'     => time(),
            ];
            $exists = $this->targetDb->fetchValue('SELECT slot_id FROM ' . $this->targetDb->table('site_crawler') . ' WHERE slot_id = ? LIMIT 1', [$slotId]);
            if ($exists !== null) {
                $this->targetDb->update('site_crawler', $data, ['slot_id' => $slotId]);
            } else {
                $data['slot_id'] = $slotId;
                $this->targetDb->insert('site_crawler', $data);
            }
            $this->core->saveMap('ticker', $slotId + 1, $slotId + 1);
            $imported['ticker']++;
        }
    }

    // ==================== 11. MEMBERLISTE / SQUADS & DIENSTGRADE ====================

    /** @param array<string, mixed> $detected @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importSquads(array $detected, array &$imported, array &$skipped, array &$errors): void
    {
        if (!empty($detected['squads']['table']) && $this->requireTarget('plug_squads', 'Squads / Teams', $errors)) {
            foreach ($this->fetchAll((string)$detected['squads']['table']) as $row) {
                $lid = (int)self::pick($row, ['id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('squad', $lid) > 0) {
                    $skipped['squads']++;
                    continue;
                }
                $name = mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['list_name', 'name'], 'Squad ' . $lid))), 0, 120);
                $newId = $this->targetDb->insert('plug_squads', [
                    'name'           => $name,
                    'game'           => '',
                    'description'    => LegacyImporter::normalizeText((string)self::pick($row, ['list_desc', 'description'], '')),
                    'banner_file'    => basename(trim((string)self::pick($row, ['list_pic', 'banner_file'], ''))),
                    'banner_width'   => max(0, (int)self::pick($row, ['list_pic_width'], 0)),
                    'banner_height'  => max(0, (int)self::pick($row, ['list_pic_height'], 0)),
                    'is_collapsible' => (int)self::pick($row, ['list_klapp'], 0) === 1 ? 1 : 0,
                    'back_link'      => (int)self::pick($row, ['list_back_link'], 0) === 1 ? 1 : 0,
                    'use_bg'         => (int)self::pick($row, ['list_back'], 0) === 1 ? 1 : 0,
                    'bg_repeat'      => (int)self::pick($row, ['list_background'], 0) === 1 ? 1 : 0,
                    'sorting'        => (int)self::pick($row, ['list_sort', 'sorting'], 10),
                    'is_active'      => (int)self::pick($row, ['list_aktiv', 'is_active'], 1) === 1 ? 1 : 0,
                ]);
                $this->core->saveMap('squad', $lid, $newId);
                $imported['squads']++;
            }
        }

        if (!empty($detected['squad_ranks']['table']) && $this->requireTarget('plug_squad_ranks', 'Dienstgrade', $errors)) {
            foreach ($this->fetchAll((string)$detected['squad_ranks']['table']) as $row) {
                $lid = (int)self::pick($row, ['id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('squad_rank', $lid) > 0) {
                    $skipped['squad_ranks']++;
                    continue;
                }
                $newId = $this->targetDb->insert('plug_squad_ranks', [
                    'title'       => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['grad_title', 'title'], 'Rang ' . $lid))), 0, 120),
                    'alt_text'    => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['grad_alt', 'alt_text'], ''))), 0, 120),
                    'icon_file'   => basename(trim((string)self::pick($row, ['grad_pic', 'icon_file'], ''))),
                    'icon_width'  => max(0, (int)self::pick($row, ['grad_pic_width'], 0)),
                    'icon_height' => max(0, (int)self::pick($row, ['grad_pic_height'], 0)),
                    'sorting'     => (int)self::pick($row, ['grad_sort', 'sorting'], 10),
                    'is_active'   => (int)self::pick($row, ['grad_aktiv', 'is_active'], 1) === 1 ? 1 : 0,
                ]);
                $this->core->saveMap('squad_rank', $lid, $newId);
                $imported['squad_ranks']++;
            }
        }
    }

    // ==================== 12. WARPLANER ====================

    /** @param array<string, mixed> $detected @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importWars(array $detected, array &$imported, array &$skipped, array &$errors): void
    {
        if (!empty($detected['wars']['table']) && $this->requireTarget('plug_wars', 'Clanwars', $errors)) {
            foreach ($this->fetchAll((string)$detected['wars']['table']) as $row) {
                $lid = (int)self::pick($row, ['id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('war', $lid) > 0) {
                    $skipped['wars']++;
                    continue;
                }
                $d = max(1, (int)self::pick($row, ['war_tag'], 1));
                $m = max(1, (int)self::pick($row, ['war_monat'], 1));
                $y = max(2000, (int)self::pick($row, ['war_jahr'], (int)date('Y')));
                $h = max(0, min(23, (int)self::pick($row, ['war_std'], 20)));
                $mi = max(0, min(59, (int)self::pick($row, ['war_min'], 0)));
                $matchAt = mktime($h, $mi, 0, $m, $d, $y) ?: time();
                $us = max(0, (int)self::pick($row, ['war_won_end'], 0));
                $them = max(0, (int)self::pick($row, ['war_lost_end'], 0));
                $status = (int)self::pick($row, ['war_old'], 0) === 1 ? ($us > $them ? 'won' : ($us < $them ? 'lost' : 'draw')) : 'upcoming';

                $newId = $this->targetDb->insert('plug_wars', [
                    'squad_name' => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['war_squad'], 'Main'))), 0, 80) ?: 'Main',
                    'opponent'   => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['war_teamname', 'war_clantag'], 'Gegner'))), 0, 120) ?: 'Gegner',
                    'game'       => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['war_games'], ''))), 0, 80),
                    'match_type' => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['war_typ'], '5on5'))), 0, 60),
                    'maps'       => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['war_maps'], ''))), 0, 255),
                    'match_at'   => $matchAt,
                    'score_us'   => $us,
                    'score_them' => $them,
                    'status'     => $status,
                    'report'     => LegacyImporter::rewriteLegacyMedia(LegacyImporter::normalizeText((string)self::pick($row, ['war_info'], ''))),
                    'created_at' => max(1, (int)self::pick($row, ['war_time_anfrage'], $matchAt)),
                ]);
                $this->core->saveMap('war', $lid, $newId);
                $imported['wars']++;
            }
        }

        if (!empty($detected['war_results']['table']) && $this->requireTarget('plug_war_results', 'War-Runden', $errors)) {
            $sort = 1;
            foreach ($this->fetchAll((string)$detected['war_results']['table']) as $row) {
                $lid = (int)self::pick($row, ['id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('war_res', $lid) > 0) {
                    $skipped['war_results']++;
                    continue;
                }
                $warId = $this->core->getMappedId('war', (int)self::pick($row, ['result_id', 'war_id'], 0));
                if ($warId <= 0) {
                    $skipped['war_results']++;
                    continue;
                }
                $newId = $this->targetDb->insert('plug_war_results', [
                    'war_id'          => $warId,
                    'map_id'          => max(0, (int)self::pick($row, ['result_map_id'], 0)),
                    'map_name'        => mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['result_map'], 'Map'))), 0, 120),
                    'map_image'       => basename(trim((string)self::pick($row, ['result_map_pic'], ''))),
                    'score_us'        => max(0, (int)self::pick($row, ['result_wir'], 0)),
                    'score_them'      => max(0, (int)self::pick($row, ['result_gegner'], 0)),
                    'screen_image'    => basename(trim((string)self::pick($row, ['result_screen'], ''))),
                    'player_ids_json' => '[]',
                    'sorting'         => $sort++,
                ]);
                $this->core->saveMap('war_res', $lid, $newId);
                $imported['war_results']++;
            }
        }
    }

    // ==================== 13. TURNIERMANAGER ====================

    /** @param array<string, mixed> $detected @param array<string, int> $imported @param array<string, int> $skipped @param list<string> $errors */
    private function importTournaments(array $detected, array &$imported, array &$skipped, array &$errors): void
    {
        if (!empty($detected['tournaments']['table']) && $this->requireTarget('plug_tournaments', 'Turniere', $errors)) {
            foreach ($this->fetchAll((string)$detected['tournaments']['table']) as $row) {
                $lid = (int)self::pick($row, ['turnier_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('tourn', $lid) > 0) {
                    $skipped['tournaments']++;
                    continue;
                }
                $title = mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['turnier_title', 'title'], 'Turnier #' . $lid))), 0, 160);
                $isFin = (int)self::pick($row, ['turnier_finish'], 0) === 1;
                $newId = $this->targetDb->insert('plug_tournaments', [
                    'title'            => $title,
                    'game'             => '',
                    'format'           => ((int)self::pick($row, ['turnier_groupid'], 0) > 0) ? 'group_ko' : 'ko',
                    'team_size'        => max(1, (int)self::pick($row, ['turnier_max_player'], 1)),
                    'max_participants' => max(2, (int)self::pick($row, ['turnier_teams'], 16)),
                    'status'               => $isFin ? 'finished' : 'open',
                    'is_finished'          => $isFin ? 1 : 0,
                    'rules'                => LegacyImporter::rewriteLegacyMedia(LegacyImporter::normalizeText((string)self::pick($row, ['turnier_rules'], ''))),
                    'info_text'            => LegacyImporter::rewriteLegacyMedia(LegacyImporter::normalizeText((string)self::pick($row, ['turnier_info', 'turnier_text'], ''))),
                    'prizes_text'          => LegacyImporter::rewriteLegacyMedia(LegacyImporter::normalizeText((string)self::pick($row, ['turnier_preise', 'turnier_prizes'], ''))),
                    'mapcycle_text'        => LegacyImporter::normalizeText((string)self::pick($row, ['turnier_maps', 'turnier_mapcycle'], '')),
                    'group_slots_json'     => '',
                    'group_active_json'    => '',
                    'group_advancers_json' => '',
                    'starts_at'            => max(0, (int)self::pick($row, ['turnier_reg_beginn'], 0)),
                    'winner_name'      => '',
                    'created_at'       => max(1, (int)self::pick($row, ['turnier_create_time'], time())),
                ]);
                $this->core->saveMap('tourn', $lid, $newId);
                $imported['tournaments']++;
            }
        }

        if (!empty($detected['tournament_entries']['table']) && $this->requireTarget('plug_tournament_entries', 'Turnier-Teilnehmer', $errors)) {
            $seed = 1;
            foreach ($this->fetchAll((string)$detected['tournament_entries']['table']) as $row) {
                $lid = (int)self::pick($row, ['team_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('tourn_entry', $lid) > 0) {
                    $skipped['tournament_entries']++;
                    continue;
                }
                $tid = $this->core->getMappedId('tourn', (int)self::pick($row, ['team_turnier_id', 'tournament_id'], 0));
                if ($tid <= 0) {
                    $skipped['tournament_entries']++;
                    continue;
                }
                $pName = mb_substr(trim(LegacyImporter::normalizeText((string)self::pick($row, ['team_name', 'team_user_nick'], 'Team #' . $lid))), 0, 120) ?: ('Team #' . $lid);
                $newId = $this->targetDb->insert('plug_tournament_entries', [
                    'tournament_id'    => $tid,
                    'user_id'          => $this->mapUser((int)self::pick($row, ['team_user_id'], 0)),
                    'participant_name'   => $pName,
                    'seed'               => $seed++,
                    'checked_in'         => (int)self::pick($row, ['team_aktiv'], 1) === 1 ? 1 : 0,
                    'info_text'          => LegacyImporter::normalizeText((string)self::pick($row, ['team_info', 'team_text'], '')),
                    'team_players_json'  => '',
                    'custom_fields_json' => '',
                    'created_at'         => max(1, (int)self::pick($row, ['team_time'], time())),
                ]);
                $this->core->saveMap('tourn_entry', $lid, $newId);
                $imported['tournament_entries']++;
            }
        }

        if (!empty($detected['tournament_matches']['table']) && $this->requireTarget('plug_tournament_matches', 'Turnier-Matches', $errors)) {
            $slot = 1;
            foreach ($this->fetchAll((string)$detected['tournament_matches']['table']) as $row) {
                $lid = (int)self::pick($row, ['result_id', 'id'], 0);
                if ($lid <= 0 || $this->core->getMappedId('tourn_match', $lid) > 0) {
                    $skipped['tournament_matches']++;
                    continue;
                }
                $tid = $this->core->getMappedId('tourn', (int)self::pick($row, ['result_turnier_id', 'tournament_id'], 0));
                if ($tid <= 0) {
                    $skipped['tournament_matches']++;
                    continue;
                }
                $ea = $this->core->getMappedId('tourn_entry', (int)self::pick($row, ['result_player_id_a'], 0));
                $eb = $this->core->getMappedId('tourn_entry', (int)self::pick($row, ['result_player_id_b'], 0));
                $sa = max(0, (int)self::pick($row, ['result_a'], 0));
                $sb = max(0, (int)self::pick($row, ['result_b'], 0));
                $win = $sa > $sb ? $ea : ($sb > $sa ? $eb : 0);
                $newId = $this->targetDb->insert('plug_tournament_matches', [
                    'tournament_id'   => $tid,
                    'round_num'       => max(1, (int)self::pick($row, ['result_round'], 1)),
                    'match_slot'      => $slot++,
                    'entry_a_id'      => $ea,
                    'entry_b_id'      => $eb,
                    'score_a'         => $sa,
                    'score_b'         => $sb,
                    'winner_entry_id' => $win,
                    'status'          => (int)self::pick($row, ['result_checked'], 0) === 1 ? 'done' : 'open',
                    'played_at'       => max(0, (int)self::pick($row, ['result_time'], 0)),
                ]);
                $this->core->saveMap('tourn_match', $lid, $newId);
                $imported['tournament_matches']++;
            }
        }
    }
}
