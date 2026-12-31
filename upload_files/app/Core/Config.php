<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

/**
 * Zentrale Konfigurationsverwaltung (Datei-Basisconfig + Datenbank-Einstellungen als JSON).
 */
final class Config
{
    /** @var array<string, mixed> */
    private array $fileConfig = [];

    /** @var array<string, mixed> */
    private array $settings = [];

    private bool $installed = false;

    public function __construct(?string $configFile = null)
    {
        $path = $configFile ?? (MNC_CONFIG . '/config.php');
        if (is_file($path)) {
            $loaded = require $path;
            if (is_array($loaded)) {
                $this->fileConfig = $loaded;
                $this->installed = !empty($loaded['installed']);
            }
        }
    }

    public function isInstalled(): bool
    {
        return $this->installed;
    }

    public function isDemoMode(): bool
    {
        return (bool)$this->file('demo_mode', false);
    }

    /**
     * Liefert optional konfigurierte Read-Only-Demo-Konten (nur aktiv, wenn demo_mode === true).
     *
     * @return array<string, array{key: string, label: string, identifier: string, password: string, role_label: string}>
     */
    public function demoAccounts(): array
    {
        if (!$this->isDemoMode()) {
            return [];
        }
        $raw = $this->file('demo_accounts', []);
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $key => $entry) {
            if (!is_string($key) || !is_array($entry)) {
                continue;
            }
            $cleanKey = strtolower(trim((string)preg_replace('/[^a-z0-9_\-]/i', '', $key)));
            $identifier = trim((string)($entry['identifier'] ?? ''));
            if ($cleanKey === '' || $identifier === '') {
                continue;
            }
            $out[$cleanKey] = [
                'key' => $cleanKey,
                'label' => trim((string)($entry['label'] ?? ucfirst($cleanKey))),
                'identifier' => $identifier,
                'password' => (string)($entry['password'] ?? ''),
                'role_label' => trim((string)($entry['role_label'] ?? '')),
            ];
        }
        return $out;
    }

    /**
     * Liest einen Eintrag aus der Basis-Datei (z. B. "db.host").
     */
    public function file(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $current = $this->fileConfig;

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }

        return $current;
    }

    /**
     * Lädt alle Einstellungen aus der Datenbanktabelle mnc_config.
     */
    public function loadFromDatabase(Database $db): void
    {
        $rows = $db->fetchAll(
            'SELECT config_key, config_value, value_type FROM ' . $db->table('config')
        );

        foreach ($rows as $row) {
            $key = (string)($row['config_key'] ?? '');
            if ($key === '') {
                continue;
            }
            $this->settings[$key] = self::decodeValue(
                (string)($row['config_value'] ?? ''),
                (string)($row['value_type'] ?? 'string')
            );
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $this->settings) ? $this->settings[$key] : $default;
    }

    public function getString(string $key, string $default = ''): string
    {
        $val = $this->get($key, $default);
        return is_scalar($val) ? (string)$val : $default;
    }

    public function getInt(string $key, int $default = 0): int
    {
        $val = $this->get($key, $default);
        return is_numeric($val) ? (int)$val : $default;
    }

    public function getBool(string $key, bool $default = false): bool
    {
        $val = $this->get($key, $default);
        if (is_bool($val)) {
            return $val;
        }
        if (is_numeric($val)) {
            return ((int)$val) !== 0;
        }
        if (is_string($val)) {
            return in_array(strtolower(trim($val)), ['1', 'true', 'yes', 'on'], true);
        }
        return $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->settings[$key] = $value;
    }

    /**
     * Speichert einen Wert typsicher (JSON / Skalar) in mnc_config (MySQL- & SQLite-kompatibel).
     */
    public function save(Database $db, string $key, mixed $value, string $group = 'general'): void
    {
        [$encoded, $type] = self::encodeValue($value);
        $table = $db->table('config');
        $now = time();

        $exists = $db->fetchValue(
            "SELECT 1 FROM {$table} WHERE config_key = ? LIMIT 1",
            [$key]
        );

        if ($exists !== null) {
            $db->update('config', [
                'config_value' => $encoded,
                'value_type' => $type,
                'group_name' => $group,
                'updated_at' => $now,
            ], ['config_key' => $key]);
        } else {
            $db->insert('config', [
                'config_key' => $key,
                'config_value' => $encoded,
                'value_type' => $type,
                'group_name' => $group,
                'updated_at' => $now,
            ]);
        }

        $this->settings[$key] = $value;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->settings;
    }

    /** @return array{0: string, 1: string} */
    public static function encodeValue(mixed $value): array
    {
        if (is_bool($value)) {
            return [$value ? '1' : '0', 'bool'];
        }
        if (is_int($value)) {
            return [(string)$value, 'int'];
        }
        if (is_float($value)) {
            return [(string)$value, 'float'];
        }
        if (is_array($value)) {
            return [(string)json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'json'];
        }
        return [(string)($value ?? ''), 'string'];
    }

    public static function decodeValue(string $raw, string $type): mixed
    {
        return match ($type) {
            'bool' => $raw === '1' || strtolower($raw) === 'true',
            'int' => (int)$raw,
            'float' => (float)$raw,
            'json' => json_decode($raw, true) ?? [],
            default => $raw,
        };
    }
}
