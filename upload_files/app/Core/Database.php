<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

use InvalidArgumentException;
use PDO;
use PDOStatement;

/**
 * Eigener PDO-Datenbanklayer (utf8mb4, 100 % Prepared Statements, strikter Präfix-Guard).
 */
final class Database
{
    private PDO $pdo;
    private string $prefix;
    private int $queryCount = 0;

    /** @var array<string, bool> */
    private array $schemaChecked = [];

    /** @var array<string, int>|null */
    private static ?array $schemaStamps = null;

    public function __construct(PDO $pdo, string $prefix = Version::DEFAULT_PREFIX)
    {
        $this->pdo = $pdo;
        $this->prefix = self::validateIdentifier($prefix, true);
    }

    public static function connect(
        string $host,
        string $database,
        string $username,
        string $password,
        string $prefix = Version::DEFAULT_PREFIX,
        int $port = 3306
    ): self {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);

        return new self($pdo, $prefix);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function prefix(): string
    {
        return $this->prefix;
    }

    public function queryCount(): int
    {
        return $this->queryCount;
    }

    /**
     * Prüft, ob ein Plugin-/Modul-Schema bereits kürzlich verifiziert wurde.
     * Auf MySQL/MariaDB greift ein Cross-Request-Stamp in storage/cache/schema_ready.json
     * (spart >100 DDL-/Metadata-Queries pro Seitenaufruf); auf SQLite (Tests) nur In-Memory je Instanz.
     */
    public function isSchemaCached(string $key, int $ttlSeconds = 3600): bool
    {
        if (isset($this->schemaChecked[$key])) {
            return true;
        }
        $driver = strtolower((string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        if ($driver === 'sqlite') {
            return false;
        }
        $stamps = self::loadSchemaStamps();
        $fullKey = $this->prefix . ':' . Version::VERSION . ':' . $key;
        $ts = (int)($stamps[$fullKey] ?? 0);
        if ($ts > 0 && (time() - $ts) < $ttlSeconds) {
            $this->schemaChecked[$key] = true;
            return true;
        }
        return false;
    }

    public function markSchemaChecked(string $key): void
    {
        $this->schemaChecked[$key] = true;
        $driver = strtolower((string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        if ($driver === 'sqlite') {
            return;
        }
        $stamps = self::loadSchemaStamps();
        $fullKey = $this->prefix . ':' . Version::VERSION . ':' . $key;
        $stamps[$fullKey] = time();
        self::$schemaStamps = $stamps;
        $file = self::schemaStampFile();
        if ($file !== '') {
            $dir = dirname($file);
            if (!is_dir($dir)) {
                @mkdir($dir, 0750, true);
            }
            @file_put_contents($file, (string)json_encode($stamps), LOCK_EX);
        }
    }

    public static function invalidateSchemaCache(): void
    {
        self::$schemaStamps = [];
        $file = self::schemaStampFile();
        if ($file !== '' && is_file($file)) {
            @unlink($file);
        }
    }

    private static function schemaStampFile(): string
    {
        return defined('MNC_STORAGE') ? (MNC_STORAGE . '/cache/schema_ready.json') : '';
    }

    /** @return array<string, int> */
    private static function loadSchemaStamps(): array
    {
        if (self::$schemaStamps !== null) {
            return self::$schemaStamps;
        }
        $file = self::schemaStampFile();
        if ($file !== '' && is_file($file)) {
            $raw = @file_get_contents($file);
            if (is_string($raw) && $raw !== '') {
                $dec = json_decode($raw, true);
                if (is_array($dec)) {
                    $clean = [];
                    foreach ($dec as $k => $v) {
                        $clean[(string)$k] = (int)$v;
                    }
                    self::$schemaStamps = $clean;
                    return $clean;
                }
            }
        }
        self::$schemaStamps = [];
        return [];
    }

    /**
     * Liefert einen validierten, gequoteten Tabellennamen inkl. Präfix.
     */
    public function table(string $name): string
    {
        $clean = self::validateIdentifier($name, false);
        return '`' . $this->prefix . $clean . '`';
    }

    /**
     * Liefert den unquoteten Tabellennamen inkl. Präfix (z. B. für SHOW TABLES).
     */
    public function rawTable(string $name): string
    {
        return $this->prefix . self::validateIdentifier($name, false);
    }

    /**
     * Erzeugt sichere Platzhalter für IN (...)-Abfragen.
     */
    public static function placeholders(int $count): string
    {
        if ($count <= 0) {
            return '';
        }
        return implode(',', array_fill(0, $count, '?'));
    }

    /**
     * @param array<int|string, mixed> $params
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $this->queryCount++;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * @param array<int|string, mixed> $params
     */
    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<int|string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = $this->query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
        return $rows;
    }

    /**
     * @param array<int|string, mixed> $params
     */
    public function fetchValue(string $sql, array $params = []): mixed
    {
        $val = $this->query($sql, $params)->fetchColumn();
        return $val === false ? null : $val;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insert(string $tableName, array $data): int
    {
        if ($data === []) {
            throw new InvalidArgumentException('Insert-Daten dürfen nicht leer sein.');
        }

        $columns = [];
        $params = [];
        foreach ($data as $col => $val) {
            $cleanCol = self::validateIdentifier((string)$col, false);
            $columns[] = '`' . $cleanCol . '`';
            $params[] = $val;
        }

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->table($tableName),
            implode(', ', $columns),
            self::placeholders(count($params))
        );

        $this->query($sql, $params);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $where
     */
    public function update(string $tableName, array $data, array $where): int
    {
        if ($data === [] || $where === []) {
            throw new InvalidArgumentException('Update benötigt Daten und eine WHERE-Bedingung.');
        }

        $sets = [];
        $params = [];
        foreach ($data as $col => $val) {
            $cleanCol = self::validateIdentifier((string)$col, false);
            $sets[] = '`' . $cleanCol . '` = ?';
            $params[] = $val;
        }

        $conditions = [];
        foreach ($where as $col => $val) {
            $cleanCol = self::validateIdentifier((string)$col, false);
            $conditions[] = '`' . $cleanCol . '` = ?';
            $params[] = $val;
        }

        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s',
            $this->table($tableName),
            implode(', ', $sets),
            implode(' AND ', $conditions)
        );

        return $this->execute($sql, $params);
    }

    /**
     * @param array<string, mixed> $where
     */
    public function delete(string $tableName, array $where): int
    {
        if ($where === []) {
            throw new InvalidArgumentException('Delete benötigt eine WHERE-Bedingung.');
        }

        $conditions = [];
        $params = [];
        foreach ($where as $col => $val) {
            $cleanCol = self::validateIdentifier((string)$col, false);
            $conditions[] = '`' . $cleanCol . '` = ?';
            $params[] = $val;
        }

        $sql = sprintf(
            'DELETE FROM %s WHERE %s',
            $this->table($tableName),
            implode(' AND ', $conditions)
        );

        return $this->execute($sql, $params);
    }

    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }

    public static function validateIdentifier(string $identifier, bool $allowEmpty): string
    {
        if ($allowEmpty && $identifier === '') {
            return '';
        }
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]{0,63}$/', $identifier)) {
            throw new InvalidArgumentException('Ungültiger SQL-Bezeichner: ' . $identifier);
        }
        return $identifier;
    }
}
