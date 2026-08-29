<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mail-config.php';
require_once __DIR__ . '/../includes/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../includes/PHPMailer/SMTP.php';
require_once __DIR__ . '/../includes/PHPMailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as MailException;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

// CSRF check
if (!isset($data['csrf_token']) || !verify_csrf($data['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$email = isset($data['email']) ? trim($data['email']) : '';

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => true]); // always success — don't leak info
    exit;
}

$db = get_db();

// Check if email exists
$stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    // Don't reveal that email doesn't exist
    echo json_encode(['success' => true]);
    exit;
}

// Delete previous unused tokens for this email
$stmt = $db->prepare("DELETE FROM password_resets WHERE email = ? AND used = 0");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->close();

// Generate token
$token = bin2hex(random_bytes(32));
$expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

// Insert new token
$stmt = $db->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $email, $token, $expires_at);
$stmt->execute();
$stmt->close();

// Build reset link
$reset_link = BASE_URL . '/auth/reset-password.php?token=' . $token;

// Send email via PHPMailer
try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;

    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mail->addAddress($email);
    $mail->isHTML(true);
    $mail->Subject = 'Reset your VisualAB password';
    $mail->CharSet = 'UTF-8';

    $mail->Body = '
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:0;background-color:#000000;font-family:Inter,Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#000000;padding:40px 20px;">
    <tr>
      <td align="center">
        <table width="520" cellpadding="0" cellspacing="0" style="background-color:#0e0e0e;border:1px solid #1a1a1a;border-radius:12px;overflow:hidden;">
          <!-- Header -->
          <tr>
            <td style="padding:32px 40px 24px;border-bottom:1px solid #1a1a1a;">
              <p style="margin:0;font-size:22px;font-weight:700;color:#ffffff;letter-spacing:-0.5px;">Visual<span style="color:#69B900;">AB</span></p>
            </td>
          </tr>
          <!-- Body -->
          <tr>
            <td style="padding:32px 40px;">
              <p style="margin:0 0 12px;font-size:20px;font-weight:600;color:#ffffff;">Reset your password</p>
              <p style="margin:0 0 24px;font-size:14px;color:#aaaaaa;line-height:1.6;">
                We received a request to reset the password for your VisualAB account. Click the button below to set a new password.
              </p>
              <!-- Button -->
              <table cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
                <tr>
                  <td style="background-color:#69B900;border-radius:8px;">
                    <a href="' . $reset_link . '" style="display:inline-block;padding:14px 32px;font-size:14px;font-weight:600;color:#000000;text-decoration:none;">Reset Password</a>
                  </td>
                </tr>
              </table>
              <p style="margin:0 0 8px;font-size:13px;color:#666666;line-height:1.6;">
                Or copy and paste this link into your browser:
              </p>
              <p style="margin:0 0 24px;font-size:12px;color:#69B900;word-break:break-all;">' . $reset_link . '</p>
              <p style="margin:0;font-size:13px;color:#666666;line-height:1.6;">
                This link expires in <strong style="color:#aaaaaa;">1 hour</strong>. If you did not request a password reset, you can safely ignore this email.
              </p>
            </td>
          </tr>
          <!-- Footer -->
          <tr>
            <td style="padding:20px 40px;border-top:1px solid #1a1a1a;">
              <p style="margin:0;font-size:12px;color:#444444;">© 2025 VisualAB. All rights reserved.</p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>';

    $mail->AltBody = "Reset your VisualAB password\n\nClick this link to reset your password:\n" . $reset_link . "\n\nThis link expires in 1 hour.\n\nIf you did not request a password reset, ignore this email.";

    $mail->send();
} catch (\Exception $e) {
    // Fail silently — don't expose mail errors to user
    error_log('PHPMailer error: ' . $mail->ErrorInfo);
}

echo json_encode(['success' => true]);
exit;