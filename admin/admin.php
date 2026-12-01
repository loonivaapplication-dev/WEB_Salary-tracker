<?php
// Member 4: Administrator dashboard
require_once __DIR__ . '/../includes/db.php';

require_admin();

$stats = db()->query(
    "SELECT COUNT(*) AS total_users,
            COALESCE(SUM(role = 'admin'), 0) AS total_admins,
            COALESCE(SUM(is_active = 1), 0) AS active_users
     FROM Users"
)->fetch();

$title = 'Administrator Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="cards">
    <div class="card"><h3>Total Users</h3><p><?= (int) $stats['total_users'] ?></p></div>
    <div class="card"><h3>Administrators</h3><p><?= (int) $stats['total_admins'] ?></p></div>
    <div class="card"><h3>Active Users</h3><p><?= (int) $stats['active_users'] ?></p></div>
</div>

<p><a class="btn" href="manage_users.php">Manage Users</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
