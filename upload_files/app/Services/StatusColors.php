<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Core\Config;
use MyNextCMS\Core\Security;
use MyNextCMS\Models\Role;

/**
 * Dynamischer Statusfarben-Renderer für Benutzernamen und Rollen-Badges (ACP-gesteuert).
 */
final class StatusColors
{
    public function __construct(
        private readonly Role $roles,
        private readonly Config $config
    ) {
    }

    /**
     * Prüft, ob Statusfarben in der angegebenen Layout-Zone aktiv sind (body, left, right).
     */
    public function isEnabledForZone(string $zone = 'body'): bool
    {
        return match ($zone) {
            'left' => $this->config->getBool('status_colors_left', true),
            'right' => $this->config->getBool('status_colors_right', true),
            default => $this->config->getBool('status_colors_body', true),
        };
    }

    /**
     * Liefert die aktuelle Hex-Farbe (#rrggbb) einer Rolle (Hauptadmin hat Priorität).
     */
    public function colorFor(string $roleSlug, bool $isMainAdmin = false): string
    {
        $effectiveSlug = $isMainAdmin ? 'mainadmin' : $roleSlug;
        return '#' . $this->roles->colorOf($effectiveSlug);
    }

    /**
     * Liefert die lesbare Rollenbezeichnung.
     */
    public function labelFor(string $roleSlug, bool $isMainAdmin = false): string
    {
        $effectiveSlug = $isMainAdmin ? 'mainadmin' : $roleSlug;
        return $this->roles->labelOf($effectiveSlug);
    }

    /**
     * Rendert einen Benutzernamen (optional als Profil-Link) mit dynamischer Rollen-Statusfarbe.
     */
    public function renderUsername(
        string $username,
        string $roleSlug,
        string $zone = 'body',
        ?string $profileUrl = null,
        bool $isMainAdmin = false
    ): string {
        $effectiveSlug = $isMainAdmin ? 'mainadmin' : $roleSlug;
        $safeName = Security::escape($username);
        $safeSlug = Security::escape((string)preg_replace('/[^a-z0-9_\-]/i', '', $effectiveSlug));
        $roleLabel = Security::escape($this->labelFor($roleSlug, $isMainAdmin));

        $style = '';
        if ($this->isEnabledForZone($zone)) {
            $hex = $this->colorFor($roleSlug, $isMainAdmin);
            $style = ' style="color:' . $hex . '"';
        }

        if ($profileUrl !== null && $profileUrl !== '') {
            $safeUrl = Security::sanitizeUrl($profileUrl, true);
            if ($safeUrl !== '') {
                return '<a class="mnc-user-link mnc-role-' . $safeSlug . '" href="' . Security::escape($safeUrl)
                    . '" title="' . $roleLabel . '"' . $style . '>' . $safeName . '</a>';
            }
        }

        return '<span class="mnc-user-name mnc-role-' . $safeSlug . '" title="' . $roleLabel . '"'
            . $style . '>' . $safeName . '</span>';
    }

    /**
     * Rendert ein farbiges Rollen-Badge (z. B. im Profil, in der Mitgliederliste oder im ACP).
     */
    public function renderRoleBadge(string $roleSlug, bool $isMainAdmin = false): string
    {
        $effectiveSlug = $isMainAdmin ? 'mainadmin' : $roleSlug;
        $hex = $this->colorFor($roleSlug, $isMainAdmin);
        $label = Security::escape($this->labelFor($roleSlug, $isMainAdmin));
        $safeSlug = Security::escape((string)preg_replace('/[^a-z0-9_\-]/i', '', $effectiveSlug));

        return '<span class="mnc-role-badge mnc-role-' . $safeSlug . '" style="--mnc-badge-color:' . $hex . '">'
            . $label . '</span>';
    }

    /**
     * Erzeugt dynamische CSS-Variablen (--mnc-role-<slug>) für das aktive Stylesheet.
     */
    public function exportCssVariables(): string
    {
        $lines = [];
        foreach ($this->roles->all() as $slug => $role) {
            $safeSlug = (string)preg_replace('/[^a-z0-9_\-]/i', '', $slug);
            $lines[] = '--mnc-role-' . $safeSlug . ':#' . $role['color_hex'] . ';';
        }
        return ':root{' . implode('', $lines) . '}';
    }
}
