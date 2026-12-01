
<?php
// Salary Tracker Project
// Database connection and shared helper functions

session_start();

// Database connection
$pdo = new PDO(
    "mysql:host=localhost;dbname=salary_calculator;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Check if user is logged in
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

// Check if user is administrator
function require_admin() {
    global $pdo;

    require_login();

    $stmt = $pdo->prepare(
        "SELECT role, is_active FROM Users WHERE user_id = ?"
    );

    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user['role'] !== 'admin' || $user['is_active'] != 1) {
        die("Access denied. Administrator only.");
    }
}

// Safe HTML output
function h($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Calculate hours worked
// Returns null if the calculation is invalid
function calc_hours($start, $end, $break) {
    $minutes = (strtotime($end) - strtotime($start)) / 60 - $break;

    if ($minutes <= 0 || $break < 0) {
        return null;
    }

    return round($minutes / 60, 2);
}

// ===== Member 3: Earnings Summaries =====

// Get the latest hourly rate (0 if none)
function get_hourly_rate($pdo, $user_id) {
    $stmt = $pdo->prepare(
        "SELECT hourly_rate FROM Wage_Settings
         WHERE user_id = ?
         ORDER BY wage_id DESC LIMIT 1"
    );

    $stmt->execute([$user_id]);
    $rate = $stmt->fetchColumn();

    return $rate ? (float) $rate : 0.0;
}

// Total hours, shifts and salary between two dates
function summarize($pdo, $user_id, $start, $end) {
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(total_hours), 0) AS hours,
                COUNT(*) AS shifts
         FROM Work_Records
         WHERE user_id = ? AND work_date BETWEEN ? AND ?"
    );

    $stmt->execute([$user_id, $start, $end]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $hours = (float) $row['hours'];
    $rate = get_hourly_rate($pdo, $user_id);

    return [
        'hours'  => $hours,
        'shifts' => (int) $row['shifts'],
        'rate'   => $rate,
        'salary' => round($hours * $rate, 2),
    ];
}

// Work records between two dates
function period_records($pdo, $user_id, $start, $end) {
    $stmt = $pdo->prepare(
        "SELECT * FROM Work_Records
         WHERE user_id = ? AND work_date BETWEEN ? AND ?
         ORDER BY work_date, start_time"
    );

    $stmt->execute([$user_id, $start, $end]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

<<<<<<< HEAD
// Save a salary record
// Updates it if it already exists
=======
// Save a salary record (updates it if it already exists)
function save_salary_record($pdo, $user_id, $type, $start, $end, $s) {
    $stmt = $pdo->prepare(
        "INSERT INTO Salary_Records
            (user_id, period_type, period_start, period_end, total_hours, hourly_rate, total_salary)
         VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            period_end = VALUES(period_end), total_hours = VALUES(total_hours),
            hourly_rate = VALUES(hourly_rate), total_salary = VALUES(total_salary)"
    );
    $stmt->execute([$user_id, $type, $start, $end, $s['hours'], $s['rate'], $s['salary']]);
}

// Update one saved record, only if it already exists
function refresh_one($pdo, $user_id, $type, $start, $end) {
    $check = $pdo->prepare(
        "SELECT 1 FROM Salary_Records WHERE user_id = ? AND period_type = ? AND period_start = ?"
    );
    $check->execute([$user_id, $type, $start]);

    if ($check->fetchColumn()) {
        $s = summarize($pdo, $user_id, $start, $end);
        if ($s['rate'] > 0) {
            save_salary_record($pdo, $user_id, $type, $start, $end, $s);
        }
    }
}

// Call after adding, editing or deleting a work record
function refresh_saved_records($pdo, $user_id, $date) {
    $week_start  = date('Y-m-d', strtotime('monday this week', strtotime($date)));
    $week_end    = date('Y-m-d', strtotime($week_start . ' +6 days'));
    $month_start = date('Y-m-01', strtotime($date));
    $month_end   = date('Y-m-t', strtotime($date));

    refresh_one($pdo, $user_id, 'weekly', $week_start, $week_end);
    refresh_one($pdo, $user_id, 'monthly', $month_start, $month_end);
}
>>>>>>> parent of f0870aa (Merge branch 'main' into Yang)
