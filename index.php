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
<body class="bg-gray-100" data-user-id="<?= (int) $_SESSION['user_id'] ?>" data-is-admin="<?= $_SESSION['role_name'] === 'admin' ? '1' : '0' ?>">
<header class="bg-white shadow px-4 py-3 flex items-center justify-between">
    <span><?= h($_SESSION['user_name']) ?> さん</span>
    <div class="space-x-4">
        <?php if ($_SESSION['role_name'] === 'admin'): ?>
        <a href="admin.php" class="text-blue-600 hover:underline">管理画面</a>
        <?php endif; ?>
        <a href="logout.php" class="text-blue-600 hover:underline">ログアウト</a>
    </div>
</header>
<form id="delete-form" action="delete.php" method="POST" class="hidden">
    <input type="hidden" name="id" id="delete-post-id">
</form>
<main>
    <div id="map"></div>
</main>

<div id="post-modal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-[1000]">
    <div class="bg-white rounded-lg shadow-lg w-11/12 max-w-md p-6">
        <h2 class="text-lg font-bold mb-4">投稿する</h2>
        <form action="insert.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="latitude" id="post-latitude">
            <input type="hidden" name="longitude" id="post-longitude">
            <div class="mb-3">
                <label class="block text-sm font-medium mb-1">本文</label>
                <textarea name="content" required rows="4" class="w-full border rounded px-2 py-1"></textarea>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium mb-1">画像（任意）</label>
                <input type="file" name="image" accept="image/*" class="w-full">
            </div>
            <div class="flex justify-end space-x-2">
                <button type="button" id="post-modal-cancel" class="px-4 py-2 rounded border">キャンセル</button>
                <button type="submit" class="px-4 py-2 rounded bg-blue-600 text-white">投稿</button>
            </div>
        </form>
    </div>
</div>

<div id="edit-modal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-[1000]">
    <div class="bg-white rounded-lg shadow-lg w-11/12 max-w-md p-6">
        <h2 class="text-lg font-bold mb-4">投稿を編集</h2>
        <form action="update.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" id="edit-post-id">
            <input type="hidden" name="latitude" id="edit-post-latitude">
            <input type="hidden" name="longitude" id="edit-post-longitude">
            <div class="mb-3">
                <label class="block text-sm font-medium mb-1">本文</label>
                <textarea name="content" id="edit-post-content" required rows="4" class="w-full border rounded px-2 py-1"></textarea>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium mb-1">画像を変更（任意）</label>
                <div id="edit-post-current-image-wrap" class="hidden mb-2">
                    <p class="text-xs text-gray-500 mb-1">現在の画像（未選択のまま更新すると保持されます）</p>
                    <img id="edit-post-current-image" src="" alt="現在の画像" class="w-full h-32 object-cover rounded">
                </div>
                <input type="file" name="image" id="edit-post-image" accept="image/*" class="w-full">
            </div>
            <div class="flex justify-end space-x-2">
                <button type="button" id="edit-modal-cancel" class="px-4 py-2 rounded border">キャンセル</button>
                <button type="submit" class="px-4 py-2 rounded bg-blue-600 text-white">更新</button>
            </div>
        </form>
    </div>
</div>

<script src="assets/map.js"></script>
</body>
</html>
