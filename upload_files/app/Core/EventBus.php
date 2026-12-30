<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

/**
 * Zentraler Event- & Filter-Bus zur vollständigen Entkopplung von Core und Plugins.
 */
final class EventBus
{
    /** @var array<string, array<int, list<callable>>> */
    private array $listeners = [];

    public function listen(string $event, callable $callback, int $priority = 10): void
    {
        $this->listeners[$event][$priority][] = $callback;
    }

    /**
     * Löst ein Event aus (alle Listener in Prioritätsreihenfolge).
     */
    public function dispatch(string $event, mixed ...$args): void
    {
        if (empty($this->listeners[$event])) {
            return;
        }

        $buckets = $this->listeners[$event];
        ksort($buckets);

        foreach ($buckets as $callbacks) {
            foreach ($callbacks as $callback) {
                $callback(...$args);
            }
        }
    }

    /**
     * Lässt einen Wert durch eine Kette von Filter-Callbacks laufen.
     */
    public function filter(string $hook, mixed $value, mixed ...$context): mixed
    {
        if (empty($this->listeners[$hook])) {
            return $value;
        }

        $buckets = $this->listeners[$hook];
        ksort($buckets);

        foreach ($buckets as $callbacks) {
            foreach ($callbacks as $callback) {
                $value = $callback($value, ...$context);
            }
        }

        return $value;
    }

    public function hasListeners(string $event): bool
    {
        return !empty($this->listeners[$event]);
    }
}
