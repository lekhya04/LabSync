<?php
/** Handles one-off slot bookings (create / cancel). POST only. */
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('availability.php');
}
check_csrf();

// Only ever redirect back to one of our own pages.
$page  = basename((string)parse_url(post('back'), PHP_URL_PATH));
$query = (string)parse_url(post('back'), PHP_URL_QUERY);
$back  = preg_match('/^[a-z_]+\.php$/', $page) ? $page . ($query !== '' ? '?' . $query : '') : 'availability.php';

$action = post('action');
$me = user();

if ($action === 'book') {
    $me = require_role('faculty');
    $date   = clean_date(post('date'));
    $labId  = (int)post('lab_id');
    $period = (int)post('period');
    $purpose = mb_substr(post('purpose'), 0, 150);
    $day = date('l', strtotime($date));

    if (!lab($labId) || !isset(periods()[$period]) || $purpose === '') {
        flash('error', 'Please choose a valid lab, period and purpose.');
    } elseif ($date < date('Y-m-d') || $day === 'Sunday') {
        flash('error', 'You can only book upcoming working days.');
    } elseif (row('SELECT id FROM timetable WHERE lab_id = ? AND day_of_week = ? AND period = ?', [$labId, $day, $period])) {
        flash('error', 'That slot has a regular class. Pick a free slot.');
    } else {
        try {
            q('INSERT INTO bookings (lab_id, booking_date, period, purpose, faculty_ref) VALUES (?,?,?,?,?)',
                [$labId, $date, $period, $purpose, (int)$me['id']]);
            $l = lab($labId);
            flash('success', "Booked {$l['name']} ({$l['block_name']}) for period {$period} on " . date('D j M', strtotime($date)) . '.');
        } catch (mysqli_sql_exception $e) {
            flash('error', 'Someone just booked that slot. Please pick another one.');
        }
    }
} elseif ($action === 'cancel') {
    if (!$me) {
        require_role('faculty');
    }
    $id = (int)post('id');
    $b = row('SELECT * FROM bookings WHERE id = ?', [$id]);
    if ($b && (is_admin() || (int)$b['faculty_ref'] === (int)$me['id'])) {
        q('DELETE FROM bookings WHERE id = ?', [$id]);
        flash('success', 'Booking cancelled.');
    } else {
        flash('error', 'You can only cancel your own bookings.');
    }
}

redirect($back);
