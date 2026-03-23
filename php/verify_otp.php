<?php
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
    exit;
}

$email = trim($_POST['email'] ?? '');
$otp = trim($_POST['otp'] ?? '');

if (!$email || !$otp) {
    echo json_encode(['status' => 'error', 'message' => 'Email and OTP are required.']);
    exit;
}

// Find user with this email and matching OTP
$stmt = $pdo->prepare("SELECT id, otp_code, otp_expires_at, is_verified FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'Email not found.']);
    exit;
}
if ($user['is_verified']) {
    echo json_encode(['status' => 'success', 'message' => 'Already verified.']);
    exit;
}
if ($user['otp_code'] !== $otp) {
    echo json_encode(['status' => 'error', 'message' => '❌ Incorrect OTP. Please check your email.']);
    exit;
}
if (new DateTime() > new DateTime($user['otp_expires_at'])) {
    echo json_encode(['status' => 'error', 'message' => '⏱ OTP has expired. Please request a new one.']);
    exit;
}

// Mark verified & clear OTP
$stmt = $pdo->prepare("UPDATE users SET is_verified = 1, otp_code = NULL, otp_expires_at = NULL WHERE id = ?");
$stmt->execute([$user['id']]);

echo json_encode(['status' => 'success', 'message' => 'Email verified successfully!']);
?>
