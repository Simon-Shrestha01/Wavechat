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

$currentUserId = (int) $_SESSION['user_id'];
$targetUserId = (int) ($_POST['to'] ?? 0);
$content = trim($_POST['content'] ?? '');

if ($targetUserId <= 0 || $content === '') {
    echo json_encode(['success' => false, 'message' => 'Message cannot be empty.']);
    exit;
}

if (mb_strlen($content) > 2000) {
    $content = mb_substr($content, 0, 2000);
}

// Only accepted friends can message each other.
$friendStmt = $conn->prepare(
    'SELECT id FROM friend_requests
     WHERE status = "accepted" AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
     LIMIT 1'
);
$friendStmt->bind_param('iiii', $currentUserId, $targetUserId, $targetUserId, $currentUserId);
$friendStmt->execute();
$friendResult = $friendStmt->get_result();
$isFriend = $friendResult->fetch_assoc();
$friendStmt->close();

if (!$isFriend) {
    echo json_encode(['success' => false, 'message' => 'You can only message friends.']);
    exit;
}

$insertStmt = $conn->prepare('INSERT INTO direct_messages (sender_id, receiver_id, content) VALUES (?, ?, ?)');
$insertStmt->bind_param('iis', $currentUserId, $targetUserId, $content);

if (!$insertStmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Could not send message.']);
    $insertStmt->close();
    exit;
}

$newId = $insertStmt->insert_id;
$insertStmt->close();

echo json_encode([
    'success' => true,
    'message' => [
        'id' => $newId,
        'sender_id' => $currentUserId,
        'content' => $content,
        'created_at' => date('c'),
    ],
]);
