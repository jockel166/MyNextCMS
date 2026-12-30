<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

/**
 * Zentrale Versions- und Metadaten von MyNextCMS.
 */
final class Version
{
    public const string NAME = 'MyNextCMS';
    public const string VERSION = '1.0.0';
    public const string BUILD = '100/100';
    public const string RELEASE_DATE = '2026-12-23';
    public const string MIN_PHP = '8.5.0';
    public const string DEFAULT_PREFIX = 'mnc_';

    public static function fullLabel(): string
    {
        return self::NAME . ' ' . self::VERSION . ' (Build ' . self::BUILD . ')';
    }

    public static function isPhpCompatible(?string $currentVersion = null): bool
    {
        return version_compare($currentVersion ?? PHP_VERSION, self::MIN_PHP, '>=');
    }
}
