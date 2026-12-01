<?php
require_once __DIR__ . '/../includes/db.php';

if (is_logged_in()) {
    redirect('../reports/dashboard.php');
}

[$notice, $error] = take_flash();
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim(field('email')));
    $password = field('password');

    $stmt = db()->prepare('SELECT user_id, password_hash, is_active FROM Users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && strlen($password) <= 72 && password_verify($password, $user['password_hash'])) {
        if ((int) $user['is_active'] !== 1) {
            $error = 'This account has been deactivated. Contact an administrator.';
        } else {
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            $_SESSION['user_id'] = (int) $user['user_id'];
            redirect('../reports/dashboard.php');
        }
    } else {
        $error = 'Invalid email or password.';
    }
}

$title = 'Sign in';
$layout = 'auth';
require __DIR__ . '/../includes/header.php';
?>
<form method="post">
    <?= csrf_input() ?>
    <label for="email">Email address</label>
    <input id="email" type="email" name="email" value="<?= h($email) ?>" autocomplete="username" maxlength="254" required>
    <label for="password">Password</label>
    <input id="password" type="password" name="password" autocomplete="current-password" required>
    <button type="submit">Sign in</button>
</form>
<p>New to Salary Tracker? <a href="register.php">Create an account</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
