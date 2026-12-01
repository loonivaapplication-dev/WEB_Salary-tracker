<?php
// Member 3: Earnings Dashboard
require_once __DIR__ . '/../includes/db.php';

$user_id = require_login();

$week_start  = date('Y-m-d', strtotime('monday this week'));
$week_end    = date('Y-m-d', strtotime('sunday this week'));
$month_start = date('Y-m-01');
$month_end   = date('Y-m-t');

$periods = [
    'This week'  => summarize($user_id, $week_start, $week_end),
    'This month' => summarize($user_id, $month_start, $month_end),
    'All time'   => summarize($user_id),
];
$rate = get_hourly_rate($user_id);
$records = period_records($user_id, null, null, 5);

$title = 'Earnings Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($rate <= 0): ?>
    <p class="notice">No hourly wage saved yet. <a href="../work/calculator.php">Save it in the calculator</a> to see your earnings.</p>
<?php else: ?>
    <p>Current hourly wage: <strong><?= h(money($rate)) ?></strong></p>
<?php endif; ?>

<div class="cards">
    <?php foreach ($periods as $label => $summary): ?>
    <div class="card">
        <h3><?= h($label) ?></h3>
        <p><?= h(money($summary['earnings'])) ?></p>
        <small><?= number_format($summary['hours'], 2) ?> hours &middot; <?= $summary['shifts'] ?> records</small>
    </div>
    <?php endforeach; ?>
</div>

<h2>Recent Work Records</h2>
<table>
    <tr><th>Date</th><th>Hours</th><th>Hourly Wage</th><th>Earnings</th></tr>
    <?php foreach ($records as $r): ?>
    <tr>
        <td><?= h($r['work_date']) ?></td>
        <td><?= h($r['total_hours']) ?></td>
        <td><?= h(money((float) $r['hourly_wage'])) ?></td>
        <td><?= h(money((float) $r['earnings'])) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$records): ?><tr><td colspan="4">No work records yet. <a href="../work/add_work.php">Add your first one</a>.</td></tr><?php endif; ?>
</table>

<p><a href="history.php">View full history</a> | <a href="monthly_summary.php">Monthly summary</a> | <a href="weekly_summary.php">Weekly summary</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
