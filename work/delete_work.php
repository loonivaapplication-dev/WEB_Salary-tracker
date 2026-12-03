<?php
// Member 2: Working Hours - delete one of this student's records (POST only)
require_once __DIR__ . '/../includes/db.php';

$user_id = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // The user_id check means students can only delete their own records
    $stmt = db()->prepare('DELETE FROM Work_Records WHERE work_id = ? AND user_id = ?');
    $stmt->execute([(int) field('work_id'), $user_id]);

    if ($stmt->rowCount()) {
        flash('Record deleted.');
    } else {
        flash('Record not found.', 'error');
    }
}

redirect('add_work.php');
