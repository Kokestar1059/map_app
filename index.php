<?php
require_once __DIR__ . '/functions.php';
loginCheck();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>地図投稿アプリ</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>
    #map { height: calc(100vh - 57px); }
</style>
</head>
<body class="bg-gray-100" data-user-id="<?= (int) $_SESSION['user_id'] ?>">
<header class="bg-white shadow px-4 py-3 flex items-center justify-between">
    <span><?= h($_SESSION['user_name']) ?> さん</span>
    <div class="space-x-4">
        <?php if ($_SESSION['role_name'] === 'admin'): ?>
        <a href="admin.php" class="text-blue-600 hover:underline">管理画面</a>
        <?php endif; ?>
        <a href="logout.php" class="text-blue-600 hover:underline">ログアウト</a>
    </div>
</header>
<main>
    <div id="map"></div>
</main>
<script src="assets/map.js"></script>
</body>
</html>
