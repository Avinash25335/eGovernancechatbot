<?php
require_once 'config.php';

try {
    // 1. Add OTP columns to users table
    $cols = [
        "ALTER TABLE users ADD COLUMN otp_code VARCHAR(6) NULL",
        "ALTER TABLE users ADD COLUMN otp_expires_at DATETIME NULL"
    ];
    foreach ($cols as $sql) {
        try { $pdo->exec($sql); } catch(PDOException $e) { /* Column already exists */ }
    }

    echo "OTP columns added successfully.\n";
    echo "Database ready for OTP verification.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
