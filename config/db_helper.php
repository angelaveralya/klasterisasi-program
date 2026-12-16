<?php

final class DbConnection
{
    public string $driver;
    public ?PDO $pdo;
    public ?mysqli $mysqli;
    public string $lastError = '';
    public int $lastErrno = 0;
    public string $lastSqlState = '';
    public bool $reportStrict = false;

    public function __construct(string $driver, ?PDO $pdo = null, ?mysqli $mysqli = null)
    {
        $this->driver = $driver;
        $this->pdo = $pdo;
        $this->mysqli = $mysqli;
    }
}

final class DbResult
{
    private ?array $rows;
    private int $cursor = 0;
    private ?mysqli_result $mysqliResult;

    public function __construct(?array $rows = null, ?mysqli_result $mysqliResult = null)
    {
        $this->rows = $rows;
        $this->mysqliResult = $mysqliResult;
    }

    public function fetchAssoc(): array|null|false
    {
        if ($this->mysqliResult !== null) {
            return mysqli_fetch_assoc($this->mysqliResult);
        }

        if ($this->rows === null || $this->cursor >= count($this->rows)) {
            return null;
        }

        return $this->rows[$this->cursor++];
    }

    public function numRows(): int
    {
        if ($this->mysqliResult !== null) {
            return mysqli_num_rows($this->mysqliResult);
        }

        return $this->rows !== null ? count($this->rows) : 0;
    }
}

final class DbStatement
{
    public DbConnection $conn;
    public string $sql;
    public ?PDOStatement $pdoStmt;
    public ?mysqli_stmt $mysqliStmt;
    public string $boundTypes = '';
    public array $boundValues = [];
    public ?array $storedRows = null;

    public function __construct(
        DbConnection $conn,
        string $sql,
        ?PDOStatement $pdoStmt = null,
        ?mysqli_stmt $mysqliStmt = null
    ) {
        $this->conn = $conn;
        $this->sql = $sql;
        $this->pdoStmt = $pdoStmt;
        $this->mysqliStmt = $mysqliStmt;
    }
}

function db_env(string $name, ?string $default = null): ?string
{
    $val = getenv($name);
    if ($val !== false && $val !== '') {
        return $val;
    }
    if (!empty($_ENV[$name])) {
        return (string)$_ENV[$name];
    }
    if (!empty($_SERVER[$name])) {
        return (string)$_SERVER[$name];
    }
    return $default;
}

function db_parse_postgres_config(): ?array
{
    $urlCandidates = [
        db_env('POSTGRES_URL'),
        db_env('POSTGRES_URL_NON_POOLING'),
        db_env('DATABASE_URL'),
        db_env('SUPABASE_DB_URL'),
    ];

    foreach ($urlCandidates as $url) {
        if ($url === null) {
            continue;
        }
        $url = trim($url);
        $parts = null;
        if (preg_match('#^postgres(?:ql)?://([^:]+):(.*)@([^/@:?]+)(?::(\d+))?/([^?]*)(?:\?(.*))?$#i', $url, $m)) {
            $parts = [
                'scheme' => 'postgresql',
                'user' => $m[1],
                'pass' => $m[2],
                'host' => $m[3],
                'port' => $m[4] !== '' ? (int)$m[4] : 5432,
                'path' => '/' . $m[5],
                'query' => $m[6] ?? '',
            ];
        } else {
            $parts = @parse_url($url);
            if (
                $parts === false ||
                empty($parts['host']) ||
                !preg_match('/^postgres(?:ql)?$/i', (string)($parts['scheme'] ?? ''))
            ) {
                continue;
            }
        }

        $queryParams = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $queryParams);
        }

        $host = $parts['host'];
        $port = isset($parts['port']) ? (int)$parts['port'] : 5432;
        $user = isset($parts['user']) ? rawurldecode($parts['user']) : 'postgres';
        $pass = isset($parts['pass']) ? rawurldecode($parts['pass']) : '';
        $dbname = isset($parts['path']) ? ltrim($parts['path'], '/') : 'postgres';
        if ($dbname === '') {
            $dbname = 'postgres';
        }
        $sslmode = $queryParams['sslmode'] ?? (in_array($host, ['localhost', '127.0.0.1'], true) ? 'prefer' : 'require');

        return [
            'host' => $host,
            'port' => $port,
            'user' => $user,
            'pass' => $pass,
            'dbname' => $dbname,
            'sslmode' => $sslmode,
        ];
    }

    $pgHost = db_env('POSTGRES_HOST');
    if ($pgHost !== null) {
        return [
            'host' => $pgHost,
            'port' => (int)(db_env('POSTGRES_PORT', '5432')),
            'user' => db_env('POSTGRES_USER', 'postgres'),
            'pass' => db_env('POSTGRES_PASSWORD', ''),
            'dbname' => db_env('POSTGRES_DATABASE', 'postgres'),
            'sslmode' => in_array($pgHost, ['localhost', '127.0.0.1'], true) ? 'prefer' : 'require',
        ];
    }

    if (strtolower((string)db_env('DB_DRIVER', '')) === 'pgsql' && db_env('DB_HOST') !== null) {
        $host = db_env('DB_HOST');
        return [
            'host' => $host,
            'port' => (int)db_env('DB_PORT', '5432'),
            'user' => db_env('DB_USER', 'postgres'),
            'pass' => db_env('DB_PASS', ''),
            'dbname' => db_env('DB_NAME', 'postgres'),
            'sslmode' => in_array($host, ['localhost', '127.0.0.1'], true) ? 'prefer' : 'require',
        ];
    }

    return null;
}

function db_create_pdo_from_config(array $cfg): PDO
{
    $dsn = sprintf(
        'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
        $cfg['host'],
        $cfg['port'],
        $cfg['dbname'],
        $cfg['sslmode']
    );

    return new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => true,
        PDO::ATTR_TIMEOUT => 10,
    ]);
}

function db_ensure_postgres_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $exists = $pdo->query("SELECT to_regclass('public.polsek')")->fetchColumn();
    if ($exists !== false && $exists !== null) {
        return;
    }

    $schemaPath = __DIR__ . '/../supabase_schema.sql';
    if (!is_file($schemaPath)) {
        return;
    }

    $sql = file_get_contents($schemaPath);
    if ($sql === false || trim($sql) === '') {
        return;
    }

    $pdo->exec('SELECT pg_advisory_lock(946365)');
    try {
        $existsAfterLock = $pdo->query("SELECT to_regclass('public.polsek')")->fetchColumn();
        if ($existsAfterLock === false || $existsAfterLock === null) {
            $pdo->beginTransaction();
            try {
                $pdo->exec($sql);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }
    } finally {
        $pdo->exec('SELECT pg_advisory_unlock(946365)');
    }
}

function db_connect(): DbConnection
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $pgCfg = db_parse_postgres_config();
    if ($pgCfg !== null) {
        try {
            $pdo = db_create_pdo_from_config($pgCfg);
            db_ensure_postgres_schema($pdo);
            $cached = new DbConnection('pgsql', $pdo, null);
            return $cached;
        } catch (Throwable $e) {
            die('Koneksi database Supabase gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
    }

    if (db_env('VERCEL') !== null || db_env('VERCEL_ENV') !== null) {
        $hasRawUrl = (db_env('POSTGRES_URL') !== null || db_env('DATABASE_URL') !== null);
        if ($hasRawUrl) {
            die('Format environment variable POSTGRES_URL / DATABASE_URL tidak valid. Pastikan formatnya postgresql://user:password@host:6543/postgres?sslmode=require');
        }
        die('Environment variable POSTGRES_URL belum terbaca di Vercel. Pastikan POSTGRES_URL sudah disimpan di Settings -> Environment Variables (Production) lalu lakukan Redeploy.');
    }

    $host = db_env('DB_HOST', 'localhost');
    $user = db_env('DB_USER', 'root');
    $pass = db_env('DB_PASS', '');
    $db = db_env('DB_NAME', 'db_klasterisasi');
    $port = (int)db_env('DB_PORT', '3306');

    mysqli_report(MYSQLI_REPORT_OFF);
    $mysqli = @mysqli_connect($host, $user, $pass, $db, $port);
    if (!$mysqli) {
        die('Koneksi database gagal: ' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8'));
    }
    mysqli_set_charset($mysqli, 'utf8mb4');

    $cached = new DbConnection('mysql', null, $mysqli);
    return $cached;
}

function db_set_strict(DbConnection $conn, bool $strict): void
{
    $conn->reportStrict = $strict;
    if ($conn->driver === 'mysql' && $conn->mysqli !== null) {
        mysqli_report($strict ? (MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT) : MYSQLI_REPORT_OFF);
    }
}

function db_record_pdo_error(DbConnection $conn, Throwable $e): void
{
    $conn->lastError = $e->getMessage();
    if ($e instanceof PDOException) {
        $conn->lastSqlState = (string)($e->errorInfo[0] ?? $e->getCode());
        $conn->lastErrno = (int)($e->errorInfo[1] ?? 0);
    } else {
        $conn->lastSqlState = '';
        $conn->lastErrno = (int)$e->getCode();
    }
}

function db_query(DbConnection $conn, string $sql): DbResult|bool
{
    $conn->lastError = '';
    $conn->lastErrno = 0;
    $conn->lastSqlState = '';

    if ($conn->driver === 'pgsql') {
        try {
            $stmt = $conn->pdo->query($sql);
            if ($stmt === false) {
                return false;
            }
            if ($stmt->columnCount() > 0) {
                return new DbResult($stmt->fetchAll(PDO::FETCH_ASSOC));
            }
            return true;
        } catch (Throwable $e) {
            db_record_pdo_error($conn, $e);
            if ($conn->reportStrict) {
                throw $e;
            }
            return false;
        }
    }

    $res = mysqli_query($conn->mysqli, $sql);
    if ($res === false) {
        $conn->lastError = mysqli_error($conn->mysqli);
        $conn->lastErrno = mysqli_errno($conn->mysqli);
        return false;
    }
    if ($res instanceof mysqli_result) {
        return new DbResult(null, $res);
    }
    return true;
}

function db_fetch_assoc(DbResult|bool $result): array|null|false
{
    if (!($result instanceof DbResult)) {
        return null;
    }
    return $result->fetchAssoc();
}

function db_num_rows(DbResult|bool $result): int
{
    if (!($result instanceof DbResult)) {
        return 0;
    }
    return $result->numRows();
}

function db_error(DbConnection $conn): string
{
    if ($conn->driver === 'mysql' && $conn->mysqli !== null) {
        return $conn->lastError !== '' ? $conn->lastError : mysqli_error($conn->mysqli);
    }
    return $conn->lastError;
}

function db_is_duplicate_error(DbConnection $conn): bool
{
    if ($conn->driver === 'pgsql') {
        return $conn->lastSqlState === '23505';
    }
    $errno = $conn->lastErrno ?: ($conn->mysqli ? mysqli_errno($conn->mysqli) : 0);
    return $errno === 1062;
}

function db_begin_transaction(DbConnection $conn): bool
{
    if ($conn->driver === 'pgsql') {
        return $conn->pdo->beginTransaction();
    }
    return mysqli_begin_transaction($conn->mysqli);
}

function db_commit(DbConnection $conn): bool
{
    if ($conn->driver === 'pgsql') {
        return $conn->pdo->commit();
    }
    return mysqli_commit($conn->mysqli);
}

function db_rollback(DbConnection $conn): bool
{
    if ($conn->driver === 'pgsql') {
        if ($conn->pdo->inTransaction()) {
            return $conn->pdo->rollBack();
        }
        return true;
    }
    return mysqli_rollback($conn->mysqli);
}

function db_prepare(DbConnection $conn, string $sql): DbStatement|false
{
    $conn->lastError = '';
    $conn->lastErrno = 0;
    $conn->lastSqlState = '';

    if ($conn->driver === 'pgsql') {
        try {
            $pdoStmt = $conn->pdo->prepare($sql);
            return new DbStatement($conn, $sql, $pdoStmt, null);
        } catch (Throwable $e) {
            db_record_pdo_error($conn, $e);
            if ($conn->reportStrict) {
                throw $e;
            }
            return false;
        }
    }

    $mysqliStmt = mysqli_prepare($conn->mysqli, $sql);
    if ($mysqliStmt === false) {
        $conn->lastError = mysqli_error($conn->mysqli);
        $conn->lastErrno = mysqli_errno($conn->mysqli);
        return false;
    }
    return new DbStatement($conn, $sql, null, $mysqliStmt);
}

function db_bind_param(DbStatement $stmt, string $types, mixed ...$params): bool
{
    $stmt->boundTypes = $types;
    $stmt->boundValues = $params;

    if ($stmt->conn->driver === 'mysql') {
        return $stmt->mysqliStmt->bind_param($types, ...$params);
    }

    return true;
}

function db_execute(DbStatement $stmt): bool
{
    $stmt->conn->lastError = '';
    $stmt->conn->lastErrno = 0;
    $stmt->conn->lastSqlState = '';
    $stmt->storedRows = null;

    if ($stmt->conn->driver === 'pgsql') {
        try {
            $len = strlen($stmt->boundTypes);
            foreach ($stmt->boundValues as $idx => $val) {
                $t = $idx < $len ? $stmt->boundTypes[$idx] : 's';
                if ($val === null) {
                    $pdoType = PDO::PARAM_NULL;
                } elseif ($t === 'i') {
                    $pdoType = PDO::PARAM_INT;
                    $val = (int)$val;
                } else {
                    $pdoType = PDO::PARAM_STR;
                    $val = (string)$val;
                }
                $stmt->pdoStmt->bindValue($idx + 1, $val, $pdoType);
            }
            return $stmt->pdoStmt->execute();
        } catch (Throwable $e) {
            db_record_pdo_error($stmt->conn, $e);
            if ($stmt->conn->reportStrict) {
                throw $e;
            }
            return false;
        }
    }

    $ok = mysqli_stmt_execute($stmt->mysqliStmt);
    if (!$ok) {
        $stmt->conn->lastError = mysqli_stmt_error($stmt->mysqliStmt);
        $stmt->conn->lastErrno = mysqli_stmt_errno($stmt->mysqliStmt);
    }
    return $ok;
}

function db_stmt_get_result(DbStatement $stmt): DbResult|false
{
    if ($stmt->conn->driver === 'pgsql') {
        $rows = $stmt->pdoStmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->storedRows = $rows;
        return new DbResult($rows);
    }

    $res = mysqli_stmt_get_result($stmt->mysqliStmt);
    if ($res === false) {
        return false;
    }
    return new DbResult(null, $res);
}

function db_stmt_store_result(DbStatement $stmt): bool
{
    if ($stmt->conn->driver === 'pgsql') {
        $stmt->storedRows = $stmt->pdoStmt->fetchAll(PDO::FETCH_ASSOC);
        return true;
    }
    return mysqli_stmt_store_result($stmt->mysqliStmt);
}

function db_stmt_num_rows(DbStatement $stmt): int
{
    if ($stmt->conn->driver === 'pgsql') {
        if ($stmt->storedRows === null) {
            $stmt->storedRows = $stmt->pdoStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        return count($stmt->storedRows);
    }
    return mysqli_stmt_num_rows($stmt->mysqliStmt);
}

function db_stmt_affected_rows(DbStatement $stmt): int
{
    if ($stmt->conn->driver === 'pgsql') {
        return $stmt->pdoStmt->rowCount();
    }
    return mysqli_stmt_affected_rows($stmt->mysqliStmt);
}

function db_stmt_close(DbStatement $stmt): void
{
    if ($stmt->conn->driver === 'pgsql') {
        $stmt->pdoStmt = null;
        return;
    }
    if ($stmt->mysqliStmt !== null) {
        mysqli_stmt_close($stmt->mysqliStmt);
        $stmt->mysqliStmt = null;
    }
}

function db_upsert_sql(
    DbConnection $conn,
    string $table,
    array $insertColumns,
    array $conflictColumns,
    array $updateColumns,
    array $extraUpdateAssignments = [],
    array $fixedValues = []
): string {
    $colList = implode(', ', $insertColumns);
    $placeholders = [];
    foreach ($insertColumns as $col) {
        $placeholders[] = $fixedValues[$col] ?? '?';
    }
    $valList = implode(', ', $placeholders);

    $updates = [];
    if ($conn->driver === 'pgsql') {
        foreach ($updateColumns as $col) {
            $updates[] = "$col = EXCLUDED.$col";
        }
        foreach ($extraUpdateAssignments as $expr) {
            $updates[] = $expr;
        }
        $conflict = implode(', ', $conflictColumns);
        $updateClause = implode(', ', $updates);
        return "INSERT INTO $table ($colList) VALUES ($valList) ON CONFLICT ($conflict) DO UPDATE SET $updateClause";
    }

    foreach ($updateColumns as $col) {
        $updates[] = "$col = VALUES($col)";
    }
    foreach ($extraUpdateAssignments as $expr) {
        $updates[] = $expr;
    }
    $updateClause = implode(', ', $updates);
    return "INSERT INTO $table ($colList) VALUES ($valList) ON DUPLICATE KEY UPDATE $updateClause";
}
