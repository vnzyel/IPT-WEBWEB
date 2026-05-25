<?php
// ============================================================
//  API: INQUIRY — api/inquiry.php
// ============================================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Method not allowed.'], 405);
}

// ── Rate limit: 1 inquiry per 60 seconds per session ─────
if (!rate_limit('inquiry', 60)) {
    respond(['success' => false, 'message' => 'Too many requests. Please wait a moment.'], 429);
}

// ── Collect & sanitize input ──────────────────────────────
$subject       = clean($_POST['subject']       ?? '');
$senderName    = clean($_POST['sender_name']    ?? '');
$senderEmail   = clean($_POST['sender_email']   ?? '');
$message       = clean($_POST['message']        ?? '');
$destinationId = (int)($_POST['destination_id'] ?? 0) ?: null;

// ── Length limits ─────────────────────────────────────────
if (strlen($senderName) > 120 || strlen($subject) > 200 || strlen($message) > 2000) {
    respond(['success' => false, 'message' => 'Input exceeds maximum allowed length.'], 422);
}


if (!filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
    respond(['success' => false, 'message' => 'Invalid email address.'], 422);
}

// ── Insert into DB ────────────────────────────────────────
try {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'INSERT INTO inquiries
            (subject, sender_name, sender_email, message, destination_id, status)
         VALUES (?, ?, ?, ?, ?, "new")'
    );
    $stmt->execute([$subject, $senderName, $senderEmail, $message, $destinationId]);

    respond(['success' => true, 'message' => 'Inquiry submitted successfully.']);

} catch (Exception $e) {
    respond(['success' => false, 'message' => 'Database error. Please try again later.'], 500);
}