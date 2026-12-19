<?php
require __DIR__ . '/config.php';
$uid = requireAuth();
$action = $_GET['action'] ?? '';

if ($action === 'list') {
    $stmt = $pdo->prepare(
        'SELECT u.id, u.nickname, u.avatar
         FROM contacts c JOIN users u ON u.id = c.contact_id
         WHERE c.user_id = ?'
    );
    $stmt->execute([$uid]);
    jsonResponse($stmt->fetchAll());
}

if ($action === 'add') {
    $nickname = trim($_POST['nickname'] ?? '');
    $stmt = $pdo->prepare('SELECT id FROM users WHERE nickname = ?');
    $stmt->execute([$nickname]);
    $target = $stmt->fetch();

    if (!$target) jsonResponse(['error' => 'Пользователь не найден'], 404);
    if ($target['id'] == $uid) jsonResponse(['error' => 'Нельзя добавить себя'], 400);

    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO contacts (user_id, contact_id) VALUES (?, ?)'
    );
    $stmt->execute([$uid, $target['id']]);
    jsonResponse(['ok' => true]);
}