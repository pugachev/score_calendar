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
