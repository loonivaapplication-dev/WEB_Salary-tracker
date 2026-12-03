<?php
// Member 3: earnings per week (Monday-Sunday)
require_once __DIR__ . '/../includes/db.php';

$user_id = require_login();

// YEARWEEK(..., 1) keeps the year and week together, so a week that crosses
// New Year (e.g. 29 Dec - 4 Jan) stays one row instead of being split.
$stmt = db()->prepare(
    'SELECT YEARWEEK(work_date, 1) AS year_week,
            MIN(work_date) AS start_date,
            MAX(work_date) AS end_date,
            SUM(total_hours) AS total_hours,
            ROUND(SUM(total_hours * hourly_wage), 2) AS total_earnings,
            COUNT(*) AS total_records
     FROM Work_Records
     WHERE user_id = ?
     GROUP BY YEARWEEK(work_date, 1)
     ORDER BY year_week DESC'
);
$stmt->execute([$user_id]);
$weeks = $stmt->fetchAll();

$title = 'Weekly Earnings Summary';
require __DIR__ . '/../includes/header.php';
?>
<table>
    <tr><th>Week</th><th>First Work Day</th><th>Last Work Day</th><th>Total Hours</th><th>Total Records</th><th>Total Earnings</th></tr>
    <?php foreach ($weeks as $w): ?>
    <tr>
        <td>Week <?= (int) substr((string) $w['year_week'], 4) ?>, <?= (int) substr((string) $w['year_week'], 0, 4) ?></td>
        <td><?= h($w['start_date']) ?></td>
        <td><?= h($w['end_date']) ?></td>
        <td><?= number_format((float) $w['total_hours'], 2) ?></td>
        <td><?= (int) $w['total_records'] ?></td>
        <td><?= h(money((float) $w['total_earnings'])) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$weeks): ?><tr><td colspan="6">No weekly records found.</td></tr><?php endif; ?>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
