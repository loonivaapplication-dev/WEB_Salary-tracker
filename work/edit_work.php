<?php
// Member 2: Working Hours - edit one of this student's records
require_once __DIR__ . '/../includes/db.php';

$user_id = require_login();
$error = '';

// GET uses ?id=, POST uses the hidden work_id field
$work_id = (int) (field('work_id') ?: query('id'));

// Only load a record that belongs to the signed-in student
$stmt = db()->prepare('SELECT * FROM Work_Records WHERE work_id = ? AND user_id = ?');
$stmt->execute([$work_id, $user_id]);
$record = $stmt->fetch();

if (!$record) {
    http_response_code(404);
    exit('Record not found.');
}

$form = $record;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $input = read_work_form();

    if ($input['error'] === '') {
        // Keep the wage the record was saved with (use the current rate if it had none)
        $wage = (float) $record['hourly_wage'] > 0 ? $record['hourly_wage'] : get_hourly_rate($user_id);

        $stmt = db()->prepare(
            'UPDATE Work_Records
             SET work_date = ?, start_time = ?, end_time = ?, break_minutes = ?, total_hours = ?, hourly_wage = ?
             WHERE work_id = ? AND user_id = ?'
        );
        $stmt->execute([
            $input['work_date'], $input['start_time'], $input['end_time'],
            $input['break'], $input['hours'], $wage, $work_id, $user_id,
        ]);
        flash('Record updated.');
        redirect('add_work.php');
    }

    $error = $input['error'];
    $form = $input;   // keep what the student typed
}

$title = 'Edit Work Record';
require __DIR__ . '/../includes/header.php';
?>
<p><a href="add_work.php">&larr; Back to working hours</a></p>

<form method="post">
    <?= csrf_input() ?>
    <input type="hidden" name="work_id" value="<?= (int) $record['work_id'] ?>">

    <label for="work_date">Date</label>
    <input id="work_date" type="date" name="work_date" value="<?= h($form['work_date']) ?>" required>

    <label for="start_time">Start Time</label>
    <input id="start_time" type="time" name="start_time" value="<?= h(substr((string) $form['start_time'], 0, 5)) ?>" required>

    <label for="end_time">End Time</label>
    <input id="end_time" type="time" name="end_time" value="<?= h(substr((string) $form['end_time'], 0, 5)) ?>" required>

    <label for="break_minutes">Unpaid Break (minutes)</label>
    <input id="break_minutes" type="number" name="break_minutes" min="0" step="1" value="<?= h($form['break_minutes']) ?>" required>

    <button type="submit">Update</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
