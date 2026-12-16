<?php
declare(strict_types=1);

// Front controller: every request enters here.
require __DIR__ . '/../src/Enums.php';
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/AppointmentRepository.php';

date_default_timezone_set('Asia/Kolkata');

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'use_strict_mode' => true]);
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');

// One secret token per session; every POST form must send it back.
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

/** Read a text field safely (arrays or missing keys become ''). */
function input(array $source, string $key): string
{
    return is_string($source[$key] ?? null) ? trim($source[$key]) : '';
}

/** Escape text before printing it into HTML (prevents XSS). */
function e(string|int|float $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Build the repository and hand it the shared database connection.
$repo = new AppointmentRepository(Database::getInstance()->pdo());

/** "450.5" -> 45050 paise, using only integers. Returns null if invalid. */
function toPaise(string $rupees): ?int
{
    // Up to 7 digits, then optionally a dot and 1 or 2 digits.
    if (!preg_match('/^(\d{1,7})(?:\.(\d{1,2}))?$/D', $rupees, $m)) {
        return null;
    }
    $paise = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    return $paise <= 100000000 ? $paise : null; // limit: 10,00,000 rupees
}

// ---------- POST: change data, then redirect (Post/Redirect/Get) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], input($_POST, 'csrf'))) {
        http_response_code(403);
        exit('Invalid CSRF token. Go back and refresh the page.');
    }

    $id = (int) input($_POST, 'id');

    switch (input($_POST, 'action')) {
        case 'create':
            $name = input($_POST, 'patient_name');
            $age = filter_var(input($_POST, 'age'), FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0, 'max_range' => 120]]);
            $department = Department::tryFrom(input($_POST, 'department')); // null if not allowed
            $priority = Priority::tryFrom(input($_POST, 'priority'));
            $feePaise = toPaise(input($_POST, 'fee'));
            $date = input($_POST, 'visit_date');
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            $errors = [];
            if (!preg_match('/^[\p{L}\p{M} .\'-]{2,100}$/u', $name)) {
                $errors[] = 'Enter a name of 2 to 100 letters.';
            }
            // Use === false because age 0 is valid.
            if ($age === false) $errors[] = 'Age must be a whole number from 0 to 120.';
            if ($department === null) $errors[] = 'Choose a department.';
            if ($priority === null) $errors[] = 'Choose a priority.';
            if ($feePaise === null) $errors[] = 'Fee must be 0 to 1000000, with at most 2 decimals.';
            // Comparing back rejects impossible dates such as 2026-02-31.
            if (!$parsed || $parsed->format('Y-m-d') !== $date) $errors[] = 'Enter a valid visit date.';

            if ($errors) {
                $_SESSION['errors'] = $errors;
                $_SESSION['old'] = $_POST;
            } else {
                $repo->create($name, $age, $department, $priority, $feePaise, $date);
                $_SESSION['message'] = 'Appointment created.';
            }
            break;
        case 'complete':
            $repo->markCompleted($id);
            $_SESSION['message'] = 'Appointment marked completed.';
            break;
        case 'delete':
            $repo->delete($id);
            $_SESSION['message'] = 'Appointment deleted.';
            break;
    }

    header('Location: /', true, 303);
    exit;
}

// ---------- GET: read filters and show the dashboard ----------
$filters = [];
foreach (['department', 'priority', 'status', 'q'] as $key) {
    $filters[$key] = input($_GET, $key);
}
$appointments = $repo->search($filters['department'], $filters['priority'], $filters['status'], $filters['q']);
$stats = $repo->analytics();

// "Flash" data is shown once and then removed.
$message = $_SESSION['message'] ?? '';
$errors = $_SESSION['errors'] ?? [];
$old = $_SESSION['old'] ?? [];
unset($_SESSION['message'], $_SESSION['errors'], $_SESSION['old']);

// Render the dashboard into $content, then wrap it in the layout.
ob_start();
require __DIR__ . '/../views/dashboard.php';
$content = ob_get_clean();
require __DIR__ . '/../views/layout.php';
