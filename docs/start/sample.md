---
description: "Fill Open ATS with sample jobs and candidates to try it."
---

# Try the sample agency

You can fill a new installation with sample records. The sample agency has 6 clients, 12 jobs and 36 candidates. All people and companies are invented.

::: warning
Use the sample only on your own computer. Its password is public. The command does not run when `APP_ENV` is `production`.
:::

1. Do steps 1 to 3 of [Install](/start/install).
2. Run this command:

```bash
php artisan app:install --demo
```

3. Start the app:

```bash
composer start
```

4. Open `http://127.0.0.1:8000/login`.
5. Sign in with one of these accounts. The password is `password` for each account.

| Email | Role | What you see |
|---|---|---|
| `demo@openats.test` | Admin | Everything |
| `marcus@openats.test` | Manager | All records and reports, no administration |
| `leila@openats.test` | Recruiter | Daily work, no reports |
| `ben@openats.test` | Viewer | Records and reports, no changes |

![Home of the sample agency](/images/home.webp)

The sample career page is at `http://127.0.0.1:8000/careers/bright-path`.

## Remove the sample

This command deletes **all** records in the database and makes the tables again:

```bash
php artisan migrate:fresh
```

Then run `php artisan app:install` to make your own workspace.
