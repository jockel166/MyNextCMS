<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\GameserverControl;

/**
 * Sicherer HTTP-JSON-API-Client für den Ubuntu-Gameserver-Agenten (CoD Server-Control 2.3).
 * Unterstützt sowohl die native MyNextCMS-v1-API (`sendCommand`) als auch das Live-Protokoll
 * des Ubuntu-Agenten 2.3 (`callAgent23`: Bearer + HMAC-SHA256 `X-PK-Timestamp` / `X-PK-Signature`).
 */
final class AgentClient
{
    /** @var list<string> */
    public const array ALLOWED_ACTIONS = ['status', 'start', 'stop', 'restart', 'rcon'];

    /** @var list<string> */
    public const array AGENT23_ACTIONS = [
        'status',
        'start',
        'stop',
        'restart',
        'set_mod',
        'set_start_cfg',
        'read_cfg',
        'save_cfg',
        'upload_chunk',
        'upload_finish',
        'delete_pkg',
        'set_schedule',
    ];

    /** @var null|callable(string, array<string, string>, string): array{status: int, body: string, error?: string} */
    private static $customTransport = null;

    /** @var null|callable(string, array<string, string>, string, bool): array{status: int, body: string, error?: string} */
    private static $agent23Transport = null;

    /**
     * Ermöglicht das Einklinken eines Mock-Transports für automatisierte Tests (`sendCommand`).
     *
     * @param null|callable(string, array<string, string>, string): array{status: int, body: string, error?: string} $transport
     */
    public static function setTransport(?callable $transport): void
    {
        self::$customTransport = $transport;
    }

    /**
     * Ermöglicht das Einklinken eines Mock-Transports für Ubuntu-Agent-2.3-Tests (`callAgent23`).
     *
     * @param null|callable(string, array<string, string>, string, bool): array{status: int, body: string, error?: string} $transport
     */
    public static function setAgent23Transport(?callable $transport): void
    {
        self::$agent23Transport = $transport;
    }

    /**
     * Sendet eine signierte Steueranweisung über das MyNextCMS-v1-Protokoll (`/api/v1/servers/<key>/<action>`).
     *
     * @return array{ok: bool, http_status: int, message: string, data: array<string, mixed>}
     */
    public static function sendCommand(
        string $agentUrl,
        string $token,
        string $serverKey,
        string $action,
        string $rconCommand = '',
        int $timeoutSeconds = 6,
        bool $verifySsl = true
    ): array {
        $agentUrl = trim($agentUrl);
        $token = trim($token);
        $serverKey = trim($serverKey);

        if (!in_array($action, self::ALLOWED_ACTIONS, true)) {
            return ['ok' => false, 'http_status' => 400, 'message' => 'Unzulässige Agent-Aktion.', 'data' => []];
        }
        if ($agentUrl === '' || !self::isValidAgentUrl($agentUrl)) {
            return ['ok' => false, 'http_status' => 400, 'message' => 'Ungültige oder fehlende Ubuntu-Agent-URL (nur http/https).', 'data' => []];
        }
        if ($token === '') {
            return ['ok' => false, 'http_status' => 401, 'message' => 'Kein Agent-API-Token konfiguriert.', 'data' => []];
        }
        if ($serverKey === '' || preg_match('/^[a-zA-Z0-9_\-]{1,64}$/', $serverKey) !== 1) {
            return ['ok' => false, 'http_status' => 400, 'message' => 'Ungültiger Server-Schlüssel (nur a-z, 0-9, _ und -).', 'data' => []];
        }

        $cleanCmd = trim((string)preg_replace('/[\x00-\x1F\x7F]/', '', $rconCommand));
        if ($action === 'rcon' && $cleanCmd === '') {
            return ['ok' => false, 'http_status' => 400, 'message' => 'Bitte einen RCON-Befehl angeben.', 'data' => []];
        }

        $endpoint = rtrim($agentUrl, '/') . '/api/v1/servers/' . rawurlencode($serverKey) . '/' . $action;
        $payloadArr = [
            'server' => $serverKey,
            'action' => $action,
        ];
        if ($action === 'rcon') {
            $payloadArr['command'] = mb_substr($cleanCmd, 0, 240);
        }

        $jsonBody = (string)json_encode($payloadArr, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $timestamp = (string)time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $jsonBody, $token);

        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-Agent-Token' => $token,
            'X-Agent-Timestamp' => $timestamp,
            'X-Agent-Signature' => $signature,
        ];

        $resp = self::$customTransport !== null
            ? (self::$customTransport)($endpoint, $headers, $jsonBody)
            : self::httpPost($endpoint, $headers, $jsonBody, max(2, min(45, $timeoutSeconds)), $verifySsl);

        return self::normalizeResponse($resp);
    }

    /**
     * Kommuniziert direkt mit dem Live-Ubuntu-Agenten 2.3 (`cod_control_agent.py` auf Port 8443).
     *
     * @param array<string, mixed> $params
     * @return array{ok: bool, http_status: int, message: string, data: array<string, mixed>}
     */
    public static function callAgent23(
        string $agentUrl,
        string $token,
        string $slug,
        string $action,
        array $params = [],
        bool $verifySsl = true,
        int $timeoutSeconds = 12
    ): array {
        $agentUrl = trim($agentUrl);
        $token = trim($token);
        $slug = trim($slug);

        if (!in_array($action, self::AGENT23_ACTIONS, true)) {
            return ['ok' => false, 'http_status' => 400, 'message' => 'Unzulässige Agent-2.3-Aktion.', 'data' => []];
        }
        if ($agentUrl === '' || !self::isValidAgentUrl($agentUrl)) {
            return ['ok' => false, 'http_status' => 400, 'message' => 'Ungültige oder fehlende Ubuntu-Agent-URL.', 'data' => []];
        }
        if ($token === '') {
            return ['ok' => false, 'http_status' => 401, 'message' => 'Kein Ubuntu-Agent Secret Token hinterlegt.', 'data' => []];
        }
        if ($slug === '' || preg_match('/^[a-zA-Z0-9_\-]{1,64}$/', $slug) !== 1) {
            return ['ok' => false, 'http_status' => 400, 'message' => 'Ungültiger LinuxGSM-Slug.', 'data' => []];
        }

        $endpoint = rtrim($agentUrl, '/') . '/api/action';
        $payload = array_merge($params, [
            'server' => $slug,
            'action' => $action,
        ]);

        $jsonBody = (string)json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $timestamp = (string)time();
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $jsonBody, $token);

        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $token,
            'X-PK-Timestamp' => $timestamp,
            'X-PK-Signature' => $signature,
        ];

        $resp = self::$agent23Transport !== null
            ? (self::$agent23Transport)($endpoint, $headers, $jsonBody, $verifySsl)
            : self::httpPost($endpoint, $headers, $jsonBody, max(3, min(65, $timeoutSeconds)), $verifySsl);

        return self::normalizeResponse($resp);
    }

    public static function isValidAgentUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }

    /**
     * @param array{status: int, body: string, error?: string} $resp
     * @return array{ok: bool, http_status: int, message: string, data: array<string, mixed>}
     */
    private static function normalizeResponse(array $resp): array
    {
        $httpStatus = (int)($resp['status'] ?? 0);
        $rawBody = (string)($resp['body'] ?? '');
        $err = (string)($resp['error'] ?? '');

        if ($err !== '' || $httpStatus === 0) {
            return [
                'ok' => false,
                'http_status' => $httpStatus,
                'message' => 'Ubuntu-Agent nicht erreichbar: ' . ($err !== '' ? $err : 'Verbindungsfehler'),
                'data' => [],
            ];
        }

        $decoded = json_decode($rawBody, true);
        $data = is_array($decoded) ? $decoded : [];
        $ok = ($httpStatus >= 200 && $httpStatus < 300) && (!array_key_exists('ok', $data) || (bool)$data['ok'] === true);
        $msg = (string)($data['message'] ?? $data['error'] ?? $data['output'] ?? ($ok ? 'Befehl erfolgreich ausgeführt.' : ('HTTP ' . $httpStatus)));

        return [
            'ok' => $ok,
            'http_status' => $httpStatus,
            'message' => mb_substr($msg, 0, 500),
            'data' => $data,
        ];
    }

    /**
     * @param array<string, string> $headers
     * @return array{status: int, body: string, error?: string}
     */
    private static function httpPost(string $url, array $headers, string $jsonBody, int $timeout, bool $verifySsl): array
    {
        $headerLines = [];
        foreach ($headers as $k => $v) {
            $headerLines[] = $k . ': ' . $v;
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $jsonBody,
                    CURLOPT_HTTPHEADER => $headerLines,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => $timeout,
                    CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                    CURLOPT_SSL_VERIFYPEER => $verifySsl,
                    CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
                ]);
                $body = curl_exec($ch);
                $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $err = curl_error($ch);
                unset($ch);
                return [
                    'status' => $status,
                    'body' => is_string($body) ? $body : '',
                    'error' => $err,
                ];
            }
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headerLines),
                'content' => $jsonBody,
                'timeout' => $timeout,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => $verifySsl,
                'verify_peer_name' => $verifySsl,
                'allow_self_signed' => !$verifySsl,
            ],
        ]);
        set_error_handler(static fn(): bool => true);
        try {
            $body = file_get_contents($url, false, $ctx);
        } finally {
            restore_error_handler();
        }

        $status = 0;
        $respHeaders = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : null;
        if (is_array($respHeaders) && isset($respHeaders[0])) {
            if (preg_match('/\s(\d{3})\s/', (string)$respHeaders[0], $m) === 1) {
                $status = (int)$m[1];
            }
        }
        return [
            'status' => $status,
            'body' => is_string($body) ? $body : '',
            'error' => $body === false ? 'HTTP-Anfrage fehlgeschlagen' : '',
        ];
    }
}
