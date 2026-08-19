<?php
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$currentUserId = (int) $_SESSION['user_id'];

$payload = $_POST;
$contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
if (strpos($contentType, 'application/json') !== false) {
    $rawBody = file_get_contents('php://input');
    $jsonBody = json_decode($rawBody, true);
    if (is_array($jsonBody)) {
        $payload = array_merge($payload, $jsonBody);
    }
}

$action = $payload['action'] ?? $_REQUEST['action'] ?? '';

if ($action === 'start') {
    $calleeId = (int) ($payload['callee'] ?? 0);
    $mediaType = in_array($payload['media_type'] ?? 'audio', ['audio', 'video'], true) ? $payload['media_type'] : 'audio';
    $offer = trim($payload['offer'] ?? '');
    if ($offer !== '') {
        $decodedOffer = base64_decode($offer, true);
        if ($decodedOffer !== false) {
            $offer = preg_replace('/\r\n|\r|\n/', "\r\n", $decodedOffer);
        }
    }
    $friendStmt = $conn->prepare(
        'SELECT id FROM friend_requests
         WHERE status = "accepted" AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
         LIMIT 1'
    );
    $friendStmt->bind_param('iiii', $currentUserId, $calleeId, $calleeId, $currentUserId);
    $friendStmt->execute();
    $friendResult = $friendStmt->get_result();
    $isFriend = $friendResult->fetch_assoc();
    $friendStmt->close();

    if (!$isFriend) {
        echo json_encode(['success' => false, 'message' => 'Can only start calls with friends.']);
        exit;
    }

    $stmt = $conn->prepare(
        'INSERT INTO call_sessions (caller_id, callee_id, status, media_type, offer)
         VALUES (?, ?, "ringing", ?, ?)'
    );
    $stmt->bind_param('iiss', $currentUserId, $calleeId, $mediaType, $offer);
    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Could not create call.']);
        $stmt->close();
        exit;
    }

    $callId = $stmt->insert_id;
    $stmt->close();

    echo json_encode(['success' => true, 'call_id' => $callId]);
    exit;
}

if ($action === 'poll_incoming') {
    $friendId = isset($_GET['with']) ? (int) $_GET['with'] : 0;

    if ($friendId > 0) {
        $stmt = $conn->prepare(
            'SELECT id, caller_id, media_type, offer FROM call_sessions
             WHERE callee_id = ? AND caller_id = ? AND status = "ringing"
             ORDER BY created_at DESC LIMIT 1'
        );
        $stmt->bind_param('ii', $currentUserId, $friendId);
    } else {
        $stmt = $conn->prepare(
            'SELECT id, caller_id, media_type, offer FROM call_sessions
             WHERE callee_id = ? AND status = "ringing"
             ORDER BY created_at DESC LIMIT 1'
        );
        $stmt->bind_param('i', $currentUserId);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $call = $result->fetch_assoc();
    $stmt->close();

    if (!$call) {
        echo json_encode(['success' => true, 'incoming' => false]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'incoming' => true,
        'call_id' => (int) $call['id'],
        'caller_id' => (int) $call['caller_id'],
        'media_type' => $call['media_type'],
        'offer' => $call['offer'],
    ]);
    exit;
}

$callId = (int) ($payload['call_id'] ?? $_REQUEST['call_id'] ?? 0);
if ($callId <= 0) {
    $fallbackStmt = $conn->prepare(
        'SELECT id FROM call_sessions
         WHERE (callee_id = ? OR caller_id = ?) AND status = "ringing"
         ORDER BY created_at DESC LIMIT 1'
    );
    $fallbackStmt->bind_param('ii', $currentUserId, $currentUserId);
    $fallbackStmt->execute();
    $fallbackResult = $fallbackStmt->get_result();
    $fallbackCall = $fallbackResult->fetch_assoc();
    $fallbackStmt->close();

    if ($fallbackCall) {
        $callId = (int) $fallbackCall['id'];
    }
}

if ($callId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing call id.']);
    exit;
}

$stmt = $conn->prepare('SELECT * FROM call_sessions WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $callId);
$stmt->execute();
$result = $stmt->get_result();
$call = $result->fetch_assoc();
$stmt->close();

if (!$call) {
    echo json_encode(['success' => false, 'message' => 'Call not found.']);
    exit;
}

$isCaller = $call['caller_id'] === $currentUserId;
$isCallee = $call['callee_id'] === $currentUserId;
if (!$isCaller && !$isCallee) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized call access.']);
    exit;
}

if ($action === 'poll') {
    $response = [
        'success' => true,
        'status' => $call['status'],
        'answer' => $call['answer'] ?? null,
        'caller_candidates' => json_decode($call['caller_candidates'] ?? '[]', true) ?: [],
        'callee_candidates' => json_decode($call['callee_candidates'] ?? '[]', true) ?: [],
    ];
    echo json_encode($response);
    exit;
}

if ($action === 'answer') {
    if (!$isCallee) {
        echo json_encode(['success' => false, 'message' => 'Only callee can answer.']);
        exit;
    }

    $answer = trim($payload['answer'] ?? '');
    if ($answer !== '') {
        $decodedAnswer = base64_decode($answer, true);
        if ($decodedAnswer !== false) {
            $answer = preg_replace('/\r\n|\r|\n/', "\r\n", $decodedAnswer);
        }
    }

    if ($answer === '') {
        echo json_encode(['success' => false, 'message' => 'Answer is required.']);
        exit;
    }

    $stmt = $conn->prepare('UPDATE call_sessions SET answer = ?, status = "accepted" WHERE id = ?');
    $stmt->bind_param('si', $answer, $callId);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'decline') {
    if (!$isCallee) {
        echo json_encode(['success' => false, 'message' => 'Only callee can decline a call.']);
        exit;
    }

    $stmt = $conn->prepare('UPDATE call_sessions SET status = "rejected" WHERE id = ?');
    $stmt->bind_param('i', $callId);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'candidate') {
    $candidate = trim($payload['candidate'] ?? '');
    if ($candidate === '') {
        echo json_encode(['success' => false, 'message' => 'Candidate is required.']);
        exit;
    }

    $field = $isCaller ? 'caller_candidates' : 'callee_candidates';
    $existing = json_decode($call[$field] ?? '[]', true);
    if (!is_array($existing)) {
        $existing = [];
    }
    $existing[] = $candidate;
    $jsonCandidates = json_encode($existing);

    $stmt = $conn->prepare("UPDATE call_sessions SET {$field} = ? WHERE id = ?");
    $stmt->bind_param('si', $jsonCandidates, $callId);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'end') {
    $stmt = $conn->prepare('UPDATE call_sessions SET status = "ended" WHERE id = ?');
    $stmt->bind_param('i', $callId);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
