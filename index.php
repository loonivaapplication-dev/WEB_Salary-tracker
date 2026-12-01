<?php
require_once __DIR__ . '/includes/db.php';

redirect(is_logged_in() ? 'reports/dashboard.php' : 'auth/login.php');
