<?php
require_once __DIR__ . '/functions.php';
loginCheck();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = $_POST['id'] ?? '';
$content = trim($_POST['content'] ?? '');
$latitude = $_POST['latitude'] ?? '';
$longitude = $_POST['longitude'] ?? '';

if (!ctype_digit((string) $id) || $content === '' || !is_numeric($latitude) || !is_numeric($longitude)) {
    header('Location: index.php?error=invalid_input');
    exit;
}

$pdo = db_conn();
$isAdmin = ($_SESSION['role_name'] ?? null) === 'admin';

// 所有者チェックのため事前に自分の投稿かどうかをWHERE句で確認する（hiddenのuser_idは信用しない）。
// admin はセッションのrole_nameで判定した上で全投稿を対象にする。
$ownerSql = $isAdmin
    ? 'SELECT image_path FROM posts WHERE id = :id'
    : 'SELECT image_path FROM posts WHERE id = :id AND user_id = :user_id';
$stmt = $pdo->prepare($ownerSql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
if (!$isAdmin) {
    $stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
}
$stmt->execute();
$post = $stmt->fetch();

if ($post === false) {
    header('Location: index.php?error=not_found');
    exit;
}

$allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$maxFileSize = 5 * 1024 * 1024;
$imagePath = $post['image_path'];

if (!empty($_FILES['image']['tmp_name'])) {
    $tmpName = $_FILES['image']['tmp_name'];

    if ($_FILES['image']['size'] > $maxFileSize) {
        header('Location: index.php?error=file_too_large');
        exit;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $tmpName);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedMimeTypes, true)) {
        header('Location: index.php?error=invalid_file_type');
        exit;
    }

    $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $fileName = uniqid('post_', true) . '.' . $extension;
    $destination = __DIR__ . '/img/' . $fileName;

    if (!move_uploaded_file($tmpName, $destination)) {
        header('Location: index.php?error=upload_failed');
        exit;
    }

    if ($imagePath !== null && file_exists(__DIR__ . '/' . $imagePath)) {
        unlink(__DIR__ . '/' . $imagePath);
    }

    $imagePath = 'img/' . $fileName;
}

$updateSql = $isAdmin
    ? 'UPDATE posts SET content = :content, image_path = :image_path, latitude = :latitude, longitude = :longitude
       WHERE id = :id'
    : 'UPDATE posts SET content = :content, image_path = :image_path, latitude = :latitude, longitude = :longitude
       WHERE id = :id AND user_id = :user_id';
$stmt = $pdo->prepare($updateSql);
$stmt->bindValue(':content', $content, PDO::PARAM_STR);
$stmt->bindValue(':image_path', $imagePath, $imagePath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
$stmt->bindValue(':latitude', $latitude);
$stmt->bindValue(':longitude', $longitude);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
if (!$isAdmin) {
    $stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
}
$stmt->execute();

header('Location: index.php');
exit;
