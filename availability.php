<?php
require __DIR__ . '/includes/bootstrap.php';

$date    = clean_date($_GET['date'] ?? null);
$blockId = (int)($_GET['block'] ?? 0);
$period  = (int)($_GET['period'] ?? 0);
$periods = periods();
$status  = day_status($date);
$blocks  = rows('SELECT id, name FROM blocks ORDER BY id');
$isToday = $date === date('Y-m-d');
$pn      = $isToday ? period_now() : ['current' => null, 'next' => null];
$me      = user();
$past    = $date < date('Y-m-d');

$labs = array_filter(all_labs(), function ($l) use ($blockId, $period, $status) {
    if ($blockId && (int)$l['block_id'] !== $blockId) return false;
    if ($period && $status[$l['id']][$period]['type'] !== 'free') return false;
    return true;
});

$freeCount = 0;
foreach ($labs as $l) {
    foreach ($status[$l['id']] as $s) {
        if ($s['type'] === 'free') $freeCount++;
    }
}

function avail_url(array $over): string
{
    $q = array_merge(['date' => $_GET['date'] ?? date('Y-m-d'), 'block' => $_GET['block'] ?? '', 'period' => $_GET['period'] ?? ''], $over);
    return 'availability.php?' . http_build_query(array_filter($q, fn($v) => $v !== '' && $v !== '0' && $v !== 0));
}

render_header('Find a free lab', 'availability');
?>
<div class="page-head">
    <div>
        <span class="eyebrow">Availability board</span>
        <h1><?= e(date('l, j F Y', strtotime($date))) ?></h1>
        <p class="muted"><?= $freeCount ?> free slot<?= $freeCount === 1 ? '' : 's' ?> across <?= count($labs) ?> lab<?= count($labs) === 1 ? '' : 's' ?><?= $period ? " in period $period" : '' ?>.
            <?php if (is_faculty() && !$past): ?>Click any <b>free</b> slot to book it for this date.<?php elseif (!$me): ?><a href="login.php?as=faculty">Sign in</a> as a lab in-charge to book slots.<?php endif; ?></p>
    </div>
</div>

<div class="day-chips">
    <?php for ($i = 0; $i < 7; $i++):
        $d = date('Y-m-d', strtotime("+$i day"));
        if (date('l', strtotime($d)) === 'Sunday') continue; ?>
        <a class="day-chip <?= $d === $date ? 'active' : '' ?>" href="<?= e(avail_url(['date' => $d])) ?>">
            <small><?= $i === 0 ? 'Today' : ($i === 1 ? 'Tomorrow' : date('D', strtotime($d))) ?></small>
            <strong><?= date('j', strtotime($d)) ?></strong>
        </a>
    <?php endfor; ?>
</div>

<form class="filters card" method="get">
    <label>Date<input type="date" name="date" value="<?= e($date) ?>"></label>
    <label>Block
        <select name="block">
            <option value="">All blocks</option>
            <?php foreach ($blocks as $b): ?>
                <option value="<?= $b['id'] ?>" <?= $blockId === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Free in period
        <select name="period">
            <option value="">Any period</option>
            <?php foreach ($periods as $n => $p): ?>
                <option value="<?= $n ?>" <?= $period === $n ? 'selected' : '' ?>>Period <?= $n ?> (<?= fmt_time($p['start_time']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="btn primary" type="submit"><?= icon('search') ?>Show</button>
</form>

<div class="legend board-legend">
    <span><i class="lg free"></i>Free</span><span><i class="lg class"></i>Regular class</span><span><i class="lg booking"></i>One-off booking</span>
</div>

<div class="table-wrap card">
    <table class="board">
        <thead>
        <tr>
            <th class="lab-col">Lab</th>
            <?php foreach ($periods as $n => $p) echo period_head($n, $p, $pn['current'] === $n); ?>
        </tr>
        </thead>
        <tbody>
        <?php if (!$labs): ?>
            <tr><td colspan="<?= count($periods) + 1 ?>" class="empty">No labs match these filters.</td></tr>
        <?php endif; ?>
        <?php foreach ($labs as $l): ?>
            <tr>
                <th class="lab-col"><a href="timetable.php?lab=<?= $l['id'] ?>"><span class="lab-name"><?= e($l['name']) ?></span><span class="lab-block"><?= e($l['block_name']) ?></span></a></th>
                <?php foreach ($status[$l['id']] as $n => $s):
                    $attrs = [];
                    if ($s['type'] === 'free' && is_faculty() && !$past) {
                        $attrs = ['data-book' => '1', 'data-lab' => $l['id'], 'data-lab-name' => lab_label($l), 'data-period' => $n, 'tabindex' => '0', 'role' => 'button'];
                    }
                    $cell = slot_cell($s, $pn['current'] === $n, $attrs);
                    if ($s['type'] === 'booking' && $me && (is_admin() || (is_faculty() && $s['fid'] === (int)$me['id'])) && !$past) {
                        $cell = str_replace('</td>', '<form method="post" action="book.php" class="inline-cancel">' . csrf_field()
                            . '<input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="' . (int)$s['booking_id'] . '">'
                            . '<input type="hidden" name="back" value="' . e($_SERVER['REQUEST_URI']) . '">'
                            . '<button class="link-btn" data-confirm="Cancel this booking?">Cancel</button></form></td>', $cell);
                    }
                    echo $cell;
                endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (is_faculty() && !$past): ?>
<dialog class="modal" id="bookModal">
    <form method="post" action="book.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="book">
        <input type="hidden" name="date" value="<?= e($date) ?>">
        <input type="hidden" name="lab_id" data-f-lab>
        <input type="hidden" name="period" data-f-period>
        <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
        <span class="eyebrow">Book a slot</span>
        <h2 data-f-title>Lab</h2>
        <p class="muted"><?= e(date('l, j F', strtotime($date))) ?> · <span data-f-when></span></p>
        <label>Purpose
            <input type="text" name="purpose" maxlength="150" required placeholder="e.g. Extra lab for III CSE A, project review">
        </label>
        <div class="modal-actions">
            <button type="button" class="btn ghost" data-close-modal>Cancel</button>
            <button class="btn primary" type="submit">Confirm booking</button>
        </div>
    </form>
</dialog>
<script>
    window.LS_PERIODS = <?= json_encode(array_map(fn($p) => fmt_time($p['start_time']) . '–' . fmt_time($p['end_time']), $periods)) ?>;
</script>
<?php endif; ?>
<?php render_footer();
