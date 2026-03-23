<?php
// ============================================================
// GMAIL SMTP MAILER CONFIGURATION
// Edit your Gmail and App Password below
// ============================================================
define('MAIL_USERNAME', 'your_email@gmail.com');   // <-- Change to your Gmail
define('MAIL_PASSWORD', 'your_app_password');        // <-- Use Gmail App Password (not your normal password)
define('MAIL_FROM_NAME', 'GovBot E-Gov Portal');

function sendOtpEmail($toEmail, $toName, $otp) {
    if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
        return ['success' => false, 'error' => 'PHPMailer not found.'];
    }

    require_once __DIR__ . '/../vendor/autoload.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // SMTP Configuration for Gmail
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Sender & Recipient
        $mail->setFrom(MAIL_USERNAME, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = "Your GovBot OTP Verification Code";
        $mail->Body = "
        <div style='font-family:Outfit,Arial,sans-serif;max-width:500px;margin:auto;background:#f4f6f9;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0'>
            <div style='background:#1a365d;padding:20px 24px;text-align:center'>
                <h1 style='color:white;margin:0;font-size:22px'>🏛 GovBot Portal</h1>
                <p style='color:#93c5fd;margin:4px 0 0;font-size:12px'>Digital E-Governance Platform</p>
            </div>
            <div style='padding:32px 24px;background:#fff'>
                <p style='color:#374151;font-size:16px'>Hello <b>$toName</b>,</p>
                <p style='color:#6b7280;font-size:14px'>Use this OTP to verify your email address. It expires in <b>10 minutes</b>.</p>
                <div style='text-align:center;margin:28px 0'>
                    <div style='display:inline-block;background:#1a365d;color:white;font-size:36px;font-weight:bold;letter-spacing:12px;padding:16px 32px;border-radius:12px'>$otp</div>
                </div>
                <p style='color:#9ca3af;font-size:12px;text-align:center'>Do not share this OTP with anyone. GovBot will never ask you for your OTP.</p>
            </div>
            <div style='background:#f9fafb;padding:12px;text-align:center;font-size:11px;color:#9ca3af'>
                &copy; " . date('Y') . " GovBot Digital Platform. This is an automated email.
            </div>
        </div>";

        $mail->send();
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $mail->ErrorInfo];
    }
}
?>
