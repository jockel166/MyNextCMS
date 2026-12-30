<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;

/**
 * FAQ-Kategorien & Fragen-Model (mnc_faq_categories, mnc_faqs).
 */
final class Faq
{
    public function __construct(
        private readonly Database $db
    ) {
    }

    /** @return array<string, mixed>|null */
    public function findCategory(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('faq_categories') . ' WHERE id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * @param list<string>|null $activePluginSlugs null = alle (ACP), array = nur Core + aktive Plugins (Frontend)
     * @return list<array<string, mixed>>
     */
    public function listCategories(?array $activePluginSlugs = null): array
    {
        $sql = 'SELECT * FROM ' . $this->db->table('faq_categories');
        $params = [];
        if ($activePluginSlugs !== null) {
            if ($activePluginSlugs === []) {
                $sql .= " WHERE (plugin_slug = '' OR plugin_slug IS NULL)";
            } else {
                $ph = implode(',', array_fill(0, count($activePluginSlugs), '?'));
                $sql .= " WHERE (plugin_slug = '' OR plugin_slug IS NULL OR plugin_slug IN ({$ph}))";
                $params = array_values($activePluginSlugs);
            }
        }
        $sql .= ' ORDER BY sorting ASC, title ASC';
        return $this->db->fetchAll($sql, $params);
    }

    /** @return list<array<string, mixed>> */
    public function listCategoriesWithCounts(): array
    {
        $c = $this->db->table('faq_categories');
        $f = $this->db->table('faqs');
        return $this->db->fetchAll(
            "SELECT c.*, (SELECT COUNT(*) FROM {$f} f WHERE f.category_id = c.id) AS items_count
             FROM {$c} c
             ORDER BY c.sorting ASC, c.title ASC"
        );
    }

    public function createCategory(string $title, string $description = '', int $sorting = 0, string $minRole = 'guest'): int
    {
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 140) {
            throw new InvalidArgumentException('Ungültiger FAQ-Kategorietitel.');
        }
        return $this->db->insert('faq_categories', [
            'title' => $cleanTitle,
            'description' => mb_substr(trim($description), 0, 255),
            'min_role' => $minRole,
            'sorting' => $sorting,
        ]);
    }

    public function updateCategory(int $id, string $title, string $description = '', int $sorting = 0, string $minRole = 'guest'): bool
    {
        if ($this->findCategory($id) === null) {
            return false;
        }
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 140) {
            throw new InvalidArgumentException('Ungültiger FAQ-Kategorietitel.');
        }
        $this->db->update('faq_categories', [
            'title' => $cleanTitle,
            'description' => mb_substr(trim($description), 0, 255),
            'min_role' => $minRole,
            'sorting' => $sorting,
        ], ['id' => $id]);
        return true;
    }

    public function deleteCategory(int $id, int $moveToCategoryId = 0): bool
    {
        if ($id <= 0) {
            return false;
        }
        if ($moveToCategoryId > 0 && $moveToCategoryId !== $id && $this->findCategory($moveToCategoryId) !== null) {
            $this->db->update('faqs', ['category_id' => $moveToCategoryId], ['category_id' => $id]);
        } else {
            $this->db->delete('faqs', ['category_id' => $id]);
        }
        return $this->db->delete('faq_categories', ['id' => $id]) > 0;
    }

    /** @return array<string, mixed>|null */
    public function findItem(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('faqs') . ' WHERE id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * @param list<string>|null $activePluginSlugs null = alle (ACP), array = nur Core + aktive Plugins (Frontend)
     * @return list<array<string, mixed>>
     */
    public function listItems(
        bool $onlyActive = true,
        string $search = '',
        int $categoryId = 0,
        ?array $activePluginSlugs = null
    ): array {
        $f = $this->db->table('faqs');
        $c = $this->db->table('faq_categories');
        $where = ['1 = 1'];
        $params = [];

        if ($onlyActive) {
            $where[] = 'f.is_active = 1';
        }
        if ($categoryId > 0) {
            $where[] = 'f.category_id = ?';
            $params[] = $categoryId;
        }
        if ($activePluginSlugs !== null) {
            if ($activePluginSlugs === []) {
                $where[] = "(f.plugin_slug = '' OR f.plugin_slug IS NULL)";
                $where[] = "(c.plugin_slug = '' OR c.plugin_slug IS NULL)";
            } else {
                $ph = implode(',', array_fill(0, count($activePluginSlugs), '?'));
                $where[] = "(f.plugin_slug = '' OR f.plugin_slug IS NULL OR f.plugin_slug IN ({$ph}))";
                $where[] = "(c.plugin_slug = '' OR c.plugin_slug IS NULL OR c.plugin_slug IN ({$ph}))";
                foreach ($activePluginSlugs as $ps) {
                    $params[] = $ps;
                }
                foreach ($activePluginSlugs as $ps) {
                    $params[] = $ps;
                }
            }
        }
        if (trim($search) !== '') {
            $where[] = '(LOWER(f.question) LIKE LOWER(?) OR LOWER(f.subtitle) LIKE LOWER(?) OR LOWER(f.answer) LIKE LOWER(?))';
            $like = '%' . trim($search) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        return $this->db->fetchAll(
            "SELECT f.*, c.title AS category_title
             FROM {$f} f
             LEFT JOIN {$c} c ON c.id = f.category_id
             WHERE " . implode(' AND ', $where) . '
             ORDER BY c.sorting ASC, c.title ASC, f.sorting ASC, f.question ASC, f.id ASC',
            $params
        );
    }

    public function createItem(
        int $categoryId,
        string $question,
        string $answer,
        int $sorting = 0,
        bool $isActive = true,
        string $minRole = 'guest',
        string $subtitle = ''
    ): int {
        $q = trim($question);
        $a = trim($answer);
        if ($categoryId <= 0 || $q === '' || $a === '') {
            throw new InvalidArgumentException('Kategorie, Frage und Antwort sind Pflichtfelder.');
        }

        return $this->db->insert('faqs', [
            'category_id' => $categoryId,
            'question' => mb_substr($q, 0, 255),
            'subtitle' => mb_substr(trim($subtitle), 0, 255),
            'answer' => $a,
            'min_role' => $minRole,
            'is_active' => $isActive ? 1 : 0,
            'sorting' => $sorting,
            'created_at' => time(),
        ]);
    }

    public function updateItem(
        int $id,
        int $categoryId,
        string $question,
        string $answer,
        int $sorting,
        bool $isActive,
        string $minRole = 'guest',
        string $subtitle = ''
    ): bool {
        if ($this->findItem($id) === null) {
            return false;
        }
        $q = trim($question);
        $a = trim($answer);
        if ($categoryId <= 0 || $q === '' || $a === '') {
            throw new InvalidArgumentException('Kategorie, Frage und Antwort sind Pflichtfelder.');
        }

        $this->db->update('faqs', [
            'category_id' => $categoryId,
            'question' => mb_substr($q, 0, 255),
            'subtitle' => mb_substr(trim($subtitle), 0, 255),
            'answer' => $a,
            'min_role' => $minRole,
            'is_active' => $isActive ? 1 : 0,
            'sorting' => $sorting,
        ], ['id' => $id]);
        return true;
    }

    public function toggleItemActive(int $id): bool
    {
        $row = $this->findItem($id);
        if ($row === null) {
            return false;
        }
        $next = !empty($row['is_active']) ? 0 : 1;
        return $this->db->update('faqs', ['is_active' => $next], ['id' => $id]) > 0;
    }

    public function deleteItem(int $id): bool
    {
        return $this->db->delete('faqs', ['id' => $id]) > 0;
    }

    /**
     * Findet oder erstellt eine FAQ-Kategorie für ein AddOn (idempotent, 0 Duplikate).
     * Bei $ownCategory = false wird eine bestehende Core-Kategorie (z. B. „Allgemein“ oder „BB-Codes“)
     * mitgenutzt, ohne deren plugin_slug zu überschreiben.
     */
    public function syncPluginCategory(
        string $pluginSlug,
        string $title,
        bool $ownCategory = true,
        string $description = '',
        int $sorting = 0,
        string $minRole = 'guest'
    ): int {
        $cleanTitle = trim($title);
        $cleanSlug = trim($pluginSlug);
        if ($cleanTitle === '' || $cleanSlug === '') {
            return 0;
        }

        $tbl = $this->db->table('faq_categories');
        $row = $this->db->fetchOne(
            "SELECT id, plugin_slug FROM {$tbl} WHERE LOWER(title) = LOWER(?) LIMIT 1",
            [$cleanTitle]
        );
        if ($row !== null) {
            $catId = (int)$row['id'];
            if ($ownCategory && (string)($row['plugin_slug'] ?? '') === '') {
                $this->db->update('faq_categories', ['plugin_slug' => $cleanSlug], ['id' => $catId]);
            }
            return $catId;
        }

        return $this->db->insert('faq_categories', [
            'title' => mb_substr($cleanTitle, 0, 140),
            'description' => mb_substr(trim($description), 0, 255),
            'min_role' => $minRole,
            'sorting' => $sorting,
            'plugin_slug' => $ownCategory ? $cleanSlug : '',
        ]);
    }

    /**
     * Legt einen AddOn-FAQ-Eintrag idempotent an (bestehende Admin-Bearbeitungen bleiben erhalten).
     */
    public function seedPluginItem(
        string $pluginSlug,
        int $categoryId,
        string $question,
        string $answer,
        string $subtitle = '',
        int $sorting = 0,
        string $minRole = 'guest'
    ): int {
        $cleanSlug = trim($pluginSlug);
        $q = trim($question);
        $a = trim($answer);
        if ($cleanSlug === '' || $categoryId <= 0 || $q === '' || $a === '') {
            return 0;
        }

        $tbl = $this->db->table('faqs');
        $existing = $this->db->fetchOne(
            "SELECT id, plugin_slug FROM {$tbl} WHERE category_id = ? AND LOWER(question) = LOWER(?) LIMIT 1",
            [$categoryId, $q]
        );
        if ($existing !== null) {
            $itemId = (int)$existing['id'];
            if ((string)($existing['plugin_slug'] ?? '') === '') {
                $this->db->update('faqs', ['plugin_slug' => $cleanSlug], ['id' => $itemId]);
            }
            return $itemId;
        }

        return $this->db->insert('faqs', [
            'category_id' => $categoryId,
            'question' => mb_substr($q, 0, 255),
            'subtitle' => mb_substr(trim($subtitle), 0, 255),
            'answer' => $a,
            'min_role' => $minRole,
            'is_active' => 1,
            'sorting' => $sorting,
            'plugin_slug' => $cleanSlug,
            'created_at' => time(),
        ]);
    }

    /**
     * Prüft, ob für ein AddOn bereits FAQ-Einträge existieren (verhindert Duplikate bei Re-Aktivierung oder Import).
     */
    public function hasPluginEntries(string $pluginSlug): bool
    {
        $cleanSlug = trim($pluginSlug);
        if ($cleanSlug === '') {
            return false;
        }
        $cnt = (int)$this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('faqs') . ' WHERE plugin_slug = ?',
            [$cleanSlug]
        );
        return $cnt > 0;
    }

    /**
     * Entfernt bei Plugin-Deinstallation ausschließlich die zu diesem Plugin gehörenden FAQ-Einträge & -Kategorien.
     */
    public function removePluginEntries(string $pluginSlug): void
    {
        $cleanSlug = trim($pluginSlug);
        if ($cleanSlug === '') {
            return;
        }
        $this->db->delete('faqs', ['plugin_slug' => $cleanSlug]);
        $this->db->delete('faq_categories', ['plugin_slug' => $cleanSlug]);
    }

    /**
     * Legt bei einer frischen Grundpaket-Installation idempotent neutrale Standard-FAQs an
     * (nur wenn noch keine FAQ-Kategorien existieren – überschreibt niemals bestehende Daten).
     */
    public function seedDefaults(): void
    {
        $existingCats = (int)$this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('faq_categories'));
        if ($existingCats > 0) {
            return;
        }

        $catAllg = $this->createCategory('Allgemein', '', 10, 'guest');
        $this->createItem(
            $catAllg,
            'Bildergröße?',
            "Es ist keine manuelle Größenanpassung nötig.\nAb einer bestimmten Abmessung werden hochgeladene Bilder automatisch proportional skaliert.",
            10,
            true,
            'guest'
        );
        $this->createItem(
            $catAllg,
            'Forenregeln',
            "Bitte achte im gesamten Forum auf einen respektvollen, fairen Umgangston.\n\n"
            . "[list=1]"
            . "[*]Keine Beleidigungen, Diskriminierungen oder persönlichen Angriffe."
            . "[*]Bitte nutze vor dem Erstellen eines neuen Themas die Forensuche und wähle das passende Unterforum."
            . "[*]Kein Spam und keine unnötigen Doppelposts – nutze stattdessen die Bearbeiten-Funktion."
            . "[*]Veröffentliche keine privaten Daten anderer Benutzer ohne deren Einverständnis."
            . "[/list]\n\n"
            . "Diese Standardregeln können jederzeit im ACP unter F.A.Q. angepasst werden.",
            20,
            true,
            'guest',
            'Grundregeln für ein faires Miteinander im Forum'
        );

        $catBb = $this->createCategory('BB-Codes', '', 20, 'guest');
        $this->createItem(
            $catBb,
            'Bilder hochladen?',
            'Du kannst eigene Bilder direkt in deinem Persönlichen Bereich unter „Meine Bilder & Anhänge“ hochladen und den erzeugten BB-Code oder Lightbox-Code per Klick kopieren.',
            10,
            true,
            'guest',
            'Bilder direkt auf dem Portal hochladen'
        );
        $this->createItem(
            $catBb,
            'Die Standard BB-Code-Funktionen',
            \MyNextCMS\Services\FaqHelpRenderer::TOKEN_STANDARD,
            20,
            true,
            'guest'
        );
        $this->createItem(
            $catBb,
            'Erweiterte BB-Codes & Smilies',
            \MyNextCMS\Services\FaqHelpRenderer::TOKEN_EXTENDED,
            30,
            true,
            'guest'
        );

        $catPriv = $this->createCategory('Persönlicher Bereich', '', 30, 'user');
        $privItems = [
            ['Avatar', '[icon=user]', 'Im Persönlichen Bereich kannst du einen Avatar aus der Galerie auswählen oder ein eigenes Avatar-Bild hochladen.', 10],
            ['Benutzerprofil', '[icon=user]', 'In deinem Benutzerprofil pflegst du Profildaten, Kontaktdaten, Herkunft und Passwort und legst fest, welche Angaben für andere sichtbar sind.', 20],
            ['Bilder', '[icon=image]', 'Unter „Meine Bilder & Anhänge“ verwaltest du alle selbst hochgeladenen Bilder, kopierst den BB-Code oder entfernst nicht mehr benötigte Dateien.', 30],
            ['Einstellungen', '[icon=settings]', 'In den Einstellungen steuerst du u. a. den Geistmodus, Benachrichtigungen, Privatsphäre-Optionen und die Anzeige von Signaturen.', 40],
            ['Foren-Favoriten', '[icon=star]', 'Über deine Foren-Favoriten behältst du abonnierte Themen im Blick und kannst E-Mail-/PN-Benachrichtigungen je Thema umschalten.', 50],
            ['Freunde', '[icon=users]', 'In der Freundesliste siehst du auf einen Blick, welche Freunde gerade online sind, und kannst schnell eine Nachricht senden.', 60],
            ['Gästebuch', '[icon=book]', 'Jedes Mitglied verfügt über ein eigenes Profil-Gästebuch, dessen Einträge direkt im Persönlichen Bereich verwaltet werden können.', 70],
            ['PN-Center', '[icon=mail]', 'Im PN-Center verwaltest du deinen Posteingang und Postausgang für private Nachrichten mit anderen Mitgliedern.', 80],
            ['Real Foto', '[icon=image]', 'Lade optional ein persönliches Foto hoch und bestimme genau, ab welcher Benutzergruppe es angezeigt werden darf.', 90],
            ['Signatur', '[icon=palette]', 'Erstelle deine persönliche Forensignatur mit BB-Codes und optionalem Signaturbild für deine Beiträge.', 100],
        ];
        foreach ($privItems as [$q, $sub, $ans, $sort]) {
            $this->createItem($catPriv, $q, $ans, $sort, true, 'user', $sub);
        }
    }
}
