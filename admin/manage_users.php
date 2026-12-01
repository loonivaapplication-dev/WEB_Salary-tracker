<?php
// Member 4: list and search users
require_once __DIR__ . '/../includes/db.php';

$admin_id = require_admin();
[$notice, $error] = take_flash();

$search = trim(query('q'));
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $stmt = db()->prepare(
        'SELECT user_id, name, email, role, is_active FROM Users
         WHERE name LIKE ? OR email LIKE ? ORDER BY user_id DESC'
    );
    $stmt->execute([$like, $like]);
} else {
    $stmt = db()->query('SELECT user_id, name, email, role, is_active FROM Users ORDER BY user_id DESC');
}
$users = $stmt->fetchAll();

$title = 'Manage Users';
require __DIR__ . '/../includes/header.php';
?>
<form class="admin-search" method="get">
    <input type="search" name="q" value="<?= h($search) ?>" placeholder="Search by name or email" maxlength="100">
    <button type="submit">Search</button>
</form>

<table>
    <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr>
    <?php foreach ($users as $u): ?>
    <tr>
        <td><?= (int) $u['user_id'] ?></td>
        <td><?= h($u['name']) ?></td>
        <td><?= h($u['email']) ?></td>
        <td><?= h($u['role']) ?></td>
        <td><?= (int) $u['is_active'] === 1 ? 'Active' : 'Deactivated' ?></td>
        <td>
            <a class="btn" href="edit_user.php?id=<?= (int) $u['user_id'] ?>">Edit</a>
            <?php if ((int) $u['user_id'] !== $admin_id): ?>
            <form method="post" action="delete_user.php" onsubmit="return confirm('Are you sure you want to delete this user and all of their records?');">
                <?= csrf_input() ?>
                <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                <button class="btn-red" type="submit">Delete</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="6">No users found.</td></tr><?php endif; ?>
</table>

<p><a href="admin.php">&larr; Back to admin dashboard</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
