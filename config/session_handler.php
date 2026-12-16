<?php

final class DbPgSessionHandler implements SessionHandlerInterface
{
    private array $pgConfig;
    private ?PDO $pdo = null;

    public function __construct(array $pgConfig)
    {
        $this->pgConfig = $pgConfig;
    }

    private function conn(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = db_create_pdo_from_config($this->pgConfig);
        }
        return $this->pdo;
    }

    public function open(string $path, string $name): bool
    {
        try {
            $this->conn()->exec(
                'CREATE TABLE IF NOT EXISTS app_sessions (
                    id varchar(128) PRIMARY KEY,
                    data text NOT NULL,
                    updated_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
                )'
            );
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        try {
            $stmt = $this->conn()->prepare('SELECT data FROM app_sessions WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? (string)$row['data'] : '';
        } catch (Throwable $e) {
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        try {
            $stmt = $this->conn()->prepare(
                'INSERT INTO app_sessions (id, data, updated_at)
                 VALUES (?, ?, CURRENT_TIMESTAMP)
                 ON CONFLICT (id) DO UPDATE SET
                    data = EXCLUDED.data,
                    updated_at = CURRENT_TIMESTAMP'
            );
            return $stmt->execute([$id, $data]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function destroy(string $id): bool
    {
        try {
            $stmt = $this->conn()->prepare('DELETE FROM app_sessions WHERE id = ?');
            return $stmt->execute([$id]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $stmt = $this->conn()->prepare(
                "DELETE FROM app_sessions WHERE updated_at < (CURRENT_TIMESTAMP - (? * INTERVAL '1 second'))"
            );
            $stmt->execute([$max_lifetime]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            return false;
        }
    }
}
