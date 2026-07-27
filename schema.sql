-- schema.sql
-- 地図投稿アプリ テーブル定義 + 初期データ
-- phpMyAdminからインポートして使用する

CREATE DATABASE IF NOT EXISTS gs_map_app DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gs_map_app;

-- ------------------------------------------------------------
-- roles: 権限マスタ
-- 今回は2行のみだが、最終課題で権限が細分化される想定のため
-- usersの列ではなくテーブルとして切り出す
-- ------------------------------------------------------------
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(20) NOT NULL UNIQUE,
    display_name VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- users
-- password は password_hash() によるハッシュ値のみを保存する（平文禁止）
-- role_id は RESTRICT にし、使用中のroleを誤って削除できないようにする
-- ------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL DEFAULT 2,
    name VARCHAR(50) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- posts
-- 緯度経度はDECIMALで持つ（FLOATだと誤差でピン位置がずれるため）
-- 画像は1投稿につき1枚のみのため、別テーブルに分けずimage_path列として持つ
-- ユーザーが削除されたら投稿もCASCADEで一緒に消す
-- ------------------------------------------------------------
CREATE TABLE posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    image_path VARCHAR(255) NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 初期データ
-- ------------------------------------------------------------
INSERT INTO roles (id, name, display_name) VALUES
    (1, 'admin', '管理者'),
    (2, 'user', '一般ユーザー');

-- password はすべて 'password123' の password_hash()（PASSWORD_DEFAULT）結果。
-- 平文をSQLに書くと意味が無いため、事前にhash_gen.phpで生成した値を貼り付けている。
INSERT INTO users (role_id, name, email, password) VALUES
    (1, '管理者', 'admin@example.com', '$2y$10$b5LuHc0jM7Zj27cUGhVg..eVBB7dvMFA3D3giji5HiLNlTcZRiOHG'),
    (2, 'テスト太郎', 'user1@example.com', '$2y$10$b5LuHc0jM7Zj27cUGhVg..eVBB7dvMFA3D3giji5HiLNlTcZRiOHG'),
    (2, 'テスト花子', 'user2@example.com', '$2y$10$b5LuHc0jM7Zj27cUGhVg..eVBB7dvMFA3D3giji5HiLNlTcZRiOHG');
