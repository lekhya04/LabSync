<?php
/** Page shell: sidebar navigation, top bar, flash messages, footer. */

function icon(string $name): string
{
    $paths = [
        'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'radar'    => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><path d="M12 12l6-6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14c2.3 0 4 1.5 4.5 4"/>',
        'flask'    => '<path d="M9 3h6M10 3v6L4.5 18.5A1.7 1.7 0 0 0 6 21h12a1.7 1.7 0 0 0 1.5-2.5L14 9V3"/><path d="M7 15h10"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'login'    => '<path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"/><path d="M10 16l4-4-4-4M14 12H4"/>',
        'logout'   => '<path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4"/><path d="M15 16l4-4-4-4M19 12H9"/>',
        'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'print'    => '<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'phone'    => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2"/>',
        'trash'    => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$name] ?? '') . '</svg>';
}

function render_header(string $title, string $active = ''): void
{
    $u = user();
    $nav = [
        'index'        => ['Dashboard', 'grid', 'index.php'],
        'availability' => ['Find a free lab', 'radar', 'availability.php'],
        'timetable'    => ['Timetables', 'calendar', 'timetable.php'],
        'directory'    => ['Lab in-charges', 'users', 'directory.php'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%23131a2a'/><text x='16' y='21' font-size='13' font-family='monospace' font-weight='700' text-anchor='middle' fill='%2337d39a'>LS</text></svg>">
</head>
<body>
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="index.php">
            <span class="brand-mark">LS</span>
            <span><strong><?= e(APP_NAME) ?></strong><small>Lab scheduling</small></span>
        </a>
        <nav class="nav">
            <span class="nav-label">Explore</span>
            <?php foreach ($nav as $key => [$label, $ic, $href]): ?>
                <a href="<?= $href ?>" class="<?= $active === $key ? 'active' : '' ?>"><?= icon($ic) ?><?= e($label) ?></a>
            <?php endforeach; ?>
            <span class="nav-label">Staff</span>
            <?php if (is_faculty()): ?>
                <a href="faculty.php" class="<?= $active === 'faculty' ? 'active' : '' ?>"><?= icon('flask') ?>My lab</a>
            <?php elseif (is_admin()): ?>
                <a href="admin.php" class="<?= $active === 'admin' ? 'active' : '' ?>"><?= icon('shield') ?>Admin panel</a>
            <?php else: ?>
                <a href="login.php?as=faculty" class="<?= $active === 'login' ? 'active' : '' ?>"><?= icon('login') ?>Staff sign in</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-foot">
            <?php if ($u): ?>
                <div class="who">
                    <span class="avatar"><?= e(strtoupper(substr($u['name'], 0, 1))) ?></span>
                    <span><strong><?= e($u['name']) ?></strong><small><?= $u['role'] === 'admin' ? 'Administrator' : 'Lab in-charge' ?></small></span>
                </div>
                <a class="btn ghost small block" href="logout.php"><?= icon('logout') ?>Sign out</a>
            <?php else: ?>
                <p class="small muted"><?= e(COLLEGE_NAME) ?></p>
            <?php endif; ?>
        </div>
    </aside>
    <div class="scrim" data-close-nav></div>
    <main class="main">
        <header class="topbar">
            <button class="icon-btn menu-btn" data-open-nav aria-label="Open menu"><?= icon('menu') ?></button>
            <div class="clock" data-clock>
                <?= icon('clock') ?><span data-clock-text><?= date('D, j M · g:i A') ?></span>
            </div>
        </header>
        <div class="content">
        <?php foreach (take_flashes() as $f): ?>
            <div class="toast <?= e($f['type']) ?>" data-toast><?= e($f['msg']) ?><button aria-label="Dismiss" data-dismiss>&times;</button></div>
        <?php endforeach;
}

function render_footer(): void
{
    ?>
        </div>
        <footer class="footer">
            <span><?= e(APP_NAME) ?> · <?= e(COLLEGE_NAME) ?></span>
            <span class="mono">Built with PHP &amp; MySQL</span>
        </footer>
    </main>
</div>
<script src="assets/app.js"></script>
</body>
</html>
<?php
}

/** A period header cell: "P1 · 9:30" */
function period_head(int $n, array $p, bool $now = false): string
{
    return '<th class="' . ($now ? 'is-now' : '') . '"><span class="p-num">P' . $n . '</span><span class="p-time">'
        . fmt_time($p['start_time']) . '–' . fmt_time($p['end_time']) . '</span></th>';
}

/** One slot cell for status grids. */
function slot_cell(array $s, bool $now = false, array $attrs = []): string
{
    $cls = 'slot ' . $s['type'] . ($now ? ' is-now' : '');
    $extra = '';
    foreach ($attrs as $k => $v) {
        $extra .= ' ' . $k . '="' . e($v) . '"';
    }
    switch ($s['type']) {
        case 'class':
            $inner = '<span class="slot-tag">Class</span><span class="slot-text">' . e($s['label']) . '</span>';
            break;
        case 'booking':
            $inner = '<span class="slot-tag">Booked</span><span class="slot-text">' . e($s['label']) . '</span><span class="slot-by">' . e($s['by']) . '</span>';
            break;
        case 'closed':
            $inner = '<span class="slot-tag">Closed</span>';
            break;
        default:
            $inner = '<span class="slot-tag">Free</span>';
    }
    return '<td class="' . $cls . '"' . $extra . ' title="' . e(trim(($s['label'] ?? '') . (isset($s['by']) ? ' — ' . $s['by'] : ''))) . '">' . $inner . '</td>';
}
