<?php
require_once __DIR__ . '/functions.php';

$_SESSION = [];
session_destroy();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ログアウト | 地図投稿アプリ</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
<div class="bg-white p-8 rounded-lg shadow-md w-full max-w-sm text-center">
    <p class="mb-6">ログアウトしました。</p>
    <a href="login.php" class="text-blue-600 hover:underline">ログイン画面へ</a>
</div>
</body>
</html>
