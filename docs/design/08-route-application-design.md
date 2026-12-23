# RecruitBase ルート・アプリケーション設計

- 文書種別: 詳細設計
- 対象リリース: v1.0（MVP）
- 作成日: 2026-10-11
- 最終更新日: 2026-12-21
- 状態: 確定
- 関連文書: `01-requirements.md`、`02-users-and-authentication.md`、`03-screen-flow.md`、`05-table-definition.md`、`06-wireframes.md`、`09-security.md`、`decision-log.md`

## 1. 目的

確定済みの6画面と状態変更処理を、Laravel 13のルート、Controller、FormRequest、Middleware、Modelおよび処理クラスへ対応付ける。実装時に責務を推測で追加せず、HTTPメソッド、認証、検証、競合、回数制限、遷移を一貫させる。

## 2. 基本方針

- 画面はBladeとWebルートで提供し、v1.0では独自REST APIを作らない
- Laravel Fortifyへログインとログアウトを委ね、独自のパスワード照合を実装しない
- ControllerはHTTP要求と応答の調整に限定し、複雑な更新条件を処理クラスへ分離する
- 入力検証はFormRequestを使用し、検証済みの値だけを保存する
- 認証済み画面は`auth`と専用のセッション期限Middlewareで保護する
- 応募者の4種類の書き込みは、共通の公開デモ用RateLimiterで制限する
- 応募者取得はLaravel SoftDeletesの標準スコープを使用し、論理削除済み対象を404にする
- 状態変更成功後はリダイレクトし、成功文をフラッシュデータで1回だけ表示する
- 利用者から受け取った任意URLをリダイレクト先に使用しない

## 3. ルート一覧

### 3.1 未認証ルート

| HTTP | URL | ルート名 | 担当 | 主なMiddleware | 成功時 |
| --- | --- | --- | --- | --- | --- |
| GET | `/login` | `login` | FortifyのログインView | `web`、`guest` | ログイン画面を表示 |
| POST | `/login` | Fortify管理 | Fortify | `web`、`guest`、ログイン試行制限 | `/dashboard`へ移動 |

ログイン済み利用者が`/login`へアクセスした場合は`/dashboard`へ移動する。一般向け登録、パスワード再設定、メール確認、プロフィール、2FA、パスキーのルートは登録しない。

### 3.2 認証済み閲覧ルート

| HTTP | URL | ルート名 | Controller | Method | 画面 |
| --- | --- | --- | --- | --- | --- |
| GET | `/` | `home` | なし | なし | `dashboard`へ名前付きルートで移動 |
| GET | `/dashboard` | `dashboard` | `DashboardController` | `__invoke` | SCR-02 |
| GET | `/applicants` | `applicants.index` | `ApplicantController` | `index` | SCR-03 |
| GET | `/applicants/create` | `applicants.create` | `ApplicantController` | `create` | SCR-04 |
| GET | `/applicants/{applicant}` | `applicants.show` | `ApplicantController` | `show` | SCR-05 |
| GET | `/applicants/{applicant}/edit` | `applicants.edit` | `ApplicantController` | `edit` | SCR-06 |
| GET | `/applicants/{applicant}/delete` | `applicants.delete` | `ApplicantController` | `confirmDelete` | AUX-01（JavaScript無効・失敗時） |

すべてに`web`、`auth`、`EnsureSessionIsActive`を適用する。`{applicant}`は暗黙のルートモデルバインディングを使用し、存在しないID、論理削除済みID、数値として解決できない値を個人情報のない404として扱う。

### 3.3 認証済み状態変更ルート

| HTTP | URL | ルート名 | Controller | Method | FormRequest | 成功時 |
| --- | --- | --- | --- | --- | --- | --- |
| POST | `/logout` | `logout` | Fortify | Fortify管理 | なし | `/login`へ移動 |
| POST | `/applicants` | `applicants.store` | `ApplicantController` | `store` | `StoreApplicantRequest` | 作成した詳細へ移動 |
| PATCH | `/applicants/{applicant}` | `applicants.update` | `ApplicantController` | `update` | `UpdateApplicantRequest` | 対象の詳細へ移動 |
| PATCH | `/applicants/{applicant}/selection` | `applicants.selection.update` | `ApplicantSelectionController` | `update` | `UpdateApplicantSelectionRequest` | 対象の詳細へ移動 |
| DELETE | `/applicants/{applicant}` | `applicants.destroy` | `ApplicantController` | `destroy` | `DeleteApplicantRequest` | 応募者一覧へ移動 |

応募者の4種類の書き込みには`web`、CSRF保護、`auth`、`EnsureSessionIsActive`、`throttle:applicant-writes`を適用する。ログアウトには`web`、CSRF保護、`auth`、`EnsureSessionIsActive`を適用し、応募者書き込み回数へ合算しない。

## 4. Middlewareの責務と順序

1. `web`グループがCookie、セッション、共有エラー、CSRF保護を提供する
2. `auth`が未認証利用者をログイン画面へ移動する
3. `EnsureSessionIsActive`が無操作15分とログイン後8時間を状態変更より前に判定する
4. `throttle:applicant-writes`が応募者の書き込み回数を判定する
5. ControllerがFormRequestで検証済みの処理を実行する

実装時は`php artisan route:list -v`で実際のMiddleware一覧と順序を確認する。期限切れ、CSRF不正、回数制限、入力エラーのいずれでも業務データを変更しないことをFeature Testで固定する。

### 4.1 `EnsureSessionIsActive`

- セッション開始後かつController実行前に動作する
- 認証済みリクエストだけを判定する
- ログイン時刻と最終操作時刻をサーバー側セッションから取得する
- 無操作15分またはログイン後8時間へ達していれば、対象処理を実行しない
- 期限内の場合だけ最終操作時刻を更新し、ログイン時刻は変更しない
- 期限切れ時はログアウト、セッション無効化、CSRFトークン再生成を行う
- 取得できた期限理由に応じた文を新しいセッションへ1回だけ保存する
- 期限情報を取得できない場合は理由を推測せず通常の未ログインとして扱う

### 4.2 `applicant-writes` RateLimiter

- 応募者登録、応募者情報更新、選考情報更新、論理削除を同じキーへ合算する
- 接続元IPアドレス単位で1分間20回かつ1時間120回までとする
- 制限時はControllerを実行せずHTTP 429を返す
- ログイン制限とは別のLimiter名とキーを使用する
- 公開環境では信頼するプロキシ設定を確認する

## 5. Controllerの責務

### 5.1 `DashboardController`

- 基準日を`Asia/Tokyo`で一度だけ取得する
- ステータス別人数、直近面接、更新対象、過去12か月の応募者数を取得する
- 論理削除済み応募者を含めない
- グラフとHTML表へ同じ12か月・同じ件数を渡す
- 集計結果を変更せずBladeへ渡す

### 5.2 `ApplicantController`

| Method | 責務 |
| --- | --- |
| `index` | 検証済みの検索・絞り込み・並び替え・ページ番号を使用し、1ページ15件で一覧表示する |
| `create` | ステータスと応募職種を表示順で取得し、登録画面を表示する |
| `store` | `StoreApplicantRequest`の検証済み値で応募者を登録し、成功文を付けて詳細へ移動する |
| `show` | 応募者、ステータス、応募職種を表示し、選考更新と削除に現在の`lock_version`を渡す |
| `edit` | 応募者とマスターを取得し、現在の`lock_version`を含む編集画面を表示する |
| `update` | `UpdateApplicant`へ検証済み値と版番号を渡し、成功文を付けて詳細へ移動する |
| `destroy` | `DeleteApplicant`へ対象と版番号を渡し、成功文を付けて一覧へ移動する |

### 5.3 `ApplicantSelectionController`

`update`だけを持つ。`UpdateApplicantSelectionRequest`の検証済みステータス、面接予定日、版番号を`UpdateApplicantSelection`へ渡す。正常時は同じ応募者詳細へ移動し、「選考情報を更新しました。」を1回表示する。

## 6. FormRequestの責務

| FormRequest | 対象 | 主な責務 |
| --- | --- | --- |
| `ApplicantIndexRequest` | 一覧GET | 氏名検索、職種、ステータス、並び順、ページ番号の許可値を検証する |
| `StoreApplicantRequest` | 登録 | 11項目の必須・任意、長さ、形式、外部キー、メール一意性、日付条件を検証する |
| `UpdateApplicantRequest` | 応募者更新 | 登録時と共通する項目、更新対象自身を除くメール一意性、`lock_version`を検証する |
| `UpdateApplicantSelectionRequest` | 選考更新 | ステータス、面接予定日、条件付き必須、`lock_version`を検証する |
| `DeleteApplicantRequest` | 論理削除 | `lock_version`が0以上の整数であることを検証する |

- `authorize()`は認証済み利用者だけを許可する
- `$request->all()`を保存処理へ渡さない
- `lock_version`は検証するが、Mass Assignmentの保存対象には含めない
- 一覧の不正なクエリ値は業務処理へ渡さず、安全な一覧へ戻して修正可能な共通文を1回表示する
- 入力エラーは日本語で表示し、パスワード、CSRFトークン、内部IDを再表示しない

## 7. 処理クラス

次のクラスを`app/Actions/Applicants`へ配置する。新しい基底クラスやRepository層は作らない。

| クラス | 責務 |
| --- | --- |
| `UpdateApplicant` | 応募者情報と`lock_version`を同一の条件付きUPDATEで変更する |
| `UpdateApplicantSelection` | 選考情報と`lock_version`を同一の条件付きUPDATEで変更する |
| `DeleteApplicant` | 未削除条件と版番号を確認し、論理削除と版番号加算を一つの処理で行う |

- 応募者ID、未削除条件、現在の`lock_version`をUPDATE条件へ含める
- 成功した1行だけを変更し、同時に`lock_version`を1増やす
- 変更行数が0の場合は再試行せず、専用の競合例外を発生させる
- 競合例外はHTTP 409として安全な共通画面へ変換する
- 更新対象が存在しない、または論理削除済みの場合は404とする
- Controller内へ同じ競合処理を重複実装しない

## 8. Modelと検索処理

### 8.1 Model

- `User`は認証主体だけを表し、応募者との関連を持たない
- `Applicant`は`Status`と`JobPosition`へ`belongsTo`し、SoftDeletesを使用する
- `Status`と`JobPosition`は`Applicant`へ`hasMany`を持つ
- `Applicant`の保存可能項目へ`id`、`lock_version`、タイムスタンプ、`deleted_at`を含めない
- 日付はLaravelのdate castを使用し、基準日の比較は`Asia/Tokyo`で統一する

### 8.2 一覧条件

| クエリキー | 内容 | 許可値・既定値 |
| --- | --- | --- |
| `name` | 氏名キーワード | 文字列。前後の空白を除去し、空文字は条件なしとする |
| `job_position` | 応募職種 | `job_positions.code`に存在する値。未指定は全件 |
| `status` | 選考ステータス | `statuses.code`に存在する値。未指定は全件 |
| `sort` | 並び順 | `application_date_desc`または`interview_date_asc`。未指定は`application_date_desc` |
| `page` | ページ番号 | 1以上の整数。未指定は1 |

- 許可するクエリキーは上記5件だけとする
- 並び順は許可値と固定済みクエリの対応表を使用し、利用者入力をカラム名やSQL断片へ渡さない
- 一覧条件は許可済みの値だけをURLへ含め、メール、電話番号、学校名、メモを含めない
- 詳細、編集、更新、キャンセル後の戻り先は、検証済み一覧条件から名前付きルートで生成する
- 未知のキー、不正なマスターコード、不正な並び順、1未満または整数でないページ番号は業務クエリへ使用せず、条件なしの一覧へ移動して「検索条件を確認してください。」を1回表示する
- 正の整数で指定されたページが最終ページを超える場合は、検証済みの検索条件を保持して存在する最終ページへ移動する。検索結果が0件の場合は1ページ目を表示する

## 9. HTTPエラーと画面応答

| 状態 | HTTP | 動作 |
| --- | --- | --- |
| 未認証 | 302 | ログイン画面へ移動する |
| CSRF不正 | 419 | 状態変更せず、安全な期限切れ画面またはログイン導線を表示する |
| 入力エラー | 302後にエラー表示 | 同じ入力画面で安全に再表示できる値だけを戻す |
| 対象なし・削除済み | 404 | 個人情報を含まない共通画面を表示する |
| 同時編集 | 409 | 状態変更せず、最新詳細を確認する導線を表示する |
| 回数制限 | 429 | 状態変更せず、共通の再試行案内を表示する |
| 予期しない障害 | 500 | デバッグ情報、SQL、入力値、秘密情報を表示しない |

本番環境では`APP_DEBUG=false`を必須とする。例外ログへパスワード、Cookie、CSRFトークン、応募者の入力値を記録しない。

## 10. Fortify実装時の確認

- インストール前に導入するFortifyのバージョンとLaravel 13との互換性を確認する
- FortifyServiceProvider、設定、登録ルートを一つずつ確認する
- View登録はログイン画面だけに限定する
- Fortifyの`Features`で登録、パスワード再設定、メール確認、2FAを有効にしない
- 認証成功時にセッションIDを再生成し、ログイン時刻と最終操作時刻を保存する
- ログアウト時にセッションを無効化してCSRFトークンを再生成する
- 認証失敗文を共通化し、アカウントの存在を推測させない
- 正規化メールアドレスと接続元IPアドレスの組み合わせで1分間5回までに制限する
- `php artisan route:list -v`で不要な認証ルートが存在しないことを確認する

## 11. 実装開始前の完了条件

1. この文書が既存の要件、認証、画面遷移、テーブル、ワイヤーフレーム、セキュリティ設計と矛盾していない
2. テスト計画で各ルートの正常系、異常系、境界値を対応付けている
3. Fortify導入前にGit差分と秘密情報を確認している
4. 依存パッケージ追加の内容と影響をユーザーへ説明している
5. 実装を小さなコミット単位へ分けている

## 12. 現在の状態

本設計と`10-test-and-implementation-plan.md`に基づくローカル機能実装は完了している。実装済みのルート、Controller、FormRequest、ミドルウェアおよび認証構成は、ルート一覧とFeature Testで本設計との対応を確認する。公開先固有のスケジューラー、共有キャッシュ、プロキシ、CSPおよびバックアップは、公開準備前にデプロイ・デモ運用設計で確定する。
