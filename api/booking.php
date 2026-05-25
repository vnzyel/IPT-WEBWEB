<?php
// ============================================================
//  API: BOOKING — api/booking.php
// ============================================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Method not allowed.'], 405);
}

// ── Collect & sanitize input first (needed for rate limit key) ──
$subject         = clean($_POST['subject']         ?? '');
$guestName       = clean($_POST['guest_name']       ?? '');
$guestEmail      = clean($_POST['guest_email']      ?? '');
$checkinDate     = clean($_POST['checkin_date']     ?? '');
$checkoutDate    = clean($_POST['checkout_date']    ?? '');
$specialRequests = clean($_POST['special_requests'] ?? '');
$accommodationId = (int)($_POST['accommodation_id'] ?? 0) ?: null;

// ── Rate limit: per accommodation, 30s cooldown ──────────
$rlKey = 'booking_' . ($accommodationId ?? 'general');
if (!rate_limit($rlKey, 30)) {
    respond(['success' => false, 'message' => 'Please wait a moment before sending another booking request.'], 429);
}

// ── Length limits ─────────────────────────────────────────
if (strlen($guestName) > 120 || strlen($subject) > 200 || strlen($specialRequests) > 2000) {
    respond(['success' => false, 'message' => 'Input exceeds maximum allowed length.'], 422);
}

if (!filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) {
    respond(['success' => false, 'message' => 'Invalid email address.'], 422);
}

$checkin  = DateTime::createFromFormat('Y-m-d', $checkinDate);
$checkout = DateTime::createFromFormat('Y-m-d', $checkoutDate);

if (!$checkin || !$checkout) {
    respond(['success' => false, 'message' => 'Invalid date format.'], 422);
}

if ($checkout <= $checkin) {
    respond(['success' => false, 'message' => 'Check-out date must be after check-in date.'], 422);
}

if ($checkin < new DateTime('today')) {
    respond(['success' => false, 'message' => 'Check-in date cannot be in the past.'], 422);
}

// ── Insert into DB ────────────────────────────────────────
try {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'INSERT INTO bookings
            (subject, guest_name, guest_email, checkin_date, checkout_date, special_requests, accommodation_id, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, "pending")'
    );
    $stmt->execute([
        $subject, $guestName, $guestEmail,
        $checkinDate, $checkoutDate, $specialRequests, $accommodationId,
    ]);

    respond(['success' => true, 'message' => 'Booking request submitted successfully.']);

} catch (Exception $e) {
    respond(['success' => false, 'message' => 'Database error. Please try again later.'], 500);
}