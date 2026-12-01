<?php
// Shared page header. Set these before including it:
//   $title (required), $layout ('app' = default, 'auth' = centred card),
//   $error / $notice (optional messages)
$layout = $layout ?? 'app';
$nav_user = $layout === 'app' ? current_user() : null;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> | Salary Tracker</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="<?= h($layout) ?>">
<?php if ($nav_user): ?>
<nav class="topnav">
    <a href="../reports/dashboard.php">Dashboard</a>
    <a href="../work/add_work.php">Work Hours</a>
    <a href="../work/calculator.php">Calculator</a>
    <a href="../reports/weekly_summary.php">Weekly</a>
    <a href="../reports/monthly_summary.php">Monthly</a>
    <a href="../reports/history.php">History</a>
    <a href="../auth/profile.php">Profile</a>
    <?php if ($nav_user['role'] === 'admin'): ?>
        <a href="../admin/admin.php">Admin</a>
    <?php endif; ?>
    <form method="post" action="../auth/logout.php">
        <?= csrf_input() ?>
        <button class="secondary" type="submit">Sign out</button>
    </form>
</nav>
<?php endif; ?>
<main>
    <?php if ($layout === 'auth'): ?>
        <p class="brand">Salary Tracker</p>
    <?php endif; ?>
    <h1><?= h($title) ?></h1>
    <?php if (!empty($error)): ?>
        <p class="error" role="alert"><?= h($error) ?></p>
    <?php endif; ?>
    <?php if (!empty($notice)): ?>
        <p class="notice" role="status"><?= h($notice) ?></p>
    <?php endif; ?>
