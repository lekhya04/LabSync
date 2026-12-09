<?php
require __DIR__ . '/includes/bootstrap.php';

$today   = date('Y-m-d');
$dayName = date('l');
$status  = day_status($today);
$periods = periods();
$pn      = period_now();
$focus   = $pn['current'] ?? $pn['next'];          // period to spotlight
$byBlock = labs_by_block();
$totalLabs = count($status);

$freeNow = 0;
$freeLeft = 0;
foreach ($status as $labId => $slots) {
    if ($focus && $slots[$focus]['type'] === 'free') {
        $freeNow++;
    }
    foreach ($slots as $p => $s) {
        if ($s['type'] === 'free' && (!$focus || $p >= $focus)) {
            $freeLeft++;
        }
    }
}
if (!$focus && $dayName !== 'Sunday') {
    $freeLeft = 0; // day is over
}
$bookingsToday = (int)row('SELECT COUNT(*) c FROM bookings WHERE booking_date = ?', [$today])['c'];
$facultyCount  = (int)row('SELECT COUNT(*) c FROM faculty')['c'];

if ($dayName === 'Sunday') {
    $heroTitle = 'Campus labs are closed today';
    $heroSub   = 'Plan ahead — check any date on the availability board.';
} elseif ($pn['current']) {
    $p = $periods[$pn['current']];
    $heroTitle = "<em>{$freeNow}</em> of {$totalLabs} labs are free right now";
    $heroSub   = 'Period ' . $pn['current'] . ' · ' . fmt_time($p['start_time']) . ' – ' . fmt_time($p['end_time']);
} elseif ($pn['next']) {
    $p = $periods[$pn['next']];
    $heroTitle = "<em>{$freeNow}</em> of {$totalLabs} labs are free next period";
    $heroSub   = 'Up next: Period ' . $pn['next'] . ' at ' . fmt_time($p['start_time']);
} else {
    $heroTitle = 'Lab sessions are over for today';
    $heroSub   = 'See tomorrow’s free slots on the availability board.';
}

render_header('Dashboard', 'index');
?>
<section class="hero">
    <div class="hero-text">
        <span class="eyebrow"><span class="pulse"></span><?= e($dayName) ?> · live status</span>
        <h1><?= $heroTitle ?></h1>
        <p><?= e($heroSub) ?></p>
        <div class="hero-actions">
            <a class="btn primary" href="availability.php<?= $focus ? '' : '?date=' . date('Y-m-d', strtotime(date('l') === 'Saturday' ? '+2 day' : '+1 day')) ?>"><?= icon('radar') ?>Find a free lab</a>
            <a class="btn ghost" href="timetable.php"><?= icon('calendar') ?>Browse timetables</a>
        </div>
    </div>
    <?php if ($focus): ?>
    <div class="hero-meter" style="--pct: <?= $totalLabs ? round($freeNow / $totalLabs * 100) : 0 ?>">
        <div class="meter-ring"><span><?= $totalLabs ? round($freeNow / $totalLabs * 100) : 0 ?>%</span><small>free</small></div>
    </div>
    <?php endif; ?>
</section>

<section class="stats">
    <div class="stat"><span class="stat-num"><?= $totalLabs ?></span><span class="stat-label">Labs across <?= count($byBlock) ?> blocks</span></div>
    <div class="stat"><span class="stat-num"><?= $freeLeft ?></span><span class="stat-label">Free slots left today</span></div>
    <div class="stat"><span class="stat-num"><?= $bookingsToday ?></span><span class="stat-label">Bookings today</span></div>
    <div class="stat"><span class="stat-num"><?= $facultyCount ?></span><span class="stat-label">Lab in-charges</span></div>
</section>

<section class="section">
    <div class="section-head">
        <div>
            <h2>Today’s board</h2>
            <p class="muted">Each strip shows the lab’s six periods today. Tap a lab to see its full week.</p>
        </div>
        <div class="legend">
            <span><i class="lg free"></i>Free</span><span><i class="lg class"></i>Class</span><span><i class="lg booking"></i>Booked</span>
        </div>
    </div>

    <?php foreach ($byBlock as $blockName => $labs): ?>
        <div class="block-group">
            <h3 class="block-title"><?= e($blockName) ?><span><?= count($labs) ?> labs</span></h3>
            <div class="lab-tiles">
                <?php foreach ($labs as $l):
                    $slots = $status[$l['id']];
                    $s = $focus ? $slots[$focus] : null;
                    $state = $s ? $s['type'] : 'closed';
                    ?>
                    <a class="lab-tile state-<?= e($state) ?>" href="timetable.php?lab=<?= $l['id'] ?>">
                        <div class="tile-top">
                            <span class="tile-name"><?= e($l['name']) ?></span>
                            <span class="badge <?= e($state) ?>"><?= $state === 'free' ? 'Free' : ($state === 'class' ? 'In use' : ($state === 'booking' ? 'Booked' : 'Closed')) ?></span>
                        </div>
                        <p class="tile-sub"><?= $s && $s['label'] ? e($s['label']) : ($state === 'free' ? 'Available ' . ($pn['current'] ? 'now' : 'next period') : 'No more sessions today') ?></p>
                        <div class="strip">
                            <?php foreach ($slots as $p => $sl): ?>
                                <i class="seg <?= e($sl['type']) ?> <?= $p === $focus ? 'focus' : '' ?>" title="P<?= $p ?>: <?= e($sl['type'] === 'free' ? 'Free' : $sl['label']) ?>"></i>
                            <?php endforeach; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</section>
<?php render_footer();
