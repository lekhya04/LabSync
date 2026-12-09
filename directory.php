<?php
require __DIR__ . '/includes/bootstrap.php';

$people = rows('SELECT f.faculty_id, f.name, f.mobile, l.id AS lab_id, l.name AS lab_name, b.name AS block_name
                FROM faculty f JOIN labs l ON l.id = f.lab_id JOIN blocks b ON b.id = l.block_id
                ORDER BY b.id, l.name, f.name');
$unassigned = rows('SELECT l.id, l.name, b.name AS block_name FROM labs l JOIN blocks b ON b.id = l.block_id
                    WHERE NOT EXISTS (SELECT 1 FROM faculty f WHERE f.lab_id = l.id) ORDER BY b.id, l.name');

render_header('Lab in-charges', 'directory');
?>
<div class="page-head">
    <div>
        <span class="eyebrow">Directory</span>
        <h1>Who looks after each lab</h1>
        <p class="muted">Contact the in-charge to request a lab or report an issue.</p>
    </div>
    <label class="search">
        <?= icon('search') ?>
        <input type="search" placeholder="Search by name, lab or block" data-filter=".person-card">
    </label>
</div>

<div class="people">
    <?php foreach ($people as $p): ?>
        <div class="card person-card" data-text="<?= e(strtolower($p['name'] . ' ' . $p['lab_name'] . ' ' . $p['block_name'] . ' ' . $p['faculty_id'])) ?>">
            <div class="person">
                <span class="avatar lg"><?= e(strtoupper(substr($p['name'], 0, 1))) ?></span>
                <span><strong><?= e($p['name']) ?></strong><small class="mono"><?= e($p['faculty_id']) ?></small></span>
            </div>
            <a class="lab-link" href="timetable.php?lab=<?= $p['lab_id'] ?>"><?= icon('flask') ?><?= e($p['lab_name']) ?> · <?= e($p['block_name']) ?></a>
            <a class="btn ghost small block" href="tel:<?= e($p['mobile']) ?>"><?= icon('phone') ?><?= e($p['mobile']) ?></a>
        </div>
    <?php endforeach; ?>
    <?php if (!$people): ?><div class="card empty">No in-charges registered yet.</div><?php endif; ?>
</div>
<p class="muted small" data-empty-msg hidden>No one matches that search.</p>

<?php if ($unassigned): ?>
    <div class="card subtle">
        <h3>Labs without an in-charge</h3>
        <div class="chips">
            <?php foreach ($unassigned as $l): ?>
                <a class="chip" href="timetable.php?lab=<?= $l['id'] ?>"><?= e($l['name']) ?> · <?= e($l['block_name']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>
<?php render_footer();
