<?php
// Member 2: Working Hours - add a record and list this student's records
require_once __DIR__ . '/../includes/db.php';

$user_id = require_login();
[$notice, $error] = take_flash();
$form = ['work_date' => '', 'start_time' => '', 'end_time' => '', 'break_minutes' => '0'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $input = read_work_form();

    if ($input['error'] === '') {
        $stmt = db()->prepare(
            'INSERT INTO Work_Records (user_id, work_date, start_time, end_time, break_minutes, total_hours, hourly_wage)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user_id, $input['work_date'], $input['start_time'], $input['end_time'],
            $input['break'], $input['hours'], get_hourly_rate($user_id),
        ]);
        flash('Work record saved (' . $input['hours'] . ' hours).');
        redirect('add_work.php');   // avoids a duplicate record on page refresh
    }

    $error = $input['error'];
    $form = array_intersect_key($input, $form);
}

$rate = get_hourly_rate($user_id);
$records = period_records($user_id);

$title = 'Working Hours';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($rate <= 0): ?>
    <p class="notice">No hourly wage saved yet. <a href="calculator.php">Save it in the calculator</a> so your earnings can be calculated.</p>
<?php endif; ?>

<form method="post">
    <?= csrf_input() ?>
    <label for="work_date">Date</label>
    <input id="work_date" type="date" name="work_date" value="<?= h($form['work_date']) ?>" required>

    <label for="start_time">Start Time</label>
    <input id="start_time" type="time" name="start_time" value="<?= h($form['start_time']) ?>" required>

    <label for="end_time">End Time</label>
    <input id="end_time" type="time" name="end_time" value="<?= h($form['end_time']) ?>" required>

    <label for="break_minutes">Unpaid Break (minutes)</label>
    <input id="break_minutes" type="number" name="break_minutes" min="0" step="1" value="<?= h($form['break_minutes']) ?>" required>

    <button type="submit">Save Work Hours</button>
</form>

<h2>My Records</h2>
<table>
    <tr><th>Date</th><th>Start</th><th>End</th><th>Break</th><th>Hours</th><th>Earnings</th><th>Actions</th></tr>
    <?php foreach ($records as $r): ?>
    <tr>
        <td><?= h($r['work_date']) ?></td>
        <td><?= h(substr($r['start_time'], 0, 5)) ?></td>
        <td><?= h(substr($r['end_time'], 0, 5)) ?></td>
        <td><?= h($r['break_minutes']) ?> min</td>
        <td><?= h($r['total_hours']) ?></td>
        <td><?= h(money((float) $r['earnings'])) ?></td>
        <td>
            <a class="btn" href="edit_work.php?id=<?= (int) $r['work_id'] ?>">Edit</a>
            <form method="post" action="delete_work.php" onsubmit="return confirm('Delete this record?');">
                <?= csrf_input() ?>
                <input type="hidden" name="work_id" value="<?= (int) $r['work_id'] ?>">
                <button class="btn-red" type="submit">Delete</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$records): ?><tr><td colspan="7">No records yet.</td></tr><?php endif; ?>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
