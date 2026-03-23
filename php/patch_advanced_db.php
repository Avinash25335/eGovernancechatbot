<?php
require_once 'config.php';

try {
    // 1. Appointments Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS appointments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        service_id INT NOT NULL,
        appointment_date DATE NOT NULL,
        appointment_time TIME NOT NULL,
        status VARCHAR(50) DEFAULT 'Scheduled',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
    )");

    // 2. Applications Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS applications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        service_id INT NOT NULL,
        status VARCHAR(50) DEFAULT 'Submitted',
        details TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
    )");

    // 3. Complaints Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS complaints (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ticket_id VARCHAR(20) NOT NULL UNIQUE,
        user_id INT NOT NULL,
        description TEXT NOT NULL,
        status VARCHAR(50) DEFAULT 'Open',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // Generate some dummy applications for tracking purposes for existing users
    $stmt = $pdo->query("SELECT id FROM users LIMIT 5");
    $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $stmt_srv = $pdo->query("SELECT id FROM services LIMIT 5");
    $services = $stmt_srv->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($users) && !empty($services)) {
         // Insert a dummy application if it doesn't exist
         $check = $pdo->query("SELECT count(*) FROM applications")->fetchColumn();
         if ($check == 0) {
            $pdo->exec("INSERT INTO applications (user_id, service_id, status) VALUES ({$users[0]}, {$services[0]}, 'Under Verification')");
            $pdo->exec("INSERT INTO applications (user_id, service_id, status) VALUES ({$users[0]}, {$services[1]}, 'Approved')");
         }
    }

    echo "Advanced features schema applied successfully.";
} catch (PDOException $e) {
    echo "Error updating database: " . $e->getMessage();
}
?>
