<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['server_name'] ?? '');

    if ($name !== '') {
        $stmt = $conn->prepare('INSERT INTO servers (name) VALUES (?)');
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $stmt->close();
    }
}

header('Location: index.php');
exit;
