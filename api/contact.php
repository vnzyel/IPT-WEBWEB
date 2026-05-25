<?php
// ============================================================
//  API: CONTACT — api/contact.php
// ============================================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Method not allowed.'], 405);
}

// ── Rate limit: 1 message per 60 seconds per session ─────
if (!rate_limit('contact', 60)) {
    respond(['success' => false, 'message' => 'Too many requests. Please wait a moment.'], 429);
}

// ── Collect & sanitize input ──────────────────────────────
$firstName = clean($_POST['first_name'] ?? '');
$lastName  = clean($_POST['last_name']  ?? '');
$email     = clean($_POST['email']     ?? '');
$phone     = clean($_POST['phone']     ?? '');
$subject   = clean($_POST['subject']   ?? '');
$message   = clean($_POST['message']   ?? '');

// ── Length limits ─────────────────────────────────────────
if (strlen($firstName) > 80 || strlen($lastName) > 80 ||
    strlen($subject) > 200  || strlen($message) > 2000 ||
    strlen($phone) > 30) {
    respond(['success' => false, 'message' => 'Input exceeds maximum allowed length.'], 422);
}


if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(['success' => false, 'message' => 'Invalid email address.'], 422);
}

// ── Insert into DB ────────────────────────────────────────
try {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'INSERT INTO contact_messages
            (first_name, last_name, email, phone, subject, message, status)
         VALUES (?, ?, ?, ?, ?, ?, "new")'
    );
    $stmt->execute([$firstName, $lastName, $email, $phone, $subject, $message]);

    respond(['success' => true, 'message' => 'Message sent successfully.']);

} catch (Exception $e) {
    respond(['success' => false, 'message' => 'Database error. Please try again later.'], 500);
}