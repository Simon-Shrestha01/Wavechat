<?php
require 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$status = strtolower(trim($_POST['status'] ?? 'online'));
if (!in_array($status, ['online', 'invisible', 'dnd', 'offline'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status.']);
    exit;
}

$stmt = $conn->prepare('INSERT INTO user_presence (user_id, status, last_seen) VALUES (?, ?, NOW())
    ON DUPLICATE KEY UPDATE status = VALUES(status), last_seen = NOW()');
$stmt->bind_param('is', $_SESSION['user_id'], $status);

if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Unable to update status.']);
    $stmt->close();
    exit;
}

$stmt->close();
echo json_encode(['success' => true, 'status' => $status, 'message' => 'Status updated.']);
