<?php
/** Loaded at the top of every page: config, DB, session, helpers. */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

/* ---------- small helpers ---------- */

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf(): void
{
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        flash('error', 'Your session expired. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
    }
}

function post(string $key, string $default = ''): string
{
    return trim((string)($_POST[$key] ?? $default));
}

/* ---------- auth ---------- */

function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (user()['role'] ?? '') === 'admin';
}

function is_faculty(): bool
{
    return (user()['role'] ?? '') === 'faculty';
}

function require_role(string $role): array
{
    $u = user();
    if (!$u || $u['role'] !== $role) {
        flash('error', 'Please sign in to continue.');
        redirect('login.php?as=' . $role);
    }
    return $u;
}

/* ---------- domain data ---------- */

function periods(): array
{
    static $p = null;
    if ($p === null) {
        $p = [];
        foreach (rows('SELECT period, start_time, end_time FROM periods ORDER BY period') as $r) {
            $p[(int)$r['period']] = $r;
        }
    }
    return $p;
}

function fmt_time(string $t): string
{
    return date('g:i', strtotime($t));
}

function all_labs(): array
{
    return rows('SELECT l.id, l.code, l.name, b.id AS block_id, b.name AS block_name
                 FROM labs l JOIN blocks b ON b.id = l.block_id
                 ORDER BY b.id, l.name');
}

function labs_by_block(): array
{
    $out = [];
    foreach (all_labs() as $l) {
        $out[$l['block_name']][] = $l;
    }
    return $out;
}

function lab(int $id): ?array
{
    return row('SELECT l.*, b.name AS block_name FROM labs l JOIN blocks b ON b.id = l.block_id WHERE l.id = ?', [$id]);
}

/** Valid Y-m-d date string or today. */
function clean_date(?string $d): string
{
    $dt = DateTime::createFromFormat('Y-m-d', (string)$d);
    return ($dt && $dt->format('Y-m-d') === $d) ? $d : date('Y-m-d');
}

/**
 * Status of every lab/period on a given date.
 * Weekly timetable + one-off bookings for that date.
 * Returns [lab_id][period] => ['type' => free|class|booking, 'label' => ..., ...]
 */
function day_status(string $date): array
{
    $day = date('l', strtotime($date));
    $status = [];
    $pcount = count(periods());
    foreach (all_labs() as $l) {
        for ($p = 1; $p <= $pcount; $p++) {
            $status[$l['id']][$p] = ['type' => $day === 'Sunday' ? 'closed' : 'free', 'label' => ''];
        }
    }
    if ($day === 'Sunday') {
        return $status;
    }
    foreach (rows('SELECT lab_id, period, class_name FROM timetable WHERE day_of_week = ?', [$day]) as $r) {
        $status[$r['lab_id']][$r['period']] = ['type' => 'class', 'label' => $r['class_name']];
    }
    foreach (rows('SELECT b.id, b.lab_id, b.period, b.purpose, f.name, f.id AS fid
                   FROM bookings b JOIN faculty f ON f.id = b.faculty_ref
                   WHERE b.booking_date = ?', [$date]) as $r) {
        $status[$r['lab_id']][$r['period']] = [
            'type' => 'booking', 'label' => $r['purpose'], 'by' => $r['name'],
            'booking_id' => $r['id'], 'fid' => (int)$r['fid'],
        ];
    }
    return $status;
}

/** The period running right now (or null), plus the next one today. */
function period_now(): array
{
    $now = date('H:i:s');
    $current = null;
    $next = null;
    foreach (periods() as $n => $p) {
        if ($now >= $p['start_time'] && $now < $p['end_time']) {
            $current = $n;
        } elseif ($now < $p['start_time'] && $next === null) {
            $next = $n;
        }
    }
    return ['current' => $current, 'next' => $next];
}

/** Short code used in chips, e.g. "B1 · Lab 1" */
function lab_label(array $l): string
{
    return str_replace('Block ', 'B', $l['block_name']) . ' · ' . $l['name'];
}

require_once __DIR__ . '/layout.php';
