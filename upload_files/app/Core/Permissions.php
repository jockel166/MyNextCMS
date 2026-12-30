<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

use MyNextCMS\Models\Group;
use MyNextCMS\Models\Role;

/**
 * Zentrale RBAC-Berechtigungsprüfung (Rollen-Basisrechte + Benutzergruppen + Plugin-Rechte).
 */
final class Permissions
{
    /** @var array<string, string> */
    private const array CORE_CATALOG = [
        'acp.access' => 'Zugang zum Administrationsbereich (ACP)',
        'content.manage' => 'Inhalte (News, Artikel, Seiten, Downloads) verwalten',
        'content.publish' => 'Inhalte direkt veröffentlichen',
        'content.submit' => 'Inhalte (News, Artikel, Downloads, Weblinks) zur Freigabe einreichen',
        'links.manage' => 'Weblinks / Verweise & Defekt-Meldungen verwalten',
        'comments.create' => 'Kommentare verfassen',
        'comments.moderate' => 'Kommentare moderieren und löschen',
        'forum.post' => 'Im Forum Themen erstellen, antworten und abstimmen',
        'forum.moderate' => 'Forum moderieren (Anpinnen, Schließen, Verschieben, Löschen)',
        'forum.manage' => 'Forenstruktur, Präfixe und Forenränge im ACP verwalten',
        'pm.use' => 'Private Nachrichten (PN-Center) senden und empfangen',
        'guestbook.moderate' => 'Gästebuch-Einträge moderieren und beantworten',
        'polls.manage' => 'Portal-Umfragen im ACP verwalten',
        'gallery.manage' => 'Bildergalerie-Alben und Bilder verwalten',
        'calendar.manage' => 'Eventkalender-Termine verwalten',
        'shoutbox.post' => 'In der Shoutbox schreiben',
        'shoutbox.moderate' => 'Shoutbox-Einträge moderieren und löschen',
        'faq.manage' => 'FAQ-Einträge und Kategorien verwalten',
        'navigation.manage' => 'Navigation, Dropdowns und Widgets verwalten',
        'users.view' => 'Benutzerliste im ACP einsehen',
        'users.manage' => 'Benutzer anlegen, bearbeiten, sperren & Rollen zuweisen',
        'groups.manage' => 'Benutzergruppen & Rechte verwalten',
        'roles.manage' => 'Rollen & Statusfarben konfigurieren',
        'mail.infomailer' => 'Infomailer / Rundmails versenden',
        'config.manage' => 'Systemkonfiguration, SMTP, Wartung & Rechtliches ändern',
        'themes.manage' => 'Themes & Farb-Presets verwalten',
        'backups.manage' => 'Datenbank-Backups & Bereinigungen ausführen',
        'plugins.manage' => 'Plugins installieren, aktivieren und entfernen',
        'profile.edit_own' => 'Eigenes Profil & Konto bearbeiten',
        'members.view' => 'Mitgliederliste & Profile ansehen',
    ];

    /**
     * Standard-Basisrechte pro Systemrolle (werden mit Benutzergruppen-Rechten vereinigt).
     *
     * @var array<string, list<string>>
     */
    private const array ROLE_DEFAULTS = [
        'guest' => ['members.view'],
        'banned' => [],
        'user' => ['members.view', 'profile.edit_own', 'comments.create', 'content.submit', 'forum.post', 'pm.use', 'shoutbox.post'],
        'junior' => ['members.view', 'profile.edit_own', 'comments.create', 'content.submit', 'forum.post', 'pm.use', 'shoutbox.post'],
        'member' => ['members.view', 'profile.edit_own', 'comments.create', 'content.submit', 'forum.post', 'pm.use', 'shoutbox.post'],
        'vip' => ['members.view', 'profile.edit_own', 'comments.create', 'content.submit', 'forum.post', 'pm.use', 'shoutbox.post'],
        'mod' => [
            'members.view', 'profile.edit_own', 'comments.create', 'content.submit', 'forum.post', 'forum.moderate', 'pm.use', 'shoutbox.post', 'shoutbox.moderate',
            'acp.access', 'comments.moderate', 'guestbook.moderate', 'content.manage', 'users.view',
        ],
        'supermod' => [
            'members.view', 'profile.edit_own', 'comments.create', 'content.submit', 'forum.post', 'forum.moderate', 'forum.manage', 'pm.use', 'shoutbox.post', 'shoutbox.moderate',
            'acp.access', 'comments.moderate', 'guestbook.moderate', 'polls.manage', 'gallery.manage', 'calendar.manage', 'content.manage', 'content.publish', 'links.manage',
            'faq.manage', 'users.view', 'users.manage',
        ],
        'admin' => ['*'],
        'mainadmin' => ['*'],
    ];

    /** @var array<string, string> */
    private array $extraPermissions = [];

    public function __construct(
        private readonly Role $roles,
        private readonly Group $groups
    ) {
    }

    /**
     * Registriert zusätzliche Berechtigungen (z. B. aus dem PluginManager).
     *
     * @param array<string, string> $permissions
     */
    public function registerExtra(array $permissions): void
    {
        foreach ($permissions as $key => $label) {
            if ($key !== '' && $label !== '') {
                $this->extraPermissions[$key] = $label;
            }
        }
    }

    /**
     * Liefert den gesamten Rechtekatalog (Core + aktive Plugins).
     *
     * @return array<string, string>
     */
    public function catalog(): array
    {
        return array_merge(self::CORE_CATALOG, $this->extraPermissions);
    }

    /**
     * Ermittelt die effektiven Berechtigungen eines Benutzers (Rolle + Gruppe).
     *
     * @param array<string, mixed>|null $user
     * @return list<string>
     */
    public function effectivePermissions(?array $user): array
    {
        if ($user === null) {
            return self::ROLE_DEFAULTS['guest'];
        }

        if (!empty($user['is_main_admin']) || ($user['role_slug'] ?? '') === 'mainadmin') {
            return ['*'];
        }

        if ((int)($user['status'] ?? 1) === 2 || ($user['role_slug'] ?? '') === 'banned') {
            return [];
        }

        $roleSlug = (string)($user['role_slug'] ?? 'user');
        $perms = self::ROLE_DEFAULTS[$roleSlug] ?? self::ROLE_DEFAULTS['user'];

        $groupId = (int)($user['group_id'] ?? 0);
        if ($groupId > 0) {
            $group = $this->groups->findById($groupId);
            if ($group !== null) {
                $perms = array_merge($perms, $group['permissions']);
            }
        }

        return array_values(array_unique($perms));
    }

    /**
     * Prüft, ob ein Benutzer (oder Gast bei null) eine bestimmte Berechtigung besitzt.
     *
     * @param array<string, mixed>|null $user
     */
    public function can(?array $user, string $permission): bool
    {
        if ($permission === '') {
            return true;
        }

        $effective = $this->effectivePermissions($user);
        if (in_array('*', $effective, true)) {
            return true;
        }
        if (in_array($permission, $effective, true)) {
            return true;
        }

        // Wildcard-Prüfung auf Bereichsebene (z. B. "content.*")
        $dotPos = strpos($permission, '.');
        if ($dotPos !== false) {
            $prefixWildcard = substr($permission, 0, $dotPos) . '.*';
            if (in_array($prefixWildcard, $effective, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Prüft das Mindest-Rollenlevel eines Benutzers.
     *
     * @param array<string, mixed>|null $user
     */
    public function hasMinRole(?array $user, string $requiredRoleSlug): bool
    {
        if ($requiredRoleSlug === '' || $requiredRoleSlug === 'guest') {
            return true;
        }
        if ($user === null) {
            return false;
        }
        if ((int)($user['status'] ?? 1) !== 1) {
            return false;
        }

        return $this->roles->hasMinRole(
            (string)($user['role_slug'] ?? 'user'),
            $requiredRoleSlug,
            !empty($user['is_main_admin'])
        );
    }

    public function canAccessAdmin(?array $user): bool
    {
        if ($user === null || (int)($user['status'] ?? 0) !== 1) {
            return false;
        }
        return $this->can($user, 'acp.access');
    }
}
