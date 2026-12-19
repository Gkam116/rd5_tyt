<?php
require __DIR__ . '/config.php';
$uid = requireAuth();

if (empty($_FILES['file'])) {
    jsonResponse(['error' => 'Файл не получен'], 400);
}

$file = $_FILES['file'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    jsonResponse(['error' => 'Ошибка загрузки'], 500);
}

$maxSize = 50 * 1024 * 1024; // 50 MB
if ($file['size'] > $maxSize) {
    jsonResponse(['error' => 'Файл слишком большой (макс. 50 МБ)'], 413);
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['jpg','jpeg','png','gif','webp','mp4','mov','avi','mkv',
            'pdf','doc','docx','xls','xlsx','zip','rar','txt','mp3'];

if (!in_array($ext, $allowed)) {
    jsonResponse(['error' => 'Тип файла не разрешён'], 415);
}

$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

$safeName = bin2hex(random_bytes(8)) . '.' . $ext;
$target = $uploadDir . $safeName;

if (!move_uploaded_file($file['tmp_name'], $target)) {
    jsonResponse(['error' => 'Не удалось сохранить файл'], 500);
}

$type = 'file';
if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) $type = 'image';
elseif (in_array($ext, ['mp4','mov','avi','mkv'])) $type = 'video';
elseif ($ext === 'mp3') $type = 'audio';

jsonResponse([
    'ok' => true,
    'file_path' => 'uploads/' . $safeName,
    'file_type' => $type,
    'original_name' => $file['name']
]);