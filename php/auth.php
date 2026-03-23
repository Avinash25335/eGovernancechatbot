<?php
require_once 'config.php';
require_once 'mailer.php';
header('Content-Type: application/json');

// ─── REGISTRATION ────────────────────────────────────────────
if (isset($_POST['action']) && $_POST['action'] == 'register') {
    $name   = trim($_POST['name']);
    $email  = trim($_POST['email']);
    $password = $_POST['password'];
    $mobile = trim($_POST['mobile']);

    if (empty($name) || empty($email) || empty($password) || empty($mobile)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email address.']);
        exit;
    }
    if (strlen($password) < 6) {
        echo json_encode(['status' => 'error', 'message' => 'Password must be at least 6 characters.']);
        exit;
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $otp_expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    try {
        // Check if email already exists
        $check = $pdo->prepare("SELECT id, is_verified FROM users WHERE email = ?");
        $check->execute([$email]);
        $existing = $check->fetch();

        if ($existing) {
            if ($existing['is_verified']) {
                echo json_encode(['status' => 'error', 'message' => 'This email is already registered. Please login.']);
                exit;
            } else {
                // Resend OTP for unverified account
                $stmt = $pdo->prepare("UPDATE users SET name=?, password=?, mobile=?, otp_code=?, otp_expires_at=? WHERE email=?");
                $stmt->execute([$name, $hashed_password, $mobile, $otp, $otp_expires, $email]);
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, mobile, is_verified, otp_code, otp_expires_at) VALUES (?, ?, ?, ?, 0, ?, ?)");
            $stmt->execute([$name, $email, $hashed_password, $mobile, $otp, $otp_expires]);
        }

        // Try to send OTP via Gmail SMTP
        $mailResult = sendOtpEmail($email, $name, $otp);

        if ($mailResult['success']) {
            echo json_encode([
                'status' => 'otp_sent',
                'message' => 'OTP sent to your email!',
                'email' => $email
            ]);
        } else {
            // SMTP failed — show OTP in response for local dev testing
            echo json_encode([
                'status' => 'otp_sent',
                'message' => '⚠️ Email not configured. Dev OTP: ' . $otp,
                'email' => $email,
                'dev_otp' => $otp
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// ─── LOGIN ───────────────────────────────────────────────────
if (isset($_POST['action']) && $_POST['action'] == 'login') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['is_verified'] == 0) {
                // Send a fresh OTP so they can verify
                $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
                $otp_expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                $upd = $pdo->prepare("UPDATE users SET otp_code=?, otp_expires_at=? WHERE id=?");
                $upd->execute([$otp, $otp_expires, $user['id']]);
                sendOtpEmail($email, $user['name'], $otp);

                echo json_encode([
                    'status' => 'not_verified',
                    'message' => 'Please verify your email. A new OTP has been sent.',
                    'email' => $email
                ]);
                exit;
            }

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            require_once 'notifications_engine.php';
            createNotification($pdo, $user['id'], '🔐 Security Alert', 'New login detected on your GovBot account.', 'warning');

            echo json_encode(['status' => 'success', 'message' => 'Login successful!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid email or password.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}
?>


