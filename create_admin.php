<?php
// ============================================================
//  CREATE DEFAULT ADMIN USER
//  Run this once to create admin user: admin / admin123
// ============================================================

require_once __DIR__ . '/db.php';

$pdo = getDB();

try {
    // Create admins table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Insert default admin user
    $username = 'admin@tours.com';
    $password = password_hash('mercedes123', PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT IGNORE INTO admins (username, password) VALUES (?, ?)");
    $stmt->execute([$username, $password]);

    echo "Default admin user created successfully!\n";
    echo "Username: admin@tours.com\n";
    echo "Password: mercedes123\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>