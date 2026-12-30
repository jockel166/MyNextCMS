<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

/**
 * Eigener leichter PSR-4-Autoloader (Zero-Dependency).
 */
final class Autoloader
{
    /** @var array<string, string> */
    private static array $prefixes = [];

    private static bool $registered = false;

    public static function register(string $appDir): void
    {
        self::addNamespace('MyNextCMS\\', $appDir);

        if (!self::$registered) {
            spl_autoload_register([self::class, 'loadClass']);
            self::$registered = true;
        }
    }

    public static function addNamespace(string $prefix, string $baseDir): void
    {
        $prefix = trim($prefix, '\\') . '\\';
        $baseDir = rtrim(str_replace('\\', '/', $baseDir), '/') . '/';
        self::$prefixes[$prefix] = $baseDir;
    }

    public static function loadClass(string $class): bool
    {
        $class = ltrim($class, '\\');

        foreach (self::$prefixes as $prefix => $baseDir) {
            if (!str_starts_with($class, $prefix)) {
                continue;
            }

            $relative = substr($class, strlen($prefix));
            $file = $baseDir . str_replace('\\', '/', $relative) . '.php';

            if (is_file($file)) {
                require_once $file;
                return true;
            }
        }

        return false;
    }
}
