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
$action = strtolower(trim($_POST['action'] ?? ''));

if ($action === 'add') {
    $username = trim($_POST['username'] ?? '');

    if ($username === '') {
        echo json_encode(['success' => false, 'message' => 'Please enter a username.']);
        exit;
    }

    if (strcasecmp($username, $_SESSION['username']) === 0) {
        echo json_encode(['success' => false, 'message' => 'You cannot add yourself.']);
        exit;
    }

    $userStmt = $conn->prepare('SELECT id FROM users WHERE username = ?');
    $userStmt->bind_param('s', $username);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    $targetUser = $userResult->fetch_assoc();
    $userStmt->close();

    if (!$targetUser) {
        echo json_encode(['success' => false, 'message' => 'No user found with that username.']);
        exit;
    }

    $targetUserId = (int) $targetUser['id'];

    $existingStmt = $conn->prepare(
        'SELECT id, sender_id, receiver_id, status FROM friend_requests
         WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
         LIMIT 1'
    );
    $existingStmt->bind_param('iiii', $currentUserId, $targetUserId, $targetUserId, $currentUserId);
    $existingStmt->execute();
    $existingResult = $existingStmt->get_result();
    $existing = $existingResult->fetch_assoc();
    $existingStmt->close();

    if ($existing) {
        if ($existing['status'] === 'accepted') {
            echo json_encode(['success' => false, 'message' => 'You are already friends.']);
            exit;
        }

        if ((int) $existing['sender_id'] === $currentUserId) {
            echo json_encode(['success' => false, 'message' => 'Friend request already sent.']);
            exit;
        }

        // They had already sent us a pending request — adding them back accepts it
        // rather than creating a confusing duplicate row.
        $existingId = (int) $existing['id'];
        $acceptStmt = $conn->prepare('UPDATE friend_requests SET status = "accepted" WHERE id = ?');
        $acceptStmt->bind_param('i', $existingId);
        $acceptStmt->execute();
        $acceptStmt->close();

        echo json_encode(['success' => true, 'message' => 'You are now friends!']);
        exit;
    }

    $insertStmt = $conn->prepare('INSERT INTO friend_requests (sender_id, receiver_id, status) VALUES (?, ?, "pending")');
    $insertStmt->bind_param('ii', $currentUserId, $targetUserId);

    if (!$insertStmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Could not send friend request.']);
        $insertStmt->close();
        exit;
    }

    $insertStmt->close();
    echo json_encode(['success' => true, 'message' => 'Friend request sent.']);
    exit;
}

if (in_array($action, ['accept', 'decline', 'cancel', 'remove'], true)) {
    $requestId = (int) ($_POST['request_id'] ?? 0);

    if ($requestId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
        exit;
    }

    $lookupStmt = $conn->prepare('SELECT id, sender_id, receiver_id, status FROM friend_requests WHERE id = ?');
    $lookupStmt->bind_param('i', $requestId);
    $lookupStmt->execute();
    $lookupResult = $lookupStmt->get_result();
    $requestRow = $lookupResult->fetch_assoc();
    $lookupStmt->close();

    $isParticipant = $requestRow
        && ((int) $requestRow['sender_id'] === $currentUserId || (int) $requestRow['receiver_id'] === $currentUserId);

    if (!$requestRow || !$isParticipant) {
        echo json_encode(['success' => false, 'message' => 'Request not found.']);
        exit;
    }

    if ($action === 'accept') {
        if ((int) $requestRow['receiver_id'] !== $currentUserId || $requestRow['status'] !== 'pending') {
            echo json_encode(['success' => false, 'message' => 'This request cannot be accepted.']);
            exit;
        }

        $updateStmt = $conn->prepare('UPDATE friend_requests SET status = "accepted" WHERE id = ?');
        $updateStmt->bind_param('i', $requestId);
        $updateStmt->execute();
        $updateStmt->close();

        echo json_encode(['success' => true, 'message' => 'Friend request accepted.']);
        exit;
    }

    // decline (incoming pending), cancel (outgoing pending), remove (accepted friend)
    // all resolve to simply deleting the row.
    $deleteStmt = $conn->prepare('DELETE FROM friend_requests WHERE id = ?');
    $deleteStmt->bind_param('i', $requestId);
    $deleteStmt->execute();
    $deleteStmt->close();

    echo json_encode(['success' => true, 'message' => 'Updated.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
