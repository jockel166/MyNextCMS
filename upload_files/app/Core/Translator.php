<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

/**
 * Leichte, UTF-8-sichere Sprachverwaltung mit Platzhalter-Ersetzung.
 */
final class Translator
{
    /** @var array<string, string> */
    private array $messages = [];

    private string $langDir;
    private string $locale;

    public function __construct(string $langDir, string $locale = 'de')
    {
        $this->langDir = rtrim(str_replace('\\', '/', $langDir), '/');
        $this->locale = preg_replace('/[^a-zA-Z0-9_\-]/', '', $locale) ?: 'de';
    }

    public function load(string $domain): bool
    {
        $safeDomain = preg_replace('/[^a-zA-Z0-9_\-]/', '', $domain);
        if ($safeDomain === '' || $safeDomain === null) {
            return false;
        }

        $file = $this->langDir . '/' . $this->locale . '/' . $safeDomain . '.php';
        if (!is_file($file)) {
            return false;
        }

        $loaded = require $file;
        if (!is_array($loaded)) {
            return false;
        }

        foreach ($loaded as $k => $v) {
            if (is_string($k) && is_string($v)) {
                $this->messages[$k] = $v;
            }
        }

        return true;
    }

    /**
     * @param array<string, scalar> $params
     */
    public function get(string $key, array $params = [], ?string $fallback = null): string
    {
        $text = $this->messages[$key] ?? ($fallback ?? $key);

        if ($params !== []) {
            $replace = [];
            foreach ($params as $pKey => $pVal) {
                $replace['{' . $pKey . '}'] = (string)$pVal;
            }
            $text = strtr($text, $replace);
        }

        return $text;
    }
}
