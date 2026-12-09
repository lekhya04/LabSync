<?php
/** Lab in-charge workspace: edit weekly timetable, manage bookings, update profile. */
require __DIR__ . '/includes/bootstrap.php';

$me  = require_role('faculty');
$fac = row('SELECT * FROM faculty WHERE id = ?', [$me['id']]);
if (!$fac) {
    $_SESSION = [];
    redirect('login.php');
}
$lab     = lab((int)$fac['lab_id']);
$periods = periods();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post('action');

    if ($action === 'timetable') {
        $cells = $_POST['slot'] ?? [];
        db()->begin_transaction();
        q('DELETE FROM timetable WHERE lab_id = ?', [$lab['id']]);
        $n = 0;
        foreach (DAYS as $d) {
            foreach ($periods as $p => $_) {
                $v = trim(mb_substr((string)($cells[$d][$p] ?? ''), 0, 100));
                if ($v !== '' && strtoupper($v) !== 'F') {
                    q('INSERT INTO timetable (lab_id, day_of_week, period, class_name) VALUES (?,?,?,?)', [$lab['id'], $d, $p, $v]);
                    $n++;
                }
            }
        }
        db()->commit();
        flash('success', "Timetable saved — {$n} class slots, " . (count(DAYS) * count($periods) - $n) . ' free.');
    } elseif ($action === 'profile') {
        $mobile = preg_replace('/\D/', '', post('mobile'));
        $newPw  = (string)($_POST['new_password'] ?? '');
        if (!preg_match('/^\d{10}$/', $mobile)) {
            flash('error', 'Mobile number must have 10 digits.');
        } elseif ($newPw !== '' && !password_verify((string)($_POST['current_password'] ?? ''), $fac['password_hash'])) {
            flash('error', 'Current password is incorrect.');
        } elseif ($newPw !== '' && strlen($newPw) < 6) {
            flash('error', 'New password should be at least 6 characters.');
        } else {
            q('UPDATE faculty SET mobile = ? WHERE id = ?', [$mobile, $fac['id']]);
            if ($newPw !== '') {
                q('UPDATE faculty SET password_hash = ? WHERE id = ?', [password_hash($newPw, PASSWORD_DEFAULT), $fac['id']]);
            }
            flash('success', 'Profile updated' . ($newPw !== '' ? ' and password changed.' : '.'));
        }
    }
    redirect('faculty.php' . ($action === 'profile' ? '#profile' : ''));
}

$grid = [];
foreach (rows('SELECT day_of_week, period, class_name FROM timetable WHERE lab_id = ?', [$lab['id']]) as $r) {
    $grid[$r['day_of_week']][(int)$r['period']] = $r['class_name'];
}
$suggest  = rows('SELECT DISTINCT class_name FROM lab_classes WHERE lab_id = ? ORDER BY class_name', [$lab['id']]);
$bookings = rows('SELECT b.id, b.booking_date, b.period, b.purpose, l.name AS lab_name, bl.name AS block_name
                  FROM bookings b JOIN labs l ON l.id = b.lab_id JOIN blocks bl ON bl.id = l.block_id
                  WHERE b.faculty_ref = ? AND b.booking_date >= CURDATE() ORDER BY b.booking_date, b.period', [$fac['id']]);

render_header('My lab', 'faculty');
?>
<div class="page-head">
    <div>
        <span class="eyebrow">Lab in-charge · <?= e($fac['faculty_id']) ?></span>
        <h1><?= e($lab['name']) ?> <span class="muted-h">· <?= e($lab['block_name']) ?></span></h1>
        <p class="muted">Type a class into any period to mark it occupied. Leave it empty to keep the lab free.</p>
    </div>
    <div class="head-actions">
        <a class="btn ghost" href="timetable.php?lab=<?= $lab['id'] ?>"><?= icon('calendar') ?>Public view</a>
        <a class="btn ghost" href="availability.php"><?= icon('radar') ?>Book another lab</a>
    </div>
</div>

<form method="post" class="card editor" data-dirty-guard>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="timetable">
    <datalist id="classes">
        <?php foreach ($suggest as $s): ?><option value="<?= e($s['class_name']) ?>"><?php endforeach; ?>
    </datalist>
    <div class="table-wrap">
        <table class="board week edit">
            <thead>
            <tr>
                <th class="lab-col">Day</th>
                <?php foreach ($periods as $n => $p) echo period_head($n, $p); ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach (DAYS as $d): ?>
                <tr>
                    <th class="lab-col"><span class="lab-name"><?= e($d) ?></span>
                        <button type="button" class="link-btn small" data-clear-row>Clear day</button></th>
                    <?php foreach ($periods as $n => $p): $v = $grid[$d][$n] ?? ''; ?>
                        <td class="slot <?= $v === '' ? 'free' : 'class' ?>">
                            <input type="text" list="classes" name="slot[<?= $d ?>][<?= $n ?>]" value="<?= e($v) ?>" title="<?= e($v) ?>" placeholder="Free" aria-label="<?= e("$d period $n") ?>" maxlength="100">
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="editor-bar">
        <span class="muted small" data-dirty-note>No unsaved changes</span>
        <button class="btn primary" type="submit">Save timetable</button>
    </div>
</form>

<div class="two-col">
    <div class="card">
        <h3>My upcoming bookings</h3>
        <?php if (!$bookings): ?>
            <p class="muted">You have no upcoming bookings. <a href="availability.php">Find a free lab →</a></p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($bookings as $b): ?>
                    <li>
                        <span class="mono date-pill"><?= date('D j M', strtotime($b['booking_date'])) ?> · P<?= (int)$b['period'] ?></span>
                        <span><strong><?= e($b['lab_name']) ?></strong> <small class="muted"><?= e($b['block_name']) ?></small><br><?= e($b['purpose']) ?></span>
                        <form method="post" action="book.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="cancel">
                            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                            <input type="hidden" name="back" value="faculty.php">
                            <button class="icon-btn danger" title="Cancel booking" data-confirm="Cancel this booking?"><?= icon('trash') ?></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <form method="post" class="card stack" id="profile">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="profile">
        <h3>My profile</h3>
        <label>Name<input type="text" value="<?= e($fac['name']) ?>" disabled></label>
        <label>Mobile number<input type="tel" name="mobile" value="<?= e($fac['mobile']) ?>" pattern="\d{10}" required></label>
        <div class="row-2">
            <label>Current password<input type="password" name="current_password" autocomplete="current-password"></label>
            <label>New password<input type="password" name="new_password" minlength="6" autocomplete="new-password" placeholder="Leave blank to keep"></label>
        </div>
        <button class="btn" type="submit">Update profile</button>
    </form>
</div>
<?php render_footer();
