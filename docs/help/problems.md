---
description: "Fix common problems in Open ATS."
---

# Fix a problem

First open **Administration > Support**. It checks the database, files, email, AI and upload size.

## During installation

| You see | Do this |
|---|---|
| `PHP needs these extensions: intl` | Install the extension, then run the installer again. On Ubuntu: `sudo apt install php-intl` |
| `Your lock file does not contain a compatible set of packages` or `requires php >=8.4` | Your PHP is too old. Install PHP 8.4 or newer |
| `A new .env file was made` | Enter your database data in `.env`. Then run the installer again |
| `The database could not be opened` | Start MySQL. Check `DB_HOST`, `DB_PORT`, `DB_USERNAME` and `DB_PASSWORD` in `.env` |
| `The page styles are not built yet` | Run `composer setup` |
| `The email has already been taken` | This user exists. Sign in, or use another email |
| `Address already in use` | Another program uses port 8000. Stop it, then run `composer start` again |

## When you use the app

| Problem | Do this |
|---|---|
| The page has no colors or looks broken | Run `npm run build` |
| "500 Server Error" | Read the last lines of `storage/logs/laravel.log` |
| "419 Page Expired" | Load the page again. On a server, check that `APP_URL` is correct |
| Photos or logos do not show | Run `php artisan storage:link` |
| A file does not upload | Set the [upload size](/server/go-live#upload-size) |
| No email arrives | Set the [mail server](/admin/email) and send a test |
| The mailbox gets no new email | Set the [timer](/server/go-live#the-timer), or click **Check mail** |
| A page is not in the menu | Check your [role](/admin/users) and the [features](/admin/features) |
| Links in email go to the wrong address | Set `APP_URL` in `.env` |

## A forgotten administrator password

If you cannot get email, set a new password on the server. This command asks for nothing and shows the new password one time:

```bash
php artisan tinker --execute='$p = Str::random(16); App\Models\User::where("email", "you@example.com")->firstOrFail()->update(["password" => $p]); echo $p;'
```

Sign in and change this password immediately.

## Ask for help

Open an issue on [GitHub](https://github.com/applicanttrackingsystem/open-source-applicant-tracking-system/issues). Tell us what you did, what you expected and what you saw. Remove names, emails and passwords first.

Do not report a security problem in an issue. Read [SECURITY.md](https://github.com/applicanttrackingsystem/open-source-applicant-tracking-system/blob/main/SECURITY.md).
