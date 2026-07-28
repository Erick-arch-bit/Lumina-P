<?php

declare(strict_types=1);

namespace Lumina\Core;

use PDO;
use PDOStatement;
use PDOException;

class Database
{
    private ?PDO $pdo = null;
    private array $config;
    private int $transactionDepth = 0;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function connect(): PDO
    {
        if ($this->pdo !== null) return $this->pdo;

        $driver = $this->config['driver'] ?? 'mysql';
        $host = $this->config['host'] ?? '127.0.0.1';
        $port = $this->config['port'] ?? ($driver === 'mysql' ? 3306 : 5432);
        $dbname = $this->config['database'] ?? '';
        $charset = $this->config['charset'] ?? 'utf8mb4';

        $dsn = match ($driver) {
            'mysql' => "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}",
            'pgsql' => "pgsql:host={$host};port={$port};dbname={$dbname}",
            'sqlite' => "sqlite:{$this->config['database']}",
            default => throw new \RuntimeException("Unsupported driver: {$driver}"),
        };

        try {
            $this->pdo = new PDO($dsn, $this->config['username'] ?? '', $this->config['password'] ?? '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            throw new \RuntimeException("Database connection failed: {$e->getMessage()}");
        }

        return $this->pdo;
    }

    public function pdo(): PDO
    {
        return $this->connect();
    }

    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetch(string $sql, array $params = []): ?object
    {
        $result = $this->query($sql, $params)->fetch();
        return $result ?: null;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function insert(string $table, array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $this->query("INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})", array_values($data));

        return (int) $this->pdo()->lastInsertId();
    }

    public function update(string $table, array $data, string $where, array $params = []): int
    {
        $sets = implode(', ', array_map(fn($col) => "{$col} = ?", array_keys($data)));
        $params = array_merge(array_values($data), $params);

        $stmt = $this->query("UPDATE {$table} SET {$sets} WHERE {$where}", $params);

        return $stmt->rowCount();
    }

    public function delete(string $table, string $where, array $params = []): int
    {
        $stmt = $this->query("DELETE FROM {$table} WHERE {$where}", $params);
        return $stmt->rowCount();
    }

    public function beginTransaction(): bool
    {
        if ($this->transactionDepth === 0) {
            $result = $this->pdo()->beginTransaction();
        } else {
            $this->pdo()->exec("SAVEPOINT trans{$this->transactionDepth}");
            $result = true;
        }
        $this->transactionDepth++;
        return $result;
    }

    public function commit(): bool
    {
        $this->transactionDepth--;
        if ($this->transactionDepth === 0) {
            return $this->pdo()->commit();
        }
        return true;
    }

    public function rollback(): bool
    {
        $this->transactionDepth--;
        if ($this->transactionDepth === 0) {
            return $this->pdo()->rollBack();
        }
        $this->pdo()->exec("ROLLBACK TO trans{$this->transactionDepth}");
        return true;
    }

    public function transaction(callable $callback): mixed
    {
        $this->beginTransaction();
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function table(string $table): QueryBuilder
    {
        return new QueryBuilder($this, $table);
    }

    public function exec(string $sql): int
    {
        return $this->pdo()->exec($sql);
    }

    public function raw(string $expression): string
    {
        return $expression;
    }

    public function getDriver(): string
    {
        return $this->config['driver'] ?? 'mysql';
    }
}
