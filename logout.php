<?php
require 'db.php';

if (isset($_SESSION['user_id'])) {
    $offlineStatus = 'offline';
    $stmt = $conn->prepare('INSERT INTO user_presence (user_id, status, last_seen) VALUES (?, ?, NOW())
        ON DUPLICATE KEY UPDATE status = VALUES(status), last_seen = NOW()');
    $stmt->bind_param('is', $_SESSION['user_id'], $offlineStatus);
    $stmt->execute();
    $stmt->close();
}

$_SESSION = [];

// Clear the session cookie itself, not just the server-side data,
// so the browser doesn't keep sending a stale session id.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_unset();
session_destroy();

header('Location: index.php');
exit;
