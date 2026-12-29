# 本番（Lightsail）での操作

すべて `~/score_calendar` で実行する。

| やりたいこと | コマンド |
|---|---|
| 更新を反映 | `git pull && docker compose up -d --build` |
| ログを見る | `docker compose logs --tail 50 app` |
| 設定を変えた後 | `docker compose up -d` |
| 今すぐバックアップ | `docker compose exec -T -u www-data app php artisan diary:backup` |

- データは `~/score_calendar/data/database.sqlite`、バックアップは `data/backups` に7日分。
- `.env.production` の `APP_KEY` を失うと、書いた内容は読めなくなる。変更もしないこと。
- 流したモヤモヤは、流す前に取ったバックアップには暗号化されたまま最長7日残る。

毎日朝5時（日本時間）のバックアップ（`crontab -e` に追加。サーバーの時計が UTC の場合）

```
0 20 * * * cd /home/ubuntu/score_calendar && docker compose exec -T -u www-data app php artisan diary:backup >> /home/ubuntu/score_backup.log 2>&1
```

## メール（専用 Gmail の SMTP）

`.env.production` に設定する。

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=（専用のGmailアドレス）
MAIL_PASSWORD=（アプリ パスワード16文字、空白なし）
MAIL_FROM_ADDRESS=（専用のGmailアドレス）
MAIL_FROM_NAME=点数カレンダー
DIARY_OPERATOR=（規約に載せる運営者名）
DIARY_CONTACT=（規約に載せる連絡先）
```

確認メールが届かず自分がログインできなくなったとき（アドレスは自分のものに置き換える）

```
docker compose exec -u www-data -e HOME=/tmp app php artisan tinker --execute="App\Models\User::firstWhere('email', 'me@example.com')->markEmailAsVerified();"
```
