<?php
// Member 4: edit a user's name, email, role and active status
require_once __DIR__ . '/../includes/db.php';

$admin_id = require_admin();
$error = '';

$id = (int) (field('user_id') ?: query('id'));
if ($id < 1) {
    http_response_code(400);
    exit('User ID is missing.');
}

$stmt = db()->prepare('SELECT user_id, name, email, role, is_active FROM Users WHERE user_id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    exit('User not found.');
}

$form = $user;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form['name'] = trim(field('name'));
    $form['email'] = strtolower(trim(field('email')));
    $form['role'] = field('role') === 'admin' ? 'admin' : 'user';
    $form['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    $error = account_error($form['name'], $form['email']);

    // An administrator cannot lock themselves out
    if ($error === '' && $id === $admin_id && ($form['role'] !== 'admin' || $form['is_active'] !== 1)) {
        $error = 'You cannot remove your own administrator access or deactivate your own account.';
    }

    if ($error === '') {
        try {
            $stmt = db()->prepare(
                'UPDATE Users SET name = ?, email = ?, role = ?, is_active = ? WHERE user_id = ?'
            );
            $stmt->execute([$form['name'], $form['email'], $form['role'], $form['is_active'], $id]);
            flash('User updated.');
            redirect('manage_users.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $error = 'Another account already uses this email address.';
        }
    }
}

$title = 'Edit User';
require __DIR__ . '/../includes/header.php';
?>
<form method="post">
    <?= csrf_input() ?>
    <input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">

    <label for="name">Name</label>
    <input id="name" type="text" name="name" value="<?= h($form['name']) ?>" maxlength="100" required>

    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="<?= h($form['email']) ?>" maxlength="254" required>

    <label for="role">Role</label>
    <select id="role" name="role">
        <option value="user" <?= $form['role'] === 'user' ? 'selected' : '' ?>>User</option>
        <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
    </select>

    <label class="checkbox"><input type="checkbox" name="is_active" value="1" <?= (int) $form['is_active'] === 1 ? 'checked' : '' ?>> Account is active</label>

    <button type="submit">Update User</button>
</form>

<p><a href="manage_users.php">&larr; Back to users</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
