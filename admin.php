<?php
/** Administrator panel: in-charges, labs & blocks, class lists, period timings, bookings, account. */
require __DIR__ . '/includes/bootstrap.php';

$me  = require_role('admin');
$tab = $_GET['tab'] ?? 'faculty';
$tabs = ['faculty' => 'Lab in-charges', 'labs' => 'Blocks & labs', 'bookings' => 'Bookings', 'periods' => 'Period timings', 'account' => 'Account'];
if (!isset($tabs[$tab])) {
    $tab = 'faculty';
}

function slugify(string $s): string
{
    $s = strtolower(preg_replace('/[^a-z0-9]+/i', '', $s));
    return $s !== '' ? substr($s, 0, 30) : 'lab' . random_int(100, 999);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = post('action');
    try {
        switch ($a) {
            case 'add_faculty':
                $fid = strtoupper(post('faculty_id'));
                $mobile = preg_replace('/\D/', '', post('mobile'));
                if ($fid === '' || post('name') === '' || !lab((int)post('lab_id'))) {
                    flash('error', 'Fill in Faculty ID, name and lab.');
                } elseif (!preg_match('/^\d{10}$/', $mobile)) {
                    flash('error', 'Mobile number must have 10 digits.');
                } elseif (row('SELECT id FROM faculty WHERE faculty_id = ?', [$fid])) {
                    flash('error', "Faculty ID {$fid} is already registered.");
                } else {
                    q('INSERT INTO faculty (faculty_id, name, mobile, lab_id, password_hash) VALUES (?,?,?,?,?)',
                        [$fid, post('name'), $mobile, (int)post('lab_id'), password_hash($fid, PASSWORD_DEFAULT)]);
                    flash('success', post('name') . " registered. First password is their Faculty ID ({$fid}).");
                }
                break;
            case 'edit_faculty':
                $mobile = preg_replace('/\D/', '', post('mobile'));
                if (!preg_match('/^\d{10}$/', $mobile) || !lab((int)post('lab_id'))) {
                    flash('error', 'Check the mobile number and lab.');
                } else {
                    q('UPDATE faculty SET name = ?, mobile = ?, lab_id = ? WHERE id = ?', [post('name'), $mobile, (int)post('lab_id'), (int)post('id')]);
                    flash('success', 'Details saved.');
                }
                break;
            case 'reset_faculty':
                $f = row('SELECT faculty_id FROM faculty WHERE id = ?', [(int)post('id')]);
                if ($f) {
                    q('UPDATE faculty SET password_hash = ? WHERE id = ?', [password_hash($f['faculty_id'], PASSWORD_DEFAULT), (int)post('id')]);
                    flash('success', "Password reset to the Faculty ID ({$f['faculty_id']}).");
                }
                break;
            case 'delete_faculty':
                q('DELETE FROM faculty WHERE id = ?', [(int)post('id')]);
                flash('success', 'In-charge removed.');
                break;
            case 'add_block':
                if (post('name') === '') {
                    flash('error', 'Enter a block name.');
                    break;
                }
                q('INSERT INTO blocks (code, name) VALUES (?, ?)', [slugify(post('name')), post('name')]);
                flash('success', 'Block added.');
                break;
            case 'add_lab':
                if (post('name') === '' || !(int)post('block_id')) {
                    flash('error', 'Choose a block and enter a lab name.');
                    break;
                }
                q('INSERT INTO labs (block_id, code, name) VALUES (?,?,?)', [(int)post('block_id'), slugify(post('name')), post('name')]);
                flash('success', 'Lab added. Every period starts free.');
                break;
            case 'edit_lab':
                q('UPDATE labs SET name = ? WHERE id = ?', [post('name'), (int)post('id')]);
                q('DELETE FROM lab_classes WHERE lab_id = ?', [(int)post('id')]);
                foreach (array_unique(array_filter(array_map('trim', preg_split('/\R/', post('classes'))))) as $c) {
                    q('INSERT INTO lab_classes (lab_id, class_name) VALUES (?, ?)', [(int)post('id'), mb_substr($c, 0, 100)]);
                }
                flash('success', 'Lab updated.');
                break;
            case 'delete_lab':
                q('DELETE FROM labs WHERE id = ?', [(int)post('id')]);
                flash('success', 'Lab deleted along with its timetable, bookings and in-charges.');
                break;
            case 'delete_block':
                q('DELETE FROM blocks WHERE id = ?', [(int)post('id')]);
                flash('success', 'Block deleted along with its labs.');
                break;
            case 'periods':
                foreach (periods() as $n => $_) {
                    $s = $_POST['start'][$n] ?? '';
                    $en = $_POST['end'][$n] ?? '';
                    if (preg_match('/^\d{2}:\d{2}$/', $s) && preg_match('/^\d{2}:\d{2}$/', $en) && $s < $en) {
                        q('UPDATE periods SET start_time = ?, end_time = ? WHERE period = ?', [$s . ':00', $en . ':00', $n]);
                    }
                }
                flash('success', 'Period timings saved.');
                break;
            case 'cancel_booking':
                q('DELETE FROM bookings WHERE id = ?', [(int)post('id')]);
                flash('success', 'Booking cancelled.');
                break;
            case 'password':
                $adm = row('SELECT password_hash FROM admins WHERE id = ?', [$me['id']]);
                $new = (string)($_POST['new_password'] ?? '');
                if (!password_verify((string)($_POST['current_password'] ?? ''), $adm['password_hash'])) {
                    flash('error', 'Current password is incorrect.');
                } elseif (strlen($new) < 8) {
                    flash('error', 'Use at least 8 characters for the admin password.');
                } else {
                    q('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
                    flash('success', 'Admin password changed.');
                }
                break;
        }
    } catch (mysqli_sql_exception $ex) {
        flash('error', 'That change could not be saved (a lab or block with that name may already exist).');
    }
    redirect('admin.php?tab=' . $tab);
}

$byBlock = labs_by_block();

function lab_select(array $byBlock, int $selected = 0, string $name = 'lab_id'): string
{
    $h = '<select name="' . $name . '" required><option value="">Choose lab…</option>';
    foreach ($byBlock as $bn => $labs) {
        $h .= '<optgroup label="' . e($bn) . '">';
        foreach ($labs as $l) {
            $h .= '<option value="' . $l['id'] . '"' . ((int)$l['id'] === $selected ? ' selected' : '') . '>' . e($l['name']) . '</option>';
        }
        $h .= '</optgroup>';
    }
    return $h . '</select>';
}

render_header('Admin panel', 'admin');
?>
<div class="page-head">
    <div>
        <span class="eyebrow">Administrator</span>
        <h1>Admin panel</h1>
        <p class="muted">Register in-charges, organise blocks and labs, and set the college timings.</p>
    </div>
</div>

<nav class="tabs wide">
    <?php foreach ($tabs as $k => $label): ?>
        <a href="admin.php?tab=<?= $k ?>" class="<?= $tab === $k ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'faculty'):
    $fac = rows('SELECT f.*, l.name AS lab_name, b.name AS block_name FROM faculty f JOIN labs l ON l.id = f.lab_id JOIN blocks b ON b.id = l.block_id ORDER BY b.id, l.name, f.name'); ?>
    <form method="post" class="card form-grid">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_faculty">
        <h3 class="span-all">Register a lab in-charge</h3>
        <label>Faculty ID<input type="text" name="faculty_id" required maxlength="30" placeholder="FAC103"></label>
        <label>Full name<input type="text" name="name" required maxlength="100"></label>
        <label>Mobile<input type="tel" name="mobile" required pattern="\d{10}" placeholder="10 digits"></label>
        <label>Lab<?= lab_select($byBlock) ?></label>
        <button class="btn primary" type="submit"><?= icon('plus') ?>Register</button>
    </form>

    <div class="card table-wrap">
        <table class="data">
            <thead><tr><th>Faculty ID</th><th>Name</th><th>Mobile</th><th>Lab</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($fac as $f): $fid = 'f' . $f['id']; ?>
                <tr>
                    <td class="mono"><?= e($f['faculty_id']) ?></td>
                    <td><input form="<?= $fid ?>" type="text" name="name" value="<?= e($f['name']) ?>" required></td>
                    <td><input form="<?= $fid ?>" type="tel" name="mobile" value="<?= e($f['mobile']) ?>" pattern="\d{10}" required></td>
                    <td><?= str_replace('<select ', '<select form="' . $fid . '" ', lab_select($byBlock, (int)$f['lab_id'])) ?></td>
                    <td class="right nowrap">
                        <form id="<?= $fid ?>" method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="edit_faculty"><input type="hidden" name="id" value="<?= $f['id'] ?>"><button class="btn small">Save</button></form>
                        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="reset_faculty"><input type="hidden" name="id" value="<?= $f['id'] ?>"><button class="btn ghost small" data-confirm="Reset this password to the Faculty ID?">Reset password</button></form>
                        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete_faculty"><input type="hidden" name="id" value="<?= $f['id'] ?>"><button class="icon-btn danger" title="Remove" data-confirm="Remove <?= e($f['name']) ?>? Their bookings will also be removed."><?= icon('trash') ?></button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$fac): ?><tr><td colspan="5" class="empty">No in-charges yet — register one above.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'labs'):
    $blocks = rows('SELECT id, name FROM blocks ORDER BY id');
    $classes = [];
    foreach (rows('SELECT lab_id, class_name FROM lab_classes ORDER BY class_name') as $c) $classes[$c['lab_id']][] = $c['class_name']; ?>
    <div class="two-col">
        <form method="post" class="card stack">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_lab">
            <h3>Add a lab</h3>
            <label>Block<select name="block_id" required><?php foreach ($blocks as $b): ?><option value="<?= $b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?></select></label>
            <label>Lab name<input type="text" name="name" required maxlength="80" placeholder="e.g. Networks Lab"></label>
            <button class="btn primary" type="submit"><?= icon('plus') ?>Add lab</button>
        </form>
        <form method="post" class="card stack">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_block">
            <h3>Add a block</h3>
            <label>Block name<input type="text" name="name" required maxlength="60" placeholder="e.g. Block 6"></label>
            <button class="btn" type="submit"><?= icon('plus') ?>Add block</button>
        </form>
    </div>
    <?php foreach ($blocks as $b): $labs = $byBlock[$b['name']] ?? []; ?>
        <div class="block-group">
            <h3 class="block-title"><?= e($b['name']) ?><span><?= count($labs) ?> labs</span>
                <form method="post" class="inline push"><?= csrf_field() ?><input type="hidden" name="action" value="delete_block"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="link-btn danger" data-confirm="Delete <?= e($b['name']) ?> and all its labs?">Delete block</button></form>
            </h3>
            <div class="lab-admin">
                <?php foreach ($labs as $l): ?>
                    <form method="post" class="card stack">
                        <?= csrf_field() ?><input type="hidden" name="action" value="edit_lab"><input type="hidden" name="id" value="<?= $l['id'] ?>">
                        <label>Lab name<input type="text" name="name" value="<?= e($l['name']) ?>" required></label>
                        <label>Classes that use this lab <small class="muted">(one per line — shown as suggestions)</small>
                            <textarea name="classes" rows="4"><?= e(implode("\n", $classes[$l['id']] ?? [])) ?></textarea></label>
                        <div class="row-between">
                            <button class="btn small" type="submit">Save</button>
                            <button class="link-btn danger" formaction="admin.php?tab=labs" name="action" value="delete_lab" data-confirm="Delete <?= e($l['name']) ?>? Its timetable and bookings will be removed.">Delete lab</button>
                        </div>
                    </form>
                <?php endforeach; ?>
                <?php if (!$labs): ?><p class="muted">No labs in this block yet.</p><?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

<?php elseif ($tab === 'bookings'):
    $bk = rows('SELECT b.*, l.name AS lab_name, bl.name AS block_name, f.name AS fname FROM bookings b
                JOIN labs l ON l.id = b.lab_id JOIN blocks bl ON bl.id = l.block_id JOIN faculty f ON f.id = b.faculty_ref
                WHERE b.booking_date >= CURDATE() ORDER BY b.booking_date, b.period'); ?>
    <div class="card table-wrap">
        <table class="data">
            <thead><tr><th>Date</th><th>Period</th><th>Lab</th><th>Purpose</th><th>Booked by</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($bk as $b): ?>
                <tr>
                    <td class="mono"><?= date('D j M Y', strtotime($b['booking_date'])) ?></td>
                    <td>P<?= (int)$b['period'] ?></td>
                    <td><?= e($b['lab_name']) ?> <small class="muted"><?= e($b['block_name']) ?></small></td>
                    <td><?= e($b['purpose']) ?></td>
                    <td><?= e($b['fname']) ?></td>
                    <td class="right"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="cancel_booking"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="icon-btn danger" title="Cancel" data-confirm="Cancel this booking?"><?= icon('trash') ?></button></form></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$bk): ?><tr><td colspan="6" class="empty">No upcoming bookings.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'periods'): ?>
    <form method="post" class="card">
        <?= csrf_field() ?><input type="hidden" name="action" value="periods">
        <h3>Period timings</h3>
        <p class="muted">These drive the live “free right now” status on the dashboard.</p>
        <div class="period-grid">
            <?php foreach (periods() as $n => $p): ?>
                <div class="period-row">
                    <span class="p-num big">P<?= $n ?></span>
                    <input type="time" name="start[<?= $n ?>]" value="<?= substr($p['start_time'], 0, 5) ?>" required>
                    <span class="muted">to</span>
                    <input type="time" name="end[<?= $n ?>]" value="<?= substr($p['end_time'], 0, 5) ?>" required>
                </div>
            <?php endforeach; ?>
        </div>
        <button class="btn primary" type="submit">Save timings</button>
    </form>

<?php else: ?>
    <form method="post" class="card stack narrow">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <h3>Change admin password</h3>
        <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
        <label>New password<input type="password" name="new_password" required minlength="8" autocomplete="new-password"></label>
        <button class="btn primary" type="submit">Change password</button>
    </form>
<?php endif; ?>
<?php render_footer();
