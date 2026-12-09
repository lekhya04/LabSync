<?php
require_once __DIR__ . '/config.php';

/** Shared mysqli connection. Shows a friendly setup page if the database is not ready. */
function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        $conn->set_charset('utf8mb4');
    } catch (mysqli_sql_exception $e) {
        http_response_code(500);
        $msg = htmlspecialchars($e->getMessage());
        echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>LabSync – setup needed</title>
        <link rel='stylesheet' href='assets/style.css'></head><body class='setup'>
        <div class='setup-card'><div class='brand-mark'>LS</div><h1>Database not connected</h1>
        <p>LabSync could not connect to MySQL. Check that:</p>
        <ol><li>MySQL / MariaDB is running (start it in the XAMPP control panel).</li>
        <li>You imported <code>database/labsync.sql</code> (phpMyAdmin → Import).</li>
        <li>The username and password in <code>includes/config.php</code> are correct.</li></ol>
        <p class='muted small'>Error: {$msg}</p></div></body></html>";
        exit;
    }
    return $conn;
}

/** Run a prepared statement and return the mysqli_stmt. */
function q(string $sql, array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($params) {
        $types = '';
        foreach ($params as $p) {
            $types .= is_int($p) ? 'i' : 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

/** Fetch all rows as associative arrays. */
function rows(string $sql, array $params = []): array
{
    $res = q($sql, $params)->get_result();
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

/** Fetch a single row (or null). */
function row(string $sql, array $params = []): ?array
{
    $r = rows($sql, $params);
    return $r[0] ?? null;
}
