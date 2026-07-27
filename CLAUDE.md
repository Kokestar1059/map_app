# CLAUDE.md（このプロジェクトの憲法）

このファイルには、変更されない絶対的なルールのみを書く。仕様や進捗は書かない（仕様は `idea.md`、進捗は GitHub Issue / git log を参照）。

## プロジェクト概要

PHP学習用の地図投稿プロトタイプ。詳細仕様は [idea.md](idea.md) を参照。

## 技術スタック（固定）

- サーバーサイド: PHP 8.x（フレームワークなし、Composer不使用）
- DB: MySQL 8.x + PDO（プリペアドステートメント必須）
- フロントエンド: HTML / Vanilla JavaScript
- CSS: Tailwind CSS（CDN版 `https://cdn.tailwindcss.com`）
- 地図: Leaflet 1.9.4（`https://unpkg.com/leaflet@1.9.4/`）— バージョン変更時は必ずContext7で安定版であることを再確認する

## ブランチ戦略

- `main` は常に動作する状態を保つ。直接pushしない。
- 作業は必ず Issue ごとに `feature/issue-<番号>-<短い説明>` ブランチを切って行う。
- 完了したら `main` にマージし、featureブランチは削除する。

## コミット規約

`<type>: <説明> (#<issue番号>)` の形式で書く。

- type: `feat` / `fix` / `docs` / `chore` / `refactor`
- 例: `feat: ログイン機能を実装 (#3)`

## Issue運用

- 1タスク = 1 Issue。
- Issueが完了条件を満たしたら `gh issue close` し、作業セッションはそこで区切る。次のIssueは新しいセッションで着手する。

## 現在地の把握方法

以下の3点セットで常に状況を把握する。

1. `CLAUDE.md`（不変ルール — 何をしてはいけないか）
2. `gh issue list`（何が残っているか）
3. `git log --oneline`（何をやったか。コミットにissue番号が入っているため追跡できる）

## メモリの位置付け

- **CLAUDE.md**: プロジェクトを通じて変わらないルール（本ファイル）
- **GitHub Issue**: 今何に取り組んでいるか（進行中のタスク）
- **メモリシステム**: プロジェクト横断で使う、ユーザー個人の学習状況・教え方の希望など（例: 日本語で対応する、コメントには「なぜ」を書く、など）。仕様や進捗はここに書かない。

## セキュリティ基盤

- コミット前に `gitleaks protect --staged` を実行し、APIキーやパスワード等の漏洩がないか検証する（pre-commit hookで自動化）。
- `config.php` は必ず `.gitignore` に含め、`config.sample.php` のみコミットする。
- 所有者チェック（自分の投稿かどうか）は必ずSQLの `WHERE` 句に含め、`user_id` はセッションから取得する。フォームのhiddenから受け取らない。

## 動作検証

- フロントエンドに関わる変更後は、Playwright MCPで実際にブラウザ操作を行い、コンソールエラーがないことを確認してからIssueをcloseする。
