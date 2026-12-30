<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

/**
 * HTTP-Anfrage-Abstraktion (GET, POST, Server, IP, HTTPS-Erkennung).
 */
final class Request
{
    /**
     * @param array<string, mixed> $get
     * @param array<string, mixed> $post
     * @param array<string, mixed> $server
     * @param array<string, mixed> $cookies
     * @param array<string, mixed> $files
     */
    public function __construct(
        private readonly array $get,
        private readonly array $post,
        private readonly array $server,
        private readonly array $cookies,
        private readonly array $files
    ) {
    }

    public static function fromGlobals(): self
    {
        return new self($_GET, $_POST, $_SERVER, $_COOKIE, $_FILES);
    }

    public function method(): string
    {
        return strtoupper((string)($this->server['REQUEST_METHOD'] ?? 'GET'));
    }

    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    public function hasPostPayload(): bool
    {
        return $this->post !== [] || $this->files !== [];
    }

    public function isAjax(): bool
    {
        return strtolower((string)($this->server['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    }

    public function isHttps(): bool
    {
        $https = strtolower((string)($this->server['HTTPS'] ?? ''));
        if ($https !== '' && $https !== 'off') {
            return true;
        }
        if ((int)($this->server['SERVER_PORT'] ?? 0) === 443) {
            return true;
        }
        return strtolower((string)($this->server['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->get[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public function query(): array
    {
        return $this->get;
    }

    /** @param array<string, mixed> $query */
    public function withQuery(array $query): self
    {
        return new self($query, $this->post, $this->server, $this->cookies, $this->files);
    }

    public function getString(string $key, string $default = ''): string
    {
        $val = $this->get[$key] ?? $default;
        return is_scalar($val) ? trim((string)$val) : $default;
    }

    public function getInt(string $key, int $default = 0): int
    {
        $val = $this->get[$key] ?? $default;
        return is_numeric($val) ? (int)$val : $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function postString(string $key, string $default = ''): string
    {
        $val = $this->post[$key] ?? $default;
        return is_scalar($val) ? trim((string)$val) : $default;
    }

    public function postInt(string $key, int $default = 0): int
    {
        $val = $this->post[$key] ?? $default;
        return is_numeric($val) ? (int)$val : $default;
    }

    public function postBool(string $key): bool
    {
        $val = $this->post[$key] ?? null;
        return $val === '1' || $val === 1 || $val === true || $val === 'on';
    }

    public function cookie(string $key, string $default = ''): string
    {
        $val = $this->cookies[$key] ?? $default;
        return is_scalar($val) ? (string)$val : $default;
    }

    /** @return array<string, mixed>|null */
    public function file(string $key): ?array
    {
        return isset($this->files[$key]) && is_array($this->files[$key]) ? $this->files[$key] : null;
    }

    public function server(string $key, string $default = ''): string
    {
        $val = $this->server[$key] ?? $default;
        return is_scalar($val) ? (string)$val : $default;
    }

    public function clientIp(): string
    {
        $ip = trim((string)($this->server['REMOTE_ADDR'] ?? '127.0.0.1'));
        return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '0.0.0.0';
    }

    public function userAgent(): string
    {
        return mb_substr((string)($this->server['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function host(): string
    {
        return strtolower(trim((string)($this->server['HTTP_HOST'] ?? 'localhost')));
    }

    public function uri(): string
    {
        return (string)($this->server['REQUEST_URI'] ?? '/');
    }
}
