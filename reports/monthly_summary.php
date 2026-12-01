<?php
// Member 3: earnings per calendar month
require_once __DIR__ . '/../includes/db.php';

$user_id = require_login();

$stmt = db()->prepare(
    'SELECT YEAR(work_date) AS year,
            MONTH(work_date) AS month,
            SUM(total_hours) AS total_hours,
            ROUND(SUM(total_hours * hourly_wage), 2) AS total_earnings,
            COUNT(*) AS total_records
     FROM Work_Records
     WHERE user_id = ?
     GROUP BY YEAR(work_date), MONTH(work_date)
     ORDER BY year DESC, month DESC'
);
$stmt->execute([$user_id]);
$months = $stmt->fetchAll();

$title = 'Monthly Earnings Summary';
require __DIR__ . '/../includes/header.php';
?>
<table>
    <tr><th>Month</th><th>Total Hours</th><th>Total Records</th><th>Total Earnings</th></tr>
    <?php foreach ($months as $m): ?>
    <tr>
        <td><?= h(date('F Y', mktime(0, 0, 0, (int) $m['month'], 1, (int) $m['year']))) ?></td>
        <td><?= number_format((float) $m['total_hours'], 2) ?></td>
        <td><?= (int) $m['total_records'] ?></td>
        <td><?= h(money((float) $m['total_earnings'])) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$months): ?><tr><td colspan="4">No monthly records found.</td></tr><?php endif; ?>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
