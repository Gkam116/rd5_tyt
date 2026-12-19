<?php
require __DIR__ . '/config.php';
$uid = requireAuth();
$action = $_GET['action'] ?? '';

if ($action === 'list') {
    $stmt = $pdo->prepare(
        'SELECT g.id, g.name, g.avatar
         FROM groups g
         JOIN group_members gm ON gm.group_id = g.id
         WHERE gm.user_id = ?'
    );
    $stmt->execute([$uid]);
    jsonResponse($stmt->fetchAll());
}

if ($action === 'create') {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') jsonResponse(['error' => 'Введите название'], 400);

    $stmt = $pdo->prepare('INSERT INTO groups (name, owner_id) VALUES (?, ?)');
    $stmt->execute([$name, $uid]);
    $gid = $pdo->lastInsertId();

    $stmt = $pdo->prepare('INSERT INTO group_members (group_id, user_id) VALUES (?, ?)');
    $stmt->execute([$gid, $uid]);

    jsonResponse(['ok' => true, 'group_id' => $gid]);
}

if ($action === 'add_member') {
    $gid = (int)($_POST['group_id'] ?? 0);
    $nickname = trim($_POST['nickname'] ?? '');

    $stmt = $pdo->prepare('SELECT id FROM users WHERE nickname = ?');
    $stmt->execute([$nickname]);
    $user = $stmt->fetch();
    if (!$user) jsonResponse(['error' => 'Пользователь не найден'], 404);

    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO group_members (group_id, user_id) VALUES (?, ?)'
    );
    $stmt->execute([$gid, $user['id']]);
    jsonResponse(['ok' => true]);
}