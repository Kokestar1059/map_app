<?php
require_once __DIR__ . '/functions.php';
loginCheck();
adminCheck();

$pdo = db_conn();
$sql = 'SELECT
    p.id,
    p.content,
    p.image_path,
    p.latitude,
    p.longitude,
    p.created_at,
    u.name  AS user_name,
    u.email AS user_email,
    r.display_name AS role_name
FROM posts p
INNER JOIN users u ON p.user_id = u.id
INNER JOIN roles r ON u.role_id = r.id
ORDER BY p.created_at DESC';
$posts = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>管理画面 - 地図投稿アプリ</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<header class="bg-white shadow px-4 py-3 flex items-center justify-between">
    <span><?= h($_SESSION['user_name']) ?> さん（管理者）</span>
    <div class="space-x-4">
        <a href="index.php" class="text-blue-600 hover:underline">地図に戻る</a>
        <a href="logout.php" class="text-blue-600 hover:underline">ログアウト</a>
    </div>
</header>
<form id="delete-form" action="delete.php" method="POST" class="hidden">
    <input type="hidden" name="id" id="delete-post-id">
</form>
<main class="p-4">
    <h1 class="text-lg font-bold mb-4">全投稿一覧</h1>
    <div class="overflow-x-auto bg-white rounded shadow">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left">画像</th>
                    <th class="px-3 py-2 text-left">本文</th>
                    <th class="px-3 py-2 text-left">投稿者</th>
                    <th class="px-3 py-2 text-left">権限</th>
                    <th class="px-3 py-2 text-left">投稿日時</th>
                    <th class="px-3 py-2 text-left">操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($posts as $post): ?>
                <tr class="border-t">
                    <td class="px-3 py-2">
                        <?php if ($post['image_path'] !== null): ?>
                        <img src="<?= h($post['image_path']) ?>" alt="投稿画像" class="w-16 h-16 object-cover rounded">
                        <?php endif; ?>
                    </td>
                    <td class="px-3 py-2 max-w-xs truncate"><?= h($post['content']) ?></td>
                    <td class="px-3 py-2"><?= h($post['user_name']) ?>（<?= h($post['user_email']) ?>）</td>
                    <td class="px-3 py-2"><?= h($post['role_name']) ?></td>
                    <td class="px-3 py-2"><?= h($post['created_at']) ?></td>
                    <td class="px-3 py-2">
                        <button type="button" class="delete-btn text-red-600 hover:underline" data-id="<?= (int) $post['id'] ?>">削除</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
<script>
document.querySelectorAll('.delete-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        if (!confirm('この投稿を削除しますか？')) return;
        document.getElementById('delete-post-id').value = btn.dataset.id;
        document.getElementById('delete-form').submit();
    });
});
</script>
</body>
</html>
