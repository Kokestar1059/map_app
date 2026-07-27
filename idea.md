# 地図投稿アプリ（PHP学習用プロトタイプ）

## 0. このドキュメントについて

PHP / MySQL の学習内容（PDO・セッション認証・テーブル設計・正規化・外部キー・JOIN・ファイルアップロード）を一通り復習するためのプロトタイプの仕様書。

最終課題は Supabase で構築するが、本アプリは **「Supabase が裏で何をしているのか」を手で書いて理解する** ことを目的とする。したがって、フレームワークは使わず素の PHP で実装する。

**作り込みは最小限でよい。** 機能が一通り動き、各処理の責務が分かれていることを優先する。

---

## 1. アプリ概要

地図上の好きな場所にピンを立て、写真とテキストを添えて投稿できるアプリ。

- ログインしたユーザーだけが利用できる
- 地図には全ユーザーの投稿が表示される
- 編集・削除は自分の投稿に対してのみ可能
- 管理者は全投稿の一覧を閲覧でき、任意の投稿を削除できる

## 2. 技術スタック

| 区分 | 使用技術 |
|---|---|
| サーバーサイド | PHP 8.x（フレームワークなし） |
| データベース | MySQL 8.x（PDO + プリペアドステートメント） |
| フロントエンド | HTML / Vanilla JavaScript |
| CSS | Tailwind CSS（CDN 版・最低限の装飾のみ） |
| 地図 | Leaflet + OpenStreetMap |
| 開発環境 | XAMPP（ローカル） |
| 本番環境 | さくらサーバー（FTP デプロイ） |

**Composer は使用しない。** さくらサーバーへの FTP デプロイを前提とするため、依存は CDN のみで完結させる。

---

## 3. データベース設計

### 3.1 設計方針

- 1つの事実の保存場所は1か所に決める（正規化）
- テーブル間の関係は外部キーで表現する
- 画像はバイナリを DB に入れず、`img/` に保存してパス文字列のみを保存する

### 3.2 ER 概要

```
roles  1 ─── 多  users  1 ─── 多  posts
```

### 3.3 テーブル定義

#### roles

権限マスタ。今回は 2 行のみだが、最終課題で権限が細分化される想定のため、列ではなくテーブルとして切り出す。

| 列名 | 型 | 制約 | 説明 |
|---|---|---|---|
| id | INT | PK, AUTO_INCREMENT | |
| name | VARCHAR(20) | NOT NULL, UNIQUE | プログラムから参照する識別子（admin / user） |
| display_name | VARCHAR(50) | NOT NULL | 画面表示用（管理者 / 一般ユーザー） |

初期データ:

| id | name | display_name |
|---|---|---|
| 1 | admin | 管理者 |
| 2 | user | 一般ユーザー |

#### users

| 列名 | 型 | 制約 | 説明 |
|---|---|---|---|
| id | INT | PK, AUTO_INCREMENT | |
| role_id | INT | NOT NULL, FK → roles.id, DEFAULT 2 | |
| name | VARCHAR(50) | NOT NULL | 表示名 |
| email | VARCHAR(255) | NOT NULL, UNIQUE | ログイン ID として使用 |
| password | VARCHAR(255) | NOT NULL | `password_hash()` によるハッシュ値 |
| created_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP | |

- `password` に平文を保存しない
- VARCHAR(255) にするのは、ハッシュアルゴリズム変更時に長さが伸びる可能性があるため

#### posts

| 列名 | 型 | 制約 | 説明 |
|---|---|---|---|
| id | INT | PK, AUTO_INCREMENT | |
| user_id | INT | NOT NULL, FK → users.id | 投稿者 |
| content | TEXT | NOT NULL | 本文 |
| image_path | VARCHAR(255) | NULL 許可 | 画像なし投稿を許容するため NULL 可 |
| latitude | DECIMAL(10, 7) | NOT NULL | 緯度 |
| longitude | DECIMAL(10, 7) | NOT NULL | 経度 |
| created_at | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP | |
| updated_at | DATETIME | NULL, ON UPDATE CURRENT_TIMESTAMP | |

- 緯度経度に FLOAT を使わない。誤差でピン位置がずれるため DECIMAL を使用する
- **画像は 1 投稿につき 1 枚**。1 対 1 の関係のためテーブルを分けず `posts` の列として持つ。複数枚対応が必要になった時点で `post_images` テーブルへ分離する

### 3.4 外部キー制約

| 子テーブル | 参照先 | ON DELETE |
|---|---|---|
| users.role_id | roles.id | RESTRICT |
| posts.user_id | users.id | CASCADE |

- ユーザーを削除したらその投稿も消える（CASCADE）
- 使用中の role は削除できない（RESTRICT）

---

## 4. 初期データ投入

サインアップ画面は作らない。`schema.sql` にテーブル定義と初期ユーザーの INSERT 文を記述し、phpMyAdmin からインポートする。

**用意するアカウント（3件）**

| name | email | password（平文・開発用） | role |
|---|---|---|---|
| 管理者 | admin@example.com | password123 | admin |
| テスト太郎 | user1@example.com | password123 | user |
| テスト花子 | user2@example.com | password123 | user |

**ハッシュ値の生成手順**

`password_hash()` の出力は実行ごとに変わるため、SQL に直書きする値を事前に生成する。以下のスクリプトを一時的に作成して実行し、出力された文字列を `schema.sql` に貼り付けたのち、スクリプトは削除する。

```php
<?php
// hash_gen.php（値を取得したら削除する）
echo password_hash('password123', PASSWORD_DEFAULT);
```

---

## 5. ファイル構成

```
map_app/
├── functions.php      共通処理（DB接続 / エスケープ / 認証チェック）
├── config.php         DB接続情報（環境ごとに差し替える）
├── login.php          ログインフォーム表示
├── login_act.php      認証処理
├── logout.php         セッション破棄
├── index.php          地図UI（メイン画面）
├── api_select.php     投稿一覧を JSON で返す
├── insert.php         投稿登録
├── update.php         投稿更新
├── delete.php         投稿削除
├── admin.php          管理者用一覧
├── schema.sql         テーブル定義 + 初期データ
├── img/               アップロード画像の保存先
└── assets/
    └── map.js         Leaflet 制御・モーダル制御
```

**画面は 4 つだがファイルは 10 個ある。** ファイルの数は画面の数ではなく処理の数で決まる。「見せる」と「実行する」は別の責務として分離する。

### config.php

ローカルと本番で接続情報が異なるため、DB 接続情報のみを別ファイルに切り出す。デプロイ時はこのファイルだけを差し替える。

```php
<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'gs_map_app');
define('DB_USER', 'root');
define('DB_PASS', '');
```

`.gitignore` に `config.php` を追加し、`config.sample.php` をリポジトリに含める。

### functions.php

以下の関数を定義する。

| 関数 | 役割 |
|---|---|
| `db_conn()` | PDO インスタンスを返す。例外モードを有効化する |
| `h($str)` | `htmlspecialchars($str, ENT_QUOTES, 'UTF-8')` のラッパー |
| `loginCheck()` | 未ログインなら `login.php` へリダイレクトして `exit` |
| `adminCheck()` | 管理者でなければ `index.php` へリダイレクトして `exit` |

---

## 6. 認証・認可

### 6.1 セッションに保持する情報

ログイン成功時、以下をセッションに格納する。

```php
$_SESSION['user_id']   // 投稿の所有者判定に使用
$_SESSION['user_name'] // 画面表示用
$_SESSION['role_name'] // 'admin' or 'user'
```

`session_regenerate_id(true)` をログイン成功直後に実行する（セッション固定化攻撃対策）。

### 6.2 認証（ログインしているか）

`loginCheck()` を `index.php` / `api_select.php` / `insert.php` / `update.php` / `delete.php` / `admin.php` の冒頭で呼ぶ。

パスワード照合は `password_verify()` を使用する。

**認証失敗時のメッセージは「メールアドレスまたはパスワードが違います」で統一する。** どちらが違うかを伝えると、メールアドレスの存在有無が判別できてしまうため。

### 6.3 認可（その操作をしてよいか）

**これが本アプリの学習上の核。**

一般ユーザーは自分の投稿のみ更新・削除できる。この制御を **画面のボタン表示だけで行ってはならない。** ボタンを隠しても、URL を直接叩けば他人の投稿を操作できてしまう。

所有者チェックは **SQL の WHERE 句に含める**。

```php
// 一般ユーザーの削除
$sql = "DELETE FROM posts WHERE id = :id AND user_id = :user_id";
$stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
```

`user_id` は必ず **セッションから取得する**。フォームの hidden から受け取ると改竄可能になるため。

管理者は所有者に関わらず削除できるため、条件を分岐させる。

```php
if ($_SESSION['role_name'] === 'admin') {
    $sql = "DELETE FROM posts WHERE id = :id";
} else {
    $sql = "DELETE FROM posts WHERE id = :id AND user_id = :user_id";
}
```

削除実行後は `$stmt->rowCount()` を確認し、0 件なら「権限がありません」として扱う。

> 補足: この `AND user_id = :user_id` は、Supabase の RLS ポリシー `auth.uid() = user_id` と同じ役割を果たしている。RLS はこの条件を DB 側で強制する仕組みである。

---

## 7. 各ファイルの仕様

### 7.1 login.php

- ログインフォーム（email / password）を表示
- 既にログイン済みなら `index.php` へリダイレクト
- `login_act.php` へ POST 送信
- エラーメッセージをクエリパラメータまたはセッションで受け取り表示

### 7.2 login_act.php

1. POST 値を受け取る
2. `users` を `email` で検索（`roles` を JOIN して `role_name` も取得）
3. `password_verify()` で照合
4. 成功 → `session_regenerate_id(true)` → セッション格納 → `index.php` へリダイレクト
5. 失敗 → `login.php` へリダイレクト（エラーメッセージ付き）

HTML は出力しない（リダイレクトのみ）。

### 7.3 logout.php

- `$_SESSION = []` → `session_destroy()`
- 「ログアウトしました」と表示し、ログイン画面へのリンクを置く

### 7.4 index.php

**メイン画面。** 以下を含む。

- ヘッダー: ログインユーザー名 / ログアウトリンク / 管理者の場合のみ admin.php へのリンク
- Leaflet の地図（画面の大部分を占める）
- 投稿用モーダル（新規・編集で共用）
- `assets/map.js` の読み込み

`$_SESSION['user_id']` を JS 側から参照できるよう、`data-user-id` 属性などで埋め込む（編集ボタンの表示判定に使用）。

### 7.5 地図の仕様（assets/map.js）

**初期表示**

- 中心座標: 鵠沼海岸周辺 `[35.3192, 139.4735]`
- ズームレベル: 15

**ピンの読み込み**

1. ページ読み込み時に `api_select.php` を fetch
2. 返ってきた全投稿を Leaflet のマーカーとして配置
3. マーカークリックで Popup を開き、画像・本文・投稿者名・投稿日時を表示
4. **その投稿の `user_id` がログインユーザーと一致する場合のみ**、Popup 内に「編集」「削除」ボタンを表示

**新規投稿**

1. 地図の空白部分をクリック
2. `e.latlng` から緯度経度を取得
3. モーダルを開き、緯度経度を hidden に格納
4. 本文・画像を入力して送信 → `insert.php`

**編集**

1. Popup の「編集」をクリック
2. モーダルを開き、既存の本文をフォームに流し込む
3. 送信 → `update.php`

**削除**

1. Popup の「削除」をクリック
2. `confirm()` で確認
3. POST で `delete.php` へ送信

### 7.6 api_select.php

- 全投稿を取得し JSON で返す
- `posts` と `users` を **INNER JOIN** して投稿者名も含める
- `Content-Type: application/json; charset=utf-8` を指定
- 未ログイン時は 401 を返す

```sql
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
ORDER BY p.created_at DESC;
```

### 7.7 insert.php

1. `loginCheck()`
2. POST 値（content / latitude / longitude）を取得・検証
3. 画像処理
   - `$_FILES['image']['tmp_name']` が空でなければ処理する
   - 拡張子を `pathinfo()` で取得
   - `uniqid()` でファイル名を生成し衝突を防ぐ
   - `move_uploaded_file()` で `img/` へ保存
   - 画像なしの場合 `$image_path = null`
4. INSERT 実行
5. `index.php` へリダイレクト

**フォームには `enctype="multipart/form-data"` が必須。**

**バリデーション**

- content が空でないこと
- latitude / longitude が数値であること
- 画像は `finfo` で MIME タイプを判定し、`image/jpeg` `image/png` `image/gif` `image/webp` のみ許可
- ファイルサイズ上限 5MB

> 拡張子だけの判定では不十分。`img/` はブラウザから直接アクセスできる場所のため、PHP ファイルが置かれると URL 経由で実行される危険がある。

### 7.8 update.php

1. `loginCheck()`
2. 所有者チェック（6.3 参照）
3. 画像処理の分岐
   - **新しい画像が送信された場合**: 保存 → 旧ファイルを `unlink()` → `image_path` を含めて UPDATE
   - **送信されなかった場合**: `image_path` を含めずに UPDATE（既存の画像を維持）
4. `index.php` へリダイレクト

SQL が 2 パターンに分岐する点に注意。

**画像の削除機能は今回作らない。差し替えのみ対応する。**

### 7.9 delete.php

1. `loginCheck()`
2. 削除前に `image_path` を SELECT で取得しておく
3. 所有者チェック込みで DELETE（管理者は条件を外す）
4. `rowCount()` が 1 以上なら、画像ファイルを `unlink()` で削除
5. リダイレクト（一般ユーザー → `index.php` / 管理者 → `admin.php`）

**必ず POST で受け取る。** GET だと URL アクセスだけで削除が実行されてしまう。

### 7.10 admin.php

1. `loginCheck()` → `adminCheck()`
2. 全投稿と投稿者情報、権限名を JOIN して一覧表示
3. 各行に削除ボタン（`delete.php` へ POST）

```sql
SELECT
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
ORDER BY p.created_at DESC;
```

---

## 8. セキュリティ要件

素の PHP では以下をすべて明示的に実装する必要がある（Laravel 等では自動化されている領域）。

| 対策 | 実装方法 |
|---|---|
| SQL インジェクション | PDO のプリペアドステートメント。変数を SQL に文字列連結しない |
| XSS | 出力時に必ず `h()`（`htmlspecialchars`）を通す |
| パスワード漏洩 | `password_hash()` / `password_verify()`。平文保存しない |
| セッション固定化 | ログイン成功時に `session_regenerate_id(true)` |
| 権限昇格 | 所有者チェックを SQL の WHERE 句に含める。セッション値のみを信頼する |
| 不正ファイル実行 | MIME タイプ検証。`img/` に `.htaccess` を置き PHP 実行を禁止する |
| 認証情報のコミット | `config.php` を `.gitignore` に追加 |

`img/.htaccess`:

```apache
php_flag engine off
```

---

## 9. 実装手順

**1 ステップずつ動作確認を行い、完了してから次へ進む。** 全機能を一度に実装しない。

### Step 1 — DB 構築
- `schema.sql` の作成（テーブル定義 + 外部キー + 初期データ）
- phpMyAdmin からインポート
- **完了条件**: 3 テーブルが作成され、初期ユーザー 3 件が入っている

### Step 2 — 共通処理
- `config.php` / `functions.php` の作成
- **完了条件**: DB 接続が成功し、テスト出力ができる

### Step 3 — 認証
- `login.php` / `login_act.php` / `logout.php`
- **完了条件**: 3 アカウントすべてでログイン・ログアウトができ、未ログインで `index.php` にアクセスするとログイン画面に飛ばされる

### Step 4 — 地図表示
- `index.php` / `assets/map.js` / `api_select.php`
- **完了条件**: 鵠沼海岸を中心に地図が表示される（この時点では投稿 0 件）

### Step 5 — 投稿登録
- `insert.php` + モーダル
- **完了条件**: 地図クリック → 投稿 → リロード後もピンが表示され、画像が `img/` に保存されている

### Step 6 — 更新・削除
- `update.php` / `delete.php`
- **完了条件**: 自分の投稿のみ編集・削除できる。**別アカウントでログインし、他人の投稿 ID を直接 POST しても削除できないことを確認する**

### Step 7 — 管理画面
- `admin.php`
- **完了条件**: 管理者のみアクセスでき、全投稿が一覧表示され、任意の投稿を削除できる。一般ユーザーが URL 直打ちしてもアクセスできない

### Step 8 — デプロイ
- さくらサーバーへ FTP アップロード
- 本番用 `config.php` の作成、DB のインポート
- `img/` のパーミッション確認（書き込み権限がないと `move_uploaded_file()` が失敗する）
- **完了条件**: 本番環境で一連の操作が動作する

---

## 10. 今回やらないこと

スコープを明示しておく。以下は実装しない。

- サインアップ画面（初期データを SQL で投入する）
- パスワードリセット
- 画像の複数枚投稿
- 画像の削除（差し替えのみ対応）
- 投稿のカテゴリ分類
- ページネーション・検索
- CSRF トークン（本来は必要だが、今回の学習範囲外とする）
- レスポンシブ対応の作り込み

---

## 11. 実装上の注意

- Tailwind は CDN 版を使用し、装飾は最低限に留める。デザインの作り込みは目的ではない
- 生成するコードには **なぜその処理が必要か** のコメントを添える
- Leaflet / Tailwind のバージョンは Context7 等で最新の安定版を確認してから CDN の URL を確定する（プレリリース版を掴まないよう注意）
- 各 Step の完了時にコミットする
