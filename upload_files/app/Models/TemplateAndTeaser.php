<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;

/**
 * Clean-Room Template-Block-Manager (mnc_template_overrides, 0 eval()) & Teaser-/News-Slider (mnc_teasers).
 */
final class TemplateAndTeaser
{
    /** @var array<string, array{title: string, desc: string, default: string}> */
    public const array SLOTS = [
        'home_intro_top' => [
            'title' => 'Startseite – Begrüßungsblock (oben)',
            'desc' => 'Wird ganz oben auf der Startseite über den News angezeigt. Platzhalter: {{site_name}}, {{site_slogan}}, {{year}}.',
            'default' => "<div class=\"mnc-card mnc-slot-box\">\n  <h3>Willkommen bei {{site_name}}</h3>\n  <p>{{site_slogan}}</p>\n</div>",
        ],
        'home_bottom' => [
            'title' => 'Startseite – Abschlussblock (unten)',
            'desc' => 'Wird unterhalb aller Inhalte auf der Startseite ausgegeben. Platzhalter: {{site_name}}, {{site_slogan}}, {{year}}.',
            'default' => "<div class=\"mnc-card mnc-slot-box\">\n  <p><strong>{{site_name}}</strong> – Danke für deinen Besuch! Schau auch in unserem Forum vorbei.</p>\n</div>",
        ],
        'header_banner_extra' => [
            'title' => 'Header – Zusatzhinweis / Ankündigungsleiste',
            'desc' => 'Optionaler Balken direkt unter der Hauptnavigation (z. B. Event-Hinweis oder Wartungsinfo).',
            'default' => "<div class=\"mnc-alert mnc-alert-info\">\n  <strong>Hinweis:</strong> Willkommen auf {{site_name}}!\n</div>",
        ],
        'footer_extra' => [
            'title' => 'Footer – Zusatzbereich / Partnerzeile',
            'desc' => 'Zusätzlicher HTML-Block über dem Copyright im Seitenfuß.',
            'default' => "<div class=\"mnc-footer-extra\" style=\"text-align:center;padding:0.5rem 0;\">\n  <span>{{site_name}} &copy; {{year}}</span>\n</div>",
        ],
        'forum_header' => [
            'title' => 'Forum – Kopfbereich / Hinweisbox',
            'desc' => 'Wird über der Forenübersicht angezeigt (z. B. Forenregeln).',
            'default' => "<div class=\"mnc-card mnc-slot-box\">\n  <strong>Forenregeln:</strong> Bitte bleibt freundlich und respektvoll im Umgang miteinander.\n</div>",
        ],
        'login_notice' => [
            'title' => 'Login – Hinweistext',
            'desc' => 'Optionaler Text auf der Anmeldeseite.',
            'default' => "<div class=\"mnc-alert mnc-alert-info\">\n  Bitte melde dich mit deinem Benutzernamen oder deiner E-Mail-Adresse bei <strong>{{site_name}}</strong> an.\n</div>",
        ],
        'register_notice' => [
            'title' => 'Registrierung – Willkommenshinweis',
            'desc' => 'Optionaler Hinweis über dem Registrierungsformular.',
            'default' => "<div class=\"mnc-alert mnc-alert-info\">\n  Willkommen bei <strong>{{site_name}}</strong>! Nach der Registrierung erhältst du eine Bestätigungs-E-Mail.\n</div>",
        ],
        'mail_signature' => [
            'title' => 'E-Mail – Globale Signatur',
            'desc' => 'Standard-Signatur für ausgehende System-E-Mails ({{site_name}}, {{site_url}}, {{year}}).',
            'default' => "Viele Grüße\nDein {{site_name}}-Team",
        ],
    ];

    public function __construct(
        private readonly Database $db
    ) {
    }

    /**
     * Bereinigt Template-HTML strikt gegen PHP-Code, <script>, <iframe>, Event-Handler & javascript:-URLs (0 eval()).
     */
    public static function sanitizeSlotHtml(string $raw): string
    {
        $clean = str_replace(["\0", '<?', '?>'], '', $raw);
        $clean = (string)preg_replace('#<\s*(script|iframe|object|embed|style|form)\b[^>]*>.*?</\s*\1\s*>#is', '', $clean);
        $clean = (string)preg_replace('#<\s*(script|iframe|object|embed|style|meta|link|base)\b[^>]*/?>#is', '', $clean);
        $clean = (string)preg_replace('/\bon[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = (string)preg_replace('/(href|src)\s*=\s*([\'"]?)\s*(?:javascript|vbscript|data):/i', '$1=$2#', $clean);
        return trim(mb_substr($clean, 0, 16000));
    }

    /** @return array<string, array<string, mixed>> */
    public function listOverrides(): array
    {
        $rows = $this->db->fetchAll('SELECT * FROM ' . $this->db->table('template_overrides'));
        $map = [];
        foreach ($rows as $r) {
            $map[(string)$r['slot_key']] = $r;
        }
        return $map;
    }

    public static function isValidSlotKey(string $slotKey): bool
    {
        if (isset(self::SLOTS[$slotKey])) {
            return true;
        }
        if ($slotKey === '' || str_contains($slotKey, '..') || str_starts_with($slotKey, '/') || str_ends_with($slotKey, '/')) {
            return false;
        }
        return preg_match('/^[a-z0-9][a-z0-9_\/\-]{0,79}$/', $slotKey) === 1;
    }

    public function saveOverride(string $slotKey, string $rawHtml, bool $isActive = true, ?string $customTitle = null): void
    {
        $slotKey = trim($slotKey);
        if (!self::isValidSlotKey($slotKey)) {
            throw new InvalidArgumentException('Ungültiger Vorlagenname (erlaubt: a–z, 0–9, _, -, /).');
        }
        $clean = self::sanitizeSlotHtml($rawHtml);
        $title = $customTitle !== null && trim($customTitle) !== ''
            ? mb_substr(trim($customTitle), 0, 140)
            : (self::SLOTS[$slotKey]['title'] ?? ('Eigene Vorlage: ' . $slotKey));
        $existing = $this->db->fetchOne(
            'SELECT id FROM ' . $this->db->table('template_overrides') . ' WHERE slot_key = ? LIMIT 1',
            [$slotKey]
        );
        if ($existing !== null) {
            $this->db->update('template_overrides', [
                'title' => $title,
                'content_html' => $clean,
                'is_active' => $isActive ? 1 : 0,
                'updated_at' => time(),
            ], ['id' => (int)$existing['id']]);
        } else {
            $this->db->insert('template_overrides', [
                'slot_key' => $slotKey,
                'title' => $title,
                'content_html' => $clean,
                'is_active' => $isActive ? 1 : 0,
                'updated_at' => time(),
            ]);
        }
    }

    public function resetOverride(string $slotKey): bool
    {
        return $this->db->delete('template_overrides', ['slot_key' => $slotKey]) > 0;
    }

    public function resetAllOverrides(): int
    {
        return $this->db->execute('DELETE FROM ' . $this->db->table('template_overrides'));
    }

    /**
     * @param array<string, string> $vars
     */
    public function renderSlot(string $slotKey, array $vars = []): string
    {
        if (!self::isValidSlotKey($slotKey)) {
            return '';
        }
        try {
            $row = $this->db->fetchOne(
                'SELECT content_html, is_active FROM ' . $this->db->table('template_overrides') . ' WHERE slot_key = ? LIMIT 1',
                [$slotKey]
            );
        } catch (\Throwable) {
            return '';
        }
        if ($row === null || empty($row['is_active'])) {
            return '';
        }
        $html = (string)($row['content_html'] ?? '');
        if (trim($html) === '') {
            return '';
        }
        $replace = [
            '{{site_name}}' => Security::escape($vars['site_name'] ?? 'MyNextCMS'),
            '{{site_slogan}}' => Security::escape($vars['site_slogan'] ?? ''),
            '{{site_url}}' => Security::escape($vars['site_url'] ?? ''),
            '{{year}}' => date('Y'),
        ];
        return strtr($html, $replace);
    }

    // ==================== Teaser / Content-Slider ====================

    /** @return list<array<string, mixed>> */
    public function listAllTeasers(): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('teasers') . ' ORDER BY sorting ASC, id DESC'
        );
    }

    /** @return list<array<string, mixed>> */
    public function listActiveTeasers(int $limit = 10): array
    {
        $now = time();
        try {
            $rows = $this->db->fetchAll(
                'SELECT * FROM ' . $this->db->table('teasers')
                . ' WHERE is_active = 1 AND (starts_at = 0 OR starts_at <= ?) AND (ends_at = 0 OR ends_at >= ?)'
                . ' ORDER BY sorting ASC, id DESC LIMIT ' . max(1, min(20, $limit)),
                [$now, $now]
            );
            return $rows;
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<string, mixed>|null */
    public function findTeaser(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('teasers') . ' WHERE id = ? LIMIT 1', [$id]);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function createTeaser(array $input): int
    {
        $title = trim((string)($input['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 180) {
            throw new InvalidArgumentException('Bitte einen Teaser-Titel (1–180 Zeichen) angeben.');
        }
        $target = Security::sanitizeUrl((string)($input['target_url'] ?? ''), true);
        $img = Security::sanitizeUrl((string)($input['image_url'] ?? ''), true);

        return $this->db->insert('teasers', [
            'title' => $title,
            'subtitle' => mb_substr(trim((string)($input['subtitle'] ?? '')), 0, 320),
            'image_url' => mb_substr($img, 0, 255),
            'target_url' => mb_substr($target, 0, 500),
            'button_label' => mb_substr(trim((string)($input['button_label'] ?? 'Mehr erfahren')) ?: 'Mehr erfahren', 0, 64),
            'sorting' => (int)($input['sorting'] ?? 0),
            'is_active' => !empty($input['is_active']) ? 1 : 0,
            'starts_at' => max(0, (int)($input['starts_at'] ?? 0)),
            'ends_at' => max(0, (int)($input['ends_at'] ?? 0)),
            'created_at' => time(),
        ]);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function updateTeaser(int $id, array $input): bool
    {
        if ($this->findTeaser($id) === null) {
            return false;
        }
        $title = trim((string)($input['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 180) {
            throw new InvalidArgumentException('Bitte einen Teaser-Titel (1–180 Zeichen) angeben.');
        }
        $target = Security::sanitizeUrl((string)($input['target_url'] ?? ''), true);
        $img = Security::sanitizeUrl((string)($input['image_url'] ?? ''), true);

        $this->db->update('teasers', [
            'title' => $title,
            'subtitle' => mb_substr(trim((string)($input['subtitle'] ?? '')), 0, 320),
            'image_url' => mb_substr($img, 0, 255),
            'target_url' => mb_substr($target, 0, 500),
            'button_label' => mb_substr(trim((string)($input['button_label'] ?? 'Mehr erfahren')) ?: 'Mehr erfahren', 0, 64),
            'sorting' => (int)($input['sorting'] ?? 0),
            'is_active' => !empty($input['is_active']) ? 1 : 0,
            'starts_at' => max(0, (int)($input['starts_at'] ?? 0)),
            'ends_at' => max(0, (int)($input['ends_at'] ?? 0)),
        ], ['id' => $id]);
        return true;
    }

    public function deleteTeaser(int $id): bool
    {
        return $this->db->delete('teasers', ['id' => $id]) > 0;
    }
}
