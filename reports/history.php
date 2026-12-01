<?php
// Member 3: full work and earnings history
require_once __DIR__ . '/../includes/db.php';

$user_id = require_login();
$records = period_records($user_id);

$title = 'Salary History';
require __DIR__ . '/../includes/header.php';
?>
<table>
    <tr><th>ID</th><th>Work Date</th><th>Time</th><th>Hours Worked</th><th>Hourly Wage</th><th>Total Earnings</th></tr>
    <?php foreach ($records as $r): ?>
    <tr>
        <td><?= (int) $r['work_id'] ?></td>
        <td><?= h($r['work_date']) ?></td>
        <td><?= h(substr($r['start_time'], 0, 5)) ?>&ndash;<?= h(substr($r['end_time'], 0, 5)) ?></td>
        <td><?= h($r['total_hours']) ?></td>
        <td><?= h(money((float) $r['hourly_wage'])) ?></td>
        <td><?= h(money((float) $r['earnings'])) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$records): ?><tr><td colspan="6">No salary records found.</td></tr><?php endif; ?>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
