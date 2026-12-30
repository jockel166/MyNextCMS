<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

use RuntimeException;

/**
 * Sichere PHP-View-Engine mit Theme-Fallback-Kette (ohne dynamische Code-Ausführung).
 */
final class View
{
    /** @var list<string> */
    private array $searchPaths = [];

    /** @var array<string, mixed> */
    private array $shared = [];

    private bool $debugComments = false;

    public function setDebugComments(bool $enabled): void
    {
        $this->debugComments = $enabled;
    }

    /** @param list<string> $searchPaths */
    public function __construct(array $searchPaths = [])
    {
        foreach ($searchPaths as $path) {
            $this->addPath($path);
        }
    }

    public function addPath(string $directory): void
    {
        $clean = rtrim(str_replace('\\', '/', $directory), '/');
        if ($clean !== '' && !in_array($clean, $this->searchPaths, true)) {
            $this->searchPaths[] = $clean;
        }
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    public function resolve(string $template): ?string
    {
        $safe = trim(str_replace('\\', '/', $template), '/');
        if ($safe === '' || str_contains($safe, '..') || !preg_match('/^[a-zA-Z0-9_\/\-]+$/', $safe)) {
            return null;
        }

        foreach ($this->searchPaths as $dir) {
            $candidate = $dir . '/' . $safe . '.php';
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        $file = $this->resolve($template);
        if ($file === null) {
            throw new RuntimeException('View-Template nicht gefunden: ' . $template);
        }

        $vars = array_merge($this->shared, $data);
        $e = static fn(mixed $v): string => Security::escape($v);
        $view = $this;

        ob_start();
        try {
            (static function (string $__mncFile, array $__mncVars, callable $e, View $view): void {
                extract($__mncVars, EXTR_SKIP);
                require $__mncFile;
            })($file, $vars, $e, $view);
        } catch (\Throwable $ex) {
            ob_end_clean();
            throw $ex;
        }

        $output = (string)ob_get_clean();
        if ($this->debugComments && $template !== 'layout') {
            $label = str_replace('--', '-', trim($template, '/'));
            return "\n<!-- mnc-view: {$label}.php -->\n" . $output . "\n<!-- /mnc-view: {$label}.php -->\n";
        }
        return $output;
    }

    /**
     * Rendert eine Inhalts-View direkt innerhalb eines Layouts.
     *
     * @param array<string, mixed> $data
     */
    public function renderWithLayout(string $layout, string $template, array $data = []): string
    {
        $content = $this->render($template, $data);
        $data['content'] = $content;
        return $this->render($layout, $data);
    }
}
