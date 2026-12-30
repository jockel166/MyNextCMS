<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\GameserverControl;

/**
 * Eigenständiger Zero-Dependency UDP-Gameserver-Query- & RCON-Client
 * für Quake3/Call of Duty (CoD1/UO/CoD2/CoD4/CoD4X) sowie Valve Source (A2S_INFO).
 */
final class ServerQuery
{
    /**
     * Führt eine UDP-Statusabfrage aus und liefert immer ein normalisiertes Ergebnis-Array (mit Offline-Fallback).
     *
     * @return array{
     *   online: bool,
     *   hostname: string,
     *   map: string,
     *   gametype: string,
     *   gamename: string,
     *   fs_game: string,
     *   players: int,
     *   max_players: int,
     *   bots: int,
     *   protocol_version: string,
     *   dedicated: string,
     *   os: string,
     *   password: bool,
     *   vac: string,
     *   version: string,
     *   player_list: list<array{name: string, score: int, ping: int}>,
     *   ping_ms: int,
     *   cvars: array<string, string>,
     *   error: string
     * }
     */
    public static function query(string $host, int $port, string $protocol = 'quake3', float $timeout = 1.5): array
    {
        $host = trim($host);
        if ($host === '' || !self::isValidHost($host) || $port < 1 || $port > 65535) {
            return self::offlineResult('Ungültige Host- oder Port-Angabe.');
        }

        $timeout = max(0.2, min(10.0, $timeout));
        $start = microtime(true);

        $sock = self::openUdpSocket($host, $port, $timeout);
        if (!is_resource($sock)) {
            return self::offlineResult('UDP-Verbindung fehlgeschlagen.');
        }

        $sec = (int)floor($timeout);
        $usec = (int)(($timeout - $sec) * 1_000_000);
        stream_set_timeout($sock, $sec, $usec);

        $raw = '';
        $usedProto = $protocol;

        set_error_handler(static fn(): bool => true);
        try {
            if ($protocol === 'source') {
                fwrite($sock, "\xff\xff\xff\xffTSource Engine Query\x00");
                $chunk = fread($sock, 8192);
                if (is_string($chunk) && strlen($chunk) >= 9 && str_starts_with($chunk, "\xff\xff\xff\xffA")) {
                    $challenge = substr($chunk, 5, 4);
                    fwrite($sock, "\xff\xff\xff\xffTSource Engine Query\x00" . $challenge);
                    $chunk = fread($sock, 8192);
                }
                $raw = is_string($chunk) ? $chunk : '';
            } else {
                fwrite($sock, "\xff\xff\xff\xffgetstatus\n");
                $chunk = fread($sock, 16384);
                $raw = is_string($chunk) ? $chunk : '';
                // Fallback: falls Server auf A2S statt Quake3 antwortet
                if ($raw === '' && $protocol === 'cod4') {
                    fwrite($sock, "\xff\xff\xff\xffTSource Engine Query\x00");
                    $chunk2 = fread($sock, 8192);
                    if (is_string($chunk2) && str_starts_with($chunk2, "\xff\xff\xff\xffI")) {
                        $raw = $chunk2;
                        $usedProto = 'source';
                    }
                }
            }
            fclose($sock);
        } finally {
            restore_error_handler();
        }

        $pingMs = (int)round((microtime(true) - $start) * 1000);

        if ($raw === '') {
            return self::offlineResult('Keine Antwort vom Server (Timeout).');
        }

        $parsed = $usedProto === 'source'
            ? self::parseSourceInfo($raw)
            : self::parseQuake3Status($raw);

        if (!$parsed['online']) {
            return $parsed;
        }

        $parsed['ping_ms'] = max(1, $pingMs);
        return $parsed;
    }

    /**
     * Sendet einen direkten UDP-RCON-Befehl an einen Quake3 / Call of Duty Server.
     *
     * @return array{ok: bool, output: string, error: string}
     */
    public static function rconSend(
        string $host,
        int $port,
        string $rconPassword,
        string $command,
        float $timeout = 2.0
    ): array {
        $host = trim($host);
        $rconPassword = trim($rconPassword);
        $command = trim((string)preg_replace('/[\x00-\x1F\x7F]/', '', $command));

        if ($host === '' || !self::isValidHost($host) || $port < 1 || $port > 65535) {
            return ['ok' => false, 'output' => '', 'error' => 'Ungültige Server-Adresse oder Port.'];
        }
        if ($rconPassword === '') {
            return ['ok' => false, 'output' => '', 'error' => 'Kein RCON-Passwort konfiguriert.'];
        }
        if ($command === '') {
            return ['ok' => false, 'output' => '', 'error' => 'Leerer RCON-Befehl.'];
        }

        $timeout = max(0.5, min(6.0, $timeout));
        $sock = self::openUdpSocket($host, $port, $timeout);
        if (!is_resource($sock)) {
            return ['ok' => false, 'output' => '', 'error' => 'UDP-Verbindung zum Gameserver fehlgeschlagen.'];
        }

        $out = '';
        set_error_handler(static fn(): bool => true);
        try {
            $sec = (int)floor($timeout);
            $usec = (int)(($timeout - $sec) * 1_000_000);
            stream_set_timeout($sock, $sec, $usec);

            $packet = "\xff\xff\xff\xffrcon " . $rconPassword . ' ' . $command . "\n";
            fwrite($sock, $packet);

            $deadline = microtime(true) + $timeout;
            $firstRead = true;
            while (microtime(true) < $deadline) {
                $chunk = fread($sock, 8192);
                if (!is_string($chunk) || $chunk === '') {
                    break;
                }
                if (str_starts_with($chunk, "\xff\xff\xff\xffprint\n")) {
                    $chunk = substr($chunk, 10);
                } elseif (str_starts_with($chunk, "\xff\xff\xff\xff")) {
                    $chunk = substr($chunk, 4);
                }
                $out .= $chunk;
                if ($firstRead) {
                    // Folgepakete mit kurzem 220ms-Fenster einsammeln
                    stream_set_timeout($sock, 0, 220_000);
                    $firstRead = false;
                }
            }
            fclose($sock);
        } finally {
            restore_error_handler();
        }

        $clean = trim(self::stripQuakeColors($out));
        if ($out === '') {
            return ['ok' => false, 'output' => '', 'error' => 'Keine RCON-Antwort vom Server (Timeout oder falsches Passwort).'];
        }
        if (stripos($clean, 'Invalid password') !== false || stripos($clean, 'Bad rconpassword') !== false) {
            return ['ok' => false, 'output' => $clean, 'error' => 'RCON-Passwort wurde vom Server abgelehnt.'];
        }

        return ['ok' => true, 'output' => $clean, 'error' => ''];
    }

    /**
     * Parst die Antwort von `rcon status` (CoD2 / CoD4 / CoD4X) in Map + Spielerliste inkl. Slot, GUID & IP.
     *
     * @return array{
     *   map: string,
     *   players: list<array{slot: int, score: int, ping: string, guid: string, name: string, address: string}>
     * }
     */
    public static function parseRconStatus(string $raw): array
    {
        $map = '';
        $players = [];
        $lines = preg_split("/\r\n|\n|\r/", $raw) ?: [];

        foreach ($lines as $line) {
            $trim = trim($line);
            if ($trim === '') {
                continue;
            }
            if (preg_match('/^map\s*:\s*(\S+)/i', $trim, $m) === 1) {
                $map = trim($m[1]);
                continue;
            }
            // Format: num score ping guid name lastmsg address qport rate
            if (preg_match('/^\s*(\d+)\s+(-?\d+)\s+(\d+|CNCT|ZMBI)\s+([0-9a-fA-F\-]{6,40})\s+(.+?)\s+(-?\d+)\s+([0-9a-fA-F\.\:\[\]]+)\s+\d+/i', $line, $m) === 1) {
                $players[] = [
                    'slot' => (int)$m[1],
                    'score' => (int)$m[2],
                    'ping' => (string)$m[3],
                    'guid' => trim($m[4]),
                    'name' => self::stripQuakeColors(trim($m[5])),
                    'address' => trim($m[7]),
                ];
            } elseif (preg_match('/^\s*(\d+)\s+(-?\d+)\s+(\d+|CNCT|ZMBI)\s+(.+?)\s+([0-9]+\.[0-9]+\.[0-9]+\.[0-9]+(?::\d+)?)/i', $line, $m) === 1) {
                $players[] = [
                    'slot' => (int)$m[1],
                    'score' => (int)$m[2],
                    'ping' => (string)$m[3],
                    'guid' => '',
                    'name' => self::stripQuakeColors(trim($m[4])),
                    'address' => trim($m[5]),
                ];
            }
        }

        return ['map' => $map, 'players' => $players];
    }

    /**
     * Parst ein Quake3 / Call of Duty `statusResponse`-Paket inkl. aller Detail-CVars.
     *
     * @return array{
     *   online: bool,
     *   hostname: string,
     *   map: string,
     *   gametype: string,
     *   gamename: string,
     *   fs_game: string,
     *   players: int,
     *   max_players: int,
     *   bots: int,
     *   protocol_version: string,
     *   dedicated: string,
     *   os: string,
     *   password: bool,
     *   vac: string,
     *   version: string,
     *   player_list: list<array{name: string, score: int, ping: int}>,
     *   ping_ms: int,
     *   cvars: array<string, string>,
     *   error: string
     * }
     */
    public static function parseQuake3Status(string $raw): array
    {
        if (!str_starts_with($raw, "\xff\xff\xff\xffstatusResponse")) {
            return self::offlineResult('Unerwartetes Quake3/CoD-Antwortpaket.');
        }

        $lines = preg_split("/\r\n|\n|\r/", $raw) ?: [];
        $cvarLine = $lines[1] ?? '';
        $parts = explode('\\', ltrim($cvarLine, '\\'));
        $cvars = [];
        for ($i = 0; $i + 1 < count($parts); $i += 2) {
            $cvars[strtolower($parts[$i])] = $parts[$i + 1];
        }

        $players = [];
        for ($i = 2; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^(-?\d+)\s+(\d+)\s+"(.*)"$/', $line, $m) === 1) {
                $players[] = [
                    'name' => self::stripQuakeColors($m[3]),
                    'score' => (int)$m[1],
                    'ping' => (int)$m[2],
                ];
            }
        }

        $shortVer = trim((string)($cvars['shortversion'] ?? ''));
        $fullVer = trim((string)($cvars['version'] ?? ''));
        $version = ($shortVer !== '' && $shortVer !== '-') ? $shortVer : $fullVer;
        if ($version === '' && isset($cvars['sv_version'])) {
            $version = trim((string)$cvars['sv_version']);
        }
        if (str_contains(strtolower($version), 'cod4 x') && !str_contains($version, '1.8')) {
            $version = '1.8 (' . $version . ')';
        }

        $os = 'Linux';
        $verLower = strtolower($fullVer . ' ' . ($cvars['build'] ?? ''));
        if (str_contains($verLower, 'win') || str_contains($verLower, 'mingw')) {
            $os = 'Windows';
        } elseif (str_contains($verLower, 'mac') || str_contains($verLower, 'osx')) {
            $os = 'macOS';
        }

        $pbOn = ((string)($cvars['sv_punkbuster'] ?? '0')) === '1';
        $pwdOn = ((string)($cvars['pswrd'] ?? $cvars['g_needpass'] ?? '0')) === '1';
        $dedVal = (string)($cvars['dedicated'] ?? '2');
        $dedLabel = $dedVal === '0' ? 'Listen' : 'Dedicated';
        $fsGame = trim((string)($cvars['fs_game'] ?? ''));
        if (str_starts_with(strtolower($fsGame), 'mods/')) {
            $fsGame = substr($fsGame, 5);
        }

        return [
            'online' => true,
            'hostname' => self::stripQuakeColors((string)($cvars['sv_hostname'] ?? '')),
            'map' => trim((string)($cvars['mapname'] ?? '')),
            'gametype' => trim((string)($cvars['g_gametype'] ?? '')),
            'gamename' => trim((string)($cvars['gamename'] ?? '')),
            'fs_game' => $fsGame,
            'players' => count($players),
            'max_players' => (int)($cvars['sv_maxclients'] ?? 0),
            'bots' => (int)($cvars['bots'] ?? 0),
            'protocol_version' => trim((string)($cvars['protocol'] ?? '')),
            'dedicated' => $dedLabel,
            'os' => $os,
            'password' => $pwdOn,
            'vac' => $pbOn ? 'Aktiv (PB)' : 'Aus',
            'version' => $version,
            'player_list' => $players,
            'ping_ms' => 0,
            'cvars' => $cvars,
            'error' => '',
        ];
    }

    /**
     * Parst ein Valve Source `A2S_INFO` (Header 0x49 'I') Paket.
     *
     * @return array{
     *   online: bool,
     *   hostname: string,
     *   map: string,
     *   gametype: string,
     *   gamename: string,
     *   fs_game: string,
     *   players: int,
     *   max_players: int,
     *   bots: int,
     *   protocol_version: string,
     *   dedicated: string,
     *   os: string,
     *   password: bool,
     *   vac: string,
     *   version: string,
     *   player_list: list<array{name: string, score: int, ping: int}>,
     *   ping_ms: int,
     *   cvars: array<string, string>,
     *   error: string
     * }
     */
    public static function parseSourceInfo(string $raw): array
    {
        if (strlen($raw) < 10 || substr($raw, 0, 5) !== "\xff\xff\xff\xffI") {
            return self::offlineResult('Unerwartetes Source-A2S_INFO-Antwortpaket.');
        }

        $protoByte = ord($raw[5]);
        $offset = 6;
        $hostname = self::readCString($raw, $offset);
        $map = self::readCString($raw, $offset);
        $folder = self::readCString($raw, $offset);
        $game = self::readCString($raw, $offset);

        if ($offset + 4 > strlen($raw)) {
            return self::offlineResult('Unvollständiges Source-A2S_INFO-Paket.');
        }
        $offset += 2; // AppID
        $players = ord($raw[$offset++]);
        $maxPlayers = ord($raw[$offset++]);

        $bots = 0;
        $dedicated = 'Dedicated';
        $os = 'Linux';
        $password = false;
        $vac = 'Aus';
        $version = '';

        if ($offset < strlen($raw)) {
            $bots = ord($raw[$offset++]);
        }
        if ($offset < strlen($raw)) {
            $srvType = strtolower($raw[$offset++]);
            $dedicated = $srvType === 'l' ? 'Listen' : ($srvType === 'p' ? 'SourceTV' : 'Dedicated');
        }
        if ($offset < strlen($raw)) {
            $env = strtolower($raw[$offset++]);
            $os = $env === 'w' ? 'Windows' : ($env === 'm' || $env === 'o' ? 'macOS' : 'Linux');
        }
        if ($offset < strlen($raw)) {
            $password = ord($raw[$offset++]) === 1;
        }
        if ($offset < strlen($raw)) {
            $vac = ord($raw[$offset++]) === 1 ? 'Aktiv' : 'Aus';
        }
        if ($offset < strlen($raw)) {
            $version = trim(self::readCString($raw, $offset));
        }

        return [
            'online' => true,
            'hostname' => trim($hostname),
            'map' => trim($map),
            'gametype' => trim($game !== '' ? $game : $folder),
            'gamename' => trim($game !== '' ? $game : $folder),
            'fs_game' => trim($folder),
            'players' => $players,
            'max_players' => $maxPlayers,
            'bots' => $bots,
            'protocol_version' => (string)$protoByte,
            'dedicated' => $dedicated,
            'os' => $os,
            'password' => $password,
            'vac' => $vac,
            'version' => $version,
            'player_list' => [],
            'ping_ms' => 0,
            'cvars' => [],
            'error' => '',
        ];
    }

    public static function stripQuakeColors(string $text): string
    {
        return trim((string)preg_replace('/\^[0-9a-zA-Z]/', '', $text));
    }

    public static function normalizeMapLabel(string $map): string
    {
        $m = trim($map);
        if ($m === '') {
            return 'Unbekannt';
        }
        $clean = preg_replace('/^(mp|zm|de|cs|cp|ctf)_/i', '', $m) ?? $m;
        $clean = str_replace(['_', '-'], ' ', $clean);
        return ucwords(trim($clean));
    }

    public static function gametypeLabel(string $gt): string
    {
        $k = strtolower(trim($gt));
        return match ($k) {
            'war', 'tdm' => 'Team Deathmatch',
            'dm' => 'Deathmatch (FFA)',
            'sd' => 'Search & Destroy',
            'dom' => 'Domination',
            'sab' => 'Sabotage',
            'koth', 'hq' => 'Headquarters',
            'ctf' => 'Capture the Flag',
            'gg' => 'GunGame',
            '' => 'Unbekannt',
            default => strtoupper($k),
        };
    }

    public static function isValidHost(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return true;
        }
        return preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.\-]{0,252}$/', $host) === 1;
    }

    /**
     * @return resource|false
     */
    private static function openUdpSocket(string $host, int $port, float $timeout)
    {
        $errno = 0;
        $errstr = '';
        set_error_handler(static fn(): bool => true);
        try {
            return stream_socket_client('udp://' . $host . ':' . $port, $errno, $errstr, $timeout);
        } finally {
            restore_error_handler();
        }
    }

    private static function readCString(string $buf, int &$offset): string
    {
        $pos = strpos($buf, "\x00", $offset);
        if ($pos === false) {
            $str = substr($buf, $offset);
            $offset = strlen($buf);
            return $str;
        }
        $str = substr($buf, $offset, $pos - $offset);
        $offset = $pos + 1;
        return $str;
    }

    /**
     * @return array{
     *   online: bool,
     *   hostname: string,
     *   map: string,
     *   gametype: string,
     *   gamename: string,
     *   fs_game: string,
     *   players: int,
     *   max_players: int,
     *   bots: int,
     *   protocol_version: string,
     *   dedicated: string,
     *   os: string,
     *   password: bool,
     *   vac: string,
     *   version: string,
     *   player_list: list<array{name: string, score: int, ping: int}>,
     *   ping_ms: int,
     *   cvars: array<string, string>,
     *   error: string
     * }
     */
    public static function offlineResult(string $error = 'Offline'): array
    {
        return [
            'online' => false,
            'hostname' => '',
            'map' => '',
            'gametype' => '',
            'gamename' => '',
            'fs_game' => '',
            'players' => 0,
            'max_players' => 0,
            'bots' => 0,
            'protocol_version' => '',
            'dedicated' => 'Dedicated',
            'os' => 'Linux',
            'password' => false,
            'vac' => 'Aus',
            'version' => '',
            'player_list' => [],
            'ping_ms' => 0,
            'cvars' => [],
            'error' => $error,
        ];
    }
}
