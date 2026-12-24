# RecruitBase

RecruitBaseは、採用担当者が応募者情報と選考状況を一元管理するためのWebアプリケーションです。

応募者の検索・登録・編集だけでなく、対応が必要な応募者の可視化、同時更新による上書きの防止、デモデータの初期化、セッション管理など、実際の採用業務で起こり得る問題を意識して設計・実装しています。

> このアプリケーションはポートフォリオ用のデモです。実在する人物の個人情報は入力しないでください。

## 解決したい課題

表計算ソフトや複数のファイルで応募者を管理すると、次の問題が発生しやすくなります。

- 応募者の現在の選考状況を把握しにくい
- 面接予定日を過ぎた応募者への対応が遅れる
- 複数の担当者による同時編集で、最新情報が上書きされる
- 検索や集計に時間がかかる
- 個人情報を含むデータへのアクセス制御が不十分になる

RecruitBaseでは、応募者情報、選考状況、面接予定を一つの画面体系へまとめ、必要な情報へ安全にアクセスできるようにしています。

## 主な機能

### 認証・セッション管理

- Laravel Fortifyによるログイン・ログアウト
- メールアドレスの正規化
- ログイン試行回数の制限
- 15分間操作がない場合の自動ログアウト
- ログインから8時間経過した場合の自動ログアウト
- セッション切れ後の登録・更新・削除の拒否

### 応募者管理

- 応募者の登録、詳細表示、編集、論理削除
- 氏名、応募職種、選考ステータスによる検索・絞り込み
- 応募日、面接予定日による並べ替え
- ページネーションと一覧条件の保持
- 入力値の正規化とサーバー側バリデーション
- 選考状況と面接予定日の整合性チェック

### 採用状況ダッシュボード

- 総応募者数、書類選考中、面接予定、内定人数の集計
- 面接予定日を過ぎた応募者の表示
- 直近の面接予定の表示
- 選考ステータス別の人数表示
- 直近12か月の応募者数をグラフとHTML表で表示

### 公開デモ向け機能

- 架空の応募者データ21件を生成
- 管理者が必要に応じて応募者データだけを手動で初期化
- 初期化処理のトランザクション保護と多重実行防止
- 応募者の書き込み操作を1分間20回、1時間120回に制限
- デモモードが無効な環境での初期化拒否

## 実装上の工夫

### 同時更新による上書きの防止

応募者データに`lock_version`を持たせ、更新時に画面表示時点のバージョンと一致するか確認しています。別の担当者が先に更新していた場合はHTTP 409を返し、古い画面から最新情報が上書きされることを防ぎます。

基本情報の更新、選考情報の更新、削除のすべてで同じ競合検知を行います。

### データベースとアプリケーションによる二重の整合性保護

FormRequestによる入力検証に加え、外部キー、一意制約、NOT NULL制約などをデータベースにも設定しています。画面やアプリケーションの検証を迂回した不正なデータも、データベース側で拒否します。

### 安全なデモデータ初期化

一般的な`migrate:fresh`やデータベース全体の再作成は使用せず、応募者テーブルだけをトランザクション内で初期化します。利用者、職種、選考ステータス、セッション、Migration履歴は変更しません。

### サーバー側を基準にした安全性の確保

JavaScriptは、入力補助、二重送信防止、削除確認ダイアログ、グラフ表示などの操作性向上に使用しています。認証、認可、入力検証、同時更新の検知、データ更新はサーバー側で必ず判定し、ブラウザー側の処理だけを安全性の根拠にしません。グラフを表示できない場合も、同じ月別集計をHTML表で確認できます。

## セキュリティ対策

- 認証が必要な全管理画面への認証・セッションミドルウェア適用
- CSRFトークンによる登録・更新・削除リクエストの保護
- BladeのエスケープによるXSS対策
- パスワードのハッシュ化
- ログイン試行と応募者書き込みの回数制限
- セッションIDの再生成、ログアウト時のセッション無効化
- `Content-Security-Policy`、`X-Frame-Options`などのセキュリティヘッダー
- 応募者情報をブラウザーへ保存させない`Cache-Control: no-store`
- 許可した検索条件だけを使用した安全な戻り先URLの生成
- `.env`、実パスワード、秘密鍵をGit管理対象から除外
- Composerおよびnpmの依存関係監査

デモ用パスワードはREADMEやソースコードへ記載せず、Git管理外の`.env`または公開環境の環境変数で管理します。

## 技術構成

| 分類 | 技術 |
| --- | --- |
| バックエンド | PHP 8.5 / Laravel 13 |
| 認証 | Laravel Fortify 1.x |
| データベース | MySQL 8.4 |
| フロントエンド | Blade / Tailwind CSS 4 / JavaScript |
| グラフ | Chart.js 4.6.3 |
| ビルド | Vite 8 |
| 開発環境 | Docker Desktop / Laravel Sail |
| テスト | PHPUnit 12 |
| コード整形 | Laravel Pint |

## アプリケーション構成

```mermaid
flowchart LR
    Browser[ブラウザー] --> Routes[ルート・ミドルウェア]
    Routes --> Controllers[Controller・FormRequest]
    Controllers --> Actions[Actionクラス]
    Controllers --> Models[Eloquent Model]
    Actions --> Models
    Models --> MySQL[(MySQL)]
    Admin[管理者の手動操作] --> Reset[デモ初期化コマンド]
    Reset --> MySQL
```

テーブル構成は[ER図](docs/design/04-er-diagram.md)、各カラムと制約は[テーブル定義](docs/design/05-table-definition.md)で確認できます。

## テスト

テスト用データベース以外へ誤接続した場合は、テストを停止する安全確認を`tests/TestCase.php`へ実装しています。

現在の結果は次のとおりです。

```text
Tests: 88 passed (572 assertions)
```

主な検証対象：

- 認証、ログアウト、ログイン回数制限
- 無操作15分とログイン後8時間のセッション期限
- セッション切れ後の状態変更拒否
- CSRFトークンがない状態変更リクエストの拒否
- 応募者の登録、検索、編集、選考更新、論理削除
- 入力値、外部キー、一意性、日付の境界値
- XSSエスケープ
- 楽観的ロックによる同時更新防止
- 書き込み回数制限
- ダッシュボードの集計と日付判定
- デモデータ初期化の対象限定、ロールバック、多重実行防止
- セキュリティヘッダー

テストの実行：

```bash
./vendor/bin/sail artisan test
```

## ローカル環境の構築

### 必要な環境

- Git
- Docker Desktop
- WSL2
- Composer

### 1. リポジトリを取得

```bash
git clone https://github.com/Natsumi-Ogino/recruitbase.git
cd recruitbase
```

### 2. PHP依存パッケージをインストール

```bash
composer install
```

### 3. 環境変数ファイルを作成

```bash
cp .env.example .env
```

`.env`で、少なくとも次の値をローカル環境専用に設定します。

- `DB_PASSWORD`
- `DEMO_MODE=true`
- `DEMO_USER_EMAIL=demo@recruitbase.example`
- `DEMO_USER_PASSWORD`に15文字以上64文字以下の推測されにくいパスワード

`.env`へ設定したパスワードはGitへ追加しないでください。

### 4. Dockerコンテナを起動

```bash
./vendor/bin/sail up -d
```

### 5. アプリケーションキーを生成

```bash
./vendor/bin/sail artisan key:generate
```

### 6. データベースを作成

```bash
./vendor/bin/sail artisan migrate --seed
```

### 7. フロントエンドをビルド

```bash
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

ブラウザーで`http://localhost`を開きます。ログインには`.env`へ設定したデモ用メールアドレスとパスワードを使用します。

## デモデータの手動初期化

公開デモの利用者は、ログイン画面に表示されるデモ情報で操作できます。データの初期化は管理者が必要に応じて行います。

初期化する前に、接続先が架空データ専用のデモDBであり、デモモードが有効であることを管理者が確認します。以下はローカルのSail環境での実行例です。

```bash
./vendor/bin/sail artisan demo:reset-applicants --isolated
```

このコマンドは既存の応募者データを入れ替え、初期データを作り直します。利用者、マスターデータ、セッション、Migration履歴は保持します。

## 設計資料

設計資料の一覧と現在の進捗は[docs/design/README.md](docs/design/README.md)にまとめています。

- [要件整理](docs/design/01-requirements.md)
- [利用者・認証設計](docs/design/02-users-and-authentication.md)
- [画面一覧・画面遷移](docs/design/03-screen-flow.md)
- [ER図](docs/design/04-er-diagram.md)
- [テーブル定義](docs/design/05-table-definition.md)
- [ワイヤーフレーム](docs/design/06-wireframes.md)
- [UIガイドライン](docs/design/07-ui-guidelines.md)
- [ルート・アプリケーション設計](docs/design/08-route-application-design.md)
- [セキュリティ設計](docs/design/09-security.md)
- [テスト・実装計画](docs/design/10-test-and-implementation-plan.md)
- [決定記録](docs/design/decision-log.md)

## 現在の状態

主要なローカル機能の実装と自動テストは完了しています。現在は、主要ブラウザー・画面幅での手動確認、公開環境の設計、デプロイ、公開環境でのセキュリティ確認を進めています。
