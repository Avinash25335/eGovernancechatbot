<?php
require_once 'config.php';
require_once 'mailer.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

// ─── STEP 1: Send Reset OTP ─────────────────────────────────
if ($action === 'send_otp') {
    $email = trim($_POST['email'] ?? '');

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? AND is_verified = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => '❌ No verified account found with this email.']);
        exit;
    }

    // Generate 6-digit reset OTP
    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    $stmt = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?");
    $stmt->execute([$otp, $expires, $user['id']]);

    // Send via Gmail SMTP
    $mailResult = sendOtpEmail($email, $user['name'], $otp);

    if ($mailResult['success']) {
        echo json_encode(['status' => 'otp_sent', 'message' => '📩 Reset OTP sent to your email.', 'email' => $email]);
    } else {
        // SMTP not configured — return OTP for dev mode
        echo json_encode(['status' => 'otp_sent', 'message' => '⚠️ Dev Mode: OTP shown on screen.', 'email' => $email, 'dev_otp' => $otp]);
    }
    exit;
}

// ─── STEP 2: Verify OTP & Set New Password ──────────────────
if ($action === 'reset_password') {
    $email    = trim($_POST['email'] ?? '');
    $otp      = trim($_POST['otp'] ?? '');
    $newPwd   = $_POST['new_password'] ?? '';

    if (!$email || !$otp || !$newPwd) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
        exit;
    }
    if (strlen($newPwd) < 6) {
        echo json_encode(['status' => 'error', 'message' => 'Password must be at least 6 characters.']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, otp_code, otp_expires_at FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => 'Email not found.']);
        exit;
    }
    if ($user['otp_code'] !== $otp) {
        echo json_encode(['status' => 'error', 'message' => '❌ Incorrect OTP. Please try again.']);
        exit;
    }
    if (new DateTime() > new DateTime($user['otp_expires_at'])) {
        echo json_encode(['status' => 'error', 'message' => '⏱ OTP has expired. Please request a new one.']);
        exit;
    }

    // Update password & clear OTP
    $hashed = password_hash($newPwd, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ?, otp_code = NULL, otp_expires_at = NULL WHERE id = ?");
    $stmt->execute([$hashed, $user['id']]);

    // Notify user
    require_once 'notifications_engine.php';
    createNotification($pdo, $user['id'], '🔐 Password Changed', 'Your GovBot password was reset successfully.', 'success');

    echo json_encode(['status' => 'success', 'message' => 'Password reset successfully!']);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
?>
