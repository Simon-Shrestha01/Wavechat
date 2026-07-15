<?php
require 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$action = strtolower(trim($_POST['auth_action'] ?? 'login'));

if ($username === '' || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Please enter a username and password.']);
    exit;
}

if ($action === 'signup') {
    $confirmPassword = trim($_POST['confirm_password'] ?? '');
    if ($password !== $confirmPassword) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
    $stmt->bind_param('ss', $username, $passwordHash);

    if (!$stmt->execute()) {
        if ($stmt->errno === 1062) {
            echo json_encode(['success' => false, 'message' => 'That username is already taken.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Could not create the account.']);
        }
        $stmt->close();
        exit;
    }

    $stmt->close();
    echo json_encode(['success' => true, 'message' => 'Account created successfully.']);
    exit;
}

$stmt = $conn->prepare('SELECT id, password_hash FROM users WHERE username = ?');
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user['password_hash'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid username or password.']);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Logged in successfully.']);
?>