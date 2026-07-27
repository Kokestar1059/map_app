<?php
require_once __DIR__ . '/functions.php';

// 未ログインの直接アクセスはAPIとして401で拒否する（loginCheckのリダイレクトはfetch経由では意味がないため）
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

$pdo = db_conn();

$sql = "
    SELECT
        p.id,
        p.content,
        p.image_path,
        p.latitude,
        p.longitude,
        p.created_at,
        p.user_id,
        u.name AS user_name
    FROM posts p
    INNER JOIN users u ON p.user_id = u.id
    ORDER BY p.created_at DESC
";
$stmt = $pdo->query($sql);
$posts = $stmt->fetchAll();

header('Content-Type: application/json; charset=utf-8');
echo json_encode($posts);
