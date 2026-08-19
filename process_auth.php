<?php
require 'db.php';

// Capture any stray output and prevent PHP warnings from breaking JSON responses
ob_start();
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/process_auth_errors.log');
header('Content-Type: application/json');

function respond($arr) {
    $extra = trim(ob_get_clean());
    if ($extra !== '') {
        // attach debug output for developer and log it server-side
        $arr['debug_output'] = $extra;
        error_log("process_auth stray output: " . $extra);
    }
    echo json_encode($arr);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Invalid request method.']);
}

function setAuthenticatedUser($userId, $username) {
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
}

function ensurePresenceState($userId, $status = 'online') {
    global $conn;

    $stmt = $conn->prepare('INSERT INTO user_presence (user_id, status, last_seen) VALUES (?, ?, NOW())
        ON DUPLICATE KEY UPDATE status = VALUES(status), last_seen = NOW()');
    $stmt->bind_param('is', $userId, $status);
    $stmt->execute();
    $stmt->close();
}

require_once __DIR__ . '/email_config.php';

function sendVerificationEmail($recipientEmail, $code, $username) {
    $subject = 'Wavechat verification code';
    $messageBody = "Hello {$username},\n\nYour Wavechat verification code is: {$code}\n\nEnter it in the app to activate your account.";

    // Try only direct SMTP using the configured Brevo settings.
    $config = [];
    $configPath = __DIR__ . '/mail_config.php';
    if (file_exists($configPath)) {
        $config = include $configPath;
    }
    require_once __DIR__ . '/smtp_helper.php';

    $smtp = $config['smtp'] ?? null;
    if ($smtp && is_array($smtp)) {
        $from = $smtp['from_email'] ?? $smtp['username'] ?? 'no-reply@wavechat.local';
        $fromName = $smtp['from_name'] ?? 'Wavechat';
        $headers = [];
        $headers[] = "From: {$fromName} <{$from}>";
        $headers[] = "To: {$recipientEmail}";
        $headers[] = "Subject: {$subject}";
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-Type: text/plain; charset=UTF-8";
        $payload = implode("\r\n", $headers) . "\r\n\r\n" . $messageBody;

        try {
            $result = smtp_send_raw($smtp, $from, $recipientEmail, $payload);
            if ($result) {
                error_log('SMTP direct send succeeded for ' . $recipientEmail);
                return true;
            }
            error_log('SMTP direct send returned false for ' . $recipientEmail);
        } catch (Exception $e) {
            error_log('SMTP direct send failed: ' . $e->getMessage());
            error_log('SMTP config: ' . json_encode(array_intersect_key($smtp, ['host'=>1,'port'=>1,'encryption'=>1,'username'=>1])));
        }
    } else {
        error_log('SMTP config missing or invalid in mail_config.php');
    }

    return false;
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$email = trim($_POST['email'] ?? '');
$verificationCode = trim($_POST['verification_code'] ?? '');
$action = strtolower(trim($_POST['auth_action'] ?? 'login'));

if ($action === 'signup') {
    if ($username === '' || $password === '' || $email === '') {
            respond(['success' => false, 'message' => 'Please enter a username, email, and password.']);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respond(['success' => false, 'message' => 'Please enter a valid email address.']);
    }

    $confirmPassword = trim($_POST['confirm_password'] ?? '');
    if ($password !== $confirmPassword) {
        respond(['success' => false, 'message' => 'Passwords do not match.']);
    }

    $duplicateStmt = $conn->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
    $duplicateStmt->bind_param('ss', $username, $email);
    $duplicateStmt->execute();
    $duplicateResult = $duplicateStmt->get_result();
    if ($duplicateResult->num_rows > 0) {
        $duplicateStmt->close();
        respond(['success' => false, 'message' => 'That username or email is already registered.']);
    }
    $duplicateStmt->close();

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare('INSERT INTO users (username, email, password_hash, is_verified) VALUES (?, ?, ?, 0)');
    $stmt->bind_param('sss', $username, $email, $passwordHash);

    if (!$stmt->execute()) {
        if ($stmt->errno === 1062) {
            respond(['success' => false, 'message' => 'That username or email is already registered.']);
        } else {
            respond(['success' => false, 'message' => 'Could not create the account.']);
        }
        $stmt->close();
    }

    $newUserId = $stmt->insert_id;
    $stmt->close();

    // create verification record
    $verificationCodeValue = sprintf('%06d', random_int(0, 999999));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));
    $vstmt = $conn->prepare('INSERT INTO email_verifications (user_id, code, expires_at, used) VALUES (?, ?, ?, 0)');
    $vstmt->bind_param('iss', $newUserId, $verificationCodeValue, $expiresAt);
    $vstmt->execute();
    $vstmt->close();

    $emailSent = sendVerificationEmail($email, $verificationCodeValue, $username);
    $message = $emailSent
        ? 'Account created. Check your email for the verification code.'
        : 'Account created. We could not send the email automatically. Your verification code is ' . $verificationCodeValue . '. Use it to verify your account.';

    respond(['success' => true, 'requires_verification' => true, 'message' => $message]);
}

if ($action === 'verify') {
    if ($username === '' || $verificationCode === '') {
        respond(['success' => false, 'message' => 'Please enter your username and verification code.']);
    }
    // find the user
    $stmt = $conn->prepare('SELECT id, username, email, is_verified FROM users WHERE username = ?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if (!$user) {
        respond(['success' => false, 'message' => 'We could not find that account for verification.']);
    }

    if ((int) $user['is_verified'] === 1) {
        respond(['success' => false, 'message' => 'This account is already verified.']);
    }

    // find most recent unused verification for this user
    $vstmt = $conn->prepare('SELECT id, code, expires_at, used FROM email_verifications WHERE user_id = ? AND used = 0 ORDER BY created_at DESC LIMIT 1');
    $vstmt->bind_param('i', $user['id']);
    $vstmt->execute();
    $vres = $vstmt->get_result();
    $vrow = $vres->fetch_assoc();
    $vstmt->close();

    if (!$vrow) {
        respond(['success' => false, 'message' => 'No verification code found. Please request a new one.']);
    }

    if ($vrow['code'] !== $verificationCode) {
        respond(['success' => false, 'message' => 'The verification code is incorrect.']);
    }

    if (!empty($vrow['expires_at']) && strtotime($vrow['expires_at']) < time()) {
        respond(['success' => false, 'message' => 'The verification code has expired. Please request a new one.']);
    }

    // mark verification used and set user verified
    $markStmt = $conn->prepare('UPDATE email_verifications SET used = 1 WHERE id = ?');
    $markStmt->bind_param('i', $vrow['id']);
    $markStmt->execute();
    $markStmt->close();

    $verifyStmt = $conn->prepare('UPDATE users SET is_verified = 1 WHERE id = ?');
    $verifyStmt->bind_param('i', $user['id']);
    $verifyStmt->execute();
    $verifyStmt->close();

    setAuthenticatedUser((int) $user['id'], $user['username']);
    ensurePresenceState((int) $user['id'], 'online');
    respond(['success' => true, 'message' => 'Email verified. You are now logged in.']);
}

if ($username === '' || $password === '') {
    respond(['success' => false, 'message' => 'Please enter a username and password.']);
}

$stmt = $conn->prepare('SELECT id, password_hash, is_verified FROM users WHERE username = ?');
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user['password_hash'])) {
    respond(['success' => false, 'message' => 'Invalid username or password.']);
}

if ((int) $user['is_verified'] !== 1) {
    respond(['success' => false, 'message' => 'Please verify your email before logging in.']);
}

setAuthenticatedUser((int) $user['id'], $username);
ensurePresenceState((int) $user['id'], 'online');
respond(['success' => true, 'message' => 'Logged in successfully.']);
?>
