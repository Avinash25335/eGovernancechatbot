<?php
@session_start();
require_once 'config.php';

// Check auth
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Helper to create notifications internally (used by other scripts)
function createNotification($pdo, $u_id, $title, $msg, $type = 'info') {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
        $stmt->execute([$u_id, $title, $msg, $type]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Handle API requests
if (isset($_GET['action'])) {
    $action = $_GET['action'];

    // Fetch unread count
    if ($action == 'get_count') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        $count = $stmt->fetchColumn();
        echo json_encode(['status' => 'success', 'count' => $count]);
        exit;
    }

    // Fetch notifications list
    if ($action == 'get_notifications') {
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
        $stmt->execute([$user_id]);
        $notifications = $stmt->fetchAll();
        
        foreach ($notifications as &$n) {
            $n['time_ago'] = date('M d, h:i A', strtotime($n['created_at']));
        }
        
        echo json_encode(['status' => 'success', 'notifications' => $notifications]);
        exit;
    }
}

// Mark notifications as read
if (isset($_POST['action']) && $_POST['action'] == 'mark_read') {
    if (isset($_POST['notification_id'])) {
        $n_id = $_POST['notification_id'];
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$n_id, $user_id]);
    } else {
        // Mark all
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
    }
    echo json_encode(['status' => 'success']);
    exit;
}
?>
