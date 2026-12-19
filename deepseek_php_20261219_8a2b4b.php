<?php
require __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';

if ($action === 'register') {
    $nickname = trim($_POST['nickname'] ?? '');
    $password = $_POST['password'] ?? '';

    if (mb_strlen($nickname) < 2 || mb_strlen($password) < 4) {
        jsonResponse(['error' => 'Ник от 2 символов, пароль от 4'], 400);
    }

    $stmt = $pdo->prepare('SELECT id FROM users WHERE nickname = ?');
    $stmt->execute([$nickname]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'Ник уже занят'], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (nickname, password_hash) VALUES (?, ?)');
    $stmt->execute([$nickname, $hash]);

    $_SESSION['user_id'] = $pdo->lastInsertId();
    jsonResponse(['ok' => true, 'user_id' => $_SESSION['user_id']]);
}

if ($action === 'login') {
    $nickname = trim($_POST['nickname'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE nickname = ?');
    $stmt->execute([$nickname]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['error' => 'Неверный ник или пароль'], 401);
    }

    $_SESSION['user_id'] = $user['id'];
    jsonResponse(['ok' => true, 'user_id' => $user['id']]);
}

if ($action === 'logout') {
    session_destroy();
    jsonResponse(['ok' => true]);
}

if ($action === 'me') {
    $uid = requireAuth();
    $stmt = $pdo->prepare('SELECT id, nickname, avatar FROM users WHERE id = ?');
    $stmt->execute([$uid]);
    jsonResponse($stmt->fetch());
}