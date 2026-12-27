# デプロイ・デモ運用設計

最終更新日: 2026-12-27。Renderの無料Docker Web Service（シンガポール）とTiDB Cloud StarterのMySQL互換インスタンス（東京）を採用し、2026-12-26に公開した。初期化は管理者の手動運用とする（[DEC-045](decision-log.md#dec-045-公開デモの初期化を管理者による手動実行とする)、DEC-046）。

公開アプリは[RecruitBase](https://recruitbase.onrender.com/)、ソースコードは[GitHubリポジトリ](https://github.com/Natsumi-Ogino/recruitbase)で閲覧できる。

## 1. Render の設定

| 項目 | 採用した設定・確認事項 |
| --- | --- |
| デプロイ対象 | GitHubの`main`ブランチ、Dockerランタイム、リポジトリ直下の`Dockerfile`。Auto-DeployをOffとし、レビュー済みコミットを手動でデプロイする |
| ポート・起動確認 | Render の `PORT` を使用し、ヘルスチェックは `/up`。これは起動確認に使い、DB 接続は別途検証する |
| アプリ設定 | `APP_ENV=production`、`APP_DEBUG=false`、`APP_URL` は実際の HTTPS URL。公開専用の `APP_KEY` を生成し、再デプロイをまたいで保持する |
| 公開範囲 | Apache の公開ルートは `public`。実際の `.env`、Git メタデータ、ログ、DB 定義に外部からアクセスできないことを確認する |
| HTTPS とプロキシ | HTTPSの`APP_URL`と`ASSET_URL`を設定する。`AppServiceProvider`はproductionかつHTTPSの`APP_URL`を起点にURLを生成する。Apacheの`mod_remoteip`で、実機確認したループバック接続元`::1`からの`CF-Connecting-IP`を利用する。Laravelの`TRUSTED_PROXIES`で任意の転送ヘッダーを信頼する設定は行わない |
| セッション・キャッシュ | `SESSION_DRIVER=database`、`CACHE_STORE=database`を使用する。セッションCookieは`SESSION_SECURE_COOKIE=true`、`SESSION_HTTP_ONLY=true`、`SESSION_SAME_SITE=lax`とし、実レスポンスで属性を確認済み |
| デモと秘密情報 | `DEMO_MODE=true`、公開デモ専用の`DEMO_USER_EMAIL`・`DEMO_USER_PASSWORD`。DB認証情報や`APP_KEY`はRenderの環境変数で管理し、Dockerfile・ビルド成果物・Git・ログへ埋め込まない |
| 無料枠 | Freeインスタンスを選択。休止後の復帰時に50秒以上かかる場合や一時的な502応答がある。再試行後の正常応答を確認済み。定期ジョブと常駐ワーカーは構成しない |

[Render の Docker 設定](https://render.com/docs/docker) · [Web Service と HTTPS](https://render.com/docs/web-services) · [無料枠の制約](https://render.com/docs/free)

ローカルDockerで信頼した接続元と信頼外からのヘッダー処理を検証し、公開ログで利用者IPが取得できることを確認した。公開経路での偽装`CF-Connecting-IP`は403応答となり、ログインフォーム、アセット、リダイレクトのHTTPSも確認済み。別回線からのレート制限の独立性やすべての転送経路の検証は未実施である。

## 2. TiDB の設定

1. MySQL互換のStarterを選び、作成時の支出上限は0ドルとした。スキーマ作成用の管理者とアプリ専用ユーザーを分け、アプリには専用DBへのSELECT、INSERT、UPDATE、DELETEのみを許可した。
2. `DB_CONNECTION=mysql`を使用する。接続情報はRenderの環境変数で管理し、実際の認証情報を公開資料へ記載しない。
3. TLSを使用し、`MYSQL_ATTR_SSL_CA`にコンテナ内のCAバンドルを設定した。管理者とアプリ専用ユーザーの接続およびTLS暗号スイートを確認した。不正CAでの拒否試験は公開環境では未実施である。
4. TiDBの許可リストはRenderの送信元2範囲と管理者の接続元に限定した。Renderの送信元範囲は他サービスと共有されるため、TLSと専用ユーザーによる認証を併用する。
5. 空の専用DBに対し、管理者で7件のマイグレーション、アプリ専用ユーザーで初期投入を実行した。利用者1件、職種7件、ステータス7件、応募者21件を確認した。コンテナ起動時の自動投入は設定しない。

[TiDB Starter の作成](https://docs.pingcap.com/tidbcloud/create-tidb-cluster-serverless/?plan=starter) · [TLS](https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless-clusters/) · [TiDB の接続元制限](https://docs.pingcap.com/tidbcloud/configure-serverless-firewall-rules-for-public-endpoints/) · [Render の送信元 IP](https://render.com/docs/outbound-ip-addresses)

## 3. 管理者による手動初期化

1. 管理者が、公開中の操作への影響が小さい時間を選ぶ。指定した管理用環境で公開デモ専用の設定を読み込み、実際の DB ホスト・DB 名・接続ユーザー・TLS・`DEMO_MODE` を値の漏えいがない形で照合する。照合できるまで実行を保留する。
2. 管理用環境から既存の `php artisan demo:reset-applicants --isolated` を実行する。実行元は一つに絞り、ロックに使うキャッシュ設定を確認する。公開デモ専用設定は実行時に与え、ローカル開発用の設定と混在させない。
3. 実行ログの成功・失敗と件数、画面の結果を確認する。試験時に作成した架空の応募者が消え、初期データが再作成され、利用者とマスターが保持されることを確認する。失敗時は接続先とログ、データの状態を確認してから再実行を判断する。

既存のLaravelスケジュール定義はソースコード内に残っているが、Renderではスケジューラーを起動していないため定時初期化は実行されない。

## 4. 公開環境での確認記録（2026-12-27まで）

| 確認項目 | 結果 |
| --- | --- |
| 公開URL、ヘルスチェック、PC・iPhone Safariでの画面 | 確認済み |
| ログイン、応募者一覧・詳細、登録・編集・選考更新・削除、集計、ログアウト | 確認済み |
| HTTPS、セッションCookie、セキュリティヘッダー、未認証アクセス制限 | 確認済み |
| `.env`、Git情報、ログ、DBファイル等への公開経路からのアクセス遮断 | 確認済み |
| Git追跡ファイル・履歴の点検とGitHubの公開 | 確認済み |
| 依存関係の修正版への更新と監査 | Composer・npmで検出0件、ローカル自動テスト92件成功 |
| 手動初期化 | ローカルテスト済み。公開環境での実行は現在のデータを維持するため保留 |
| 公開環境での負荷試験、競合・書き込み制限の追加検証、バックアップ復旧試験 | 未実施 |

## 5. 公開後の運用

- 無料枠の利用状況、障害情報、依存パッケージの脆弱性を確認する。
- デプロイはレビュー済みコミットを指定し、Liveになったことと公開URLの正常応答を確認する。
- 手動初期化は必要時に第3節の手順で行う。応募者の登録・変更は共有されるため、利用者が操作していない時間を選ぶ。
- デモデータは架空データからの再生成を基本とする。商用運用に移行する場合はバックアップ・復旧、個別アカウント、権限、監査ログを再設計する。
