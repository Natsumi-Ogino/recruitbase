# デプロイ・デモ運用設計

状態は準備案。候補は Render の無料 Docker Web Service と、TiDB Cloud Starter の MySQL 互換インスタンス。アカウント登録、課金、実機設定、公開 URL 発行は未実施。登録前に無料枠とリージョンを再確認し、支払い情報が必要な場合は方針を再確認する。初期化は管理者の手動運用とする（[DEC-045](decision-log.md#dec-045-公開デモの初期化を管理者による手動実行とする)）。

## 1. Render の設定

| 項目 | 設定案・確認 |
| --- | --- |
| デプロイ対象 | レビュー済みのコミット、Docker ランタイム、リポジトリ直下の `Dockerfile`。初回検証中は自動デプロイをオフにする |
| ポート・起動確認 | Render の `PORT` を使用し、ヘルスチェックは `/up`。これは起動確認に使い、DB 接続は別途検証する |
| アプリ設定 | `APP_ENV=production`、`APP_DEBUG=false`、`APP_URL` は実際の HTTPS URL。公開専用の `APP_KEY` を生成し、再デプロイをまたいで保持する |
| 公開範囲 | Apache の公開ルートは `public`。実際の `.env`、Git メタデータ、ログ、DB 定義に外部からアクセスできないことを確認する |
| HTTPS とプロキシ | Render の HTTPS を利用する。実機で確認した受信側プロキシの IP または CIDR を `TRUSTED_PROXIES` にカンマ区切りで設定する。Laravel は production で許可した接続元からの `X-Forwarded-For` と `X-Forwarded-Proto` を使う。DB 用の Render 送信元 IP 範囲とは別に確認する |
| セッション・キャッシュ | `SESSION_DRIVER=database`、`CACHE_STORE=database` を候補とする。セッション Cookie は `SESSION_SECURE_COOKIE=true`、`SESSION_HTTP_ONLY=true`、`SESSION_SAME_SITE=lax`。実レスポンスで属性を確認する |
| デモと秘密情報 | `DEMO_MODE=true`、公開デモ専用の `DEMO_USER_EMAIL`・`DEMO_USER_PASSWORD`。DB 認証情報や `APP_KEY` は実行時の秘密設定に保存し、Docker のビルド引数、Git、ログには入れない |
| 無料枠 | 休止後の初回アクセス時間、使用枠、外部 DB への通信を実機確認する。定期ジョブと常駐ワーカーは構成しない |

[Render の Docker 設定](https://render.com/docs/docker) · [Web Service と HTTPS](https://render.com/docs/web-services) · [無料枠の制約](https://render.com/docs/free)

受信側プロキシの範囲と転送ヘッダーの扱いを確認できるまで、提出用 URL の共有を保留する。別々の接続元から利用者 IP を確認し、クライアントが付けた転送ヘッダーで判定を変えられないことと、URL・アセット・リダイレクトが HTTPS であることを検証する。

## 2. TiDB の設定

1. MySQL 互換の Starter を選び、支出上限は 0 とする。専用 DB と専用ユーザーを用意する。スキーマ作成用の権限とアプリ実行用の権限は分け、アプリに不要な管理権限を与えない。
2. 接続設定は `DB_CONNECTION=mysql` を候補とし、`DB_HOST`、`DB_PORT`、`DB_DATABASE`、`DB_USERNAME`、`DB_PASSWORD` は実際の接続情報に合わせる。TiDB 指定のユーザー名プレフィックスを含める。
3. TLS を使い、`MYSQL_ATTR_SSL_CA` に実行環境の信頼できる CA バンドルのパスを設定する。証明書とホスト名の検証が有効で、正しい CA で接続でき、不正な CA では失敗することを確認する。
4. TiDB 側の許可リストを Render の送信元範囲と、必要時だけ許可する管理者の接続元に絞る。Render の送信元範囲は共有されるため、TLS と専用ユーザーによる認証も必須とする。
5. 空のデモ専用 DB に対して明示的にマイグレーションと架空データの初期投入を行う。コンテナ起動のたびに実行する設定は設けない。外部キー、検索、月別集計、競合時の拒否、トランザクションを実機確認する。MariaDB のローカル試験は TiDB の合格判定に代用しない。

[TiDB Starter の作成](https://docs.pingcap.com/tidbcloud/create-tidb-cluster-serverless/?plan=starter) · [TLS](https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless-clusters/) · [TiDB の接続元制限](https://docs.pingcap.com/tidbcloud/configure-serverless-firewall-rules-for-public-endpoints/) · [Render の送信元 IP](https://render.com/docs/outbound-ip-addresses)

## 3. 管理者による手動初期化

1. 管理者が、公開中の操作への影響が小さい時間を選ぶ。指定した管理用環境で公開デモ専用の設定を読み込み、実際の DB ホスト・DB 名・接続ユーザー・TLS・`DEMO_MODE` を値の漏えいがない形で照合する。照合できるまで実行を保留する。
2. 管理用環境から既存の `php artisan demo:reset-applicants --isolated` を実行する。実行元は一つに絞り、ロックに使うキャッシュ設定を確認する。公開デモ専用設定は実行時に与え、ローカル開発用の設定と混在させない。
3. 実行ログの成功・失敗と件数、画面の結果を確認する。試験時に作成した架空の応募者が消え、初期データが再作成され、利用者とマスターが保持されることを確認する。失敗時は接続先とログ、データの状態を確認してから再実行を判断する。

## 4. 提出用 URL を共有する条件

- 初回アクセスと休止復帰後に、別のブラウザーから HTTPS でログイン画面を開ける。デモ情報でログインし、検索・登録・編集・削除を試せる。
- HTTPS の Cookie 属性、ログアウト後の遷移、未認証アクセスの拒否、レスポンスヘッダー、書き込み制限を確認する。ブラウザーとログに秘密情報や詳細エラーが出ないことを確認する。
- 手動初期化を試験データで実演し、実行結果を確認する。公開期間、使用枠、ログの扱い、停止・再デプロイの手順を決める。デモデータは架空データからの再生成を基本とし、サービス側のバックアップ条件は実環境で確認する。
- 確認結果を記録した後に、提出用 README へ URL と無料枠の初回起動に時間がかかる場合がある旨を追記する。
