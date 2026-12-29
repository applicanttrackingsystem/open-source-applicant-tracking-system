---
description: "Update Open ATS and make backups."
---

# Update and back up

## Back up

Copy these three things together:

| What | Why |
|---|---|
| The database | All records |
| The folder `storage/app` | Resumes, photos and other files |
| The line `APP_KEY` in `.env` | It opens the passwords and keys that the app encrypted. Without it, nobody can read them |

This command copies the database:

```bash
mysqldump --single-transaction -u YOUR_USER -p open_ats > open_ats.sql
```

Keep the copy on another computer. Try to restore it one time, so that you know that it works.

## Update

1. Make a backup.
2. Stop the app for users:

```bash
php artisan down
```

3. Get the new version:

```bash
git pull
composer install --no-dev
npm install
npm run build
php artisan migrate --force
```

4. Start the app again:

```bash
php artisan up
```

Read `CHANGELOG.md` before you update.
