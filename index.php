<?php
/**
 * Thejana Hospital — Backend API
 * File: api/index.php
 * Stack: PHP 8.1+, MySQL (PDO), REST-style endpoints
 *
 * Routes:
 *   POST /api/appointment    → Book appointment
 *   POST /api/contact        → Contact form
 *   GET  /api/doctors        → List doctors (with ?dept= filter)
 *   GET  /api/departments    → List departments
 */

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// ─── CORS (adjust origin for production) ───────────────────
$allowedOrigins = ['https://thejanahospital.lk', 'http://localhost'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: $origin");
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// ─── DB CONFIG ─────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'thejana_hospital');
define('DB_USER', 'hospital_user');        // use a non-root user
define('DB_PASS', 'CHANGE_ME_STRONG_PASS');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// ─── RESPONSE HELPERS ──────────────────────────────────────
function success(array $data = [], string $message = 'Success'): void {
    echo json_encode(['status' => 'success', 'message' => $message, 'data' => $data]);
    exit;
}
function error(string $message, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['status' => 'error', 'message' => $message]);
    exit;
}

// ─── INPUT HELPERS ─────────────────────────────────────────
function body(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw ?: '{}', true) ?? [];
}
function sanitize(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function validatePhone(string $phone): bool {
    return (bool) preg_match('/^\+?[0-9\s\-]{7,20}$/', $phone);
}
function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}
function generateRef(): string {
    return 'TH-' . strtoupper(substr(uniqid('', true), -6));
}

// ─── ROUTER ────────────────────────────────────────────────
$method  = $_SERVER['REQUEST_METHOD'];
$path    = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$segment = explode('/', $path);
$route   = $segment[1] ?? ''; // api/{route}

match (true) {
    $method === 'POST' && $route === 'appointment'  => handleAppointment(),
    $method === 'POST' && $route === 'contact'      => handleContact(),
    $method === 'GET'  && $route === 'doctors'      => handleDoctors(),
    $method === 'GET'  && $route === 'departments'  => handleDepartments(),
    default => error('Endpoint not found', 404),
};


// ═══════════════════════════════════════════════════════════
// APPOINTMENT HANDLER
// ═══════════════════════════════════════════════════════════
function handleAppointment(): void {
    $data = body();

    // ── Validate ────────────────────────────────────────────
    $name  = sanitize($data['name']  ?? '');
    $phone = sanitize($data['phone'] ?? '');
    $email = sanitize($data['email'] ?? '');
    $dept  = sanitize($data['department'] ?? '');
    $date  = sanitize($data['date']  ?? '');
    $note  = sanitize($data['concern'] ?? '');

    $errors = [];
    if (!$name)                          $errors['name']  = 'Name is required';
    if (!$phone)                         $errors['phone'] = 'Phone is required';
    elseif (!validatePhone($phone))      $errors['phone'] = 'Invalid phone number';
    if ($email && !validateEmail($email)) $errors['email'] = 'Invalid email address';
    if (!$dept)                          $errors['department'] = 'Department is required';
    if (!$date)                          $errors['date'] = 'Date is required';
    elseif (strtotime($date) < strtotime('today')) $errors['date'] = 'Date cannot be in the past';

    if ($errors) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => 'Validation failed', 'errors' => $errors]);
        exit;
    }

    $db  = getDB();
    $ref = generateRef();

    // ── Lookup department ID ────────────────────────────────
    $stmt = $db->prepare('SELECT id FROM departments WHERE name = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$dept]);
    $deptRow = $stmt->fetch();

    // ── Insert ──────────────────────────────────────────────
    $sql = 'INSERT INTO appointments
              (patient_name, patient_phone, patient_email, department_id, appointment_date, concern, booking_ref)
            VALUES (?, ?, ?, ?, ?, ?, ?)';
    $db->prepare($sql)->execute([
        $name,
        $phone,
        $email ?: null,
        $deptRow['id'] ?? null,
        $date,
        $note ?: null,
        $ref,
    ]);

    // ── Send SMS / Email notification (stub) ────────────────
    sendAppointmentNotification($name, $phone, $email, $dept, $date, $ref);

    success(['reference' => $ref], "Appointment request received. Reference: $ref");
}


// ═══════════════════════════════════════════════════════════
// CONTACT HANDLER
// ═══════════════════════════════════════════════════════════
function handleContact(): void {
    $data = body();

    $name    = sanitize($data['name']    ?? '');
    $phone   = sanitize($data['phone']   ?? '');
    $email   = sanitize($data['email']   ?? '');
    $subject = sanitize($data['subject'] ?? '');
    $message = sanitize($data['message'] ?? '');

    $errors = [];
    if (!$name)                         $errors['name']    = 'Name is required';
    if (!$phone)                        $errors['phone']   = 'Phone is required';
    elseif (!validatePhone($phone))     $errors['phone']   = 'Invalid phone number';
    if (!$subject)                      $errors['subject'] = 'Subject is required';
    if (!$message)                      $errors['message'] = 'Message is required';
    if (strlen($message) < 10)          $errors['message'] = 'Message is too short';

    if ($errors) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => 'Validation failed', 'errors' => $errors]);
        exit;
    }

    $db = getDB();
    $db->prepare(
        'INSERT INTO contact_messages (name, phone, email, subject, message) VALUES (?, ?, ?, ?, ?)'
    )->execute([$name, $phone, $email ?: null, $subject, $message]);

    // Notify admin via email (stub)
    sendContactNotificationToAdmin($name, $phone, $email, $subject, $message);

    success([], 'Your message has been received. We will respond within 24 hours.');
}


// ═══════════════════════════════════════════════════════════
// DOCTORS LIST
// ═══════════════════════════════════════════════════════════
function handleDoctors(): void {
    $dept = sanitize($_GET['dept'] ?? '');

    $db   = getDB();
    $sql  = 'SELECT d.id, d.full_name, d.title, d.qualifications, d.specialization,
                    d.experience_yrs, d.photo_url, d.is_available, d.rating, d.review_count,
                    dep.name AS department, dep.slug AS dept_slug
             FROM doctors d
             JOIN departments dep ON dep.id = d.department_id
             WHERE d.is_available IS NOT NULL';
    $params = [];

    if ($dept) {
        $sql .= ' AND dep.slug = ?';
        $params[] = $dept;
    }
    $sql .= ' ORDER BY d.rating DESC, d.review_count DESC';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    success($stmt->fetchAll());
}


// ═══════════════════════════════════════════════════════════
// DEPARTMENTS LIST
// ═══════════════════════════════════════════════════════════
function handleDepartments(): void {
    $db   = getDB();
    $stmt = $db->query('SELECT id, name, slug, description, icon FROM departments WHERE is_active = 1 ORDER BY name');
    success($stmt->fetchAll());
}


// ═══════════════════════════════════════════════════════════
// NOTIFICATION STUBS
// Replace these with real SMS (Dialog API / Twilio) + Email (PHPMailer / SendGrid)
// ═══════════════════════════════════════════════════════════
function sendAppointmentNotification(
    string $name, string $phone, string $email,
    string $dept, string $date, string $ref
): void {
    // ── SMS stub ─────────────────────────────────────────────
    // $smsMsg = "Thejana Hospital: Dear $name, your appointment request (Ref: $ref) for $dept on $date has been received. We will call you to confirm. Helpline: +94112345678";
    // sendSMS($phone, $smsMsg);

    // ── Email stub ────────────────────────────────────────────
    if ($email) {
        // $subject = "Appointment Request Received – $ref | Thejana Hospital";
        // $body    = "...HTML email body...";
        // sendEmail($email, $subject, $body);
    }

    // ── Admin alert stub ──────────────────────────────────────
    // sendEmail('appointments@thejanahospital.lk', "New Appointment: $ref", "...");
}

function sendContactNotificationToAdmin(
    string $name, string $phone, string $email,
    string $subject, string $message
): void {
    // sendEmail('info@thejanahospital.lk', "New Contact: $subject", "From: $name\nPhone: $phone\n\n$message");
}
