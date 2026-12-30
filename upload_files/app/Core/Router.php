<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

/**
 * Schneller Router für Frontend-, ACP- und Plugin-Routen.
 */
final class Router
{
    /** @var array<string, array{handler: callable, methods: list<string>, permission: ?string}> */
    private array $routes = [];

    /**
     * @param list<string> $methods
     */
    public function add(string $slug, callable $handler, array $methods = ['GET', 'POST'], ?string $permission = null): void
    {
        $slug = self::normalizeSlug($slug);
        $this->routes[$slug] = [
            'handler' => $handler,
            'methods' => array_map('strtoupper', $methods),
            'permission' => $permission,
        ];
    }

    public function has(string $slug): bool
    {
        return isset($this->routes[self::normalizeSlug($slug)]);
    }

    /** @return list<string> */
    public function slugs(): array
    {
        return array_keys($this->routes);
    }

    /**
     * Löst die passende Route auf. Gibt null zurück, falls nicht gefunden.
     *
     * @return array{slug: string, handler: callable, permission: ?string, method_allowed: bool}|null
     */
    public function match(string $slug, string $httpMethod): ?array
    {
        $clean = self::normalizeSlug($slug);
        if (!isset($this->routes[$clean])) {
            return null;
        }

        $route = $this->routes[$clean];
        $method = strtoupper($httpMethod);
        $methodAllowed = in_array($method, $route['methods'], true)
            || ($method === 'HEAD' && in_array('GET', $route['methods'], true));

        return [
            'slug' => $clean,
            'handler' => $route['handler'],
            'permission' => $route['permission'],
            'method_allowed' => $methodAllowed,
        ];
    }

    public static function normalizeSlug(string $slug): string
    {
        $clean = strtolower(trim($slug, "/ \t\n\r\0\x0B"));
        $clean = (string)preg_replace('/[^a-z0-9_\-\/]/', '', $clean);
        return $clean !== '' ? $clean : 'home';
    }
}
