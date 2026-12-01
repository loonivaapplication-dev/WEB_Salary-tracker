<?php
// Member 4: delete a user (POST only). Their work records and wage settings go too.
require_once __DIR__ . '/../includes/db.php';

$admin_id = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) field('user_id');

    if ($id < 1) {
        flash('User ID is missing.', 'error');
    } elseif ($id === $admin_id) {
        flash('You cannot delete your own account.', 'error');
    } else {
        $stmt = db()->prepare('DELETE FROM Users WHERE user_id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount()) {
            flash('User deleted.');
        } else {
            flash('User not found.', 'error');
        }
    }
}

redirect('manage_users.php');
