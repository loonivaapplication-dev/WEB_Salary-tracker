<?php
declare(strict_types=1);

// Salary Tracker - shared core (database, session, security, helpers).
// Merged from the old db.php (Members 2-3) and account_db.php (Member 1).
// Every page loads this file with require_once.

date_default_timezone_set('Asia/Seoul');

const CURRENCY = 'KRW';
const WEEKS_PER_MONTH = 4.33;   // average weeks per month for estimates

session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

/* ===== Database ===== */

function db(): PDO
{
    static $pdo;
    return $pdo ??= new PDO(
        getenv('SALARY_DB_DSN') ?: 'mysql:host=localhost;dbname=salary_calculator;charset=utf8mb4',
        getenv('SALARY_DB_USER') ?: 'root',
        getenv('SALARY_DB_PASSWORD') ?: '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
}

/* ===== Output, input and navigation helpers ===== */

function h(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float $amount): string
{
    return number_format($amount, 2) . ' ' . CURRENCY;
}

// POST / GET values as strings (never an array, never undefined)
function field(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function query(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? $value : '';
}

function redirect(string $page): never
{
    header('Location: ' . $page, true, 303);
    exit;
}

// One-time message shown after a redirect. Type is 'notice' or 'error'.
function flash(string $message, string $type = 'notice'): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Returns [notice, error] and clears the stored message
function take_flash(): array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if (!is_array($flash)) {
        return ['', ''];
    }
    $message = (string) ($flash['message'] ?? '');
    return ($flash['type'] ?? '') === 'error' ? ['', $message] : [$message, ''];
}

/* ===== CSRF ===== */

function csrf_token(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (!hash_equals(csrf_token(), field('csrf_token'))) {
        http_response_code(403);
        exit('This form has expired. Reload the page and try again.');
    }
}

/* ===== Accounts and access control ===== */

function end_session(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    unset($cookie['lifetime']);
    setcookie(session_name(), '', ['expires' => time() - 3600] + $cookie);
    session_destroy();
}

// The signed-in user's row (cached for the request), or null
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $stmt = db()->prepare(
                'SELECT user_id, name, email, role, is_active FROM Users WHERE user_id = ?'
            );
            $stmt->execute([(int) $_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    $user = current_user();
    return $user !== null && (int) $user['is_active'] === 1;
}

// Pages call this first. Returns the user id.
// A deleted or deactivated account is signed out immediately.
function require_login(): int
{
    if (!is_logged_in()) {
        if (isset($_SESSION['user_id'])) {
            end_session();
        }
        redirect('../auth/login.php');
    }
    return (int) current_user()['user_id'];
}

function require_admin(): int
{
    $user_id = require_login();
    if (current_user()['role'] !== 'admin') {
        http_response_code(403);
        exit('Access denied. Administrator only.');
    }
    return $user_id;
}

function account_error(string $name, string $email): string
{
    if ($name === '' || mb_strlen($name) > 100) {
        return 'Enter a name of 1 to 100 characters.';
    }
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Enter a valid email address.';
    }
    return '';
}

/* ===== Working hours (Member 2) ===== */

function valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function valid_time(string $value): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value);
}

// Hours worked between two HH:MM times minus an unpaid break.
// Returns null if the input is invalid or the result is not positive.
function calc_hours(string $start, string $end, int $break): ?float
{
    if ($break < 0 || !valid_time($start) || !valid_time($end)) {
        return null;
    }
    $to_minutes = fn(string $t): int => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
    $minutes = $to_minutes($end) - $to_minutes($start) - $break;

    return $minutes <= 0 ? null : round($minutes / 60, 2);
}

// Reads and validates the work-hours form (shared by add_work.php and edit_work.php)
function read_work_form(): array
{
    $date  = trim(field('work_date'));
    $start = trim(field('start_time'));
    $end   = trim(field('end_time'));
    $break_raw = trim(field('break_minutes'));
    $break = 0;
    $hours = null;

    if ($date === '' || $start === '' || $end === '' || $break_raw === '') {
        $error = 'Please fill in all fields.';
    } elseif (!valid_date($date)) {
        $error = 'Enter a valid date.';
    } elseif (!valid_time($start) || !valid_time($end)) {
        $error = 'Enter valid start and end times.';
    } elseif (!ctype_digit($break_raw) || strlen($break_raw) > 4) {
        $error = 'The break must be a whole number of minutes (0 or more).';
    } else {
        $break = (int) $break_raw;
        $hours = calc_hours($start, $end, $break);
        $error = $hours === null
            ? 'End time must be after start time (after subtracting the break).'
            : '';
    }

    return [
        'work_date' => $date, 'start_time' => $start, 'end_time' => $end,
        'break_minutes' => $break_raw, 'break' => $break, 'hours' => $hours, 'error' => $error,
    ];
}

/* ===== Wage settings (Member 2) ===== */

// The student's saved hourly rate (0 if none)
function get_hourly_rate(int $user_id): float
{
    $stmt = db()->prepare('SELECT hourly_rate FROM Wage_Settings WHERE user_id = ?');
    $stmt->execute([$user_id]);
    return (float) ($stmt->fetchColumn() ?: 0);
}

// One saved rate per student. Records saved before a rate existed get it too.
function save_hourly_rate(int $user_id, float $rate): void
{
    $pdo = db();
    $pdo->beginTransaction();
    $pdo->prepare(
        'INSERT INTO Wage_Settings (user_id, hourly_rate) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE hourly_rate = ?'
    )->execute([$user_id, $rate, $rate]);
    $pdo->prepare('UPDATE Work_Records SET hourly_wage = ? WHERE user_id = ? AND hourly_wage = 0')
        ->execute([$rate, $user_id]);
    $pdo->commit();
}

/* ===== Earnings summaries (Member 3) ===== */

// Optional date range as SQL + parameters
function date_range_sql(?string $start, ?string $end): array
{
    $sql = '';
    $params = [];
    if ($start !== null) {
        $sql .= ' AND work_date >= ?';
        $params[] = $start;
    }
    if ($end !== null) {
        $sql .= ' AND work_date <= ?';
        $params[] = $end;
    }
    return [$sql, $params];
}

// Total hours, shifts and earnings (null dates = all time)
function summarize(int $user_id, ?string $start = null, ?string $end = null): array
{
    [$range, $params] = date_range_sql($start, $end);
    $stmt = db()->prepare(
        "SELECT COALESCE(SUM(total_hours), 0) AS hours,
                COUNT(*) AS shifts,
                COALESCE(ROUND(SUM(total_hours * hourly_wage), 2), 0) AS earnings
         FROM Work_Records
         WHERE user_id = ?$range"
    );
    $stmt->execute([$user_id, ...$params]);
    $row = $stmt->fetch();

    return [
        'hours'    => (float) $row['hours'],
        'shifts'   => (int) $row['shifts'],
        'earnings' => (float) $row['earnings'],
    ];
}

// Work records with their earnings, newest first by default
function period_records(
    int $user_id, ?string $start = null, ?string $end = null,
    ?int $limit = null, bool $newest_first = true
): array {
    [$range, $params] = date_range_sql($start, $end);
    $dir = $newest_first ? 'DESC' : 'ASC';
    $limit_sql = $limit !== null ? ' LIMIT ' . max(1, $limit) : '';

    $stmt = db()->prepare(
        "SELECT *, ROUND(total_hours * hourly_wage, 2) AS earnings
         FROM Work_Records
         WHERE user_id = ?$range
         ORDER BY work_date $dir, start_time $dir$limit_sql"
    );
    $stmt->execute([$user_id, ...$params]);
    return $stmt->fetchAll();
}
