<?php
require_once __DIR__ . '/functions.php';

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    header('Location: login.php?error=' . urlencode('メールアドレスまたはパスワードが違います'));
    exit;
}

$pdo = db_conn();
$stmt = $pdo->prepare(
    'SELECT users.id, users.name, users.password, roles.name AS role_name
     FROM users
     JOIN roles ON roles.id = users.role_id
     WHERE users.email = :email'
);
$stmt->bindValue(':email', $email, PDO::PARAM_STR);
$stmt->execute();
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    header('Location: login.php?error=' . urlencode('メールアドレスまたはパスワードが違います'));
    exit;
}

session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['role_name'] = $user['role_name'];

header('Location: index.php');
exit;
