<?php
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$currentUserId = (int) $_SESSION['user_id'];
$targetUserId = (int) ($_GET['with'] ?? 0);
$sinceId = (int) ($_GET['since_id'] ?? 0);

if ($targetUserId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid conversation.']);
    exit;
}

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
    echo json_encode(['success' => false, 'message' => 'Not friends with this user.']);
    exit;
}

$messagesStmt = $conn->prepare(
    'SELECT id, sender_id, content, created_at FROM direct_messages
     WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) AND id > ?
     ORDER BY created_at ASC, id ASC'
);
$messagesStmt->bind_param('iiiii', $currentUserId, $targetUserId, $targetUserId, $currentUserId, $sinceId);
$messagesStmt->execute();
$result = $messagesStmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = [
        'id' => (int) $row['id'],
        'sender_id' => (int) $row['sender_id'],
        'content' => $row['content'],
        'created_at' => date('c', strtotime($row['created_at'])),
    ];
}
$messagesStmt->close();

echo json_encode(['success' => true, 'messages' => $messages]);
