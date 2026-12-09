<?php
require __DIR__ . '/includes/bootstrap.php';

$as = ($_GET['as'] ?? $_POST['as'] ?? 'faculty') === 'admin' ? 'admin' : 'faculty';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = post('username');
    $pw = (string)($_POST['password'] ?? '');

    // simple brute-force slow-down
    $_SESSION['fails'] = $_SESSION['fails'] ?? 0;
    if ($_SESSION['fails'] >= 5) {
        sleep(2);
    }

    if ($as === 'admin') {
        $u = row('SELECT id, username, password_hash FROM admins WHERE username = ?', [$id]);
        if ($u && password_verify($pw, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['role' => 'admin', 'id' => (int)$u['id'], 'name' => $u['username']];
            $_SESSION['fails'] = 0;
            flash('success', 'Welcome back, ' . $u['username'] . '.');
            redirect('admin.php');
        }
    } else {
        $u = row('SELECT id, faculty_id, name, password_hash FROM faculty WHERE faculty_id = ?', [$id]);
        if ($u && password_verify($pw, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['role' => 'faculty', 'id' => (int)$u['id'], 'name' => $u['name'], 'faculty_id' => $u['faculty_id']];
            $_SESSION['fails'] = 0;
            flash('success', 'Signed in as ' . $u['name'] . '.');
            redirect('faculty.php');
        }
    }
    $_SESSION['fails']++;
    flash('error', 'Those details didn’t match. Please check and try again.');
    redirect('login.php?as=' . $as);
}

if (user()) {
    redirect(is_admin() ? 'admin.php' : 'faculty.php');
}

render_header('Sign in', 'login');
?>
<div class="auth">
    <div class="auth-card card">
        <span class="eyebrow">Staff access</span>
        <h1>Sign in to LabSync</h1>
        <div class="tabs">
            <a href="login.php?as=faculty" class="<?= $as === 'faculty' ? 'active' : '' ?>"><?= icon('flask') ?>Lab in-charge</a>
            <a href="login.php?as=admin" class="<?= $as === 'admin' ? 'active' : '' ?>"><?= icon('shield') ?>Administrator</a>
        </div>
        <form method="post" class="stack">
            <?= csrf_field() ?>
            <input type="hidden" name="as" value="<?= $as ?>">
            <label><?= $as === 'admin' ? 'Username' : 'Faculty ID' ?>
                <input type="text" name="username" required autofocus autocomplete="username" placeholder="<?= $as === 'admin' ? 'admin' : 'e.g. FAC101' ?>">
            </label>
            <label>Password
                <span class="pw-field">
                    <input type="password" name="password" required autocomplete="current-password">
                    <button type="button" class="link-btn" data-toggle-pw>Show</button>
                </span>
            </label>
            <button class="btn primary block" type="submit">Sign in</button>
        </form>
        <p class="muted small">
            <?= $as === 'admin'
                ? 'Administrators register lab in-charges, manage labs and set period timings.'
                : 'Lab in-charges edit their lab’s weekly timetable and book free slots. New accounts are created by the administrator; the first password is the Faculty ID.' ?>
        </p>
    </div>
</div>
<?php render_footer();
