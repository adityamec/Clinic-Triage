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

// PHP 8.4: call a method on "new" without extra parentheses.
$repo = new AppointmentRepository(Database::getInstance()->pdo());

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
            $fee = filter_var(input($_POST, 'fee'), FILTER_VALIDATE_FLOAT,
                ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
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
            if ($fee === false) $errors[] = 'Fee must be a number from 0 to 1000000.';
            // Comparing back rejects impossible dates such as 2026-02-31.
            if (!$parsed || $parsed->format('Y-m-d') !== $date) $errors[] = 'Enter a valid visit date.';

            if ($errors) {
                $_SESSION['errors'] = $errors;
                $_SESSION['old'] = $_POST;
            } else {
                $repo->create($name, $age, $department, $priority, $fee, $date);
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
