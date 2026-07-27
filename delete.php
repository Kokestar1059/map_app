<?php
require_once __DIR__ . '/functions.php';
loginCheck();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = $_POST['id'] ?? '';

if (!ctype_digit((string) $id)) {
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

$deleteSql = $isAdmin
    ? 'DELETE FROM posts WHERE id = :id'
    : 'DELETE FROM posts WHERE id = :id AND user_id = :user_id';
$stmt = $pdo->prepare($deleteSql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
if (!$isAdmin) {
    $stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
}
$stmt->execute();

if ($post['image_path'] !== null && file_exists(__DIR__ . '/' . $post['image_path'])) {
    unlink(__DIR__ . '/' . $post['image_path']);
}

header('Location: ' . ($isAdmin ? 'admin.php' : 'index.php'));
exit;
