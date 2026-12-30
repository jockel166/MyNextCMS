<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Version;
use PDO;

/**
 * Zero-Dependency Datenbank-Backup (SQL / SQL.GZ via PDO), Cleanup & Systemdiagnose.
 */
final class BackupService
{
    public function __construct(
        private readonly Database $db,
        private readonly ?string $storageDir = null
    ) {
    }

    public function backupDir(): string
    {
        $base = rtrim(str_replace('\\', '/', $this->storageDir ?? MNC_STORAGE), '/');
        $dir = $base . '/backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /**
     * Ermittelt alle Tabellen mit dem konfigurierten Präfix (MySQL/MariaDB & SQLite-kompatibel).
     *
     * @return list<string>
     */
    public function listTables(): array
    {
        $driver = (string)$this->db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
        $prefix = $this->db->prefix();

        if ($driver === 'sqlite') {
            $rows = $this->db->fetchAll(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name ASC"
            );
            $tables = [];
            foreach ($rows as $r) {
                $name = (string)$r['name'];
                if ($prefix === '' || str_starts_with($name, $prefix)) {
                    $tables[] = $name;
                }
            }
            return $tables;
        }

        $rows = $this->db->fetchAll('SHOW TABLES');
        $tables = [];
        foreach ($rows as $r) {
            $name = (string)reset($r);
            if ($prefix === '' || str_starts_with($name, $prefix)) {
                $tables[] = $name;
            }
        }
        sort($tables);
        return $tables;
    }

    /**
     * Erzeugt einen konfigurierbaren SQL-Dump (Struktur, Daten, DROP TABLE, DELETE FROM, vollständige INSERTS).
     *
     * @param array{
     *   tables?: list<string>,
     *   mode?: string,
     *   drop_table?: bool,
     *   delete_all?: bool,
     *   complete_inserts?: bool
     * } $options
     * @return array{ok: bool, sql?: string, tables?: int, rows?: int, error?: string}
     */
    public function generateSqlDump(array $options = []): array
    {
        $driver = (string)$this->db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
        $allowedTables = $this->listTables();
        if ($allowedTables === []) {
            return ['ok' => false, 'error' => 'Keine Tabellen mit Präfix "' . $this->db->prefix() . '" gefunden.'];
        }

        $selected = $options['tables'] ?? [];
        if (is_array($selected) && $selected !== []) {
            $allowedMap = array_flip($allowedTables);
            $tables = [];
            foreach ($selected as $t) {
                $tn = (string)$t;
                if (isset($allowedMap[$tn])) {
                    $tables[] = $tn;
                }
            }
            if ($tables === []) {
                return ['ok' => false, 'error' => 'Bitte mindestens eine gültige Datenbanktabelle auswählen.'];
            }
        } else {
            $tables = $allowedTables;
        }

        $mode = (string)($options['mode'] ?? 'both');
        if (!in_array($mode, ['both', 'structure', 'data'], true)) {
            $mode = 'both';
        }
        $withDrop = array_key_exists('drop_table', $options) ? !empty($options['drop_table']) : true;
        $withDelete = !empty($options['delete_all']);
        $completeInserts = array_key_exists('complete_inserts', $options) ? !empty($options['complete_inserts']) : true;

        $lines = [
            '-- ============================================================',
            '-- MyNextCMS ' . Version::VERSION . ' SQL-Backup',
            '-- Erstellt am: ' . gmdate('Y-m-d H:i:s') . ' UTC',
            '-- Treiber: ' . $driver . ' | Tabellenpräfix: ' . $this->db->prefix() . ' | Modus: ' . $mode,
            '-- ============================================================',
            'SET NAMES utf8mb4;',
            'SET FOREIGN_KEY_CHECKS = 0;',
            '',
        ];

        $totalRows = 0;
        $pdo = $this->db->pdo();

        foreach ($tables as $rawTable) {
            $safeTable = Database::validateIdentifier($rawTable, false);
            $quotedTable = '`' . $safeTable . '`';

            if ($mode === 'both' || $mode === 'structure') {
                $lines[] = "-- Struktur für Tabelle {$quotedTable}";
                if ($withDrop) {
                    $lines[] = "DROP TABLE IF EXISTS {$quotedTable};";
                }
                if ($driver === 'sqlite') {
                    $createSql = (string)($this->db->fetchValue(
                        "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?",
                        [$safeTable]
                    ) ?? '');
                    if ($createSql !== '') {
                        $lines[] = $createSql . ';';
                    }
                } else {
                    $show = $this->db->fetchOne("SHOW CREATE TABLE {$quotedTable}");
                    if ($show !== null) {
                        $vals = array_values($show);
                        if (isset($vals[1]) && is_string($vals[1])) {
                            $lines[] = $vals[1] . ';';
                        }
                    }
                }
            }

            if ($mode === 'both' || $mode === 'data') {
                if ($withDelete) {
                    $lines[] = "DELETE FROM {$quotedTable};";
                }
                $rows = $this->db->fetchAll("SELECT * FROM {$quotedTable}");
                if ($rows !== []) {
                    $lines[] = "-- Daten für Tabelle {$quotedTable} (" . count($rows) . ' Zeilen)';
                    foreach ($rows as $row) {
                        $cols = [];
                        $vals = [];
                        foreach ($row as $col => $val) {
                            $cols[] = '`' . Database::validateIdentifier((string)$col, false) . '`';
                            if ($val === null) {
                                $vals[] = 'NULL';
                            } elseif (is_int($val) || is_float($val)) {
                                $vals[] = (string)$val;
                            } else {
                                $vals[] = $pdo->quote((string)$val);
                            }
                        }
                        if ($completeInserts) {
                            $lines[] = 'INSERT INTO ' . $quotedTable . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ');';
                        } else {
                            $lines[] = 'INSERT INTO ' . $quotedTable . ' VALUES (' . implode(', ', $vals) . ');';
                        }
                        $totalRows++;
                    }
                }
            }
            $lines[] = '';
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';

        return [
            'ok' => true,
            'sql' => implode("\n", $lines) . "\n",
            'tables' => count($tables),
            'rows' => $totalRows,
        ];
    }

    /**
     * Erstellt ein SQL-Backup in storage/backups/.
     *
     * @param array<string, mixed> $options
     * @return array{ok: bool, filename?: string, path?: string, size?: int, tables?: int, rows?: int, error?: string}
     */
    public function createBackup(bool $compressGzip = false, array $options = []): array
    {
        $dump = $this->generateSqlDump($options);
        if (empty($dump['ok']) || !isset($dump['sql'])) {
            return ['ok' => false, 'error' => (string)($dump['error'] ?? 'SQL-Export fehlgeschlagen.')];
        }

        $sql = (string)$dump['sql'];
        $useGz = $compressGzip && function_exists('gzencode');
        $filename = 'mnc_backup_' . date('Y-m-d_H-i-s') . '_' . Security::randomHex(3) . ($useGz ? '.sql.gz' : '.sql');
        $path = $this->backupDir() . '/' . $filename;

        $payload = $useGz ? (string)gzencode($sql, 6) : $sql;
        if (@file_put_contents($path, $payload, LOCK_EX) === false) {
            return ['ok' => false, 'error' => 'Backup-Datei konnte nicht nach storage/backups/ geschrieben werden.'];
        }

        return [
            'ok' => true,
            'filename' => $filename,
            'path' => $path,
            'size' => (int)filesize($path),
            'tables' => (int)($dump['tables'] ?? 0),
            'rows' => (int)($dump['rows'] ?? 0),
        ];
    }

    /**
     * Führt CHECK / REPAIR / OPTIMIZE auf allen Präfix-Tabellen aus (MariaDB/MySQL & SQLite-kompatibel).
     *
     * @return list<array{table: string, op: string, status: string}>
     */
    public function maintainTables(string $op): array
    {
        $cleanOp = in_array($op, ['check', 'repair', 'optimize'], true) ? $op : 'check';
        $driver = strtolower((string)$this->db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME));
        $tables = $this->listTables();
        $results = [];

        if ($driver === 'sqlite') {
            if ($cleanOp === 'optimize') {
                $this->db->pdo()->exec('VACUUM');
                $msg = 'OK (VACUUM)';
            } elseif ($cleanOp === 'repair') {
                $this->db->pdo()->exec('REINDEX');
                $msg = 'OK (REINDEX)';
            } else {
                $chk = (string)($this->db->fetchValue('PRAGMA integrity_check') ?? 'ok');
                $msg = strtoupper($chk);
            }
            foreach ($tables as $t) {
                $results[] = ['table' => $t, 'op' => $cleanOp, 'status' => $msg];
            }
            return $results;
        }

        $sqlVerb = match ($cleanOp) {
            'repair' => 'REPAIR TABLE',
            'optimize' => 'OPTIMIZE TABLE',
            default => 'CHECK TABLE',
        };
        foreach ($tables as $rawTable) {
            $safe = Database::validateIdentifier($rawTable, false);
            $rows = $this->db->fetchAll("{$sqlVerb} `{$safe}`");
            $msgs = [];
            foreach ($rows as $r) {
                $m = trim((string)($r['Msg_text'] ?? $r['msg_text'] ?? 'OK'));
                if ($m !== '') {
                    $msgs[] = $m;
                }
            }
            $results[] = [
                'table' => $safe,
                'op' => $cleanOp,
                'status' => $msgs !== [] ? implode(' · ', $msgs) : 'OK',
            ];
        }
        return $results;
    }

    /**
     * Listet vorhandene Backups (neueste zuerst).
     *
     * @return list<array{filename: string, size: int, created_at: int}>
     */
    public function listBackups(): array
    {
        $dir = $this->backupDir();
        $files = glob($dir . '/mnc_backup_*.sql*') ?: [];
        $list = [];
        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $list[] = [
                'filename' => basename($file),
                'size' => (int)filesize($file),
                'created_at' => (int)filemtime($file),
            ];
        }
        usort($list, static fn(array $a, array $b): int => $b['created_at'] <=> $a['created_at']);
        return $list;
    }

    public function resolveBackupFile(string $filename): ?string
    {
        $clean = basename($filename);
        if (!preg_match('/^mnc_backup_[0-9_\-a-f]+\.sql(\.gz)?$/i', $clean)) {
            return null;
        }
        $full = $this->backupDir() . '/' . $clean;
        return is_file($full) ? $full : null;
    }

    public function deleteBackup(string $filename): bool
    {
        $path = $this->resolveBackupFile($filename);
        return $path !== null && @unlink($path);
    }

    /**
     * Führt Datenbank- & Datei-Bereinigungen aus.
     *
     * @return array{expired_sessions: int, old_audit_logs: int, stale_pending_users: int, ratelimit_files: int, cache_files: int}
     */
    public function runCleanup(int $auditRetentionDays = 90, int $pendingUserDays = 14): array
    {
        $now = time();
        $expiredSessions = $this->db->execute(
            'DELETE FROM ' . $this->db->table('sessions') . ' WHERE expires_at < ?',
            [$now]
        );

        $auditCutoff = $now - max(1, $auditRetentionDays) * 86400;
        $oldAudit = $this->db->execute(
            'DELETE FROM ' . $this->db->table('audit_log') . ' WHERE created_at < ?',
            [$auditCutoff]
        );

        $pendingCutoff = $now - max(1, $pendingUserDays) * 86400;
        $stalePending = $this->db->execute(
            'DELETE FROM ' . $this->db->table('users') . ' WHERE status = 0 AND is_main_admin = 0 AND created_at < ?',
            [$pendingCutoff]
        );

        $base = rtrim(str_replace('\\', '/', $this->storageDir ?? MNC_STORAGE), '/');
        $rlCount = $this->purgeDirectoryFiles($base . '/ratelimit', 3600);
        $cacheCount = $this->purgeDirectoryFiles($base . '/cache', 0);

        return [
            'expired_sessions' => $expiredSessions,
            'old_audit_logs' => $oldAudit,
            'stale_pending_users' => $stalePending,
            'ratelimit_files' => $rlCount,
            'cache_files' => $cacheCount,
        ];
    }

    /**
     * Liefert eine Tabellen- & Zeilenübersicht für die Systeminfo.
     *
     * @return list<array{table: string, rows: int}>
     */
    public function tableStats(): array
    {
        $stats = [];
        foreach ($this->listTables() as $rawTable) {
            $safe = Database::validateIdentifier($rawTable, false);
            $cnt = (int)($this->db->fetchValue("SELECT COUNT(*) FROM `{$safe}`") ?? 0);
            $stats[] = ['table' => $safe, 'rows' => $cnt];
        }
        return $stats;
    }

    /**
     * Liefert Vorschau-Zahlen für die selektive System- & DB-Bereinigung.
     *
     * @return array{expired_sessions: int, old_audit_logs: int, old_referrers: int, stale_pending_users: int, ratelimit_files: int, cache_files: int}
     */
    public function previewCleanup(int $auditRetentionDays = 90, int $pendingUserDays = 14, int $refererDays = 90, int $pmDays = 90): array
    {
        $now = time();
        $expiredSessions = (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('sessions') . ' WHERE expires_at < ?',
            [$now]
        ) ?? 0);
        $oldAudit = (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('audit_log') . ' WHERE created_at < ?',
            [$now - max(1, $auditRetentionDays) * 86400]
        ) ?? 0);
        $oldRef = (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('referrers') . ' WHERE hit_at < ?',
            [$now - max(1, $refererDays) * 86400]
        ) ?? 0);
        $totalRef = (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('referrers')
        ) ?? 0);
        $oldForumReads = (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('forum_reads') . ' WHERE last_read_at < ?',
            [$now - (90 * 86400)]
        ) ?? 0);
        $deletedPms = (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('private_messages') . ' WHERE deleted_by_sender = 1 AND deleted_by_recipient = 1'
        ) ?? 0);
        $oldReadPms = (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('private_messages') . ' WHERE is_read = 1 AND created_at < ?',
            [$now - max(1, $pmDays) * 86400]
        ) ?? 0);
        $stalePending = (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('users') . ' WHERE status = 0 AND is_main_admin = 0 AND created_at < ?',
            [$now - max(1, $pendingUserDays) * 86400]
        ) ?? 0);

        $base = rtrim(str_replace('\\', '/', $this->storageDir ?? MNC_STORAGE), '/');
        return [
            'expired_sessions' => $expiredSessions,
            'deleted_pms' => $deletedPms,
            'old_read_pms' => $oldReadPms,
            'old_audit_logs' => $oldAudit,
            'old_referrers' => $oldRef,
            'total_referrers' => $totalRef,
            'old_forum_reads' => $oldForumReads,
            'stale_pending_users' => $stalePending,
            'ratelimit_files' => $this->countDirectoryFiles($base . '/ratelimit'),
            'cache_files' => $this->countDirectoryFiles($base . '/cache'),
        ];
    }

    /**
     * Führt selektive Datenbank- & System-Bereinigungen (inkl. optionaler Tabellen-Optimierung) aus.
     *
     * @param array<string, bool> $tasks
     * @return array{expired_sessions: int, deleted_pms: int, old_read_pms: int, old_audit_logs: int, old_referrers: int, old_forum_reads: int, stale_pending_users: int, ratelimit_files: int, cache_files: int, optimized_tables: int}
     */
    public function runSelectiveCleanup(array $tasks, int $auditRetentionDays = 90, int $pendingUserDays = 14, int $refererDays = 90, int $pmDays = 90): array
    {
        $now = time();
        $res = [
            'expired_sessions' => 0,
            'deleted_pms' => 0,
            'old_read_pms' => 0,
            'old_audit_logs' => 0,
            'old_referrers' => 0,
            'old_forum_reads' => 0,
            'stale_pending_users' => 0,
            'ratelimit_files' => 0,
            'cache_files' => 0,
            'optimized_tables' => 0,
        ];
        if (!empty($tasks['sessions'])) {
            $res['expired_sessions'] = $this->db->execute(
                'DELETE FROM ' . $this->db->table('sessions') . ' WHERE expires_at < ?',
                [$now]
            );
        }
        if (!empty($tasks['deleted_pms'])) {
            $res['deleted_pms'] = $this->db->execute(
                'DELETE FROM ' . $this->db->table('private_messages') . ' WHERE deleted_by_sender = 1 AND deleted_by_recipient = 1'
            );
        }
        if (!empty($tasks['old_read_pms'])) {
            $res['old_read_pms'] = $this->db->execute(
                'DELETE FROM ' . $this->db->table('private_messages') . ' WHERE is_read = 1 AND created_at < ?',
                [$now - max(1, $pmDays) * 86400]
            );
        }
        if (!empty($tasks['audit'])) {
            $res['old_audit_logs'] = $this->db->execute(
                'DELETE FROM ' . $this->db->table('audit_log') . ' WHERE created_at < ?',
                [$now - max(1, $auditRetentionDays) * 86400]
            );
        }
        if (!empty($tasks['referrers'])) {
            $res['old_referrers'] = $this->db->execute(
                'DELETE FROM ' . $this->db->table('referrers') . ' WHERE hit_at < ?',
                [$now - max(1, $refererDays) * 86400]
            );
        }
        if (!empty($tasks['forum_reads'])) {
            $res['old_forum_reads'] = $this->db->execute(
                'DELETE FROM ' . $this->db->table('forum_reads') . ' WHERE last_read_at < ?',
                [$now - (90 * 86400)]
            );
        }
        if (!empty($tasks['pending_users'])) {
            $res['stale_pending_users'] = $this->db->execute(
                'DELETE FROM ' . $this->db->table('users') . ' WHERE status = 0 AND is_main_admin = 0 AND created_at < ?',
                [$now - max(1, $pendingUserDays) * 86400]
            );
        }
        $base = rtrim(str_replace('\\', '/', $this->storageDir ?? MNC_STORAGE), '/');
        if (!empty($tasks['ratelimit'])) {
            $res['ratelimit_files'] = $this->purgeDirectoryFiles($base . '/ratelimit', 0);
        }
        if (!empty($tasks['cache'])) {
            $res['cache_files'] = $this->purgeDirectoryFiles($base . '/cache', 0);
        }
        if (!empty($tasks['optimize'])) {
            $res['optimized_tables'] = $this->optimizeTables();
        }
        return $res;
    }

    public function optimizeTables(): int
    {
        $driver = strtolower((string)$this->db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME));
        $tables = $this->listTables();
        if ($driver === 'sqlite') {
            $this->db->pdo()->exec('VACUUM');
            return count($tables);
        }
        $count = 0;
        foreach ($tables as $rawTable) {
            $safe = Database::validateIdentifier($rawTable, false);
            $this->db->pdo()->exec("OPTIMIZE TABLE `{$safe}`");
            $count++;
        }
        return $count;
    }

    private function countDirectoryFiles(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $cnt = 0;
        foreach (glob($dir . '/*') ?: [] as $file) {
            if (is_file($file) && basename($file) !== '.htaccess') {
                $cnt++;
            }
        }
        return $cnt;
    }

    private function purgeDirectoryFiles(string $dir, int $minAgeSeconds): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $removed = 0;
        $cutoff = time() - $minAgeSeconds;
        foreach (glob($dir . '/*') ?: [] as $file) {
            if (!is_file($file) || basename($file) === '.htaccess') {
                continue;
            }
            if ($minAgeSeconds === 0 || (int)filemtime($file) < $cutoff) {
                if (@unlink($file)) {
                    $removed++;
                }
            }
        }
        return $removed;
    }
}
