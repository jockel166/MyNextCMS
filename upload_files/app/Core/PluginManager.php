<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

/**
 * Entdeckt, validiert und lädt eigenständige Plugins aus /plugins/<slug>/.
 */
final class PluginManager
{
    /** @var array<string, array<string, mixed>> */
    private array $manifests = [];

    /** @var array<string, PluginInterface> */
    private array $booted = [];

    /** @var list<array{group: string, slug: string, label: string, icon: string, permission: ?string, sorting: int}> */
    private array $adminMenuItems = [];

    /** @var array<string, array{title: string, callback: callable, default_zone: string}> */
    private array $widgets = [];

    /** @var array<string, array{label: string, icon: string, callback: callable}> */
    private array $profileTabs = [];

    /** @var array<string, array{key: string, label: string, icon: string, sorting: int}> */
    private array $adminMenuGroups = [];

    /** @var array<string, string> */
    private array $permissions = [];

    /** @var array<string, list<string>> */
    private array $pluginFrontendRoutes = [];

    /** @var list<array{priority: int, provider: callable}> */
    private array $editorButtonProviders = [];

    /** @var array<string, list<string>> */
    private const array CORE_ROUTE_PLUGINS = [
        'gallery' => ['gallery'],
        'calendar' => ['calendar'],
        'shoutbox' => ['shoutbox'],
    ];

    public function __construct(
        private readonly string $pluginsDir,
        private readonly Router $frontendRouter,
        private readonly Router $adminRouter,
        private readonly EventBus $events
    ) {
    }

    public function frontendRouter(): Router
    {
        return $this->frontendRouter;
    }

    public function adminRouter(): Router
    {
        return $this->adminRouter;
    }

    public function events(): EventBus
    {
        return $this->events;
    }

    /**
     * Scannt alle gültigen plugin.json-Manifeste im Plugins-Ordner.
     *
     * @return array<string, array<string, mixed>>
     */
    public function discover(): array
    {
        $this->manifests = [];
        if (!is_dir($this->pluginsDir)) {
            return [];
        }

        $entries = @scandir($this->pluginsDir);
        if (!is_array($entries)) {
            return [];
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || !preg_match('/^[a-z0-9][a-z0-9_\-]{1,48}$/', $entry)) {
                continue;
            }

            $dir = rtrim(str_replace('\\', '/', $this->pluginsDir), '/') . '/' . $entry;
            $manifestFile = $dir . '/plugin.json';
            if (!is_dir($dir) || !is_file($manifestFile)) {
                continue;
            }

            $raw = @file_get_contents($manifestFile);
            $data = is_string($raw) ? json_decode($raw, true) : null;
            if (!is_array($data) || empty($data['name']) || empty($data['version']) || empty($data['entry'])) {
                continue;
            }

            $data['slug'] = $entry;
            $data['path'] = $dir;
            $this->manifests[$entry] = $data;
        }

        ksort($this->manifests);
        return $this->manifests;
    }

    /**
     * Lädt und startet alle als aktiv markierten Plugins.
     *
     * @param list<string> $activeSlugs
     */
    public function bootActive(array $activeSlugs): void
    {
        if ($this->manifests === []) {
            $this->discover();
        }

        foreach ($activeSlugs as $slug) {
            if (!isset($this->manifests[$slug]) || isset($this->booted[$slug])) {
                continue;
            }

            $manifest = $this->manifests[$slug];
            $entryFile = $manifest['path'] . '/Plugin.php';
            $entryClass = (string)$manifest['entry'];

            if (!is_file($entryFile)) {
                continue;
            }

            Autoloader::addNamespace('MyNextCMS\\Plugins\\' . self::studly($slug) . '\\', $manifest['path']);
            require_once $entryFile;

            if (!class_exists($entryClass)) {
                continue;
            }

            $instance = new $entryClass();
            if (!$instance instanceof PluginInterface) {
                continue;
            }

            $beforeRoutes = $this->frontendRouter->slugs();
            $instance->boot($this);
            $afterRoutes = $this->frontendRouter->slugs();
            $addedRoutes = array_values(array_diff($afterRoutes, $beforeRoutes));
            if ($addedRoutes === [] && isset(self::CORE_ROUTE_PLUGINS[$slug])) {
                $addedRoutes = self::CORE_ROUTE_PLUGINS[$slug];
            }
            if ($addedRoutes !== []) {
                $this->pluginFrontendRoutes[$slug] = $addedRoutes;
            }
            $this->booted[$slug] = $instance;
        }
    }

    public function registerAdminMenuGroup(
        string $key,
        string $label,
        string $icon = 'puzzle',
        int $sorting = 50
    ): void {
        $this->adminMenuGroups[$key] = [
            'key' => $key,
            'label' => $label,
            'icon' => $icon,
            'sorting' => $sorting,
        ];
    }

    public function registerAdminMenu(
        string $group,
        string $slug,
        string $label,
        string $icon = 'puzzle',
        ?string $permission = null,
        int $sorting = 50
    ): void {
        $this->adminMenuItems[] = [
            'group' => $group,
            'slug' => $slug,
            'label' => $label,
            'icon' => $icon,
            'permission' => $permission,
            'sorting' => $sorting,
        ];
    }

    public function registerWidget(string $key, string $title, callable $callback, string $defaultZone = 'right'): void
    {
        $this->widgets[$key] = [
            'title' => $title,
            'callback' => $callback,
            'default_zone' => $defaultZone,
        ];
    }

    public function registerProfileTab(string $key, string $label, callable $callback, string $icon = 'user'): void
    {
        $this->profileTabs[$key] = [
            'label' => $label,
            'icon' => $icon,
            'callback' => $callback,
        ];
    }

    public function registerPermission(string $key, string $description): void
    {
        $this->permissions[$key] = $description;
    }

    /**
     * Registriert einen generischen Provider für zusätzliche BBCode-Editor-Schaltflächen (0 Core-Patches).
     *
     * @param callable(App): list<array<string, mixed>> $provider
     */
    public function registerEditorButtons(callable $provider, int $priority = 50): void
    {
        $this->editorButtonProviders[] = [
            'priority' => $priority,
            'provider' => $provider,
        ];
    }

    /**
     * Löst alle registrierten Plugin-Editor-Buttons auf.
     *
     * @return list<array<string, mixed>>
     */
    public function resolveEditorButtons(App $app): array
    {
        if ($this->editorButtonProviders === []) {
            return [];
        }
        $providers = $this->editorButtonProviders;
        usort($providers, static fn(array $a, array $b): int => $a['priority'] <=> $b['priority']);
        $out = [];
        foreach ($providers as $entry) {
            try {
                $items = ($entry['provider'])($app);
                if (is_array($items)) {
                    foreach ($items as $item) {
                        if (is_array($item)) {
                            $out[] = $item;
                        }
                    }
                }
            } catch (\Throwable) {
                // Fehlerhafter Plugin-Provider darf den Editor niemals blockieren
            }
        }
        return $out;
    }

    /** @return array<string, array<string, mixed>> */
    public function manifests(): array
    {
        return $this->manifests;
    }

    /**
     * Liefert alle aktuell aktiven AddOns, die mindestens eine Frontend-Route bereitstellen (für den Service-Modus).
     *
     * @return array<string, array{slug: string, name: string, routes: list<string>}>
     */
    public function activeFrontendModules(): array
    {
        $out = [];
        foreach ($this->pluginFrontendRoutes as $slug => $routes) {
            if ($routes === []) {
                continue;
            }
            $name = (string)($this->manifests[$slug]['name'] ?? $slug);
            $out[$slug] = [
                'slug' => $slug,
                'name' => $name,
                'routes' => $routes,
            ];
        }
        return $out;
    }

    /**
     * Löst gespeicherte Service-Modus-Schlüssel (inkl. "plugin:<slug>") auf konkrete Frontend-Route-Slugs auf.
     *
     * @param list<string> $keys
     * @return list<string>
     */
    public function expandServiceRoutes(array $keys): array
    {
        $out = [];
        foreach ($keys as $k) {
            if (str_starts_with($k, 'plugin:')) {
                $pSlug = substr($k, 7);
                foreach ($this->pluginFrontendRoutes[$pSlug] ?? [] as $r) {
                    $out[] = $r;
                }
            } else {
                $out[] = $k;
            }
        }
        return array_values(array_unique($out));
    }

    /** @return array<string, PluginInterface> */
    public function booted(): array
    {
        return $this->booted;
    }

    public function isActive(string $slug): bool
    {
        return isset($this->booted[$slug]);
    }

    /** @return array<string, array{key: string, label: string, icon: string, sorting: int}> */
    public function adminMenuGroups(): array
    {
        return $this->adminMenuGroups;
    }

    /** @return list<array{group: string, slug: string, label: string, icon: string, permission: ?string, sorting: int}> */
    public function adminMenuItems(): array
    {
        return $this->adminMenuItems;
    }

    /** @return array<string, array{title: string, callback: callable, default_zone: string}> */
    public function widgets(): array
    {
        return $this->widgets;
    }

    /** @return array<string, array{label: string, icon: string, callback: callable}> */
    public function profileTabs(): array
    {
        return $this->profileTabs;
    }

    /** @return array<string, string> */
    public function permissions(): array
    {
        return $this->permissions;
    }

    private static function studly(string $slug): string
    {
        return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $slug)));
    }
}
