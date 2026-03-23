<?php
require_once 'php/config.php';

try {
    $pdo->exec("ALTER TABLE chat_history ADD COLUMN reply_type VARCHAR(50) DEFAULT 'text' AFTER bot_reply");
    $pdo->exec("ALTER TABLE chat_history ADD COLUMN meta_data TEXT NULL AFTER reply_type");
    echo "Successfully added missing columns to chat_history.\n";
} catch(PDOException $e) { 
    echo "Table already patched or error: " . $e->getMessage() . "\n";
}
?>
