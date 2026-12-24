# RecruitBase ER図

- 対象リリース: v1.0（MVP）
- 最終更新日: 2026-10-11
- 状態: 確定
- 対象: 業務テーブル

## 1. 目的

RecruitBaseの業務テーブル、主キー、外部キー、主要な制約、テーブル間の多重度を図示する。Migration、Eloquentリレーション、テーブル定義はこの文書と一致させる。

## 2. ER図

```mermaid
erDiagram
    USERS {
        BIGINT id PK
        VARCHAR name
        VARCHAR email UK
        VARCHAR password
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    STATUSES ||--o{ APPLICANTS : "has current status"

    STATUSES {
        BIGINT id PK
        VARCHAR code UK
        VARCHAR name UK
        TINYINT sort_order UK
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    JOB_POSITIONS ||--o{ APPLICANTS : "has applied position"

    JOB_POSITIONS {
        BIGINT id PK
        VARCHAR code UK
        VARCHAR name UK
        TINYINT sort_order UK
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    APPLICANTS {
        BIGINT id PK
        VARCHAR name
        VARCHAR name_kana
        VARCHAR email UK
        VARCHAR phone
        VARCHAR university
        VARCHAR faculty
        BIGINT job_position_id FK
        DATE application_date
        BIGINT status_id FK
        DATE interview_date
        TEXT notes
        INT lock_version
        TIMESTAMP created_at
        TIMESTAMP updated_at
        TIMESTAMP deleted_at
    }
```

`PK`は主キー、`FK`は外部キー、`UK`は一意制約を表す。Mermaid図では型の長さとNULL許可を省略しているため、正確な定義は[テーブル定義書](05-table-definition.md)を参照する。

## 3. 関連一覧

| 親テーブル | 子テーブル | 多重度 | 外部キー | 子側のNULL | 削除時 | 更新時 |
| --- | --- | --- | --- | --- | --- | --- |
| `statuses` | `applicants` | 1対0件以上 | `applicants.status_id` → `statuses.id` | 不可 | RESTRICT | RESTRICT |
| `job_positions` | `applicants` | 1対0件以上 | `applicants.job_position_id` → `job_positions.id` | 不可 | RESTRICT | RESTRICT |

多重度は次の意味を持つ。

- 各応募者は、現在の選考ステータスを必ず1件持つ
- 1件の選考ステータスは、応募者0件以上から参照される
- 各応募者は、応募職種を必ず1件持つ
- 1件の応募職種は、応募者0件以上から参照される

## 4. usersテーブルが独立している理由

v1.0では応募者の担当者割り当てを実装しないため、`users`と`applicants`の間に関連を設けない。`applicants`へ`user_id`、`created_by`、`updated_by`などの利用しないカラムを追加しない。

ログインした採用担当者はすべての応募者を同じ権限で管理する。将来、担当者割り当てや操作履歴を追加する場合は、現在のER図へ推測でカラムを足さず、権限と監査要件を含めて別途設計する。

## 5. 削除時の挙動

### 5.1 応募者

- 応募者はSoftDeletesで論理削除する
- 論理削除時は`deleted_at`に削除日時を記録し、`updated_at`を更新する。同じ処理で`lock_version`を1増やし、応募者の行と外部キー参照は保持する。
- 削除済み応募者を通常の一覧、検索、絞り込み、ダッシュボード集計から除外する
- v1.0では復元と完全削除を提供しない

### 5.2 選考ステータスと応募職種

- v1.0では追加・編集・削除画面を提供しない
- 応募者が参照している行の削除を外部キーのRESTRICTで拒否する
- 応募者が論理削除されても外部キー参照は残るため、参照先の削除制限は継続する
- CASCADE削除とSET NULLは使用しない

## 6. Eloquentリレーション

| モデル | リレーション | 相手モデル | 意味 |
| --- | --- | --- | --- |
| `Applicant` | `belongsTo` | `Status` | 応募者が現在のステータスを1件持つ |
| `Applicant` | `belongsTo` | `JobPosition` | 応募者が応募職種を1件持つ |
| `Status` | `hasMany` | `Applicant` | ステータスに属する応募者を取得する |
| `JobPosition` | `hasMany` | `Applicant` | 応募職種に属する応募者を取得する |

`User`と`Applicant`にはv1.0でリレーションを定義しない。

## 7. 業務ER図に含めないテーブル

次のテーブルはLaravelの実行基盤に使用する運用テーブルであり、応募者管理の業務データモデルとは分けて扱う。

- `sessions`
- `cache`
- `cache_locks`
- `jobs`
- `job_batches`
- `failed_jobs`

`password_reset_tokens`はパスワード再設定を実装しないため、v1.0の最終構成に含めない。

## 8. 実装時の確認項目

- 4つの業務テーブルと全カラムがテーブル定義書に一致する
- 主キーと外部キーがすべて`BIGINT UNSIGNED`で一致する
- `status_id`と`job_position_id`がNULLを許可しない
- 存在しないステータスIDと応募職種IDで応募者を保存できない
- 応募者から参照中のステータスと応募職種を削除できない
- 応募者から参照中のステータスと応募職種について、参照先マスターの主キーを変更できない
- Applicantの論理削除後も外部キー参照が保持される
- Eloquentリレーションの型と戻り値を明示する
- 一覧取得時にStatusとJobPositionをEager Loadingし、N+1問題を防ぐ
- `users`と`applicants`に意図しない関連が存在しない
