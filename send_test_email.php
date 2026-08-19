<?php
// Quick test page to verify SMTP settings and delivery via smtp_helper.php
require_once __DIR__ . '/mail_config.php';
require_once __DIR__ . '/smtp_helper.php';

$smtp = $config['smtp'] ?? null;
$to = trim($_GET['to'] ?? '');
if (!$smtp) {
    echo "No SMTP config found in mail_config.php";
    exit;
}
if (!$to) {
    echo "Provide ?to=you@example.com in the URL to test.";
    exit;
}
$from = $smtp['from_email'] ?? $smtp['username'] ?? 'no-reply@wavechat.local';
$subject = 'Wavechat SMTP test';
$body = "This is a test message from Wavechat. If you receive this, SMTP worked.\nTime: " . date('c');
$headers = [];
$headers[] = "From: Wavechat <{$from}>";
$headers[] = "To: {$to}";
$headers[] = "Subject: {$subject}";
$headers[] = "MIME-Version: 1.0";
$headers[] = "Content-Type: text/plain; charset=UTF-8";
$payload = implode("\r\n", $headers) . "\r\n\r\n" . $body;

try {
    $ok = smtp_send_raw($smtp, $from, $to, $payload);
    if ($ok) {
        echo "SMTP send reported success. Check inbox/spam for the message.";
    } else {
        echo "SMTP send reported failure.";
    }
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage();
}
