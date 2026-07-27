<?php
require_once __DIR__ . '/functions.php';
loginCheck();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$content = trim($_POST['content'] ?? '');
$latitude = $_POST['latitude'] ?? '';
$longitude = $_POST['longitude'] ?? '';

if ($content === '' || !is_numeric($latitude) || !is_numeric($longitude)) {
    header('Location: index.php?error=invalid_input');
    exit;
}

$allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$maxFileSize = 5 * 1024 * 1024;
$imagePath = null;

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

    $imagePath = 'img/' . $fileName;
}

$pdo = db_conn();
$sql = 'INSERT INTO posts (user_id, content, image_path, latitude, longitude)
        VALUES (:user_id, :content, :image_path, :latitude, :longitude)';
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->bindValue(':content', $content, PDO::PARAM_STR);
$stmt->bindValue(':image_path', $imagePath, $imagePath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
$stmt->bindValue(':latitude', $latitude);
$stmt->bindValue(':longitude', $longitude);
$stmt->execute();

header('Location: index.php');
exit;
