# Install

You can install Open ATS in about 10 minutes. You type a few commands. The installer does the other work.

## Before you start

Make sure that you have these programs:

| Program | Version | Check it with |
|---|---|---|
| PHP | 8.4 or newer | `php -v` |
| Composer | 2 | `composer -V` |
| Node.js | 22 or newer | `node -v` |
| MySQL | 8 | `mysql --version` |

::: details How to get these programs
**Mac.** Install [Homebrew](https://brew.sh). Then run:

```bash
brew install php composer node mysql
brew services start mysql
```

**Ubuntu 26.04 or a newer version.** Run:

```bash
sudo apt install php-cli php-fpm php-mysql php-intl php-mbstring php-xml php-zip php-curl php-gd composer nodejs npm mysql-server
```

If `php -v` or `node -v` shows an older version than the table, get a newer one from [php.net](https://www.php.net/downloads) or [nodejs.org](https://nodejs.org).

**Windows.** Install [Laravel Herd](https://herd.laravel.com) for PHP, Composer and Node.js. Install MySQL from [mysql.com](https://dev.mysql.com/downloads/installer/).
:::

## Step 1. Get the files

```bash
git clone https://github.com/applicanttrackingsystem/open-applicant-tracking-system.git open-ats
cd open-ats
```

## Step 2. Prepare the app

```bash
composer install
composer setup
```

`composer setup` makes your settings file (`.env`) and builds the page styles.

## Step 3. Connect the database

1. Make sure that MySQL is running.
2. Open the file `.env` in a text editor.
3. Set these lines to your MySQL user and password:

```ini
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=open_ats
DB_USERNAME=root
DB_PASSWORD=
```

You do not have to make the database. The installer makes it if your MySQL user has permission.

## Step 4. Run the installer

```bash
php artisan app:install
```

The installer makes the tables. Then it asks for:

1. The name of your company or agency.
2. Who you hire for: your own company or clients.
3. Your name, email and password.

You become the first administrator.

::: tip Look around first
Run `php artisan app:install --demo` as an alternative. It adds sample jobs and candidates. Read [Try the sample agency](/start/sample).
:::

## Step 5. Start the app

```bash
composer start
```

Open `http://127.0.0.1:8000/login` and [sign in](/start/sign-in).

To stop the app, press `Ctrl` + `C`.

## If something goes wrong

Read [Fix a problem](/help/problems). It lists each installer message and its solution.

To use Open ATS with your team, put it on a server. Read [Go live](/server/go-live).
