<div align="center">

<img src="docs/public/favicon.svg" width="72" height="72" alt="">

# Open ATS: open source applicant tracking system

**Hire people. Keep your data.**

A free, self-hosted ATS and recruitment software for companies and recruitment agencies.<br>
You install it on your own computer or server.

[![Tests](https://github.com/applicanttrackingsystem/open-source-applicant-tracking-system/actions/workflows/tests.yml/badge.svg)](https://github.com/applicanttrackingsystem/open-source-applicant-tracking-system/actions/workflows/tests.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-1976d2)](LICENSE)
[![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-1976d2)](#before-you-start)
[![MySQL 8+](https://img.shields.io/badge/MySQL-8%2B-1976d2)](#where-the-database-is)

[**Documentation**](https://applicanttrackingsystem.github.io/open-source-applicant-tracking-system/) ·
[Install](#install) ·
[First sign-in](#first-sign-in) ·
[Features](#features) ·
[Help](#if-something-goes-wrong)

<img src="docs/public/images/home.webp" width="100%" alt="Home: open jobs, new candidates, interviews, offers, the hiring funnel and your next activities">

</div>

## How it works

<img src="docs/public/images/hiring-flow.svg" width="100%" alt="The hiring process: make a job, publish it, get candidates, screen, move stages, interview, hire and read reports">

[More about the flow](docs/start/how-it-works.md)

## Install

It takes about 10 minutes.

### Before you start

| Program | Version | Check it with |
|---|---|---|
| PHP | 8.4 or newer | `php -v` |
| Composer | 2 | `composer -V` |
| Node.js | 22 or newer | `node -v` |
| MySQL | 8 or newer | `mysql --version` |

If a program is missing, [this page](docs/start/install.md#before-you-start) shows how to get it on Mac, Linux and Windows.

### Step 1. Get the files

```bash
git clone https://github.com/applicanttrackingsystem/open-source-applicant-tracking-system.git open-ats
cd open-ats
composer install
composer setup
```

### Step 2. Connect your database

Start MySQL. Open the file `.env` in the folder `open-ats` and set your MySQL user and password:

```ini
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=open_ats
DB_USERNAME=root
DB_PASSWORD=
```

You do not have to make the database. The next step makes it.

### Step 3. Choose how to begin

**With sample records**, to look around. You get 12 jobs and 36 invented candidates:

```bash
php artisan app:install --demo
```

**Or empty**, for your own work. The installer asks for your name, email and password:

```bash
php artisan app:install
```

### Step 4. Start

```bash
composer start
```

Open **http://127.0.0.1:8000/login**. To stop the app, press `Ctrl` + `C`.

## First sign-in

<img src="docs/public/images/login.webp" width="100%" alt="The sign-in page">

**If you installed the sample records**, use one of these accounts. The password for each account is `password`.

| Email | Role | Can do |
|---|---|---|
| `demo@openats.test` | Admin | Everything |
| `marcus@openats.test` | Manager | All records and reports |
| `leila@openats.test` | Recruiter | Daily work |
| `ben@openats.test` | Viewer | Look, but not change |

**If you started empty**, use the email and password that you typed in the installer. There is no standard password.

> [!WARNING]
> The sample password is public. Use the sample records only on your own computer.

## Where the database is

Your records are in your own MySQL server, in the database `open_ats`. Uploaded files are in the folder `storage/app`. Nothing goes to us.

| You want to | Do this |
|---|---|
| Use another database name or server | Change the `DB_` lines in `.env` before you install |
| See the tables | Open [`database/sql/schema.sql`](database/sql/schema.sql) |
| Import with phpMyAdmin, not with commands | Use the files in [`database/sql`](database/sql). [How to do it](docs/server/database.md) |
| Make a backup | Read [Update and back up](docs/server/maintain.md) |

## Features

### Jobs

See each job with its client, stage, salary and owner. Filter the list, choose your columns and save the view.

<img src="docs/public/images/jobs.webp" width="100%" alt="The list of jobs">

### Candidates

Upload resumes, find duplicates, and use folders, tags and your own fields.

<img src="docs/public/images/candidates.webp" width="100%" alt="The list of candidates">

One page shows all details of a person: resume, email, jobs, notes, interviews and files.

<img src="docs/public/images/candidate.webp" width="100%" alt="The page of one candidate">

### Search

Use words such as `Laravel AND Docker`, criteria, or a simple sentence.

<img src="docs/public/images/search-results.webp" width="100%" alt="Search results">

### More

<table>
<tr>
<td width="50%"><img src="docs/public/images/job-candidates.webp" alt="The candidates of one job"><br><b>Pipeline.</b> Move people from stage to stage, in a list or on a board.</td>
<td width="50%"><img src="docs/public/images/career-page.webp" alt="The career page"><br><b>Career page.</b> Publish jobs and receive applications.</td>
</tr>
<tr>
<td><img src="docs/public/images/activities-month.webp" alt="The calendar"><br><b>Activities.</b> Plan calls, meetings and interviews.</td>
<td><img src="docs/public/images/report-funnel.webp" alt="A report"><br><b>Reports.</b> More than 40 reports with charts and CSV files.</td>
</tr>
<tr>
<td><img src="docs/public/images/clients.webp" alt="The list of clients"><br><b>Clients or departments.</b> The words change for an agency or a company.</td>
<td><img src="docs/public/images/copilot-answer.webp" alt="Copilot"><br><b>AI, if you want it.</b> Claude, ChatGPT, Gemini, or a model on your own computer.</td>
</tr>
</table>

Also in the box: email from your own mailbox, interviews by link, automations, roles, webhooks and an API.
[See all functions](docs/start/what-it-does.md) and [what it does not do](docs/help/limits.md).

## Documentation

Website: **https://applicanttrackingsystem.github.io/open-source-applicant-tracking-system/**

The same pages are in the folder [`docs`](docs), so you can read them here:

| Start | Use | Manage | Server |
|---|---|---|---|
| [Install](docs/start/install.md) | [Daily work](docs/use/daily-work.md) | [Users and roles](docs/admin/users.md) | [Go live](docs/server/go-live.md) |
| [First sign-in](docs/start/sign-in.md) | [Jobs](docs/use/jobs.md) | [Career page](docs/admin/career-page.md) | [Update and back up](docs/server/maintain.md) |
| [Sample agency](docs/start/sample.md) | [Candidates](docs/use/candidates.md) | [Email](docs/admin/email.md) | [Database](docs/server/database.md) |
| [What it does](docs/start/what-it-does.md) | [Reports](docs/use/reports.md) | [AI](docs/admin/ai.md) | [API and webhooks](docs/server/api.md) |

## If something goes wrong

| You see | Do this |
|---|---|
| `The database could not be opened` | Start MySQL. Check the `DB_` lines in `.env` |
| `requires php >=8.4` | Install PHP 8.4 or newer |
| `PHP needs these extensions` | Install the extensions that the message names |
| The page has no colors | Run `composer setup` again |
| `Address already in use` | Another program uses port 8000. Stop it first |

More answers: [Fix a problem](docs/help/problems.md). You can also [open an issue](https://github.com/applicanttrackingsystem/open-source-applicant-tracking-system/issues).

## Help the project

Read [CONTRIBUTING.md](CONTRIBUTING.md). For a security problem, read [SECURITY.md](SECURITY.md) first and do not open an issue.

## Contact

Want an integration with your system, or need help setting Open ATS up? Email us at **[applicanttrackingsystem111@gmail.com](mailto:applicanttrackingsystem111@gmail.com)**.

## License

[MIT](LICENSE). Built with [Laravel](https://laravel.com) and [Filament](https://filamentphp.com).
