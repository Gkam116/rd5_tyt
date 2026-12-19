<?php
require __DIR__ . '/config.php';
$uid = requireAuth();
$action = $_GET['action'] ?? '';

if ($action === 'send') {
    $receiver = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : null;
    $group    = isset($_POST['group_id'])    ? (int)$_POST['group_id']    : null;
    $text     = trim($_POST['text'] ?? '');
    $filePath = $_POST['file_path'] ?? null;
    $fileType = $_POST['file_type'] ?? null;

    if (!$receiver && !$group) jsonResponse(['error' => 'Не указан получатель'], 400);
    if ($text === '' && !$filePath) jsonResponse(['error' => 'Пустое сообщение'], 400);

    $stmt = $pdo->prepare(
        'INSERT INTO messages (sender_id, receiver_id, group_id, text, file_path, file_type)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$uid, $receiver, $group, $text, $filePath, $fileType]);

    jsonResponse(['ok' => true, 'id' => $pdo->lastInsertId()]);
}

if ($action === 'history') {
    $receiver = isset($_GET['receiver_id']) ? (int)$_GET['receiver_id'] : null;
    $group    = isset($_GET['group_id'])    ? (int)$_GET['group_id']    : null;

    if ($receiver) {
        $stmt = $pdo->prepare(
            'SELECT m.*, u.nickname AS sender_name
             FROM messages m JOIN users u ON u.id = m.sender_id
             WHERE (m.sender_id = ? AND m.receiver_id = ?)
                OR (m.sender_id = ? AND m.receiver_id = ?)
             ORDER BY m.created_at ASC'
        );
        $stmt->execute([$uid, $receiver, $receiver, $uid]);
    } elseif ($group) {
        $stmt = $pdo->prepare(
            'SELECT m.*, u.nickname AS sender_name
             FROM messages m JOIN users u ON u.id = m.sender_id
             WHERE m.group_id = ?
             ORDER BY m.created_at ASC'
        );
        $stmt->execute([$group]);
    } else {
        jsonResponse(['error' => 'Не указан диалог'], 400);
    }

    jsonResponse($stmt->fetchAll());
}