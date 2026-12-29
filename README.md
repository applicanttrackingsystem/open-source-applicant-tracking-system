# Open ATS

A free applicant tracking system for companies and recruitment agencies. You install it on your own server, and your data stays there.

[Manual](https://applicanttrackingsystem.github.io/open-applicant-tracking-system/) · [Install](https://applicanttrackingsystem.github.io/open-applicant-tracking-system/start/install) · [Report a problem](https://github.com/applicanttrackingsystem/open-applicant-tracking-system/issues)

![The board of one job. Each column is a stage](docs/public/images/job-board.webp)

## What it does

- **Jobs and pipeline.** Move candidates from stage to stage on a board.
- **Candidates.** Upload resumes, merge duplicates, use folders, tags and your own fields.
- **Search.** Use keywords, criteria or plain words.
- **Career page.** Publish jobs and receive applications.
- **Clients or departments.** The words change for an agency or a company.
- **Activities and Inbox.** Plan interviews. Send and receive email from your own mailbox.
- **Interviews by link.** The candidate answers in writing or by voice.
- **Reports.** More than 40 reports with charts and CSV files.
- **AI, if you want it.** Claude, ChatGPT, Gemini, or a model on your own computer with Ollama.
- **API, webhooks and roles.**

| | |
|---|---|
| ![Home](docs/public/images/home.webp) | ![A candidate](docs/public/images/candidate.webp) |
| ![A report](docs/public/images/report-funnel.webp) | ![The career page](docs/public/images/career-page.webp) |

## Install

You need PHP 8.4, Composer, Node.js 22 and MySQL 8.

```bash
git clone https://github.com/applicanttrackingsystem/open-applicant-tracking-system.git open-ats
cd open-ats
composer install
composer setup
```

Put your MySQL user and password in the file `.env`. Then run:

```bash
php artisan app:install
composer start
```

Open `http://127.0.0.1:8000/login` and sign in.

To look around first, run `php artisan app:install --demo`. It adds a sample agency with 24 candidates and shows you the sign-in data.

The [manual](https://applicanttrackingsystem.github.io/open-applicant-tracking-system/start/install) explains each step.

## Folders

| Folder | Content |
|---|---|
| `app` | The program |
| `database/migrations` | The tables, as code |
| `database/sql` | The same tables and the sample records as SQL files |
| `docs` | The manual |
| `tests` | Automatic tests |

## What it does not do

Online payment, Outlook mailboxes, and a robot that joins video calls. The [full list](docs/help/limits.md) is in the manual.

## Help the project

Read [CONTRIBUTING.md](CONTRIBUTING.md). For a security problem, read [SECURITY.md](SECURITY.md) first.

## License

[MIT](LICENSE). Built with [Laravel](https://laravel.com) and [Filament](https://filamentphp.com).
