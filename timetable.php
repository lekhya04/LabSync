<?php
require __DIR__ . '/includes/bootstrap.php';

$byBlock = labs_by_block();
$labId   = (int)($_GET['lab'] ?? 0);
$lab     = $labId ? lab($labId) : null;
if (!$lab) {
    $first = all_labs()[0] ?? null;
    $lab   = $first ? lab((int)$first['id']) : null;
}
$periods = periods();

render_header('Timetables', 'timetable');

if (!$lab): ?>
    <div class="card empty">No labs yet. An admin can add labs from the Admin panel.</div>
<?php render_footer(); exit; endif;

$grid = [];
foreach (rows('SELECT day_of_week, period, class_name FROM timetable WHERE lab_id = ?', [$lab['id']]) as $r) {
    $grid[$r['day_of_week']][(int)$r['period']] = $r['class_name'];
}
$incharges = rows('SELECT name, mobile, faculty_id FROM faculty WHERE lab_id = ? ORDER BY name', [$lab['id']]);
$upcoming  = rows('SELECT b.booking_date, b.period, b.purpose, f.name FROM bookings b JOIN faculty f ON f.id = b.faculty_ref
                   WHERE b.lab_id = ? AND b.booking_date >= CURDATE() ORDER BY b.booking_date, b.period LIMIT 8', [$lab['id']]);
$busy = 0;
foreach ($grid as $d) $busy += count($d);
$total = count(DAYS) * count($periods);
$today = date('l');
$pn = period_now();
?>
<div class="page-head">
    <div>
        <span class="eyebrow"><?= e($lab['block_name']) ?> · weekly timetable</span>
        <h1><?= e($lab['name']) ?></h1>
        <p class="muted"><?= $total - $busy ?> of <?= $total ?> weekly slots are free (<?= $total ? round(($busy / $total) * 100) : 0 ?>% utilised).</p>
    </div>
    <div class="head-actions">
        <form method="get" class="lab-picker">
            <select name="lab" data-autosubmit aria-label="Choose lab">
                <?php foreach ($byBlock as $bn => $labs): ?>
                    <optgroup label="<?= e($bn) ?>">
                        <?php foreach ($labs as $l): ?>
                            <option value="<?= $l['id'] ?>" <?= (int)$l['id'] === (int)$lab['id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
            <noscript><button class="btn">Go</button></noscript>
        </form>
        <button class="btn ghost" onclick="window.print()"><?= icon('print') ?>Print</button>
    </div>
</div>

<div class="table-wrap card">
    <table class="board week">
        <thead>
        <tr>
            <th class="lab-col">Day</th>
            <?php foreach ($periods as $n => $p) echo period_head($n, $p); ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach (DAYS as $d): ?>
            <tr class="<?= $d === $today ? 'is-today' : '' ?>">
                <th class="lab-col"><span class="lab-name"><?= e($d) ?></span><?php if ($d === $today): ?><span class="lab-block">Today</span><?php endif; ?></th>
                <?php foreach ($periods as $n => $p):
                    $c = $grid[$d][$n] ?? null;
                    echo slot_cell($c ? ['type' => 'class', 'label' => $c] : ['type' => 'free', 'label' => ''], $d === $today && $pn['current'] === $n);
                endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="two-col">
    <div class="card">
        <h3>Lab in-charge</h3>
        <?php if (!$incharges): ?>
            <p class="muted">No in-charge assigned yet.</p>
        <?php endif; ?>
        <?php foreach ($incharges as $f): ?>
            <div class="person">
                <span class="avatar"><?= e(strtoupper(substr($f['name'], 0, 1))) ?></span>
                <span><strong><?= e($f['name']) ?></strong><small class="mono"><?= e($f['faculty_id']) ?></small></span>
                <a class="btn ghost small" href="tel:<?= e($f['mobile']) ?>"><?= icon('phone') ?><?= e($f['mobile']) ?></a>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="card">
        <h3>Upcoming one-off bookings</h3>
        <?php if (!$upcoming): ?>
            <p class="muted">Nothing booked. <a href="availability.php">Find a free slot →</a></p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($upcoming as $b): ?>
                    <li><span class="mono date-pill"><?= date('D j M', strtotime($b['booking_date'])) ?> · P<?= (int)$b['period'] ?></span>
                        <span><?= e($b['purpose']) ?><small class="muted"> — <?= e($b['name']) ?></small></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
<?php render_footer();
