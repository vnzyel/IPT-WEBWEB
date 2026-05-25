<?php
// ============================================================
//  GET /api/accommodations.php
//  Returns all accommodations as JSON
//  Optional query param: ?type=resort|inn|homestay
// ============================================================

ob_start();
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        ob_clean();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $err['message']]);
    }
});

require_once __DIR__ . '/../db.php';

try {
    $pdo  = getDB();
    $type = $_GET['type'] ?? 'all';

    if ($type !== 'all') {
        $allowed = ['resort', 'inn', 'homestay'];
        if (!in_array($type, $allowed)) {
            ob_clean();
            respond(['success' => false, 'message' => 'Invalid type.'], 400);
        }
        $stmt = $pdo->prepare('SELECT * FROM accommodations WHERE type = ? ORDER BY id');
        $stmt->execute([$type]);
    } else {
        $stmt = $pdo->query('SELECT * FROM accommodations ORDER BY id');
    }

    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['amenities'] = json_decode($row['amenities'], true) ?? [];
        $row['lat']       = (float) $row['lat'];
        $row['lng']       = (float) $row['lng'];
        $row['price']     = (float) $row['price'];
        $row['id']        = (int)   $row['id'];
    }
    unset($row);

    ob_clean();
    respond(['success' => true, 'data' => $rows]);

} catch (Exception $e) {
    ob_clean();
    respond(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}