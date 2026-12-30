<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;
use Throwable;

final class Database
{
    private ?PDO $pdo;
    private int $depth = 0;

    public function __construct(private string $path, array $options = [])
    {
        $dir = dirname($path);
        if ($path !== ':memory:' && !is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $this->pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec('PRAGMA busy_timeout = ' . (int) ($options['busy_timeout'] ?? 5000));
        $this->pdo->exec('PRAGMA journal_mode = WAL');
        $this->pdo->exec('PRAGMA synchronous = NORMAL');
        $this->pdo->exec('PRAGMA cache_size = -2000'); // 2MB cache
        $this->pdo->exec('PRAGMA temp_store = MEMORY');
    }

    public function path(): string
    {
        return $this->path;
    }

    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            throw new RuntimeException('The database connection has been closed.');
        }
        return $this->pdo;
    }

    /**
     * Release the underlying PDO handle so the SQLite file can be removed.
     * Notably needed on Windows, where the OS holds a lock on open database files.
     */
    public function close(): void
    {
        $this->pdo = null;
        $this->depth = 0;
    }

    public function run(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $name = is_int($key) ? $key + 1 : $key;
            if (is_int($value)) {
                $statement->bindValue($name, $value, PDO::PARAM_INT);
            } elseif (is_bool($value)) {
                $statement->bindValue($name, $value ? 1 : 0, PDO::PARAM_INT);
            } elseif ($value === null) {
                $statement->bindValue($name, null, PDO::PARAM_NULL);
            } else {
                $statement->bindValue($name, (string) $value, PDO::PARAM_STR);
            }
        }
        $statement->execute();
        return $statement;
    }

    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function value(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $columns) . ') VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')';
        $this->run($sql, array_values($data));
        return (int) $this->pdo->lastInsertId();
    }

    public function update(string $table, array $data, string $where, array $params = []): int
    {
        $set = implode(',', array_map(fn ($c) => $c . ' = ?', array_keys($data)));
        return $this->execute('UPDATE ' . $table . ' SET ' . $set . ' WHERE ' . $where, array_merge(array_values($data), $params));
    }

    public function transaction(callable $callback): mixed
    {
        $savepoint = 'sp_' . $this->depth;
        if ($this->depth === 0) {
            $this->pdo->exec('BEGIN IMMEDIATE');
        } else {
            $this->pdo->exec('SAVEPOINT ' . $savepoint);
        }
        $this->depth++;
        try {
            $result = $callback($this);
            if ($this->depth === 1) {
                $this->pdo->exec('COMMIT');
            } else {
                $this->pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            }
            $this->depth--;
            return $result;
        } catch (Throwable $e) {
            $this->depth--;
            try {
                if ($this->depth === 0) {
                    $this->pdo->exec('ROLLBACK');
                } else {
                    $this->pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
                    $this->pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
                }
            } catch (Throwable) {
            }
            throw $e;
        }
    }

    public function inTransaction(): bool
    {
        return $this->depth > 0;
    }
}
