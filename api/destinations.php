<?php
// ============================================================
//  GET /api/destinations.php
//  Returns all destinations as JSON
//  Optional query param: ?type=island|beach|waterfall|mountain
// ============================================================

require_once __DIR__ . '/../db.php';

// ── CORS: allow frontend to call these APIs ───────────────
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

$pdo  = getDB();
$type = $_GET['type'] ?? 'all';

if ($type !== 'all') {
    $allowed = ['island', 'beach', 'waterfall', 'mountain'];
    if (!in_array($type, $allowed)) {
        respond(['success' => false, 'message' => 'Invalid type.'], 400);
    }
    $stmt = $pdo->prepare('SELECT * FROM destinations WHERE type = ? ORDER BY id');
    $stmt->execute([$type]);
} else {
    $stmt = $pdo->query('SELECT * FROM destinations ORDER BY id');
}

$rows = $stmt->fetchAll();

// Decode JSON columns so frontend gets proper arrays
foreach ($rows as &$row) {
    $row['tags']       = json_decode($row['tags'],       true) ?? [];
    $row['activities'] = json_decode($row['activities'], true) ?? [];
    $row['lat']        = (float) $row['lat'];
    $row['lng']        = (float) $row['lng'];
    $row['rating']     = (int)   $row['rating'];
    $row['id']         = (int)   $row['id'];
}
unset($row);

respond(['success' => true, 'data' => $rows]);