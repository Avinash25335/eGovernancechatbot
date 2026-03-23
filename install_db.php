<?php
$host = 'localhost';
$user = 'root';
$pass = '';

try {
    // 1. Connect without DB to create it
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 2. Create DB
    $pdo->exec("CREATE DATABASE IF NOT EXISTS egov_chatbot");
    echo "Database created or exists.\n";
    
    // 3. Connect to DB
    $pdo->exec("USE egov_chatbot");
    
    // 4. Read and execute db.sql
    $sql = file_get_contents(__DIR__ . '/database/db.sql');
    if ($sql) {
        $pdo->exec($sql);
        echo "Base schema imported.\n";
    }
    
    // 5. Apply Patches
    require_once __DIR__ . '/php/config.php';
    
    // Patch 1: is_verified
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN is_verified TINYINT(1) DEFAULT 0 AFTER password");
        $pdo->exec("ALTER TABLE users ADD COLUMN verification_token VARCHAR(255) NULL AFTER is_verified");
        echo "Users table patched.\n";
    } catch(PDOException $e) { /* Might exist */ }
    
    // Patch 2: Advanced DB
    $sql2 = "
    CREATE TABLE IF NOT EXISTS appointments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        service_id INT NOT NULL,
        appointment_date DATE NOT NULL,
        appointment_time TIME NOT NULL,
        status ENUM('Scheduled', 'Completed', 'Cancelled') DEFAULT 'Scheduled',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS applications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        service_id INT NOT NULL,
        status ENUM('Submitted', 'Under Verification', 'Approved', 'Rejected') DEFAULT 'Submitted',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS complaints (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ticket_id VARCHAR(20) NOT NULL UNIQUE,
        user_id INT NOT NULL,
        description TEXT NOT NULL,
        status ENUM('Open', 'In Progress', 'Resolved', 'Closed') DEFAULT 'Open',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    );";
    $pdo->exec($sql2);
    echo "Advanced tables patched.\n";
    
    // Patch 3: Notifications
    $sql3 = "
    CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    );";
    $pdo->exec($sql3);
    echo "Notifications table patched.\n";

    echo "ALL DONE SUCCESSFULLY!\n";
} catch (PDOException $e) {
    die("DB SETUP FAILED: " . $e->getMessage() . "\n");
}
?>
