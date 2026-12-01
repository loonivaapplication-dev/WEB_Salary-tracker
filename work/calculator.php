<?php
// Member 2: Salary Calculator - weekly and monthly estimates from an hourly wage
require_once __DIR__ . '/../includes/db.php';

$user_id = require_login();
$error = $notice = '';
$result = null;

$rate_value = get_hourly_rate($user_id);
$form = [
    'hourly_rate'   => $rate_value > 0 ? (string) $rate_value : '',
    'hours'         => '',
    'type'          => 'daily',
    'days_per_week' => '5',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (array_keys($form) as $key) {
        $form[$key] = trim(field($key));
    }
    $type = $form['type'] === 'weekly' ? 'weekly' : 'daily';
    $form['type'] = $type;

    if (!is_numeric($form['hourly_rate']) || !is_numeric($form['hours'])) {
        $error = 'Enter numbers for the hourly wage and the hours worked.';
    } else {
        $rate  = (float) $form['hourly_rate'];
        $hours = (float) $form['hours'];
        $days  = (int) $form['days_per_week'];
        $max_hours = $type === 'daily' ? 24 : 168;

        if ($rate <= 0 || $rate > 999999.99 || $hours <= 0) {
            $error = 'The hourly wage and the hours must be greater than 0 (wage up to 999,999.99).';
        } elseif ($hours > $max_hours) {
            $error = $type === 'daily'
                ? 'Hours per day cannot be more than 24.'
                : 'Hours per week cannot be more than 168.';
        } elseif ($type === 'daily' && ($days < 1 || $days > 7)) {
            $error = 'Days per week must be between 1 and 7.';
        } else {
            $weekly_hours = $type === 'daily' ? $hours * $days : $hours;
            $weekly = $weekly_hours * $rate;
            $result = [
                'weekly_hours' => $weekly_hours,
                'weekly'       => $weekly,
                'monthly'      => $weekly * WEEKS_PER_MONTH,
            ];

            // Save the hourly rate if the student ticked the box
            if (isset($_POST['save_rate'])) {
                save_hourly_rate($user_id, $rate);
                $notice = 'Hourly wage saved.';
            }
        }
    }
}

$title = 'Salary Calculator';
require __DIR__ . '/../includes/header.php';
?>
<form method="post">
    <?= csrf_input() ?>
    <label for="hourly_rate">Hourly Wage (<?= h(CURRENCY) ?>)</label>
    <input id="hourly_rate" type="number" name="hourly_rate" step="0.01" min="0.01" max="999999.99" value="<?= h($form['hourly_rate']) ?>" required>

    <label for="hours">Hours Worked</label>
    <input id="hours" type="number" name="hours" step="0.25" min="0.25" value="<?= h($form['hours']) ?>" required>

    <label for="type">Hours entered are</label>
    <select id="type" name="type">
        <option value="daily" <?= $form['type'] === 'daily' ? 'selected' : '' ?>>Per day</option>
        <option value="weekly" <?= $form['type'] === 'weekly' ? 'selected' : '' ?>>Per week</option>
    </select>

    <label for="days_per_week">Days worked per week (only for "Per day")</label>
    <input id="days_per_week" type="number" name="days_per_week" min="1" max="7" value="<?= h($form['days_per_week']) ?>">

    <label class="checkbox"><input type="checkbox" name="save_rate"> Save this hourly wage</label>

    <button type="submit">Calculate</button>
</form>

<?php if ($result): ?>
<div class="result">
    <h2>Estimated Earnings</h2>
    <p>Weekly hours: <strong><?= number_format($result['weekly_hours'], 2) ?></strong></p>
    <p>Weekly earnings: <strong><?= h(money($result['weekly'])) ?></strong></p>
    <p>Monthly earnings (approx.): <strong><?= h(money($result['monthly'])) ?></strong></p>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
