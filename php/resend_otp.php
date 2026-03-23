<?php
require_once 'config.php';
require_once 'mailer.php';
header('Content-Type: application/json');

$email = trim($_POST['email'] ?? '');
if (!$email) {
    echo json_encode(['status' => 'error', 'message' => 'Email required.']);
    exit;
}

$stmt = $pdo->prepare("SELECT name, is_verified FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'Email not found.']);
    exit;
}
if ($user['is_verified']) {
    echo json_encode(['status' => 'error', 'message' => 'This email is already verified.']);
    exit;
}

$otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
$expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

$stmt = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE email = ?");
$stmt->execute([$otp, $expires, $email]);

$result = sendOtpEmail($email, $user['name'], $otp);

if ($result['success']) {
    echo json_encode(['status' => 'success', 'message' => '📩 A new OTP has been sent to your email.']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to send OTP. Check mail config.']);
}
?>
